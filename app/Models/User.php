<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Affiliation;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Concerns\Searchable;
use App\Services\EngagementService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Staff and member accounts share one table; `role` tells them apart.
 *
 * @property Role $role
 * @property Affiliation|null $affiliation
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $onboarded_at
 * @property Carbon|null $date_of_birth
 * @property Carbon|null $last_login_at
 * @property list<string>|null $interests
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, Searchable;

    /**
     * `role`, `is_active`, `email_verified_at` and `onboarded_at` are NOT mass
     * assignable. Services set them explicitly so a crafted request can never
     * escalate privileges or skip verification through fill().
     */
    protected $fillable = [
        'name',
        'email',
        'department',
        'password',
        'phone',
        'gender',
        'date_of_birth',
        'region',
        'affiliation',
        'institution',
        'education_level',
        'disability',
        'bio',
        'interests',
        'marketing_opt_in',
        'public_profile',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'role' => 'viewer',
        'is_active' => true,
        'marketing_opt_in' => false,
        'xp' => 0,
        'public_profile' => false,
    ];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'affiliation' => Affiliation::class,
            'is_active' => 'boolean',
            'notify_new_grants' => 'boolean',
            'notify_contact_messages' => 'boolean',
            'marketing_opt_in' => 'boolean',
            'interests' => 'array',
            'xp' => 'integer',
            'public_profile' => 'boolean',
            'date_of_birth' => 'date',
            'email_verified_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /** @return HasMany<Project, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /** @return HasMany<ProgramApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(ProgramApplication::class);
    }

    /** @return HasMany<Achievement, $this> */
    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class)->latest('awarded_at');
    }

    /** @return HasMany<ProgressReport, $this> */
    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class);
    }

    /** Level name and progress towards the next level, from XP. */
    public function level(): array
    {
        return EngagementService::level((int) $this->xp);
    }

    public function scopeOnLeaderboard(Builder $query): Builder
    {
        return $this->scopeActive($this->scopeMembers($query))->where('public_profile', true)->where('xp', '>', 0);
    }

    /**
     * Permission groups the Hub Director assigned on top of the role (staff only).
     *
     * @return BelongsToMany<PermissionGroup, $this>
     */
    public function permissionGroups(): BelongsToMany
    {
        return $this->belongsToMany(PermissionGroup::class)->withPivot('created_at');
    }

    /**
     * Role permissions plus every permission group's permissions. Inactive
     * accounts have none. Members never receive group permissions, so a group
     * cannot open the staff workspace to the public.
     *
     * @return list<Permission>
     */
    public function effectivePermissions(): array
    {
        if (! $this->is_active) {
            return [];
        }

        // Memoised per role, so a role change in the same request is seen immediately.
        if ($this->effectivePermissions !== null && $this->effectivePermissionsRole === $this->role) {
            return $this->effectivePermissions;
        }

        $fromGroups = $this->isStaff() && $this->exists
            ? $this->permissionGroups->flatMap(fn (PermissionGroup $group) => $group->permissionList())->all()
            : [];

        $this->effectivePermissionsRole = $this->role;

        return $this->effectivePermissions = array_values(array_unique([...$this->role->permissions(), ...$fromGroups], SORT_REGULAR));
    }

    public function hasPermission(Permission $permission): bool
    {
        return in_array($permission, $this->effectivePermissions(), true);
    }

    /** Call after changing role or group membership on a loaded user. */
    public function forgetPermissions(): void
    {
        $this->effectivePermissions = null;
        $this->unsetRelation('permissionGroups');
    }

    /** @var list<Permission>|null memoised for the request */
    private ?array $effectivePermissions = null;

    private ?Role $effectivePermissionsRole = null;

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isMember(): bool
    {
        return $this->role === Role::Member;
    }

    public function isPartner(): bool
    {
        return $this->role === Role::Partner;
    }

    /** @return HasMany<ApiToken, $this> personal access tokens for the authenticated API */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /**
     * The partner organisation a Partner account belongs to.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The organisation of a signed-in partner. The `partner` middleware
     * guarantees it exists, so a missing one is a programming error.
     */
    public function partnerOrganization(): Organization
    {
        return $this->organization ?? throw new \LogicException("User {$this->id} is not linked to a partner organisation.");
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** Members must finish onboarding; staff never need to. */
    public function needsOnboarding(): bool
    {
        return $this->isMember() && $this->onboarded_at === null;
    }

    /** Where this account lands after signing in. */
    public function homeUrl(): string
    {
        return match (true) {
            $this->isStaff() => route('workspace.dashboard'),
            $this->isPartner() => route('partner.dashboard'),
            default => route('portal.dashboard'),
        };
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0] ?: $this->name;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)) ?: [])
            ->filter(fn ($part) => preg_match('/^\p{L}/u', $part))
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('') ?: 'U';
    }

    public function age(): ?int
    {
        return $this->date_of_birth?->age;
    }

    /** Profile fields filled in, for the portal completeness meter. */
    public function profileCompleteness(): int
    {
        $checks = [
            filled($this->name), filled($this->phone), filled($this->gender), $this->date_of_birth !== null,
            filled($this->region), $this->affiliation !== null, filled($this->institution),
            filled($this->education_level), filled($this->bio), ! empty($this->interests), $this->hasVerifiedEmail(),
        ];

        return (int) round(count(array_filter($checks)) / count($checks) * 100);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('role', array_map(fn (Role $role) => $role->value, Role::staff()));
    }

    public function scopePartners(Builder $query): Builder
    {
        return $query->where('role', Role::Partner->value);
    }

    public function scopeMembers(Builder $query): Builder
    {
        return $query->where('role', Role::Member->value);
    }

    /** Active users whose role grants the permission. */
    public function scopeWithPermission(Builder $query, Permission $permission): Builder
    {
        $roles = collect(Role::cases())->filter(fn (Role $r) => $r->allows($permission))->map->value->all();

        // Through the role, or (staff only) through a permission group that grants it.
        return $this->scopeActive($query)->where(fn (Builder $q) => $q
            ->whereIn('role', $roles)
            ->orWhere(fn (Builder $viaGroup) => $viaGroup
                ->whereIn('role', array_map(fn (Role $r) => $r->value, Role::staff()))
                ->whereHas('permissionGroups', fn (Builder $g) => $g->whereJsonContains('permissions', $permission->value))));
    }
}
