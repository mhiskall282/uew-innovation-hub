<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The partner portal is only for active Partner accounts that belong to an organisation. */
class EnsurePartner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->isPartner() && $user->organization_id !== null, 403, 'This area is for partner organisations.');

        return $next($request);
    }
}
