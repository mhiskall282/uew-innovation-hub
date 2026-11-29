<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\DeploymentChecks;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Live checks of every dependency the platform needs, for the System health
 * page. Each check is isolated: one failing dependency is reported as failing
 * and never stops the others from being checked.
 */
final class SystemHealth
{
    public const SCHEDULER_HEARTBEAT_KEY = 'hub.scheduler.heartbeat';

    /** The scheduler runs every minute; older than this means it has stopped. */
    private const SCHEDULER_STALE_MINUTES = 5;

    /** @return list<array{name: string, ok: bool, detail: string}> */
    public function checks(): array
    {
        return [
            $this->check('Database', fn () => $this->database()),
            $this->check('Cache', fn () => $this->cache()),
            $this->check('Queue', fn () => $this->queue()),
            $this->check('Scheduler', fn () => $this->scheduler()),
            $this->check('Documents storage', fn () => $this->disk((string) config('hub.documents_disk'))),
            $this->check('Gallery storage', fn () => $this->disk((string) config('hub.gallery_disk'))),
        ];
    }

    /** @return list<array{level: string, key: string, message: string, fix: string}> */
    public function configurationRisks(): array
    {
        return DeploymentChecks::run();
    }

    /** @return array<string, string> */
    public function environment(): array
    {
        return [
            'Environment' => (string) config('app.env'),
            'Release' => (string) (config('hub.release') ?: 'unknown'),
            'PHP' => PHP_VERSION,
            'Laravel' => app()->version(),
            'Database driver' => (string) config('database.default'),
            'Queue driver' => (string) config('queue.default'),
            'Cache store' => (string) config('cache.default'),
            'Mail' => (string) config('mail.default'),
        ];
    }

    /** @param callable(): string $probe */
    private function check(string $name, callable $probe): array
    {
        try {
            return ['name' => $name, 'ok' => true, 'detail' => $probe()];
        } catch (Throwable $e) {
            return ['name' => $name, 'ok' => false, 'detail' => class_basename($e).': '.Str::limit($e->getMessage(), 160)];
        }
    }

    private function database(): string
    {
        $started = hrtime(true);
        DB::select('select 1');

        return sprintf('%s answered in %.1f ms', config('database.default'), (hrtime(true) - $started) / 1e6);
    }

    private function cache(): string
    {
        $key = 'hub.health.'.Str::random(8);
        Cache::put($key, 'ok', 10);
        $value = Cache::pull($key);
        if ($value !== 'ok') {
            throw new \RuntimeException('The cache did not return the value it was given.');
        }

        return config('cache.default').' store reads and writes';
    }

    private function queue(): string
    {
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $pending = config('queue.default') === 'database' && Schema::hasTable('jobs') ? DB::table('jobs')->count() : null;

        if ($failed > 0) {
            throw new \RuntimeException("{$failed} failed job(s) need attention (see below).");
        }

        return $pending === null ? config('queue.default').' queue, no failed jobs' : "{$pending} waiting, no failed jobs";
    }

    private function scheduler(): string
    {
        $last = Cache::get(self::SCHEDULER_HEARTBEAT_KEY);
        if (! $last) {
            throw new \RuntimeException('No run recorded yet. Check RUN_SCHEDULER=true (or a cron running schedule:run).');
        }

        $minutes = now()->diffInMinutes($last, true);
        if ($minutes > self::SCHEDULER_STALE_MINUTES) {
            throw new \RuntimeException('Last ran '.(int) $minutes.' minutes ago; it should run every minute.');
        }

        return 'Last ran '.now()->parse($last)->diffForHumans();
    }

    private function disk(string $disk): string
    {
        $path = '.health/'.Str::random(12);
        Storage::disk($disk)->put($path, 'ok');
        $readBack = Storage::disk($disk)->get($path);
        Storage::disk($disk)->delete($path);
        if ($readBack !== 'ok') {
            throw new \RuntimeException("The {$disk} disk did not return the file it was given.");
        }

        return "{$disk} disk is writable".(config('hub.ephemeral_disk') && $disk !== 's3' ? ' (wiped on every deploy on this host)' : '');
    }
}
