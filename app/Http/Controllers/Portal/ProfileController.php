<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\Affiliation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\ProfileRequest;
use App\Http\Requests\Workspace\UpdatePasswordRequest;
use App\Services\MemberDataService;
use App\Services\MemberService;
use App\Services\UserService;
use App\Services\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('portal.profile', [
            'user' => $request->user(),
            'affiliations' => Affiliation::options(),
            'focusAreas' => config('hub.focus_areas'),
            'programmeTypes' => array_diff(ProfileRequest::interestOptions(), config('hub.focus_areas')),
        ]);
    }

    public function update(ProfileRequest $request, MemberService $members): RedirectResponse
    {
        $members->updateProfile($request->user(), $request->validated());

        return back()->with('status', 'Your profile was updated.');
    }

    public function password(UpdatePasswordRequest $request, UserService $users): RedirectResponse
    {
        $users->changeOwnPassword($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        return back()->with('status', 'Your password was changed. Other devices have been signed out.');
    }

    /** A machine-readable copy of everything held about the member. */
    public function export(Request $request, MemberDataService $data): JsonResponse
    {
        $filename = 'uew-innovation-hub-my-data-'.now()->format('Y-m-d').'.json';

        return response()->json($data->export($request->user()), 200, [
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function requestEmailChange(Request $request, MemberDataService $data): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'current_password' => ['required', 'current_password'],
        ], [], ['email' => 'new e-mail address']);

        $data->requestEmailChange($request->user(), $validated['email']);

        return back()->with('status', 'We sent a 6-digit code to '.Str::lower($validated['email']).'. Enter it below to finish the change.');
    }

    public function confirmEmailChange(Request $request, MemberDataService $data, VerificationService $codes): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);

        $data->confirmEmailChange($request->user(), $validated['code'], $codes);

        return back()->with('status', 'Your e-mail address was changed. Use it the next time you sign in.');
    }

    /** Irreversible: anonymises the account and signs it out everywhere. */
    public function destroy(Request $request, MemberDataService $data): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirm' => ['required', 'in:DELETE'],
        ], ['confirm.in' => 'Type DELETE in capital letters to confirm.']);

        $data->erase($request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('site.home')->with('status', 'Your account was deleted. Thank you for being part of the UEW Innovation Hub.');
    }
}
