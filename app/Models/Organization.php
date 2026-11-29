<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\FlushesMetrics;
use App\Models\Concerns\RecordsApiTombstones;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A partner organisation (funder, agency, institution) linked to projects.
 *
 * @property int $id
 * @property string $name
 * @property string $type
 * @property string|null $website
 * @property string|null $contact_email
 * @property-read ProjectPartnerLink|null $pivot the link row, when loaded through Project::organizations()
 */
class Organization extends Model
{
    use FlushesMetrics, HasFactory, RecordsApiTombstones, Searchable;

    protected $fillable = [
        'name',
        'type',
        'website',
        'contact_email',
    ];

    /** @return BelongsToMany<Project, $this, ProjectPartnerLink> */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_organizations')
            ->using(ProjectPartnerLink::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * People from this organisation who can sign in to the partner portal.
     *
     * @return HasMany<User, $this>
     */
    public function partnerAccounts(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Partner->value);
    }

    /** Public API (v2) identity and visibility; see Concerns\RecordsApiTombstones. */
    public function apiResource(): string
    {
        return 'partners';
    }

    public function apiId(): string
    {
        return (string) $this->getKey();
    }

    public function isApiVisible(): bool
    {
        return true;
    }
}
