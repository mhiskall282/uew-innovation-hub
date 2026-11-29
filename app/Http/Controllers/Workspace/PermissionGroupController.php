<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\PermissionGroupRequest;
use App\Models\PermissionGroup;
use App\Models\User;
use App\Services\PermissionGroupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Workspace > Permission groups: extra permissions for chosen staff, on top of their role. */
class PermissionGroupController extends Controller
{
    /** Permissions that let the holder change other people's access; the form highlights them. */
    public const SENSITIVE = [Permission::UsersManage, Permission::SettingsManage, Permission::AuditView, Permission::ProjectsDelete];

    public function __construct(private readonly PermissionGroupService $groups) {}

    public function index(): View
    {
        return view('workspace.groups.index', [
            'groups' => PermissionGroup::query()->withCount('users')->with('users:id,name')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('workspace.groups.form', $this->formData(new PermissionGroup(['permissions' => []])));
    }

    public function store(PermissionGroupRequest $request): RedirectResponse
    {
        $group = $this->groups->create($request->validated(), $request->user());

        return redirect()->route('workspace.groups.index')->with('status', "Permission group \"{$group->name}\" created.");
    }

    public function edit(PermissionGroup $group): View
    {
        return view('workspace.groups.form', $this->formData($group->load('users:id')));
    }

    public function update(PermissionGroupRequest $request, PermissionGroup $group): RedirectResponse
    {
        $this->groups->update($group, $request->validated());

        return redirect()->route('workspace.groups.index')->with('status', "Permission group \"{$group->name}\" saved.");
    }

    public function destroy(PermissionGroup $group): RedirectResponse
    {
        $this->groups->delete($group);

        return redirect()->route('workspace.groups.index')->with('status', "Permission group \"{$group->name}\" deleted. Its members keep their role permissions.");
    }

    /** @return array<string, mixed> */
    private function formData(PermissionGroup $group): array
    {
        return [
            'group' => $group,
            'permissionsByGroup' => collect(Permission::cases())->groupBy(fn (Permission $p) => $p->group()),
            'selected' => $group->permissions ?? [],
            'sensitive' => array_map(fn (Permission $p) => $p->value, self::SENSITIVE),
            'staff' => User::query()->staff()->active()->orderBy('name')->get(['id', 'name', 'email', 'role']),
            'memberIds' => $group->exists ? $group->users->pluck('id')->all() : [],
        ];
    }
}
