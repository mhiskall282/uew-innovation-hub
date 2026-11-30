<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AchievementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A badge on a member's profile (winner, finalist, alumni ...). Written only
 * by EngagementService, which also keeps users.xp in step.
 *
 * @property AchievementType $type
 * @property string $title
 * @property Carbon|null $awarded_at
 */
class Achievement extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'type' => AchievementType::class,
            'xp' => 'integer',
            'awarded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function awarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by');
    }
}
