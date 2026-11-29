<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace;

use App\Enums\Role;
use App\Models\Program;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_shows_its_default_text(): void
    {
        Program::factory()->published()->create(); // the opportunities section only shows with an open programme

        $this->get('/')->assertOk()
            ->assertSee(SiteContent::defaults()['hero_title'])
            ->assertSee(SiteContent::defaults()['home.programmes_title'])
            ->assertSee(SiteContent::defaults()['focus.STEM']);

        foreach (['programmes', 'projects', 'publications', 'news', 'gallery', 'partners', 'community', 'contact'] as $page) {
            $this->get('/'.$page)->assertOk()->assertSee(SiteContent::defaults()["{$page}.title"]);
        }
    }

    public function test_officers_edit_page_text_and_it_shows_on_the_public_site(): void
    {
        $officer = $this->staff(Role::Officer);

        $this->actingAs($officer)->get(route('workspace.content.edit', ['page' => 'projects']))->assertOk()
            ->assertSee('Projects page: title')
            ->assertSee('Standard wording');

        $this->actingAs($officer)->put(route('workspace.content.update'), [
            'page' => 'projects',
            'content__projects__title' => 'Our research portfolio',
            'content__projects__intro' => 'Every project the Hub funds, in one place.',
            'content__projects__eyebrow' => '',
        ])->assertRedirect(route('workspace.content.edit', ['page' => 'projects']));

        $this->get('/projects')->assertOk()
            ->assertSee('Our research portfolio')
            ->assertSee('Every project the Hub funds, in one place.')
            ->assertSee(SiteContent::defaults()['projects.eyebrow'], false);

        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated']);
    }

    public function test_emptying_a_field_restores_the_standard_wording(): void
    {
        $officer = $this->staff(Role::Officer);
        $this->actingAs($officer)->put(route('workspace.content.update'), ['page' => 'home', 'content__hero_title' => 'Temporary title']);
        $this->get('/')->assertSee('Temporary title');

        $this->actingAs($officer)->put(route('workspace.content.update'), ['page' => 'home', 'content__hero_title' => '']);

        $this->get('/')->assertDontSee('Temporary title')->assertSee(SiteContent::defaults()['hero_title']);
    }

    public function test_content_is_escaped_and_length_limited(): void
    {
        $officer = $this->staff(Role::Officer);

        $this->actingAs($officer)->put(route('workspace.content.update'), ['page' => 'news', 'content__news__title' => '<script>alert(1)</script>'])
            ->assertSessionHasNoErrors();
        $this->get('/news')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);

        $this->actingAs($officer)->put(route('workspace.content.update'), ['page' => 'news', 'content__news__title' => str_repeat('a', 161)])
            ->assertSessionHasErrors('content__news__title');
    }

    public function test_only_staff_who_manage_pages_can_edit_content(): void
    {
        $this->actingAs($this->staff(Role::Intern))->get(route('workspace.content.edit'))->assertForbidden();
        $this->actingAs($this->staff(Role::Reviewer))
            ->put(route('workspace.content.update'), ['page' => 'home', 'content__hero_title' => 'Hacked'])
            ->assertForbidden();
        $this->get('/')->assertDontSee('Hacked');
    }

    public function test_unknown_pages_fall_back_to_the_homepage_editor(): void
    {
        $this->actingAs($this->staff(Role::Officer))->get(route('workspace.content.edit', ['page' => 'nope']))
            ->assertOk()->assertSee('Banner: main title');
    }
}
