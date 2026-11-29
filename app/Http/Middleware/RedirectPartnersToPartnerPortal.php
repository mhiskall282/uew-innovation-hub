<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The member portal is for applicants; Partner accounts are sent to their own portal. */
class RedirectPartnersToPartnerPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isPartner()) {
            return redirect()->route('partner.dashboard');
        }

        return $next($request);
    }
}
