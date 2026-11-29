<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What a partner organisation can see: the projects it is linked to (public or
 * internal), their figures, reports, publications and recent activity. Every
 * query is scoped to the organisation, so one partner never sees another's data.
 */
final class PartnerPortal
{
    private const RECENT_ACTIVITY = 10;

    private const RECENT_PUBLICATIONS = 5;

    public function projects(Organization $organization): Builder
    {
        return Project::query()->whereHas('organizations', fn (Builder $q) => $q->whereKey($organization->id));
    }

    public function canSee(Organization $organization, Project $project): bool
    {
        return $project->organizations()->whereKey($organization->id)->exists();
    }

    /** @return array{projects: int, active: int, beneficiaries_target: int, beneficiaries_reached: int, funding: float} */
    public function summary(Organization $organization): array
    {
        $row = $this->projects($organization)
            ->selectRaw('COUNT(*) as projects')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active")
            ->selectRaw('COALESCE(SUM(beneficiaries_target), 0) as beneficiaries_target')
            ->selectRaw('COALESCE(SUM(beneficiaries_reached), 0) as beneficiaries_reached')
            ->selectRaw('COALESCE(SUM(grant_amount), 0) as funding')
            ->toBase()
            ->first();

        return [
            'projects' => (int) $row->projects,
            'active' => (int) $row->active,
            'beneficiaries_target' => (int) $row->beneficiaries_target,
            'beneficiaries_reached' => (int) $row->beneficiaries_reached,
            'funding' => (float) $row->funding,
        ];
    }

    /** Project changes recorded in the audit log: descriptions only, never internal field values. */
    public function recentActivity(Organization $organization): Collection
    {
        return ActivityLog::query()
            ->where('subject_type', (new Project)->getMorphClass())
            ->whereIn('subject_id', $this->projects($organization)->select('projects.id'))
            ->where('action', 'like', 'project.%')
            ->latest('id')
            ->limit(self::RECENT_ACTIVITY)
            ->get(['id', 'action', 'description', 'subject_id', 'created_at']);
    }

    public function recentPublications(Organization $organization): Collection
    {
        return Publication::query()
            ->whereIn('project_id', $this->projects($organization)->select('projects.id'))
            ->latest('publish_date')
            ->limit(self::RECENT_PUBLICATIONS)
            ->get(['id', 'slug', 'title', 'type', 'publish_date', 'project_id', 'pdf_file_path']);
    }
}
