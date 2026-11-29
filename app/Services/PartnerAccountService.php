<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Partner accounts: staff invite people from a partner organisation, who then
 * see that organisation's projects in the partner portal. Staff never choose
 * or see the password: the invitation is a password-set e-mail.
 */
final class PartnerAccountService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly VerificationService $codes,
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

        $this->sendPasswordSetEmail($user);

        return $user;
    }

    public function sendPasswordSetEmail(User $user): void
    {
        $this->codes->issue($user, VerificationCode::RESET_PASSWORD);
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        $user->is_active = $active;
        $user->save();

        if (! $active) {
            app(UserService::class)->signOutEverywhere($user);
        }

        $this->audit->record(
            $active ? 'organization.partner_activated' : 'organization.partner_deactivated',
            ($active ? 'Re-activated' : 'Deactivated')." partner account {$user->email}",
            $user,
            actor: $actor,
        );
    }
}
