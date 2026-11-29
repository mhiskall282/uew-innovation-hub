<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\ApiAbility;
use App\Services\ApiTokenService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * `api.token:projects:read` on a route: the request must carry
 * "Authorization: Bearer uewh_..." for an active, unexpired token whose owner
 * is active and whose abilities include the one named. The token's owner
 * becomes the request user for that request only (no session is created).
 */
class AuthenticateApiToken
{
    public function __construct(private readonly ApiTokenService $tokens) {}

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $token = $this->tokens->find((string) $request->bearerToken());
        if (! $token) {
            throw new AuthenticationException('A valid API token is required. Create one in your account settings.');
        }

        $required = ApiAbility::from($ability);
        if (! $token->can($required)) {
            throw new AuthorizationException("This token does not have the {$required->value} permission.");
        }

        Auth::setUser($token->user);
        $request->attributes->set('api_token', $token);
        $this->tokens->recordUse($token, $request->ip());

        return $next($request);
    }
}
