<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Services\PartnerAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Staff invite and manage the people from a partner organisation who use the partner portal. */
class PartnerAccountController extends Controller
{
    public function __construct(private readonly PartnerAccountService $accounts) {}

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
        ], ['email.unique' => 'An account with this e-mail already exists.']);

        $user = $this->accounts->invite($organization, $validated, $request->user());

        return back()->with('status', "Invitation sent to {$user->email}. They choose their own password from the e-mail.");
    }

    public function resend(Request $request, Organization $organization, User $user): RedirectResponse
    {
        $this->authorizeAccount($organization, $user);

        try {
            $this->accounts->sendInvitation($user, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors(['partner' => $e->errors()['code'][0] ?? 'Please wait a minute before sending another e-mail.']);
        }

        return back()->with('status', "A new invitation was sent to {$user->email}.");
    }

    public function toggle(Request $request, Organization $organization, User $user): RedirectResponse
    {
        $this->authorizeAccount($organization, $user);
        $user->is_active
            ? $this->accounts->deactivate($user, $request->user())
            : $this->accounts->activate($user, $request->user());

        return back()->with('status', $user->is_active ? "{$user->name} can sign in again." : "{$user->name} was deactivated and signed out.");
    }

    private function authorizeAccount(Organization $organization, User $user): void
    {
        Gate::authorize('update', $organization);
        abort_unless($user->isPartner() && $user->organization_id === $organization->id, 404);
    }
}
