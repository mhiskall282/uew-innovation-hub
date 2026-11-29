<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\PermissionGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_of_a_group_gain_its_permissions_on_top_of_their_role(): void
    {
        $intern = $this->staff(Role::Intern);

        $this->actingAs($this->staff(Role::SuperAdmin))->post(route('workspace.groups.store'), [
            'name' => 'Gallery publishers', 'permissions' => ['content.publish'], 'members' => [$intern->id],
        ])->assertRedirect(route('workspace.groups.index'));

        $intern = $intern->fresh();
        $this->assertTrue($intern->hasPermission(Permission::ContentPublish));
        $this->assertTrue($intern->hasPermission(Permission::ContentDraft));
        $this->assertFalse($intern->hasPermission(Permission::UsersManage));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.group_created']);
    }

    public function test_group_permissions_open_routes_and_deleting_the_group_closes_them(): void
    {
        $viewer = $this->staff(Role::Viewer);
        $this->actingAs($viewer)->get(route('workspace.members.index'))->assertForbidden();

        $group = $this->makeGroup(['members.manage'], [$viewer]);
        $this->actingAs($viewer->fresh())->get(route('workspace.members.index'))->assertOk();

        $this->actingAs($this->staff(Role::SuperAdmin))->delete(route('workspace.groups.destroy', $group))->assertRedirect();
        $this->actingAs($viewer->fresh())->get(route('workspace.members.index'))->assertForbidden();
    }

    public function test_members_of_the_public_can_never_be_given_staff_permissions(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($this->staff(Role::SuperAdmin))->post(route('workspace.groups.store'), [
            'name' => 'Sneaky', 'permissions' => ['workspace.access'], 'members' => [$member->id],
        ])->assertRedirect();

        $this->assertSame(0, PermissionGroup::sole()->users()->count());
        $this->assertFalse($member->fresh()->hasPermission(Permission::WorkspaceAccess));
    }

    public function test_only_people_who_manage_users_can_manage_groups(): void
    {
        $officer = $this->staff(Role::Officer);

        $this->actingAs($officer)->get(route('workspace.groups.index'))->assertForbidden();
        $this->actingAs($officer)->post(route('workspace.groups.store'), [
            'name' => 'Self-promotion', 'permissions' => ['users.manage'], 'members' => [$officer->id],
        ])->assertForbidden();
        $this->assertSame(0, PermissionGroup::count());
    }

    public function test_updates_record_exactly_what_changed(): void
    {
        $reviewer = $this->staff(Role::Reviewer);
        $group = $this->makeGroup(['content.draft']);

        $this->actingAs($this->staff(Role::SuperAdmin))->put(route('workspace.groups.update', $group), [
            'name' => 'Writers', 'permissions' => ['content.publish'], 'members' => [$reviewer->id],
        ])->assertRedirect();

        $log = ActivityLog::where('action', 'user.group_updated')->sole();
        $this->assertSame(['content.publish'], $log->properties['permissions_added']);
        $this->assertSame(['content.draft'], $log->properties['permissions_removed']);
        $this->assertSame([$reviewer->id], $log->properties['members_added']);
    }

    public function test_validation_rejects_unknown_permissions_empty_sets_and_duplicate_names(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $this->makeGroup(['content.draft'], [], 'Writers');

        $this->actingAs($admin)->post(route('workspace.groups.store'), ['name' => 'Writers', 'permissions' => ['god.mode']])
            ->assertSessionHasErrors(['name', 'permissions.0']);
        $this->actingAs($admin)->post(route('workspace.groups.store'), ['name' => 'Empty', 'permissions' => []])
            ->assertSessionHasErrors('permissions');
    }

    public function test_notifications_reach_staff_who_hold_a_permission_through_a_group(): void
    {
        $viewer = $this->staff(Role::Viewer);
        $this->makeGroup(['applications.review'], [$viewer]);

        $this->assertContains($viewer->id, User::query()->withPermission(Permission::ApplicationsReview)->pluck('id'));
    }

    public function test_pages_render_and_list_members(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $officer = $this->staff(Role::Officer, ['name' => 'Efua Officer']);
        $group = $this->makeGroup(['users.manage'], [$officer], 'Deputies');

        $this->actingAs($admin)->get(route('workspace.groups.index'))->assertOk()->assertSee('Deputies')->assertSee('Efua Officer')
            ->assertSee('“Gallery publishers”', false)
            ->assertDontSee('&amp;quot;', false); // text must be escaped once, never twice
        $this->actingAs($admin)->get(route('workspace.groups.create'))->assertOk()->assertSee('Manage staff accounts and roles');
        $this->actingAs($admin)->get(route('workspace.groups.edit', $group))->assertOk()->assertSee('Edit Deputies');
    }

    /** @param list<string> $permissions @param list<User> $members */
    private function makeGroup(array $permissions, array $members = [], string $name = 'Group'): PermissionGroup
    {
        $group = new PermissionGroup(['name' => $name]);
        $group->permissions = $permissions;
        $group->save();
        $group->users()->attach(array_map(fn (User $u) => $u->id, $members));

        return $group;
    }
}
