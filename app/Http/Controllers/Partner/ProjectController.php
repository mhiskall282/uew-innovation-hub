<?php

declare(strict_types=1);

namespace App\Http\Controllers\Partner;

use App\Enums\ExportFormat;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\DocumentStorage;
use App\Services\PartnerPortal;
use App\Services\TabularExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Projects the partner's organisation is linked to, including internal ones. */
class ProjectController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private readonly PartnerPortal $portal) {}

    public function index(Request $request): View
    {
        return view('partner.projects.index', [
            'projects' => $this->portal->projects($request->user()->partnerOrganization())
                ->with('organizations:id,name')
                ->latest('start_date')
                ->paginate(self::PER_PAGE),
        ]);
    }

    /** The organisation's projects as CSV or Excel (audited). */
    public function export(Request $request, TabularExporter $exporter, AuditLogger $audit): Response
    {
        $validated = $request->validate(['format' => ['nullable', Rule::in([ExportFormat::Csv->value, ExportFormat::Xlsx->value])]]);
        $format = ExportFormat::tryFrom($validated['format'] ?? '') ?? ExportFormat::Csv;
        $organization = $request->user()->partnerOrganization();

        $audit->record('report.partner_projects_exported', "{$request->user()->name} exported {$organization->name}'s projects as {$format->label()}", $organization, ['format' => $format->value]);

        return $exporter->download(
            Str::slug($organization->name).'-uew-innovation-hub-projects-'.now()->format('Y-m-d'),
            [$this->portal->exportTable($organization)],
            $format,
        );
    }

    public function show(Request $request, Project $project): View
    {
        $this->ensureVisible($request, $project);

        return view('partner.projects.show', [
            'project' => $project->load('organizations:id,name,type,website'),
            'role' => $this->roleOf($project, $request->user()->organization_id),
            'publications' => $project->publications()->latest('publish_date')->get(['id', 'slug', 'title', 'type', 'publish_date', 'pdf_file_path']),
        ]);
    }

    public function report(Request $request, Project $project, DocumentStorage $documents): StreamedResponse
    {
        $this->ensureVisible($request, $project);
        abort_unless(filled($project->report_file_path), 404);

        return $documents->download($project->report_file_path, DocumentStorage::REPORTS, $project->slug.'-report.pdf');
    }

    /** The organisation's role on the project, for example "Funding Partner". */
    private function roleOf(Project $project, ?int $organizationId): ?string
    {
        $link = $project->organizations->firstWhere('id', $organizationId);

        return $link?->getRelation('pivot')?->getAttribute('role');
    }

    /** 404, not 403: a partner should not learn that a project they are not linked to exists. */
    private function ensureVisible(Request $request, Project $project): void
    {
        abort_unless($this->portal->canSee($request->user()->partnerOrganization(), $project), 404);
    }
}
