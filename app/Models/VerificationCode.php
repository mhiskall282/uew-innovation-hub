<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A hashed one-time code. Managed only by VerificationService. */
class VerificationCode extends Model
{
    use Prunable;

    public const VERIFY_EMAIL = 'verify_email';

    public const RESET_PASSWORD = 'reset_password';

    protected $fillable = [];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /** Codes that can never be used again: expired or consumed more than a day ago. */
    public function prunable(): Builder
    {
        $cutoff = now()->subDay();

        return static::query()->where(fn ($q) => $q->where('expires_at', '<', $cutoff)->orWhere('consumed_at', '<', $cutoff));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
