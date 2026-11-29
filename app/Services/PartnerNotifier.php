<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Notifications\HubNotification;
use Illuminate\Support\Collection;

/**
 * Tells partner organisations about changes to the projects they are linked
 * to: a new status, a new report, or a new link to a project. In-app
 * notifications only; partners choose what to read in their portal.
 */
final class PartnerNotifier
{
    /** Project fields whose change partners care about, with the wording they see. */
    private const WATCHED = [
        'status' => 'status changed',
        'report_file_path' => 'a new report was uploaded',
        'beneficiaries_reached' => 'reach figures were updated',
    ];

    public function __construct(private readonly NotificationCenter $notifications) {}

    /** @param array<string, mixed> $changes field diff from AuditLogger::diff() */
    public function projectChanged(Project $project, array $changes): void
    {
        $what = array_values(array_intersect_key(self::WATCHED, $changes));
        if ($what === []) {
            return;
        }

        $this->notifyPartnersOf($project, new HubNotification(
            title: "Update on {$project->title}",
            body: ucfirst(implode(', ', $what)).'.',
            url: route('partner.projects.show', $project),
            icon: 'folder',
            kind: 'project',
        ));
    }

    /** @param list<int> $organizationIds organisations newly linked to the project */
    public function linkedToProject(Project $project, array $organizationIds): void
    {
        if ($organizationIds === []) {
            return;
        }

        $notice = new HubNotification(
            title: "Your organisation was added to {$project->title}",
            body: 'You can now follow its progress and reports in the partner portal.',
            url: route('partner.projects.show', $project),
            icon: 'building',
            kind: 'project',
        );

        $this->partnerAccounts($organizationIds)->each(fn (User $user) => $this->notifications->toUser($user, $notice));
    }

    private function notifyPartnersOf(Project $project, HubNotification $notice): void
    {
        $organizationIds = $project->organizations()->pluck('organizations.id')->all();

        $this->partnerAccounts($organizationIds)->each(fn (User $user) => $this->notifications->toUser($user, $notice));
    }

    /** @param list<int> $organizationIds */
    private function partnerAccounts(array $organizationIds): Collection
    {
        return User::query()->partners()->active()->whereIn('organization_id', $organizationIds)->get(['id', 'name', 'email', 'role', 'is_active']);
    }
}
