<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\ErrorEvent;
use App\Services\AuditLogger;
use App\Services\SystemHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** System health: dependency checks, configuration risks, server errors and failed jobs. */
class SystemHealthController extends Controller
{
    private const ERRORS_PER_PAGE = 20;

    private const FAILED_JOBS_SHOWN = 25;

    public function index(SystemHealth $health): View
    {
        return view('workspace.health.index', [
            'checks' => $health->checks(),
            'risks' => $health->configurationRisks(),
            'environment' => $health->environment(),
            'serverErrors' => ErrorEvent::query()->open()->with('user:id,name')->latest('last_seen_at')->paginate(self::ERRORS_PER_PAGE),
            'resolvedCount' => ErrorEvent::query()->whereNotNull('resolved_at')->count(),
            'failedJobs' => DB::table('failed_jobs')->latest('failed_at')->limit(self::FAILED_JOBS_SHOWN)
                ->get(['uuid', 'queue', 'payload', 'exception', 'failed_at']),
        ]);
    }

    public function resolve(ErrorEvent $error, AuditLogger $audit): RedirectResponse
    {
        $error->forceFill(['resolved_at' => now()])->save();
        $audit->record('settings.error_resolved', "Marked the {$error->shortException()} error as resolved", $error);

        return back()->with('status', 'Marked as resolved. It reopens automatically if it happens again.');
    }

    public function retryJob(string $uuid, AuditLogger $audit): RedirectResponse
    {
        $this->ensureFailedJobExists($uuid);
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $audit->record('settings.job_retried', "Retried failed job {$uuid}", null, ['uuid' => $uuid]);

        return back()->with('status', 'The job was put back on the queue.');
    }

    public function forgetJob(string $uuid, AuditLogger $audit): RedirectResponse
    {
        $this->ensureFailedJobExists($uuid);
        Artisan::call('queue:forget', ['id' => $uuid]);
        $audit->record('settings.job_discarded', "Discarded failed job {$uuid}", null, ['uuid' => $uuid]);

        return back()->with('status', 'The failed job was discarded.');
    }

    private function ensureFailedJobExists(string $uuid): void
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
    }
}
