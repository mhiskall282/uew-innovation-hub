<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\ApiToken;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\Project;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticatedApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_create_a_token_in_their_profile_and_it_is_stored_only_as_a_hash(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)->post(route('account.tokens.store'), [
            'name' => 'My spreadsheet', 'abilities' => ['applications:read'], 'lifetime' => 90,
        ])->assertSessionHas('api_token_plain');

        $plain = session('api_token_plain');
        $this->assertStringStartsWith(ApiTokenService::PREFIX, $plain);
        $token = ApiToken::sole();
        $this->assertSame(hash('sha256', $plain), $token->getRawOriginal('token_hash'));
        $this->assertTrue($token->expires_at->between(now()->addDays(89), now()->addDays(91)));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.api_token_created']);
    }

    public function test_a_token_reads_only_its_owners_applications(): void
    {
        $member = User::factory()->member()->create();
        $program = Program::factory()->published()->create(['title' => 'Bootcamp']);
        ProgramApplication::factory()->between($program, $member)->status(ApplicationStatus::Shortlisted)->create();
        ProgramApplication::factory()->between(Program::factory()->published()->create(), User::factory()->member()->create())->create();
        $plain = $this->tokenFor($member, ['applications:read']);

        $response = $this->getJson('/api/v2/me/applications', ['Authorization' => "Bearer {$plain}"])->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.programme.title', 'Bootcamp')
            ->assertJsonPath('data.0.status', 'shortlisted');

        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function test_abilities_are_enforced(): void
    {
        $member = User::factory()->member()->create();
        $plain = $this->tokenFor($member, ['profile:read']);

        $this->getJson('/api/v2/me', ['Authorization' => "Bearer {$plain}"])->assertOk()->assertJsonPath('data.account_type', 'member');
        $this->getJson('/api/v2/me/applications', ['Authorization' => "Bearer {$plain}"])
            ->assertForbidden()->assertJsonPath('error.code', 'forbidden');
    }

    public function test_missing_wrong_expired_and_deactivated_tokens_are_refused(): void
    {
        $member = User::factory()->member()->create();
        $plain = $this->tokenFor($member, ['profile:read']);

        $this->getJson('/api/v2/me')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
        $this->getJson('/api/v2/me', ['Authorization' => 'Bearer uewh_wrong'])->assertUnauthorized();

        ApiToken::query()->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v2/me', ['Authorization' => "Bearer {$plain}"])->assertUnauthorized();

        ApiToken::query()->update(['expires_at' => now()->addDay()]);
        $member->forceFill(['is_active' => false])->save();
        $this->getJson('/api/v2/me', ['Authorization' => "Bearer {$plain}"])->assertUnauthorized();
    }

    public function test_partners_read_their_organisations_projects_including_internal_ones(): void
    {
        $organization = Organization::factory()->create();
        $partner = User::factory()->partner($organization)->create();
        $internal = Project::factory()->internal()->create(['title' => 'Confidential Pilot']);
        $internal->organizations()->attach($organization, ['role' => 'Funding Partner']);
        Project::factory()->create(['title' => 'Not ours']);
        $plain = $this->tokenFor($partner, ['projects:read']);

        $this->getJson('/api/v2/me/projects', ['Authorization' => "Bearer {$plain}"])->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Confidential Pilot')
            // Public routes would 404 for an internal project, so links go to the partner portal.
            ->assertJsonPath('data.0.links.self', null)
            ->assertJsonPath('data.0.links.html', route('partner.projects.show', $internal));
    }

    public function test_refusals_explain_what_is_missing(): void
    {
        $plain = $this->tokenFor(User::factory()->member()->create(), ['profile:read']);

        $this->getJson('/api/v2/me')->assertUnauthorized()
            ->assertJsonPath('error.message', 'A valid API token is required. Create one in your account settings.');
        $this->getJson('/api/v2/me/applications', ['Authorization' => "Bearer {$plain}"])->assertForbidden()
            ->assertJsonPath('error.message', 'This token does not have the applications:read permission.');
    }

    public function test_accounts_can_only_grant_abilities_that_match_their_role(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)->post(route('account.tokens.store'), ['name' => 'x', 'abilities' => ['projects:read'], 'lifetime' => 30])
            ->assertSessionHasErrors('abilities');
        $this->actingAs($member)->post(route('account.tokens.store'), ['name' => 'x', 'abilities' => ['profile:read'], 'lifetime' => 9999])
            ->assertSessionHasErrors('lifetime');
        $this->assertSame(0, ApiToken::count());
    }

    public function test_owners_revoke_their_tokens_and_cannot_touch_anyone_elses(): void
    {
        $member = User::factory()->member()->create();
        $plain = $this->tokenFor($member, ['profile:read']);
        $token = ApiToken::sole();

        $this->actingAs(User::factory()->member()->create())->delete(route('account.tokens.destroy', $token))->assertNotFound();
        $this->actingAs($member)->delete(route('account.tokens.destroy', $token))->assertSessionHas('status');

        $this->getJson('/api/v2/me', ['Authorization' => "Bearer {$plain}"])->assertUnauthorized();
    }

    public function test_the_token_panel_appears_on_every_account_page(): void
    {
        $this->actingAs(User::factory()->member()->create())->get(route('portal.profile.edit'))->assertOk()->assertSee('API tokens');
        $this->actingAs($this->staff(Role::Officer))->get(route('workspace.profile.edit'))->assertOk()->assertSee('API tokens');
        $this->actingAs(User::factory()->partner(Organization::factory()->create())->create())->get(route('partner.account'))->assertOk()->assertSee('API tokens');
    }

    /** @param list<string> $abilities */
    private function tokenFor(User $user, array $abilities): string
    {
        return app(ApiTokenService::class)->issue($user, 'Test', $abilities, 30)['plainText'];
    }
}
