<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Mail\PasswordChangedMail;
use App\Models\User;
use App\Support\BestEffort;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Staff account lifecycle. Role and active status are privileged fields and
 * are only ever set here, never through mass assignment.
 */
final class UserService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name: string, email: string, department?: ?string, password: string, role: string}  $data
     */
    public function create(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'department' => $data['department'] ?? null,
            // No password given: a long random one nobody knows; the invitation sets the real one.
            'password' => filled($data['password'] ?? null) ? $data['password'] : Str::password(40),
        ]);
        $user->role = Role::from($data['role']);
        $user->is_active = true;
        $user->email_verified_at = now(); // issued by the Hub Director
        // Whoever chose the first password, the new colleague replaces it with their own.
        $user->must_change_password = true;
        $user->save();

        $this->audit->record('user.created', "Created staff account for {$user->name} ({$user->role->label()})", $user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, ?User $actor = null): User
    {
        // Nobody changes their own role: no self-escalation, and no accidental
        // self-demotion that locks the Hub Director out of administration.
        if ($actor?->is($user) && $data['role'] !== $user->role->value) {
            throw ValidationException::withMessages(['role' => 'You cannot change your own role. Ask another Hub Director.']);
        }

        if ($data['role'] !== Role::SuperAdmin->value) {
            $this->guardLastAdministrator($user, 'role', 'This is the only active Hub Director. Assign another Hub Director first.');
        }

        return DB::transaction(function () use ($user, $data, $actor) {
            $user->fill([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'department' => $data['department'] ?? null,
            ]);
            $user->role = Role::from($data['role']);

            $passwordChanged = ! empty($data['password']);
            if ($passwordChanged) {
                $user->password = $data['password'];
                // Set by someone else: the owner must choose their own at next sign-in.
                $user->must_change_password = ! $actor?->is($user);
            }

            $changes = $this->audit->diff($user);
            $user->save();

            $this->audit->record('user.updated', "Updated staff account for {$user->name}", $user, $changes);

            if ($passwordChanged) {
                $this->revokeOtherSessions($user);
                $this->notifyPasswordChange($user);
            }

            return $user;
        });
    }

    public function activate(User $user): User
    {
        $user->is_active = true;
        $user->save();
        $this->audit->record('user.activated', "Re-activated staff account for {$user->name}", $user);

        return $user;
    }

    /** Signs the account out everywhere. The only active Hub Director cannot be deactivated. */
    public function deactivate(User $user): User
    {
        $this->guardLastAdministrator($user, 'user', 'The only active Hub Director cannot be deactivated.');

        $user->is_active = false;
        $user->save();
        $this->revokeOtherSessions($user);
        $this->audit->record('user.deactivated', "Deactivated staff account for {$user->name}", $user);

        return $user;
    }

    /** Flips the account between active and deactivated (the toggle button in the workspace). */
    public function toggleActive(User $user): User
    {
        return $user->is_active ? $this->deactivate($user) : $this->activate($user);
    }

    public function changeOwnPassword(User $user, string $password): void
    {
        $user->password = $password;
        $user->must_change_password = false;
        $user->save();
        $this->revokeOtherSessions($user);

        $this->audit->record('auth.password_changed', "{$user->name} changed their password", $user);
        $this->notifyPasswordChange($user);
    }

    /**
     * @param  array{name: string, department?: ?string, notify_new_grants?: bool, notify_contact_messages?: bool}  $data
     */
    public function updateOwnProfile(User $user, array $data): User
    {
        $user->name = $data['name'];
        $user->department = $data['department'] ?? null;
        $user->notify_new_grants = (bool) ($data['notify_new_grants'] ?? false);
        $user->notify_contact_messages = (bool) ($data['notify_contact_messages'] ?? false);

        $changes = $this->audit->diff($user);
        $user->save();

        if ($changes) {
            $this->audit->record('user.profile_updated', "{$user->name} updated their profile", $user, $changes);
        }

        return $user;
    }

    /** Password reset by e-mail code: proves e-mail ownership, signs out everywhere. */
    public function resetPassword(User $user, string $password): void
    {
        $user->password = $password;
        $user->must_change_password = false;
        $user->email_verified_at ??= now();
        $user->save();
        $this->revokeOtherSessions($user);

        $this->audit->record('auth.password_reset', "{$user->email} reset their password with an e-mail code", $user, actor: $user);
        $this->notifyPasswordChange($user);
    }

    /** Ends every session of the user, including the current one (account erasure). */
    public function signOutEverywhere(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->saveQuietly();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    public function signOutOtherSessions(User $user): void
    {
        $this->revokeOtherSessions($user);
        $this->audit->record('auth.sessions_revoked', "{$user->name} signed out of other devices", $user);
    }

    public function delete(User $user): void
    {
        $this->guardLastAdministrator($user, 'user', 'The only active Hub Director cannot be deleted.');
        $this->revokeOtherSessions($user);
        $user->notifications()->delete();
        $user->delete();
        $this->audit->record('user.deleted', "Deleted staff account for {$user->name}", $user);
    }

    /**
     * Prevents locking everyone out of user management.
     *
     * @throws ValidationException
     */
    private function guardLastAdministrator(User $user, string $field, string $message): void
    {
        if (! $user->isSuperAdmin() || ! $user->is_active) {
            return;
        }

        $others = User::query()
            ->where('role', Role::SuperAdmin->value)
            ->where('is_active', true)
            ->whereKeyNot($user->getKey())
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    /**
     * Signs the user out everywhere except the current request: rotates the
     * remember-me token and drops stored sessions (database session driver).
     * Inactive accounts are also rejected on every request by
     * EnsureAccountIsActive, so cookie sessions are covered too.
     */
    private function revokeOtherSessions(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when(session()->isStarted(), fn ($q) => $q->where('id', '!=', session()->getId()))
                ->delete();
        }
    }

    private function notifyPasswordChange(User $user): void
    {
        BestEffort::run('Password-change notice', fn () => Mail::to($user->email)->queue(new PasswordChangedMail($user)), ['user' => $user->id]);
    }
}
