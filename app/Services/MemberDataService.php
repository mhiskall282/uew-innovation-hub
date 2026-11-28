<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Mail\TemplatedMail;
use App\Models\ApplicationMessage;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A member's rights over their own data: see a copy of it (export), correct
 * their e-mail address (with proof of the new address), and erase the account.
 *
 * Erasure anonymises the person instead of deleting rows, so programme records
 * (submitted applications, decisions, reports, the audit trail) keep their
 * integrity while no longer identifying anyone. Draft applications, uploads in
 * drafts, notifications and one-time codes are deleted outright.
 */
final class MemberDataService
{
    public const CHANGE_EMAIL = 'change_email';

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly DocumentStorage $documents,
        private readonly UserService $users,
    ) {}

    /** @return array<string, mixed> everything the platform holds about the member */
    public function export(User $user): array
    {
        $user->load([
            'applications.program:id,title,slug',
            'applications.progressReports',
            'achievements.program:id,title',
        ]);

        $this->audit->record('member.data_exported', "{$user->name} downloaded a copy of their data", $user, actor: $user);

        return [
            'generated_at' => now()->toIso8601String(),
            'notice' => 'A copy of the personal data the UEW Innovation Hub holds about you. Uploaded files are listed by name; download them from your account.',
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            'profile' => $user->only([
                'phone', 'gender', 'date_of_birth', 'region', 'affiliation', 'institution', 'department',
                'education_level', 'disability', 'bio', 'interests', 'marketing_opt_in', 'public_profile', 'xp',
            ]),
            'applications' => $user->applications->map(fn (ProgramApplication $a) => [
                'reference' => $a->reference,
                'programme' => $a->program?->title,
                'status' => $a->status->label(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'decided_at' => $a->decided_at?->toIso8601String(),
                'decision_message' => $a->decision_message,
                'answers' => $a->answers,
                'messages' => ApplicationMessage::query()
                    ->where('program_application_id', $a->id)
                    ->orderBy('id')
                    ->get(['from_staff', 'body', 'created_at'])
                    ->map(fn ($m) => ['from' => $m->from_staff ? 'UEW Innovation Hub' : 'You', 'body' => $m->body, 'sent_at' => $m->created_at?->toIso8601String()])
                    ->all(),
                'progress_reports' => $a->progressReports->map(fn ($r) => $r->only(['reference', 'title', 'status', 'period_start', 'period_end', 'summary', 'created_at']))->all(),
            ])->all(),
            'badges' => $user->achievements->map(fn ($b) => [
                'type' => $b->type->value,
                'title' => $b->title,
                'programme' => $b->program?->title,
                'awarded_at' => $b->awarded_at?->toIso8601String(),
            ])->all(),
            'notifications' => $user->notifications()->latest()->take(500)->get(['data', 'read_at', 'created_at'])
                ->map(fn ($n) => ['title' => $n->data['title'] ?? null, 'body' => $n->data['body'] ?? null, 'read' => $n->read_at !== null, 'created_at' => $n->created_at?->toIso8601String()])
                ->all(),
        ];
    }

    /**
     * Step 1 of an e-mail change: send a code to the NEW address. The current
     * address stays in use until the code is confirmed.
     *
     * @throws ValidationException
     */
    public function requestEmailChange(User $user, string $newEmail): void
    {
        $newEmail = Str::lower(trim($newEmail));

        $throttle = "otp:change_email:{$user->id}";
        if (RateLimiter::tooManyAttempts($throttle, 1)) {
            throw ValidationException::withMessages(['email' => 'A code was sent recently. Try again in '.RateLimiter::availableIn($throttle).' seconds.']);
        }
        RateLimiter::hit($throttle, VerificationService::RESEND_SECONDS);

        DB::transaction(function () use ($user, $newEmail, &$code) {
            VerificationCode::query()->where('user_id', $user->id)->where('purpose', self::CHANGE_EMAIL)
                ->whereNull('consumed_at')->update(['consumed_at' => now()]);

            $code = (string) random_int(100000, 999999);
            $record = new VerificationCode;
            $record->user_id = $user->id;
            $record->purpose = self::CHANGE_EMAIL;
            $record->code_hash = Hash::make($code);
            $record->expires_at = now()->addMinutes(VerificationService::EXPIRY_MINUTES);
            $record->save();

            $user->forceFill(['pending_email' => $newEmail])->save();
        });

        Mail::to($newEmail)->send(new TemplatedMail('verification_code', [
            'name' => $user->name,
            'first_name' => $user->firstName(),
            'code' => $code,
            'minutes' => VerificationService::EXPIRY_MINUTES,
        ], route('portal.profile.edit').'#email'));

        $this->audit->record('member.email_change_requested', "{$user->name} asked to change their e-mail address", $user, ['to' => $newEmail], actor: $user);
    }

    /**
     * Step 2: the code proves the member controls the new address.
     *
     * @throws ValidationException
     */
    public function confirmEmailChange(User $user, string $code, VerificationService $codes): void
    {
        $newEmail = $user->pending_email;
        if (! $newEmail) {
            throw ValidationException::withMessages(['code' => 'There is no e-mail change waiting. Start again.']);
        }

        $codes->verify($user, self::CHANGE_EMAIL, $code);

        if (User::where('email', $newEmail)->whereKeyNot($user->id)->exists()) {
            $user->forceFill(['pending_email' => null])->save();
            throw ValidationException::withMessages(['email' => 'That e-mail address is already used by another account.']);
        }

        $oldEmail = $user->email;
        $user->forceFill(['email' => $newEmail, 'pending_email' => null, 'email_verified_at' => now()])->save();
        $this->audit->record('member.email_changed', "{$user->name} changed their e-mail address", $user, ['from' => $oldEmail, 'to' => $newEmail], actor: $user);

        // Tell the old address, so a hijacked session cannot move the account silently.
        try {
            Mail::raw(
                "Hello {$user->firstName()},\n\nThe e-mail address on your UEW Innovation Hub account was changed to {$newEmail}. If you did not do this, contact ".config('hub.contact_email').' straight away.',
                fn ($m) => $m->to($oldEmail)->subject('Your UEW Innovation Hub e-mail address was changed'),
            );
        } catch (Throwable $e) {
            Log::warning('Could not notify the previous e-mail address.', ['user' => $user->id, 'error' => $e->getMessage()]);
        }
    }

    /** Anonymise the account and sign it out everywhere. Irreversible. */
    public function erase(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Drafts were never submitted, so they are not programme records.
            ProgramApplication::query()->with('program')->where('user_id', $user->id)->where('status', ApplicationStatus::Draft)->get()
                ->each(function (ProgramApplication $draft) {
                    foreach ($draft->program?->fields() ?? [] as $field) {
                        if ($field['type'] === 'file' && is_string($draft->answers[$field['key']] ?? null)) {
                            $this->documents->delete($draft->answers[$field['key']], ApplicationService::FOLDER);
                        }
                    }
                    $draft->delete();
                });

            $user->notifications()->delete();
            VerificationCode::where('user_id', $user->id)->delete();

            $user->forceFill([
                'name' => 'Deleted member',
                'email' => "deleted-{$user->id}@deleted.invalid",
                'pending_email' => null,
                'password' => Str::random(64),
                'phone' => null, 'gender' => null, 'date_of_birth' => null, 'region' => null, 'affiliation' => null, 'last_login_ip' => null,
                'institution' => null, 'department' => null, 'education_level' => null,
                'disability' => null, 'bio' => null, 'interests' => null,
                'marketing_opt_in' => false, 'public_profile' => false,
                'is_active' => false,
                'must_change_password' => false,
            ])->save();

            $this->audit->record('member.erased', "Member account #{$user->id} was erased at the member's request", $user, actor: $user);
        });

        $this->users->signOutEverywhere($user);
    }
}
