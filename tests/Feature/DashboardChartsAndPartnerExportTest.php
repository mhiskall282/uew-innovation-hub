<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Charts on the partner and member dashboards, and the partner project download. */
class DashboardChartsAndPartnerExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_partners_download_only_their_own_projects_as_csv_or_excel(): void
    {
        $organization = Organization::factory()->create(['name' => 'Green Fund']);
        $partner = User::factory()->partner($organization)->create();
        $ours = Project::factory()->internal()->create(['title' => 'Confidential Pilot']);
        $ours->organizations()->attach($organization, ['role' => 'Funding Partner']);
        Project::factory()->create(['title' => 'Someone else']);

        $csv = $this->actingAs($partner)->get(route('partner.projects.export'));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Confidential Pilot', $content);
        $this->assertStringContainsString('Funding Partner', $content);
        $this->assertStringNotContainsString('Someone else', $content);
        $this->assertStringContainsString('green-fund-uew-innovation-hub-projects-', (string) $csv->headers->get('content-disposition'));

        $this->actingAs($partner)->get(route('partner.projects.export', ['format' => 'xlsx']))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        // The branded PDF is a staff document.
        $this->actingAs($partner)->get(route('partner.projects.export', ['format' => 'pdf']))->assertSessionHasErrors('format');

        $this->assertDatabaseHas('activity_logs', ['action' => 'report.partner_projects_exported', 'user_id' => $partner->id]);
    }

    public function test_session_cookies_default_to_https_only_in_production(): void
    {
        // Reads the config file instead of changing environment variables, which
        // would leak into other tests running in parallel.
        $source = (string) file_get_contents(base_path('config/session.php'));

        $this->assertStringContainsString("env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')", $source);
    }

    public function test_staff_and_members_cannot_use_the_partner_export(): void
    {
        $this->actingAs(User::factory()->member()->create())->get(route('partner.projects.export'))->assertForbidden();
    }

    public function test_the_partner_dashboard_shows_status_and_reach_charts(): void
    {
        $organization = Organization::factory()->create();
        $partner = User::factory()->partner($organization)->create();
        $project = Project::factory()->create(['beneficiaries_target' => 200, 'beneficiaries_reached' => 50]);
        $project->organizations()->attach($organization, ['role' => 'Partner']);

        $this->actingAs($partner)->get(route('partner.dashboard'))->assertOk()
            ->assertSee('Project status')->assertSee('Reach against target')->assertSee('Download projects')
            ->assertViewHas('byStatus', fn (array $s) => array_sum($s) === 1);
    }

    public function test_the_member_dashboard_shows_where_applications_stand(): void
    {
        $member = User::factory()->member()->create();
        ProgramApplication::factory()->between(Program::factory()->published()->create(), $member)->status(ApplicationStatus::Shortlisted)->create();

        $this->actingAs($member)->get(route('portal.dashboard'))->assertOk()
            ->assertSee('Where your applications stand')->assertSee('Shortlisted')->assertSee('Profile strength');
    }
}
