<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApiAbility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A personal access token. Created only by ApiTokenService, which returns the
 * plain token once; this row holds its hash.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property list<string> $abilities
 * @property Carbon|null $last_used_at
 * @property Carbon $expires_at
 */
class ApiToken extends Model
{
    use MassPrunable;

    /** Expired tokens are kept this long so owners can see what stopped working. */
    private const KEEP_EXPIRED_DAYS = 30;

    protected $fillable = ['name'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function can(ApiAbility $ability): bool
    {
        return in_array($ability->value, $this->abilities ?? [], true);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<', now()->subDays(self::KEEP_EXPIRED_DAYS));
    }
}
