<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Reports page periods and the PDF export. */
class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_date_range_presets_and_custom_ranges(): void
    {
        $this->travelTo('2026-11-24 10:00:00');

        $range = DateRange::fromRequest(Request::create('/', 'GET', ['range' => '30d']));
        $this->assertSame('2026-10-26', $range->from->toDateString());
        $this->assertSame('2026-11-24', $range->to->toDateString());

        $range = DateRange::fromRequest(Request::create('/', 'GET', ['range' => 'custom', 'from' => '2026-03-01', 'to' => '2026-03-31']));
        $this->assertSame('custom', $range->preset);
        $this->assertSame(['range' => 'custom', 'from' => '2026-03-01', 'to' => '2026-03-31'], $range->query());

        // Reversed, impossible or malformed dates fall back to the default.
        foreach ([['2026-05-01', '2026-04-01'], ['2026-02-31', '2026-03-01'], ['yesterday', '2026-03-01'], [null, null]] as [$from, $to]) {
            $this->assertSame('12m', DateRange::fromRequest(Request::create('/', 'GET', ['range' => 'custom', 'from' => $from, 'to' => $to]))->preset);
        }
        $this->assertSame('12m', DateRange::fromRequest(Request::create('/', 'GET', ['range' => 'evil']))->preset);

        // Future dates are clamped to today.
        $range = DateRange::fromRequest(Request::create('/', 'GET', ['range' => 'custom', 'from' => '2026-01-01', 'to' => '2030-01-01']));
        $this->assertSame('2026-11-24', $range->to->toDateString());
    }

    public function test_reports_count_only_applications_in_the_period(): void
    {
        $program = Program::factory()->published()->create();
        ProgramApplication::factory()->between($program, User::factory()->member()->create())->status(ApplicationStatus::Submitted)->create();
        $old = ProgramApplication::factory()->between($program, User::factory()->member()->create())->status(ApplicationStatus::Submitted)->create();
        $old->forceFill(['submitted_at' => now()->subMonths(6)])->save();

        $this->actingAs($this->staff(Role::Reviewer));

        $this->get(route('workspace.reports.index', ['range' => '30d']))->assertOk()
            ->assertViewHas('totals', fn ($t) => $t['applications'] === 1);
        $this->get(route('workspace.reports.index', ['range' => 'all']))->assertOk()
            ->assertViewHas('totals', fn ($t) => $t['applications'] === 2);
        $this->get(route('workspace.reports.index', ['range' => 'custom', 'from' => '2015-01-01', 'to' => 'nonsense']))->assertOk();
    }

    public function test_pdf_export_downloads_and_is_audited(): void
    {
        ProgramApplication::factory()->status(ApplicationStatus::Approved)->create();
        $reviewer = $this->staff(Role::Reviewer);

        $response = $this->actingAs($reviewer)->get(route('workspace.reports.pdf', [
            'range' => 'custom', 'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString(),
            'sections' => ['programmes', 'incubation', 'not-a-section'],
        ]));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('attachment; filename=uew-innovation-hub-report-', (string) $response->headers->get('content-disposition'));

        $log = ActivityLog::where('action', 'report.exported')->sole();
        $this->assertSame($reviewer->id, $log->user_id);
        $this->assertSame(['programmes', 'incubation'], $log->properties['sections']);
    }

    public function test_the_report_downloads_as_csv_and_excel_with_the_chosen_sections(): void
    {
        $program = Program::factory()->published()->create(['title' => 'Green Ventures']);
        ProgramApplication::factory()->between($program, User::factory()->member()->create())->status(ApplicationStatus::Submitted)->create();
        $this->actingAs($this->staff(Role::Reviewer));

        $csv = $this->get(route('workspace.reports.export', ['range' => 'all', 'format' => 'csv', 'sections' => ['programmes', 'inclusion']]));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        foreach (['Summary', 'Programmes', 'Green Ventures', 'Gender', 'Age band', 'Region'] as $expected) {
            $this->assertStringContainsString($expected, $content);
        }
        $this->assertStringNotContainsString('Most active members', $content);

        $xlsx = $this->get(route('workspace.reports.export', ['range' => 'all', 'format' => 'xlsx']));
        $xlsx->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $xlsx->headers->get('content-disposition'));
        $sheets = $this->xlsxSheetNames($xlsx->getFile()->getPathname());
        $this->assertSame(['Summary', 'Programmes', 'New members by month', 'Affiliation', 'Interests', 'Gender', 'Age', 'Region', 'Incubation budgets', 'Most active members'], $sheets);

        $this->get(route('workspace.reports.export', ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('workspace.reports.export', ['format' => 'docx']))->assertSessionHasErrors('format');

        $this->assertSame(['pdf', 'xlsx', 'csv'], ActivityLog::where('action', 'report.exported')->latest('id')->pluck('properties')->pluck('format')->all());
    }

    // Regression: parsing "2026-02" on the 31st used to roll over into March.
    public function test_month_labels_do_not_skip_short_months(): void
    {
        $this->travelTo('2026-03-31 12:00:00');
        $this->actingAs($this->staff(Role::SuperAdmin));

        $this->get(route('workspace.dashboard'))->assertOk()
            ->assertViewHas('trend', fn ($t) => count($t['months']) === 12 && in_array('2026-02', $t['months'], true));
        $csv = $this->get(route('workspace.reports.export', ['range' => 'custom', 'from' => '2026-01-01', 'to' => '2026-03-31', 'format' => 'csv', 'sections' => ['membership']]))->streamedContent();
        $this->assertSame(1, preg_match_all('/^"?Mar 2026"?,/m', $csv));
        $this->assertSame(1, preg_match_all('/^"?Feb 2026"?,/m', $csv));
    }

    public function test_pdf_export_requires_reports_permission(): void
    {
        foreach ([Role::Viewer, Role::Intern] as $role) {
            $this->actingAs($this->staff($role))->get(route('workspace.reports.pdf'))->assertForbidden();
            $this->actingAs($this->staff($role))->get(route('workspace.reports.export', ['format' => 'csv']))->assertForbidden();
        }
        $this->actingAs(User::factory()->member()->create())->get(route('workspace.reports.pdf'))->assertForbidden();

        auth()->logout();
        $this->get(route('workspace.reports.pdf'))->assertRedirect(route('login'));
    }

    /** @return list<string> */
    private function xlsxSheetNames(string $path): array
    {
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true, 'The download is a valid XLSX (zip) file.');
        preg_match_all('/<sheet [^>]*name="([^"]+)"/', (string) $zip->getFromName('xl/workbook.xml'), $m);
        $zip->close();

        return array_map(fn ($n) => html_entity_decode($n, ENT_QUOTES | ENT_XML1), $m[1]);
    }
}
