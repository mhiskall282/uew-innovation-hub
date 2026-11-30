<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Permission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A named set of permissions assigned to staff on top of their role.
 * Written only by PermissionGroupService (validated, audited).
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property list<string> $permissions
 * @property int|null $created_by
 */
class PermissionGroup extends Model
{
    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('created_at');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return list<Permission> known permissions only; unknown stored values are ignored */
    public function permissionList(): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $value) => is_string($value) ? Permission::tryFrom($value) : null,
            $this->permissions ?? [],
        )));
    }

    public function grants(Permission $permission): bool
    {
        return in_array($permission->value, $this->permissions ?? [], true);
    }
}
