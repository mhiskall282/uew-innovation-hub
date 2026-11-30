<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Services\PartnerPortal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PROJECTS_SHOWN = 6;

    public function __invoke(Request $request, PartnerPortal $portal): View
    {
        $organization = $request->user()->partnerOrganization();

        return view('partner.dashboard', [
            'organization' => $organization,
            'summary' => $portal->summary($organization),
            'byStatus' => $portal->statusBreakdown($organization),
            'projects' => $portal->projects($organization)->latest('start_date')->limit(self::PROJECTS_SHOWN)->get(),
            'activity' => $portal->recentActivity($organization),
            'publications' => $portal->recentPublications($organization),
            'team' => $organization->partnerAccounts()->active()->orderBy('name')->get(['id', 'name', 'email', 'last_login_at']),
        ]);
    }
}
