<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\User;
use App\Models\VerificationCode;
use App\Support\BestEffort;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Changing the e-mail address of any account (member, staff or partner).
 *
 * 1. request(): a 6-digit code goes to the NEW address; the current address
 *    stays in use until the code is confirmed.
 * 2. confirm(): the code proves the person controls the new address, which
 *    becomes the sign-in address and counts as verified. The OLD address is
 *    told, so a hijacked session cannot move the account silently.
 */
final class EmailChangeService
{
    public const PURPOSE = 'change_email';

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly VerificationService $codes,
    ) {}

    /** @throws ValidationException */
    public function request(User $user, string $newEmail): void
    {
        $newEmail = Str::lower(trim($newEmail));
        if ($newEmail === Str::lower($user->email)) {
            throw ValidationException::withMessages(['email' => 'That is already your e-mail address.']);
        }

        $throttle = "otp:change_email:{$user->id}";
        if (RateLimiter::tooManyAttempts($throttle, 1)) {
            throw ValidationException::withMessages(['email' => 'A code was sent recently. Try again in '.RateLimiter::availableIn($throttle).' seconds.']);
        }
        RateLimiter::hit($throttle, VerificationService::RESEND_SECONDS);

        $code = (string) random_int(100000, 999999);
        DB::transaction(function () use ($user, $newEmail, $code) {
            $this->consumeOpenCodes($user);

            $record = new VerificationCode;
            $record->user_id = $user->id;
            $record->purpose = self::PURPOSE;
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
        ], $this->accountUrl($user).'#email'));

        $this->audit->record('auth.email_change_requested', "{$user->name} asked to change their e-mail address", $user, ['to' => $newEmail], actor: $user);
    }

    /** @throws ValidationException */
    public function confirm(User $user, string $code): void
    {
        $newEmail = $user->pending_email;
        if (! $newEmail) {
            throw ValidationException::withMessages(['code' => 'There is no e-mail change waiting. Start again.']);
        }

        $this->codes->verify($user, self::PURPOSE, $code);

        // Someone may have registered the address while the code was in the post.
        if (User::where('email', $newEmail)->whereKeyNot($user->id)->exists()) {
            $user->forceFill(['pending_email' => null])->save();
            throw ValidationException::withMessages(['email' => 'That e-mail address is already used by another account.']);
        }

        $oldEmail = $user->email;
        $user->forceFill(['email' => $newEmail, 'pending_email' => null, 'email_verified_at' => now()])->save();
        $this->audit->record('auth.email_changed', "{$user->name} changed their e-mail address", $user, ['from' => $oldEmail, 'to' => $newEmail], actor: $user);

        BestEffort::run('E-mail-change notice to the previous address', fn () => Mail::raw(
            "Hello {$user->firstName()},\n\nThe e-mail address on your UEW Innovation Hub account was changed to {$newEmail}. If you did not do this, contact ".config('hub.contact_email').' straight away.',
            fn ($m) => $m->to($oldEmail)->subject('Your UEW Innovation Hub e-mail address was changed'),
        ), ['user' => $user->id]);
    }

    /** Abandon a pending change; the current address is untouched. */
    public function cancel(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->consumeOpenCodes($user);
            $user->forceFill(['pending_email' => null])->save();
        });
    }

    /** The account page where this person manages their e-mail address. */
    public function accountUrl(User $user): string
    {
        return match (true) {
            $user->isPartner() => route('partner.account'),
            $user->isStaff() => route('workspace.profile.edit'),
            default => route('portal.profile.edit'),
        };
    }

    private function consumeOpenCodes(User $user): void
    {
        VerificationCode::query()->where('user_id', $user->id)->where('purpose', self::PURPOSE)
            ->whereNull('consumed_at')->update(['consumed_at' => now()]);
    }
}
