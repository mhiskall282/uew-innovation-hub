<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Services\ApiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Create and revoke personal access tokens. Any signed-in account manages only its own. */
class ApiTokenController extends Controller
{
    public function __construct(private readonly ApiTokenService $tokens) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string'],
            'lifetime' => ['required', 'integer', Rule::in(ApiTokenService::LIFETIMES)],
        ]);

        $issued = $this->tokens->issue($request->user(), $validated['name'], $validated['abilities'], (int) $validated['lifetime']);

        // Shown once on the next page; never stored in plain text.
        return back()->with('api_token_plain', $issued['plainText'])->with('status', "Token \"{$validated['name']}\" created. Copy it now: it will not be shown again.");
    }

    public function destroy(Request $request, ApiToken $token): RedirectResponse
    {
        abort_unless($token->user_id === $request->user()->id, 404);
        $this->tokens->revoke($token, $request->user());

        return back()->with('status', "Token \"{$token->name}\" was revoked. Apps using it stop working straight away.");
    }
}
