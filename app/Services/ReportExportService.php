<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ExportFormat;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Support\Export\DataTable;
use Barryvdh\DomPDF\Facade\Pdf;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\Response;

/**
 * The project portfolio as CSV, Excel or a branded PDF. CSV and Excel rows are
 * read in chunks so memory use stays flat regardless of portfolio size.
 */
final class ReportExportService
{
    /** The PDF is for reading; above this many projects use CSV or Excel. */
    public const PDF_ROW_LIMIT = 500;

    private const HEADINGS = [
        'ID', 'Title', 'Focus area', 'Status', 'Visibility', 'Start date', 'End date',
        'Beneficiaries target', 'Beneficiaries reached', 'Progress %', 'Grant amount (GHS)',
        'Lead researcher', 'Department', 'Partners', 'Report on file',
    ];

    public function __construct(
        private readonly TabularExporter $tables,
        private readonly AuditLogger $audit,
    ) {}

    /** @param array<string, mixed> $filters */
    public function projects(array $filters, ExportFormat $format, User $preparedBy): Response
    {
        $this->audit->record('report.projects_exported', "Exported the project portfolio as {$format->label()}", null, [
            'format' => $format->value,
            'filters' => array_filter($filters),
        ]);

        $basename = 'uew-innovation-hub-projects-'.now()->format('Y-m-d');

        return $format === ExportFormat::Pdf
            ? $this->projectsPdf($filters, $basename, $preparedBy)
            : $this->tables->download($basename, [$this->projectsTable($filters)], $format);
    }

    /** @param array<string, mixed> $filters */
    public function projectsTable(array $filters): DataTable
    {
        $totals = ['count' => 0, 'reached' => 0, 'funding' => 0.0];

        // The totals row is filled while the rows stream, so it is built lazily too.
        $rows = (function () use ($filters, &$totals): Generator {
            foreach ($this->query($filters)->lazy(500) as $project) {
                $totals['count']++;
                $totals['reached'] += $project->beneficiaries_reached;
                $totals['funding'] += (float) $project->grant_amount;
                yield $this->row($project);
            }
        })();

        return new DataTable('Projects', self::HEADINGS, $rows, function () use (&$totals): array {
            return ['', "TOTAL ({$totals['count']} projects)", '', '', '', '', '', '', $totals['reached'], '', round($totals['funding'], 2), '', '', '', ''];
        });
    }

    /** @param array<string, mixed> $filters */
    private function projectsPdf(array $filters, string $basename, User $preparedBy): Response
    {
        $total = $this->query($filters)->count();
        $projects = $this->query($filters)->take(self::PDF_ROW_LIMIT)->get();
        $all = $this->query($filters)->toBase()
            ->selectRaw('status, COUNT(*) as n, COALESCE(SUM(grant_amount), 0) as funding, COALESCE(SUM(beneficiaries_reached), 0) as reached, COALESCE(SUM(beneficiaries_target), 0) as target')
            ->reorder()->groupBy('status')->get()->keyBy('status');

        return Pdf::loadView('workspace.projects.pdf', [
            'projects' => $projects,
            'total' => $total,
            'limit' => self::PDF_ROW_LIMIT,
            'byStatus' => collect(ProjectStatus::cases())->mapWithKeys(fn (ProjectStatus $s) => [$s->label() => (int) ($all[$s->value]->n ?? 0)]),
            'funding' => (float) $all->sum('funding'),
            'reached' => (int) $all->sum('reached'),
            'target' => (int) $all->sum('target'),
            'filters' => array_filter($filters),
            'preparedBy' => $preparedBy,
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
            ->download(ExportFormat::Pdf->filename($basename));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Project>
     */
    private function query(array $filters): Builder
    {
        return Project::query()
            ->with('organizations:id,name')
            ->filter($filters)
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }

    /** @return list<string|int|float|null> */
    private function row(Project $project): array
    {
        return [
            $project->id,
            $project->title,
            $project->category,
            $project->status->label(),
            $project->is_public ? 'Public' : 'Internal',
            $project->start_date?->format('Y-m-d') ?? '',
            $project->end_date?->format('Y-m-d') ?? '',
            $project->beneficiaries_target,
            $project->beneficiaries_reached,
            $project->progress,
            round((float) $project->grant_amount, 2),
            $project->lead_researcher,
            $project->department,
            $project->organizations->map(fn ($o) => "{$o->name} ({$o->pivot->role})")->join('; '),
            $project->report_file_path ? 'Yes' : 'No',
        ];
    }
}
