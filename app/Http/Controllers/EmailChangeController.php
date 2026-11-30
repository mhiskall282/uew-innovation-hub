<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\EmailChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Change the signed-in person's e-mail address, for every kind of account. */
class EmailChangeController extends Controller
{
    public function __construct(private readonly EmailChangeService $emails) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'current_password' => ['required', 'current_password'],
        ], [], ['email' => 'new e-mail address']);

        $this->emails->request($request->user(), $validated['email']);

        return $this->back($request)->with('status', 'We sent a 6-digit code to '.Str::lower($validated['email']).'. Enter it below to finish the change.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);

        $this->emails->confirm($request->user(), $validated['code']);

        return $this->back($request)->with('status', 'Your e-mail address was changed and verified. Use it the next time you sign in.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->emails->cancel($request->user());

        return $this->back($request)->with('status', 'The e-mail change was cancelled. Your address is unchanged.');
    }

    private function back(Request $request): RedirectResponse
    {
        return redirect()->to($this->emails->accountUrl($request->user()).'#email');
    }
}
