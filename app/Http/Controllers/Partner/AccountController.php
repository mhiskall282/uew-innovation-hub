<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\UpdatePasswordRequest;
use App\Services\AuditLogger;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Organisation details, the signed-in person's own settings, and exactly what partners can do. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('partner.account', [
            'user' => $user,
            'organization' => $user->organization,
            'team' => $user->organization->partnerAccounts()->orderBy('name')->get(['id', 'name', 'email', 'is_active', 'last_login_at']),
        ]);
    }

    public function updateOrganization(Request $request, AuditLogger $audit): RedirectResponse
    {
        $organization = $request->user()->partnerOrganization();
        $validated = $request->validate([
            'website' => ['nullable', 'url:https,http', 'max:255'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
        ]);

        $organization->fill($validated);
        $changes = $audit->diff($organization);
        $organization->save();
        if ($changes) {
            $audit->record('organization.updated_by_partner', "{$request->user()->name} updated {$organization->name}'s contact details", $organization, $changes);
        }

        return back()->with('status', 'Your organisation details were saved.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $request->user()->forceFill(['name' => $validated['name']])->save();

        return back()->with('status', 'Your name was saved.');
    }

    public function password(UpdatePasswordRequest $request, UserService $users): RedirectResponse
    {
        $users->changeOwnPassword($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        return back()->with('status', 'Your password was changed. Other devices have been signed out.');
    }
}
