<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ApiTombstone;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an ApiTombstone when a record that the public API exposes stops
 * being exposed: deleted (soft or hard), unpublished, or made internal.
 * Records that become visible again need nothing extra: their updated_at
 * changes, so `updated_since` returns them.
 *
 * The using model defines:
 *   apiResource(): string      the v2 collection name ("projects", "news", ...)
 *   apiId(): string            the id the v2 API exposes (slug or numeric id)
 *   isApiVisible(): bool       whether the v2 API would return this record
 *
 * Only Eloquent events are observed: bulk query-builder updates bypass this,
 * so services must change visibility through models.
 */
trait RecordsApiTombstones
{
    abstract public function apiResource(): string;

    abstract public function apiId(): string;

    abstract public function isApiVisible(): bool;

    protected static function bootRecordsApiTombstones(): void
    {
        static::updated(function (Model $model) {
            /** @var static $model */
            if (! $model->wasApiVisibleBefore()) {
                return;
            }
            if (! $model->isApiVisible()) {
                $model->recordApiTombstone('unpublished');
            } elseif ($model->wasChanged($model->apiIdColumn())) {
                // A new slug is a new API id: clients must drop the record under the old one.
                $model->recordApiTombstone('renamed');
            }
        });

        static::deleted(function (Model $model) {
            /** @var static $model */
            if ($model->wasApiVisibleBefore()) {
                $model->recordApiTombstone('deleted');
            }
        });
    }

    /** Visibility evaluated on the attributes as they were before this save. */
    protected function wasApiVisibleBefore(): bool
    {
        $before = (clone $this)->setRawAttributes($this->getRawOriginal(), true);

        return $before->isApiVisible();
    }

    protected function recordApiTombstone(string $reason): void
    {
        ApiTombstone::create([
            'resource' => $this->apiResource(),
            'resource_id' => (string) $this->getRawOriginal($this->apiIdColumn(), $this->apiId()),
            'reason' => $reason,
        ]);
    }

    /** Column behind apiId(); the original value is used in case it changed in the same save. */
    protected function apiIdColumn(): string
    {
        return in_array(HasUniqueSlug::class, class_uses_recursive($this), true) ? 'slug' : $this->getKeyName();
    }
}
