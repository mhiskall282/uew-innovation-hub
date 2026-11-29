<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts flagged with must_change_password (staff accounts whose password a
 * Hub Director set, or accounts that signed in with a leaked password) can only
 * reach the page where they choose a new password, plus sign-out.
 */
class EnsurePasswordIsCurrent
{
    /** Route names that stay reachable while a password change is pending. */
    private const ALLOWED = [
        'logout',
        'workspace.profile.edit', 'workspace.profile.password',
        'portal.profile.edit', 'portal.profile.password',
        'partner.account', 'partner.account.password',
        'onboarding.show', 'onboarding.store',
        'verification.*', 'password.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->must_change_password || $request->routeIs(...self::ALLOWED) || $request->is('api/*')) {
            return $next($request);
        }

        $target = match (true) {
            $user->role->isStaff() => 'workspace.profile.edit',
            $user->isPartner() => 'partner.account',
            default => 'portal.profile.edit',
        };

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Choose a new password before continuing.'], 403);
        }

        return redirect()->route($target)
            ->with('warning', 'Choose a new password before you continue. The current one was set by someone else or is no longer safe.');
    }
}
