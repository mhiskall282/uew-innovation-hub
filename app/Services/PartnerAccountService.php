<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Partner accounts: staff invite people from a partner organisation, who then
 * see that organisation's projects in the partner portal. Staff never choose
 * or see the password: the invitation e-mail has a button to choose one.
 */
final class PartnerAccountService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AccountInvitationService $invitations,
        private readonly UserService $users,
    ) {}

    /** @param  array{name: string, email: string}  $data */
    public function invite(Organization $organization, array $data, User $actor): User
    {
        $user = DB::transaction(function () use ($organization, $data, $actor) {
            $user = new User(['name' => $data['name'], 'email' => Str::lower(trim($data['email'])), 'password' => Str::password(40)]);
            $user->role = Role::Partner;
            $user->organization_id = $organization->id;
            $user->is_active = true;
            // The address is proven when they use the password-set e-mail.
            $user->forceFill(['email_verified_at' => now()]);
            $user->save();

            $this->audit->record('organization.partner_invited', "Invited {$user->email} to the partner portal for {$organization->name}", $user, [
                'organization' => $organization->name,
            ], $actor);

            return $user;
        });

        $this->sendInvitation($user, $actor);

        return $user;
    }

    /** The invitation (or a fresh one): role, what partners can do, and a button to choose a password. */
    public function sendInvitation(User $user, User $actor): void
    {
        $this->invitations->send($user, $actor);
    }

    public function activate(User $user, User $actor): void
    {
        $user->is_active = true;
        $user->save();
        $this->audit->record('organization.partner_activated', "Re-activated partner account {$user->email}", $user, actor: $actor);
    }

    /** Removes access straight away: the account is signed out everywhere. */
    public function deactivate(User $user, User $actor): void
    {
        $user->is_active = false;
        $user->save();
        $this->users->signOutEverywhere($user);
        $this->audit->record('organization.partner_deactivated', "Deactivated partner account {$user->email}", $user, actor: $actor);
    }
}
