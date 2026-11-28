<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * A record that left the public API (see Concerns\RecordsApiTombstones).
 * Append-only; pruned after config('api.v2.tombstone_days').
 */
class ApiTombstone extends Model
{
    use MassPrunable;

    protected $fillable = ['resource', 'resource_id', 'reason'];

    public function prunable(): Builder
    {
        return static::query()->where('updated_at', '<', now()->subDays((int) config('api.v2.tombstone_days', 180)));
    }
}
