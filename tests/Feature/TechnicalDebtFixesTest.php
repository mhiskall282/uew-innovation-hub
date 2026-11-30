<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Mail\TemplatedMail;
use App\Models\ApiTombstone;
use App\Models\Organization;
use App\Models\Post;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\Project;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\ConversationService;
use App\Support\DeploymentChecks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** One test group per item in docs/12-maintenance/technical-debt-register.md. */
class TechnicalDebtFixesTest extends TestCase
{
    use RefreshDatabase;

    // TD-010: the review workflow is a state machine.
    public function test_application_status_moves_follow_the_review_workflow(): void
    {
        $program = Program::factory()->published()->create();
        $reviewer = $this->staff(Role::Reviewer);
        $application = ProgramApplication::factory()->between($program, User::factory()->member()->create())
            ->status(ApplicationStatus::Approved)->create(['decided_at' => now()]);

        // A decision cannot be silently rewound to "Submitted"...
        $this->actingAs($reviewer)->put(route('workspace.applications.update', $application), ['status' => 'submitted'])
            ->assertSessionHasErrors('status');
        $this->assertSame(ApplicationStatus::Approved, $application->fresh()->status);

        // ...but it can be reopened for review, which clears the decision date.
        $this->actingAs($reviewer)->put(route('workspace.applications.update', $application), ['status' => 'under_review'])
            ->assertSessionHasNoErrors();
        $this->assertSame(ApplicationStatus::UnderReview, $application->fresh()->status);
        $this->assertNull($application->fresh()->decided_at);

        // The review form only offers allowed moves.
        $this->assertSame(
            [ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::Approved, ApplicationStatus::Rejected],
            ApplicationStatus::UnderReview->reviewOptions(),
        );
        $this->assertSame([], ApplicationStatus::Withdrawn->reviewOptions());
    }

    public function test_bulk_decisions_skip_applications_that_cannot_make_the_move(): void
    {
        $program = Program::factory()->published()->create();
        $submitted = ProgramApplication::factory()->between($program, User::factory()->member()->create())->status(ApplicationStatus::Submitted)->create();
        $rejected = ProgramApplication::factory()->between($program, User::factory()->member()->create())->status(ApplicationStatus::Rejected)->create();

        $this->actingAs($this->staff(Role::Reviewer))
            ->post(route('workspace.applications.bulk', $program), ['ids' => [$submitted->id, $rejected->id], 'status' => 'shortlisted'])
            ->assertSessionHas('status', '1 application(s) updated.');

        $this->assertSame(ApplicationStatus::Shortlisted, $submitted->fresh()->status);
        $this->assertSame(ApplicationStatus::Rejected, $rejected->fresh()->status);
    }

    // TD-011: a withdrawn application can be submitted again while the programme is open.
    public function test_members_can_reapply_after_withdrawing_without_earning_xp_twice(): void
    {
        $program = Program::factory()->published()->create();
        $member = User::factory()->member()->create();
        $payload = ['intent' => 'submit', 'declaration' => '1', 'answers' => ['title' => 'Solar kits', 'description' => 'Details of the idea.']];

        $this->actingAs($member)->post(route('portal.apply.store', $program), $payload)->assertRedirect();
        $application = ProgramApplication::sole();
        $xpAfterFirst = $member->fresh()->xp;

        $this->actingAs($member)->post(route('portal.applications.withdraw', $application))->assertRedirect();
        $this->assertSame(ApplicationStatus::Withdrawn, $application->fresh()->status);

        $this->actingAs($member)->get(route('portal.apply', $program))->assertOk();
        $this->actingAs($member)->post(route('portal.apply.store', $program), $payload)->assertRedirect();

        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
        $this->assertSame(1, ProgramApplication::count(), 'the same row is reused');
        $this->assertSame($xpAfterFirst, $member->fresh()->xp);
        $this->assertDatabaseHas('activity_logs', ['action' => 'application.reopened']);
    }

    public function test_withdrawn_applications_stay_closed_once_the_programme_closes(): void
    {
        $program = Program::factory()->published()->closed()->create();
        $member = User::factory()->member()->create();
        $application = ProgramApplication::factory()->between($program, $member)->status(ApplicationStatus::Withdrawn)->create();

        $this->assertFalse($application->fresh()->canReapply());
        $this->actingAs($member)->get(route('portal.apply', $program))->assertRedirect(route('portal.applications.show', $application));
    }

    // TD-018: staff messages reach the applicant by e-mail, once per unread conversation.
    public function test_staff_messages_email_the_applicant_once_per_unread_conversation(): void
    {
        Mail::fake();
        $program = Program::factory()->published()->create();
        $member = User::factory()->member()->create();
        $application = ProgramApplication::factory()->between($program, $member)->status(ApplicationStatus::Submitted)->create();
        $officer = $this->staff(Role::Officer);
        $conversation = app(ConversationService::class);

        $conversation->post($application, $officer, 'Please send your budget.');
        $conversation->post($application, $officer, 'And a team list.');
        Mail::assertQueuedCount(1);
        Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'application_message' && $m->hasTo($member->email));

        $conversation->markRead($application, $member);
        $conversation->post($application, $officer, 'Thanks, received.');
        Mail::assertQueuedCount(2);

        // A member's own message never e-mails them.
        $conversation->post($application, $member, 'Here it is.');
        Mail::assertQueuedCount(2);
    }

    // TD-008: staff choose their own password; nobody keeps one set by someone else.
    public function test_new_staff_must_replace_the_password_the_hub_director_set(): void
    {
        $this->signInAs(Role::SuperAdmin);
        $this->post('/workspace/users', [
            'name' => 'Kofi Intern', 'email' => 'kofi@uew.edu.gh', 'department' => 'Communications', 'role' => 'intern',
            'password' => 'temporary-pass-1', 'password_confirmation' => 'temporary-pass-1',
        ])->assertRedirect();

        $kofi = User::where('email', 'kofi@uew.edu.gh')->sole();
        $this->assertTrue($kofi->must_change_password);

        $this->actingAs($kofi)->get(route('workspace.dashboard'))->assertRedirect(route('workspace.profile.edit'));
        $this->actingAs($kofi)->get(route('workspace.profile.edit'))->assertOk()->assertSee('Choose a new password');

        $this->actingAs($kofi)->put(route('workspace.profile.password'), [
            'current_password' => 'temporary-pass-1', 'password' => 'my-own-secret-9', 'password_confirmation' => 'my-own-secret-9',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($kofi->fresh()->must_change_password);
        $this->actingAs($kofi->fresh())->get(route('workspace.dashboard'))->assertOk();
    }

    // TD-015: an exposed password works once, only to replace it, and is never accepted again.
    public function test_signing_in_with_a_leaked_password_forces_a_change_and_it_cannot_be_reused(): void
    {
        $leaked = 'Leaked-Test-Pass-7';
        config(['hub.leaked_password_sha256' => [hash('sha256', $leaked)]]);
        $member = User::factory()->member()->create(['password' => $leaked]);

        $this->post('/sign-in', ['email' => $member->email, 'password' => $leaked])->assertRedirect();
        $this->assertTrue($member->fresh()->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.leaked_password_used']);

        $this->get(route('portal.dashboard'))->assertRedirect(route('portal.profile.edit'));

        $this->put(route('portal.profile.password'), ['current_password' => $leaked, 'password' => $leaked, 'password_confirmation' => $leaked])
            ->assertSessionHasErrors('password');
        $this->put(route('portal.profile.password'), ['current_password' => $leaked, 'password' => 'Fresh-Pass-2026', 'password_confirmation' => 'Fresh-Pass-2026'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->must_change_password);
    }

    // TD-007: deleted items can be restored by people allowed to delete them.
    public function test_deleted_records_can_be_restored_and_restores_are_audited(): void
    {
        $project = Project::factory()->create(['title' => 'Solar Classrooms']);
        $project->delete();

        $this->actingAs($this->staff(Role::Viewer))->get(route('workspace.recycle-bin.index'))->assertForbidden();
        $this->actingAs($this->staff(Role::Officer))
            ->post(route('workspace.recycle-bin.restore', ['type' => 'projects', 'id' => $project->id]))
            ->assertNotFound(); // officers cannot delete projects, so they cannot restore them

        $admin = $this->staff(Role::SuperAdmin);
        $this->actingAs($admin)->get(route('workspace.recycle-bin.index'))->assertOk()->assertSee('Solar Classrooms');
        $this->actingAs($admin)->post(route('workspace.recycle-bin.restore', ['type' => 'projects', 'id' => $project->id]))
            ->assertSessionHas('status');

        $this->assertNull($project->fresh()->deleted_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'project.restored', 'user_id' => $admin->id]);
        $this->actingAs($admin)->post(route('workspace.recycle-bin.restore', ['type' => 'nonsense', 'id' => 1]))->assertNotFound();
    }

    // TD-009: members can export their data, change their e-mail and erase their account.
    public function test_members_can_download_a_copy_of_their_data(): void
    {
        $member = User::factory()->member()->create(['name' => 'Ama Mensah']);
        $program = Program::factory()->published()->create(['title' => 'Bootcamp']);
        ProgramApplication::factory()->between($program, $member)->status(ApplicationStatus::Submitted)->create();

        $response = $this->actingAs($member)->get(route('portal.profile.export'))->assertOk();

        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $response->assertJsonPath('account.name', 'Ama Mensah')->assertJsonPath('applications.0.programme', 'Bootcamp');
        $this->assertArrayNotHasKey('password', $response->json('account'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.data_exported']);
    }

    public function test_members_change_their_email_only_with_a_code_sent_to_the_new_address(): void
    {
        Mail::fake();
        $member = User::factory()->member()->create(['email' => 'old@example.com', 'password' => 'secret-pass-1']);

        $this->actingAs($member)->post(route('portal.profile.email'), ['email' => 'New@Example.com', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($member)->post(route('portal.profile.email'), ['email' => 'New@Example.com', 'current_password' => 'secret-pass-1'])
            ->assertSessionHasNoErrors();

        $code = null;
        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $m) use (&$code) {
            $code = $m->values['code'] ?? null;

            return $m->hasTo('new@example.com');
        });
        $this->assertSame('old@example.com', $member->fresh()->email, 'unchanged until confirmed');

        $this->actingAs($member)->post(route('portal.profile.email.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($member)->post(route('portal.profile.email.confirm'), ['code' => $code])->assertSessionHasNoErrors();

        $this->assertSame('new@example.com', $member->fresh()->email);
        $this->assertNull($member->fresh()->pending_email);
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.email_changed']);
    }

    public function test_erasing_an_account_anonymises_it_and_keeps_programme_records(): void
    {
        $member = User::factory()->member()->create(['name' => 'Kwame Asante', 'phone' => '0240000000', 'password' => 'secret-pass-1']);
        $draftProgram = Program::factory()->published()->create();
        $submittedProgram = Program::factory()->published()->create();
        ProgramApplication::factory()->between($draftProgram, $member)->status(ApplicationStatus::Draft)->create();
        $submitted = ProgramApplication::factory()->between($submittedProgram, $member)->status(ApplicationStatus::Submitted)->create();

        $this->actingAs($member)->delete(route('portal.profile.destroy'), ['current_password' => 'secret-pass-1', 'confirm' => 'delete'])
            ->assertSessionHasErrors('confirm');
        $this->actingAs($member)->delete(route('portal.profile.destroy'), ['current_password' => 'secret-pass-1', 'confirm' => 'DELETE'])
            ->assertRedirect(route('site.home'));

        $erased = $member->fresh();
        $this->assertSame('Deleted member', $erased->name);
        $this->assertStringEndsWith('@deleted.invalid', $erased->email);
        $this->assertNull($erased->phone);
        $this->assertFalse($erased->is_active);
        $this->assertSame(1, ProgramApplication::count(), 'the draft is deleted');
        $this->assertNotNull($submitted->fresh(), 'submitted applications stay in programme records');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.erased']);
    }

    // TD-017: the API reports records that left it.
    public function test_records_that_leave_the_api_appear_in_the_deletions_feed(): void
    {
        $project = Project::factory()->create();
        $hidden = Project::factory()->create();
        $post = Post::factory()->create();
        $partner = Organization::factory()->create();
        $internal = Project::factory()->internal()->create();

        $project->delete();                                       // soft delete
        $hidden->forceFill(['is_public' => false])->save();       // made internal
        $post->forceFill(['published_at' => null])->save();       // unpublished
        $partner->delete();                                       // hard delete
        $internal->delete();                                      // was never public: no tombstone

        $this->assertSame(4, ApiTombstone::count());

        $this->getJson('/api/v2/deletions')->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.resource', 'projects')
            ->assertJsonPath('data.0.id', $project->slug)
            ->assertJsonPath('data.0.reason', 'deleted')
            ->assertJsonPath('data.1.reason', 'unpublished')
            ->assertJsonPath('data.3.id', (string) $partner->id);

        $this->getJson('/api/v2/deletions?resource=news')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $post->slug);
        $this->getJson('/api/v2/deletions?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v2/deletions?resource=users')->assertStatus(422);

        // A new slug is a new API id, so the old one is reported.
        $renamed = Project::factory()->create(['slug' => 'old-slug']);
        $renamed->forceFill(['slug' => 'new-slug'])->save();
        $renamed->forceFill(['title' => 'Same slug, new title'])->save(); // no tombstone
        $this->assertDatabaseHas('api_tombstones', ['resource' => 'projects', 'resource_id' => 'old-slug', 'reason' => 'renamed']);
        $this->assertSame(5, ApiTombstone::count());

        ApiTombstone::query()->update(['updated_at' => now()->subDays(181)]);
        $this->artisan('model:prune', ['--model' => [ApiTombstone::class]])->assertSuccessful();
        $this->assertSame(0, ApiTombstone::count());
    }

    // API hardening: bad cursors and includes fail loudly; errors name the version.
    public function test_v2_rejects_tampered_cursors_and_unknown_includes_on_every_list(): void
    {
        $this->getJson('/api/v2/projects?cursor=not-a-cursor')->assertStatus(422)->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['cursor']]]);
        $this->getJson('/api/v2/news?include=author')->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['include']]]);
        $this->getJson('/api/v2/projects/missing-slug')->assertNotFound()->assertHeader('API-Version', 'v2');
    }

    // TD-005: scheduled maintenance prunes only data with no business value.
    public function test_expired_one_time_codes_are_pruned_and_maintenance_is_scheduled(): void
    {
        $user = User::factory()->member()->create();
        $make = function (array $attributes) use ($user) {
            $code = new VerificationCode;
            $code->forceFill($attributes + ['user_id' => $user->id, 'purpose' => VerificationCode::VERIFY_EMAIL, 'code_hash' => 'x', 'attempts' => 0])->save();
        };
        $make(['expires_at' => now()->subDays(2)]);
        $make(['expires_at' => now()->addMinutes(5), 'consumed_at' => now()->subDays(3)]);
        $make(['expires_at' => now()->addMinutes(5)]);

        $this->artisan('model:prune', ['--model' => [VerificationCode::class]])->assertSuccessful();
        $this->assertSame(1, VerificationCode::count());

        $this->artisan('schedule:list')->expectsOutputToContain('model:prune')->expectsOutputToContain('queue:prune-failed')->assertSuccessful();
    }

    // TD-016: risky hosting settings are reported, not discovered after data loss.
    public function test_hub_doctor_reports_risky_production_settings(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true, 'hub.ephemeral_disk' => true, 'hub.gallery_disk' => 'gallery', 'mail.default' => 'log']);

        $keys = array_column(DeploymentChecks::run(), 'key');
        $this->assertContains('APP_DEBUG', $keys);
        $this->assertContains('GALLERY_DISK', $keys);
        $this->assertContains('MAIL_MAILER', $keys);

        $this->artisan('hub:doctor')->expectsOutputToContain('APP_DEBUG')->assertFailed();
    }

    public function test_only_the_hub_director_sees_configuration_risks_on_the_dashboard(): void
    {
        config(['hub.ephemeral_disk' => true, 'hub.documents_disk' => 'private']);

        $this->actingAs($this->staff(Role::SuperAdmin))->get(route('workspace.dashboard'))->assertOk()->assertSee('Site configuration needs attention');
        $this->actingAs($this->staff(Role::Officer))->get(route('workspace.dashboard'))->assertOk()->assertDontSee('Site configuration needs attention');
    }

    // TD-004 and schema defaults.
    public function test_trusted_proxies_come_from_config_and_new_rows_default_to_least_privilege(): void
    {
        $this->assertArrayHasKey('proxies', config('trustedproxy'));

        DB::table('users')->insert(['name' => 'Raw Insert', 'email' => 'raw@example.com', 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame('viewer', DB::table('users')->where('email', 'raw@example.com')->value('role'));
        $this->assertTrue(Schema::hasColumns('users', ['must_change_password', 'pending_email']));
    }

    public function test_the_test_suite_refuses_to_run_against_a_real_database(): void
    {
        config(['database.connections.sqlite.database' => base_path('database/database.sqlite')]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Refusing to run tests');

        $this->createApplicationWithDatabase(base_path('database/database.sqlite'));
    }

    /** Re-runs the TestCase guard as if the shell pointed at a real SQLite file (works under any CI driver). */
    private function createApplicationWithDatabase(string $path): void
    {
        $override = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $path, 'DB_URL' => ''];
        $previous = [];
        foreach ($override as $key => $value) {
            $previous[$key] = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];
            putenv("{$key}={$value}");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }

        try {
            $this->createApplication();
        } finally {
            foreach ($previous as $key => [$env, $envArray, $server]) {
                $env === false ? putenv($key) : putenv("{$key}={$env}");
                if ($envArray === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $envArray;
                }
                if ($server === null) {
                    unset($_SERVER[$key]);
                } else {
                    $_SERVER[$key] = $server;
                }
            }
        }
    }
}
