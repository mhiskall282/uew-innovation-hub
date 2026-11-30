<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Publication;
use App\Support\Export\DataTable;
use Generator;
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

    /** @return Builder<Project> */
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

    /** @return array<string, int> project count per status label, every status present */
    public function statusBreakdown(Organization $organization): array
    {
        $counts = $this->projects($organization)->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return collect(ProjectStatus::cases())
            ->mapWithKeys(fn (ProjectStatus $s) => [$s->label() => (int) ($counts[$s->value] ?? 0)])->all();
    }

    /**
     * The organisation's projects for a CSV or Excel download: only what the
     * partner already sees on the project pages, never internal notes or files.
     */
    public function exportTable(Organization $organization): DataTable
    {
        $rows = (function () use ($organization): Generator {
            foreach ($this->projects($organization)->with('organizations:id,name')->orderByDesc('start_date')->orderByDesc('id')->lazy(200) as $project) {
                yield [
                    $project->title,
                    $project->category,
                    $project->status->label(),
                    $project->organizations->firstWhere('id', $organization->id)?->pivot->role,
                    $project->start_date?->format('Y-m-d') ?? '',
                    $project->end_date?->format('Y-m-d') ?? '',
                    $project->beneficiaries_target,
                    $project->beneficiaries_reached,
                    $project->progress,
                    round((float) $project->grant_amount, 2),
                    $project->lead_researcher,
                    $project->updated_at?->format('Y-m-d') ?? '',
                ];
            }
        })();

        return new DataTable('Projects', [
            'Project', 'Focus area', 'Status', 'Your role', 'Start date', 'End date',
            'Beneficiaries target', 'Beneficiaries reached', 'Progress %', 'Grant amount (GHS)', 'Lead researcher', 'Last updated',
        ], $rows);
    }
}
