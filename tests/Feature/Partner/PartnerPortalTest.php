<?php

declare(strict_types=1);

namespace Tests\Feature\Partner;

use App\Enums\Permission;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Mail\TemplatedMail;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PartnerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_partners_see_their_own_projects_including_internal_ones_and_nothing_else(): void
    {
        [$funder, $partner] = $this->partnerOf('Mastercard Foundation');
        $ours = Project::factory()->create(['title' => 'Solar Classrooms', 'beneficiaries_reached' => 120, 'beneficiaries_target' => 200]);
        $internal = Project::factory()->internal()->create(['title' => 'Confidential Pilot']);
        $theirs = Project::factory()->create(['title' => 'Someone Else Project']);
        $ours->organizations()->attach($funder, ['role' => 'Funding Partner']);
        $internal->organizations()->attach($funder, ['role' => 'Funding Partner']);
        $theirs->organizations()->attach(Organization::factory()->create(), ['role' => 'Funding Partner']);

        $this->actingAs($partner)->get(route('partner.dashboard'))->assertOk()
            ->assertSee('Solar Classrooms')->assertSee('Confidential Pilot')
            ->assertDontSee('Someone Else Project')
            ->assertSee('Mastercard Foundation');

        $this->actingAs($partner)->get(route('partner.projects.show', $internal))->assertOk()->assertSee('Funding Partner');
        $this->actingAs($partner)->get(route('partner.projects.show', $theirs))->assertNotFound();
        $this->actingAs($partner)->get(route('partner.projects.report', $theirs))->assertNotFound();
    }

    public function test_partners_cannot_reach_the_workspace_or_the_member_portal(): void
    {
        [, $partner] = $this->partnerOf();

        $this->assertFalse($partner->isStaff());
        $this->assertFalse($partner->hasPermission(Permission::WorkspaceAccess));
        $this->actingAs($partner)->get(route('workspace.dashboard'))->assertForbidden();
        $this->actingAs($partner)->get(route('portal.dashboard'))->assertRedirect(route('partner.dashboard'));
        $this->assertSame(route('partner.dashboard'), $partner->homeUrl());
    }

    public function test_staff_and_members_cannot_open_the_partner_portal(): void
    {
        $this->get(route('partner.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($this->staff(Role::SuperAdmin))->get(route('partner.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->member()->create())->get(route('partner.dashboard'))->assertForbidden();
    }

    public function test_officers_invite_partner_accounts_who_set_their_own_password(): void
    {
        Mail::fake();
        $organization = Organization::factory()->create();

        $this->actingAs($this->staff(Role::Officer))
            ->post(route('workspace.organizations.partners.store', $organization), ['name' => 'Akosua Mensah', 'email' => 'Akosua@Funder.org'])
            ->assertSessionHas('status');

        $partner = User::where('email', 'akosua@funder.org')->sole();
        $this->assertSame(Role::Partner, $partner->role);
        $this->assertSame($organization->id, $partner->organization_id);
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'account_invitation' && $m->hasTo('akosua@funder.org') && $m->values['role'] === 'partner');
        $this->assertDatabaseHas('activity_logs', ['action' => 'organization.partner_invited']);
    }

    public function test_partner_accounts_can_be_deactivated_and_only_by_partner_managers(): void
    {
        [$organization, $partner] = $this->partnerOf();

        $this->actingAs($this->staff(Role::Viewer))
            ->patch(route('workspace.organizations.partners.toggle', [$organization, $partner]))->assertForbidden();
        $this->actingAs($this->staff(Role::Officer))
            ->patch(route('workspace.organizations.partners.toggle', [$organization, $partner]))->assertSessionHas('status');

        $this->assertFalse($partner->fresh()->is_active);
        $this->actingAs($partner->fresh())->get(route('partner.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_staff_account_cannot_be_managed_through_the_partner_routes(): void
    {
        $organization = Organization::factory()->create();
        $staff = $this->staff(Role::Officer);

        $this->actingAs($this->staff(Role::SuperAdmin))
            ->patch(route('workspace.organizations.partners.toggle', [$organization, $staff]))->assertNotFound();
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_partners_are_notified_when_their_project_changes_status(): void
    {
        [$organization, $partner] = $this->partnerOf();
        $project = Project::factory()->status(ProjectStatus::Pending)->create();
        $project->organizations()->attach($organization, ['role' => 'Funding Partner']);

        app(ProjectService::class)->update($project, [
            'status' => ProjectStatus::Active->value,
            'partners' => [['organization_id' => $organization->id, 'role' => 'Funding Partner']],
        ]);

        $notification = $partner->notifications()->sole();
        $this->assertStringContainsString($project->title, $notification->data['title']);
        $this->assertStringContainsString('Status changed', $notification->data['body']);
    }

    public function test_partners_update_their_organisation_contact_details_and_see_their_access(): void
    {
        [$organization, $partner] = $this->partnerOf();

        $this->actingAs($partner)->get(route('partner.account'))->assertOk()
            ->assertSee('What partner accounts can do')
            ->assertSee('Edit projects, applications or anything in the staff workspace');

        $this->actingAs($partner)->put(route('partner.account.organization'), ['website' => 'https://funder.example.org', 'contact_email' => 'grants@funder.example.org'])
            ->assertSessionHasNoErrors();
        $this->assertSame('https://funder.example.org', $organization->fresh()->website);

        $this->actingAs($partner)->put(route('partner.account.organization'), ['website' => 'javascript:alert(1)'])->assertSessionHasErrors('website');
    }

    /** @return array{0: Organization, 1: User} */
    private function partnerOf(string $name = 'Ghana Education Trust'): array
    {
        $organization = Organization::factory()->create(['name' => $name]);

        return [$organization, User::factory()->partner($organization)->create()];
    }
}
