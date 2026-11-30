<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use App\Notifications\HubNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_notifications_older_than_the_period_are_removed_and_unread_ones_kept(): void
    {
        $user = User::factory()->member()->create();
        $user->notify(new HubNotification(title: 'Old and read', body: 'x'));
        $user->notify(new HubNotification(title: 'Old but unread', body: 'x'));
        $user->notify(new HubNotification(title: 'Recent and read', body: 'x'));
        DB::table('notifications')->where('data', 'like', '%Old and read%')->update(['read_at' => now()->subDays(200)]);
        DB::table('notifications')->where('data', 'like', '%Old but unread%')->update(['created_at' => now()->subDays(400)]);
        DB::table('notifications')->where('data', 'like', '%Recent and read%')->update(['read_at' => now()->subDays(10)]);

        $this->artisan('hub:prune')->expectsOutputToContain('Removed 1 read notifications')->assertSuccessful();

        $this->assertSame(2, DB::table('notifications')->count());
    }

    public function test_the_audit_log_and_deleted_records_are_kept_forever_by_default(): void
    {
        ActivityLog::create(['action' => 'project.updated', 'description' => 'Very old entry']);
        ActivityLog::query()->update(['created_at' => now()->subYears(10)]);
        $project = Project::factory()->create();
        $project->delete();
        Project::withTrashed()->whereKey($project->id)->update(['deleted_at' => now()->subYears(5)]);

        $this->artisan('hub:prune')->assertSuccessful();

        $this->assertTrue(ActivityLog::where('description', 'Very old entry')->exists());
        $this->assertNotNull(Project::withTrashed()->find($project->id));
    }

    public function test_configured_periods_purge_old_audit_entries_and_long_deleted_records(): void
    {
        config(['hub.retention.audit_log_days' => 365, 'hub.retention.deleted_records_days' => 90]);
        ActivityLog::create(['action' => 'project.updated', 'description' => 'Two years old']);
        ActivityLog::query()->update(['created_at' => now()->subYears(2)]);
        $old = Project::factory()->create();
        $old->delete();
        Project::withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(100)]);
        $recent = Project::factory()->create();
        $recent->delete();

        $this->artisan('hub:prune', ['--dry-run' => true])->expectsOutputToContain('Would remove 1 deleted records')->assertSuccessful();
        $this->assertNotNull(Project::withTrashed()->find($old->id), 'dry run changes nothing');

        $this->artisan('hub:prune')->assertSuccessful();

        $this->assertFalse(ActivityLog::where('description', 'Two years old')->exists());
        $this->assertNull(Project::withTrashed()->find($old->id));
        $this->assertNotNull(Project::withTrashed()->find($recent->id));
        $this->assertTrue(ActivityLog::where('action', 'settings.data_pruned')->exists(), 'the purge itself is audited');
    }

    public function test_pruning_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('hub:prune')->assertSuccessful();
    }
}
