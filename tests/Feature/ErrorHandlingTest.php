<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ErrorEvent;
use App\Models\User;
use App\Support\ErrorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/__test/explode', fn () => throw new RuntimeException('Boom for token=abc123 and ama@example.com'));
    }

    public function test_missing_pages_get_a_designed_404_with_helpful_links(): void
    {
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('We could not find that page')
            ->assertSee('You might be looking for')
            ->assertSee('Go to the homepage')
            ->assertDontSee('Â');
    }

    public function test_signed_in_people_are_sent_back_to_their_own_dashboard(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get('/no-such-page')->assertNotFound()
            ->assertSee('Go to my dashboard')
            ->assertSee(route('portal.dashboard'), false);
    }

    public function test_forbidden_pages_explain_the_role_and_who_to_ask(): void
    {
        $this->actingAs($this->staff(Role::Viewer))->get(route('workspace.users.index'))
            ->assertForbidden()
            ->assertSee('You do not have access to this page')
            ->assertSee('Read-only Staff')
            ->assertSee('ask the Hub Director');
    }

    public function test_server_errors_show_a_reference_and_are_recorded_without_secrets(): void
    {
        config(['hub.track_errors_in_tests' => true, 'app.debug' => false]);

        $response = $this->get('/__test/explode')->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertSee('Reference');

        $requestId = $response->headers->get('X-Request-Id');
        $this->assertNotEmpty($requestId);
        $response->assertSee(substr($requestId, 0, 8));

        $event = ErrorEvent::sole();
        $this->assertSame(RuntimeException::class, $event->exception);
        $this->assertSame($requestId, $event->request_id);
        $this->assertSame('/__test/explode', $event->path);
        $this->assertStringNotContainsString('abc123', $event->message);
        $this->assertStringNotContainsString('ama@example.com', $event->message);

        $this->get('/__test/explode')->assertStatus(500);
        $this->assertSame(2, $event->fresh()->occurrences, 'the same error is grouped, not duplicated');
    }

    public function test_a_resolved_error_reopens_when_it_happens_again(): void
    {
        config(['hub.track_errors_in_tests' => true]);
        $this->get('/__test/explode');
        ErrorEvent::query()->update(['resolved_at' => now()]);

        $this->get('/__test/explode');

        $this->assertNull(ErrorEvent::sole()->resolved_at);
    }

    public function test_error_tracking_never_breaks_when_the_database_fails(): void
    {
        config(['hub.track_errors_in_tests' => true]);
        DB::statement('DROP TABLE error_events');

        ErrorTracker::record(new RuntimeException('database is down'));

        $this->addToAssertionCount(1); // reaching here without an exception is the assertion
    }

    public function test_every_response_carries_a_request_id(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Request-Id');
        $this->getJson('/api/v2')->assertOk()->assertHeader('X-Request-Id');
    }

    public function test_the_hub_director_sees_system_health_and_can_resolve_errors(): void
    {
        config(['hub.track_errors_in_tests' => true]);
        $this->get('/__test/explode');
        $admin = $this->staff(Role::SuperAdmin);

        $this->actingAs($admin)->get(route('workspace.health.index'))->assertOk()
            ->assertSee('System health')
            ->assertSee('Database')
            ->assertSee('RuntimeException')
            ->assertSee('Failed background jobs');

        $this->actingAs($admin)->post(route('workspace.health.errors.resolve', ErrorEvent::sole()))->assertSessionHas('status');
        $this->assertNotNull(ErrorEvent::sole()->resolved_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.error_resolved']);
    }

    public function test_only_people_who_manage_settings_can_open_system_health(): void
    {
        $this->actingAs($this->staff(Role::Officer))->get(route('workspace.health.index'))->assertForbidden();
    }

    public function test_failed_jobs_can_be_discarded_from_system_health(): void
    {
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert(['uuid' => $uuid, 'connection' => 'database', 'queue' => 'default', 'payload' => '{"displayName":"App\\\\Jobs\\\\SendBroadcast"}', 'exception' => 'RuntimeException: SMTP down', 'failed_at' => now()]);
        $admin = $this->staff(Role::SuperAdmin);

        $this->actingAs($admin)->get(route('workspace.health.index'))->assertSee('SendBroadcast')->assertSee('SMTP down');
        $this->actingAs($admin)->delete(route('workspace.health.jobs.forget', $uuid))->assertSessionHas('status');

        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->actingAs($admin)->delete(route('workspace.health.jobs.forget', $uuid))->assertNotFound();
    }

    /** Every route('name') in a Blade view must exist, so no button or link points nowhere. */
    public function test_every_route_named_in_a_view_exists(): void
    {
        $missing = [];
        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            preg_match_all("/route\(\s*'([a-z0-9._-]+)'/i", $file->getContents(), $matches);
            foreach ($matches[1] as $name) {
                if (! Route::has($name)) {
                    $missing[] = $file->getRelativePathname().": {$name}";
                }
            }
        }

        $this->assertSame([], $missing);
    }
}
