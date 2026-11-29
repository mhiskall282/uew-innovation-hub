<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * One row of project_organizations: a partner organisation's role on a project.
 *
 * @property int $project_id
 * @property int $organization_id
 * @property string $role for example "Funding Partner"
 */
class ProjectPartnerLink extends Pivot
{
    protected $table = 'project_organizations';
}
