<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Permission;
use App\Models\PermissionGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates, changes and deletes permission groups and their membership.
 * Every change is one transaction with one audit entry describing exactly
 * which permissions and members were added or removed.
 */
final class PermissionGroupService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array{name: string, description?: ?string, permissions: list<string>, members?: list<int>}  $data */
    public function create(array $data, User $actor): PermissionGroup
    {
        return DB::transaction(function () use ($data, $actor) {
            $group = new PermissionGroup(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $group->permissions = $this->cleanPermissions($data['permissions']);
            $group->created_by = $actor->id;
            $group->save();

            $members = $this->syncMembers($group, $data['members'] ?? []);
            $this->audit->record('user.group_created', "Created permission group \"{$group->name}\"", $group, [
                'permissions' => $group->permissions,
                'members_added' => $members['attached'],
            ]);

            return $group;
        });
    }

    /** @param  array{name: string, description?: ?string, permissions: list<string>, members?: list<int>}  $data */
    public function update(PermissionGroup $group, array $data): PermissionGroup
    {
        return DB::transaction(function () use ($group, $data) {
            $before = $group->permissions ?? [];
            $group->fill(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $group->permissions = $this->cleanPermissions($data['permissions']);
            $group->save();

            $members = $this->syncMembers($group, $data['members'] ?? []);
            $this->audit->record('user.group_updated', "Updated permission group \"{$group->name}\"", $group, array_filter([
                'permissions_added' => array_values(array_diff($group->permissions, $before)),
                'permissions_removed' => array_values(array_diff($before, $group->permissions)),
                'members_added' => $members['attached'],
                'members_removed' => $members['detached'],
            ]));

            return $group;
        });
    }

    public function delete(PermissionGroup $group): void
    {
        DB::transaction(function () use ($group) {
            $memberIds = $group->users()->pluck('users.id')->all();
            $this->audit->record('user.group_deleted', "Deleted permission group \"{$group->name}\"", $group, [
                'permissions' => $group->permissions,
                'members' => $memberIds,
            ]);
            $group->delete();
        });
    }

    /** @param list<string> $values @return list<string> */
    private function cleanPermissions(array $values): array
    {
        $permissions = array_values(array_unique(array_filter($values, fn ($v) => is_string($v) && Permission::tryFrom($v))));
        if ($permissions === []) {
            throw ValidationException::withMessages(['permissions' => 'Tick at least one permission.']);
        }
        sort($permissions);

        return $permissions;
    }

    /**
     * Only active staff can join a group: members and partners never receive
     * staff permissions this way.
     *
     * @param  list<int>  $ids
     * @return array{attached: list<int>, detached: list<int>}
     */
    private function syncMembers(PermissionGroup $group, array $ids): array
    {
        $allowed = User::query()->staff()->whereIn('id', array_map('intval', $ids))->pluck('id')->all();
        $result = $group->users()->sync($allowed);

        return ['attached' => array_values($result['attached']), 'detached' => array_values($result['detached'])];
    }
}
