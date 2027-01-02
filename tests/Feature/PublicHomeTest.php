<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_uses_site_layout_with_login_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee(route('articles.index'))
            ->assertSee(route('filament.panel.auth.login'));
    }

    public function test_legacy_login_is_not_found(): void
    {
        $this->get('/login')->assertNotFound();
    }

    public function test_home_selects_3_featured_and_6_latest_articles_without_repeats(): void
    {
        $this->freezeSecond();
        $regular = Article::factory()->published()->count(6)->create()->modelKeys();
        $featured = Article::factory()->published()->featured()->count(4)->create()->modelKeys();
        $newestFirst = array_reverse([...$regular, ...$featured]);

        $response = $this->get(route('home'))->assertOk();

        $this->assertSame(array_slice($newestFirst, 0, 3), $response->viewData('featured')->modelKeys());
        $this->assertSame(array_slice($newestFirst, 3, 6), $response->viewData('latest')->modelKeys());
    }

    public function test_home_omits_hidden_articles(): void
    {
        Article::factory()->create();
        Article::factory()->featured()->create();

        $response = $this->get(route('home'))->assertOk();

        $this->assertCount(0, $response->viewData('featured'));
        $this->assertCount(0, $response->viewData('latest'));
    }

    public function test_home_shows_only_sections_with_articles(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(__('site.articles_empty'))
            ->assertDontSee('<section', false);

        $featured = Article::factory()->published()->featured()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([__('site.featured'), $featured->title])
            ->assertDontSee(__('site.latest'))
            ->assertDontSee(__('site.articles_empty'));

        $latest = Article::factory()->published()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([__('site.featured'), $featured->title, __('site.latest'), $latest->title]);
    }
}
