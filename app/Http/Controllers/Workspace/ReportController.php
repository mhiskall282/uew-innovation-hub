<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Enums\ExportFormat;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\InsightsService;
use App\Services\ReportTables;
use App\Services\TabularExporter;
use App\Support\DateRange;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Programme, membership, inclusion and incubation reporting for a chosen
 * period, on screen and as a branded PDF. Gated by can:reports.view.
 */
class ReportController extends Controller
{
    public const SECTIONS = [
        'programmes' => 'Programmes and applications',
        'membership' => 'Membership and interests',
        'inclusion' => 'Inclusion (anonymous)',
        'incubation' => 'Incubation budgets',
        'engagement' => 'Most active members',
    ];

    public function __construct(private readonly InsightsService $insights) {}

    public function index(Request $request): View
    {
        $range = DateRange::fromRequest($request);

        return view('workspace.reports.index', $this->insights->build($range) + [
            'presets' => DateRange::PRESETS,
            'sections' => self::SECTIONS,
        ]);
    }

    /** The report as PDF (default), CSV or Excel, for the chosen period and sections. */
    public function export(Request $request, AuditLogger $audit, ReportTables $tables, TabularExporter $exporter): SymfonyResponse
    {
        $validated = $request->validate(['format' => ['nullable', Rule::enum(ExportFormat::class)]]);
        $format = ExportFormat::tryFrom($validated['format'] ?? '') ?? ExportFormat::Pdf;
        if ($format === ExportFormat::Pdf) {
            return $this->pdf($request, $audit);
        }

        $range = DateRange::fromRequest($request);
        $chosen = $this->chosenSections($request);
        $audit->record('report.exported', "Exported the Hub report as {$format->label()} ({$range->describe()})", null, ['format' => $format->value, 'range' => $range->query(), 'sections' => $chosen]);

        return $exporter->download('uew-innovation-hub-report-'.$range->slug(), $tables->build($this->insights->build($range), $chosen), $format);
    }

    public function pdf(Request $request, AuditLogger $audit): Response
    {
        $range = DateRange::fromRequest($request);
        $chosen = $this->chosenSections($request);

        $data = $this->insights->build($range) + [
            'sections' => $chosen,
            'sectionLabels' => self::SECTIONS,
            'preparedBy' => $request->user(),
        ];

        $audit->record('report.exported', 'Exported the Hub report as PDF ('.$range->describe().')', null, ['format' => 'pdf', 'range' => $range->query(), 'sections' => $chosen]);

        return Pdf::loadView('workspace.reports.pdf', $data)
            ->setPaper('a4')
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
            ->download('uew-innovation-hub-report-'.$range->slug().'.pdf');
    }

    /** @return list<string> the requested sections, or all of them */
    private function chosenSections(Request $request): array
    {
        $chosen = array_values(array_intersect(array_keys(self::SECTIONS), (array) $request->query('sections', [])));

        return $chosen ?: array_keys(self::SECTIONS);
    }
}
