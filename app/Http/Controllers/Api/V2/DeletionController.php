<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\Api\V2\DeletionResource;
use App\Models\ApiTombstone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Records that left the public API (deleted, unpublished or made internal),
 * oldest first, so a client can replay them after its `updated_since` sync.
 * Kept for config('api.v2.tombstone_days') days; a client offline for longer
 * must do a full resync.
 */
class DeletionController extends ApiController
{
    public const RESOURCES = ['projects', 'publications', 'news', 'partners', 'programmes', 'albums'];

    protected function sorts(): array
    {
        return ['id' => [['id', 'asc']], '-id' => [['id', 'desc']]];
    }

    public function __invoke(Request $request): JsonResponse
    {
        $filters = $this->validateList($request, [
            'resource' => ['nullable', Rule::in(self::RESOURCES)],
        ]);

        $query = ApiTombstone::query()
            ->when($filters['resource'] ?? null, fn ($q, $resource) => $q->where('resource', $resource));

        return $this->paginate($request, $query, DeletionResource::class);
    }
}
