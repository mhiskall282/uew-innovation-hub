<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The e-mail a person receives when the Hub Director creates their account:
 * their role, what it lets them do, where they sign in and what to set up
 * first, with a one-time button to choose their own password.
 *
 * No password is ever sent. The button is a password-set code from
 * VerificationService that lasts INVITATION_HOURS and works once.
 */
final class AccountInvitationService
{
    public function __construct(
        private readonly VerificationService $codes,
        private readonly AuditLogger $audit,
    ) {}

    /** @throws ValidationException when an invitation was sent less than a minute ago */
    public function send(User $user, User $invitedBy): void
    {
        [$code, $link] = $this->codes->issueInvitation($user);

        Mail::to($user)->send(new TemplatedMail('account_invitation', [
            'name' => $user->name,
            'first_name' => $user->firstName(),
            'email' => $user->email,
            'role' => $user->isPartner() ? 'partner' : $user->role->label(),
            'access' => $this->access($user),
            'invited_by' => $invitedBy->name,
            'hours' => VerificationService::INVITATION_HOURS,
            'sign_in_url' => route('login'),
            'landing' => $user->isPartner() ? 'the partner portal' : 'the staff workspace',
            'next_step' => $this->nextStep($user),
            // Kept for templates that show the code as well as the button.
            'code' => $code,
        ], $link));

        $this->audit->record('user.invitation_sent', "Sent an account invitation to {$user->email}", $user, [
            'role' => $user->role->value,
            'expires_in_hours' => VerificationService::INVITATION_HOURS,
        ], $invitedBy);
    }

    /** True until the person has signed in for the first time. */
    public function isPending(User $user): bool
    {
        return $user->last_login_at === null;
    }

    private function access(User $user): string
    {
        if ($user->isPartner()) {
            $organization = $user->organization->name ?? 'your organisation';

            return "follow the projects {$organization} supports with the Hub: progress, people reached, reports and updates. Partner access is read-only.";
        }

        return rtrim($user->role->description(), '.').'.';
    }

    private function nextStep(User $user): string
    {
        return $user->isPartner()
            ? 'Open Organisation & access to check your organisation\'s website and contact e-mail.'
            : 'Open Account settings to add your department and choose which e-mail notifications you want.';
    }
}
