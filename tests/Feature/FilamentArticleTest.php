<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FilamentArticleTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
    }

    public function test_guest_and_regular_user_cannot_open_article_pages(): void
    {
        $article = Article::factory()->create();

        foreach (['index', 'create', 'edit'] as $page) {
            $this->get(ArticleResource::getUrl($page, ['record' => $article]))
                ->assertRedirect(route('filament.panel.auth.login'));
        }

        $this->actingAs(User::factory()->create());

        foreach (['index', 'create', 'edit'] as $page) {
            $this->get(ArticleResource::getUrl($page, ['record' => $article]))->assertForbidden();
        }
    }

    public function test_admin_sees_articles_in_content_navigation_group(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $article = Article::factory()->create();

        $this->get(ArticleResource::getUrl('index'))
            ->assertOk()
            ->assertSeeText('Treści')
            ->assertSeeText('Artykuły');
        $this->get(ArticleResource::getUrl('create'))->assertOk();
        $this->get(ArticleResource::getUrl('edit', ['record' => $article]))->assertOk();
    }
}
