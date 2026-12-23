<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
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

    private const SEPARATOR = '<div data-type="customBlock" data-config="null" data-id="read_more"></div>';

    public function test_create_uses_defaults_and_records_author(): void
    {
        $admin = $this->createPanelAdministrator();
        $this->actingAs($admin);

        Livewire::test(CreateArticle::class)
            ->fillForm(['title' => 'Mecz otwarcia', 'content' => '<p>Relacja</p>'])
            ->assertSchemaStateSet(['alias' => 'mecz-otwarcia'])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('articles', [
            'title' => 'Mecz otwarcia',
            'alias' => 'mecz-otwarcia',
            'status' => 'unpublished',
            'featured' => false,
            'language' => '*',
            'category_id' => Category::query()->where('is_default', true)->value('id'),
            'created_by' => $admin->id,
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidContents(): array
    {
        return [
            'two separators' => ['<p>A</p>'.self::SEPARATOR.'<p>B</p>'.self::SEPARATOR],
            'separator only' => [self::SEPARATOR],
        ];
    }

    #[DataProvider('invalidContents')]
    public function test_content_rejects_invalid_read_more_usage(string $content): void
    {
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test(CreateArticle::class)
            ->fillForm(['title' => 'Test', 'content' => $content])
            ->callAction('create')
            ->assertHasFormErrors(['content']);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_publication_dates_are_entered_in_warsaw_time_and_ordered(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $article = Article::factory()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['publish_up' => '2027-01-10 09:00:00', 'publish_down' => '2027-01-10 08:00:00'])
            ->callAction('save')
            ->assertHasFormErrors(['publish_down'])
            ->fillForm(['publish_down' => '2027-01-11 09:00:00'])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2027-01-10 08:00:00', $article->refresh()->publish_up->format('Y-m-d H:i:s'));
    }
}
