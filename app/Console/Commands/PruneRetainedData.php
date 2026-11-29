<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\GrantApplication;
use App\Models\Post;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Applies the data-retention periods in config/hub.php (retention.*). A period
 * of 0 means "keep forever", the default for the audit log and for deleted
 * records, so nothing is removed until the Hub chooses to. Runs daily from the
 * scheduler; --dry-run shows what would go without deleting anything.
 */
class PruneRetainedData extends Command
{
    protected $signature = 'hub:prune {--dry-run : Count what would be removed without removing it}';

    protected $description = 'Remove read notifications, old audit entries and long-deleted records past their retention period';

    /** Soft-deleted record types the purge covers (the same ones Deleted items can restore). */
    private const SOFT_DELETED = [Project::class, Program::class, Post::class, Publication::class, GrantApplication::class];

    public function handle(AuditLogger $audit): int
    {
        $removed = [
            'read notifications' => $this->pruneNotifications((int) config('hub.retention.read_notifications_days')),
            'audit log entries' => $this->pruneAuditLog((int) config('hub.retention.audit_log_days')),
            'deleted records' => $this->purgeDeletedRecords((int) config('hub.retention.deleted_records_days')),
        ];

        foreach ($removed as $what => $count) {
            $this->line(sprintf('%s %d %s', $this->option('dry-run') ? 'Would remove' : 'Removed', $count, $what));
        }

        if (! $this->option('dry-run') && array_sum($removed) > 0) {
            $audit->record('settings.data_pruned', 'Removed data past its retention period', null, $removed);
        }

        return self::SUCCESS;
    }

    private function pruneNotifications(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }

        $query = DatabaseNotification::query()->whereNotNull('read_at')->where('read_at', '<', now()->subDays($days));

        return $this->option('dry-run') ? $query->count() : $query->delete();
    }

    private function pruneAuditLog(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }

        $query = ActivityLog::query()->where('created_at', '<', now()->subDays($days));

        return $this->option('dry-run') ? $query->count() : $query->delete();
    }

    /** Permanently removes records that have sat in Deleted items longer than the period. */
    private function purgeDeletedRecords(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }

        $total = 0;
        foreach (self::SOFT_DELETED as $class) {
            /** @var class-string<Project|Program|Post|Publication|GrantApplication> $class */
            $query = $class::onlyTrashed()->where('deleted_at', '<', now()->subDays($days));
            $total += $this->option('dry-run') ? $query->count() : $query->get()->each->forceDelete()->count();
        }

        return $total;
    }
}
