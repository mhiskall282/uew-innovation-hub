<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\HubNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_feed_returns_the_unread_count_and_latest_items_for_the_signed_in_user(): void
    {
        $member = User::factory()->member()->create();
        $member->notify(new HubNotification(title: 'Application received', body: 'We will review it soon.', url: '/portal'));

        $response = $this->actingAs($member)->getJson(route('notifications.feed'))->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.title', 'Application received')
            ->assertJsonPath('items.0.unread', true)
            ->assertJsonPath('next_poll_seconds', 30);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('/notifications/', $response->json('items.0.url'));
    }

    public function test_the_feed_only_shows_your_own_notifications(): void
    {
        $other = User::factory()->member()->create();
        $other->notify(new HubNotification(title: 'Private to someone else', body: 'x'));

        $this->actingAs($this->staff(Role::Officer))->getJson(route('notifications.feed'))->assertOk()
            ->assertJsonPath('unread', 0)
            ->assertJsonCount(0, 'items');
    }

    public function test_guests_get_401_so_the_browser_stops_polling(): void
    {
        $this->getJson(route('notifications.feed'))->assertUnauthorized();
    }

    public function test_the_bell_boots_the_live_component_with_initial_data(): void
    {
        $this->actingAs($this->staff(Role::Officer))->get(route('workspace.dashboard'))->assertOk()
            ->assertSee('liveNotifications(', false)
            ->assertSee('pollSeconds', false)
            ->assertSee('notifications\\\\\\/feed', false);
    }
}
