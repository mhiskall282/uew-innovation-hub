<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V2;

use App\Models\ApiTombstone;
use Illuminate\Http\Request;

/** @mixin ApiTombstone */
class DeletionResource extends Resource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // $this->resource is the JsonResource's wrapped model, so read the column explicitly.
            'resource' => $this->resource->getAttribute('resource'),
            'id' => $this->resource_id,
            'reason' => $this->reason,
            'occurred_at' => self::timestamp($this->created_at),
            'updated_at' => self::timestamp($this->updated_at),
        ];
    }
}
