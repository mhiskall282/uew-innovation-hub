<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One kind of server error and how often it happened. See App\Support\ErrorTracker. */
class ErrorEvent extends Model
{
    use MassPrunable;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'line' => 'integer',
            'occurrences' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    /** Resolved errors not seen again for 90 days are removed. */
    public function prunable(): Builder
    {
        return static::query()->whereNotNull('resolved_at')->where('last_seen_at', '<', now()->subDays(90));
    }

    /** Short, human label for the exception class (QueryException, not Illuminate\Database\QueryException). */
    public function shortException(): string
    {
        return class_basename($this->exception);
    }
}
