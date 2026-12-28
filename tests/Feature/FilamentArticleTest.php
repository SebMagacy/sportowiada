<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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
            'nested separator' => ['<blockquote><p>A</p>'.self::SEPARATOR.'</blockquote><p>B</p>'],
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
            ->fillForm(['publish_down' => '2027-01-10 09:00:00'])
            ->callAction('save')
            ->assertHasFormErrors(['publish_down'])
            ->fillForm(['publish_down' => '2027-01-11 09:00:00'])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2027-01-10 08:00:00', $article->refresh()->publish_up->format('Y-m-d H:i:s'));
    }

    public function test_list_shows_newest_first_with_category_and_publication_state(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        app()->setLocale('pl');
        $older = Article::factory()->create();
        $scheduled = Article::factory()->published()->create(['publish_up' => now()->addDay()]);

        Livewire::test(ListArticles::class)
            ->assertCanSeeTableRecords([$scheduled, $older], inOrder: true)
            ->assertSeeText(['Zaplanowany', 'Nieopublikowany', 'Bez kategorii']);
    }

    public function test_search_matches_title_or_alias(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $byTitle = Article::factory()->create(['title' => 'Finał pucharu', 'alias' => 'final-pucharu']);
        $byAlias = Article::factory()->create(['title' => 'Inny tytuł', 'alias' => 'relacja-z-meczu']);

        Livewire::test(ListArticles::class)
            ->searchTable('Finał')
            ->assertCanSeeTableRecords([$byTitle])
            ->assertCanNotSeeTableRecords([$byAlias])
            ->searchTable('relacja-z')
            ->assertCanSeeTableRecords([$byAlias])
            ->assertCanNotSeeTableRecords([$byTitle]);
    }

    public function test_publication_state_filter_shows_only_articles_in_that_state(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $articles = [
            'unpublished' => Article::factory()->create(),
            'scheduled' => Article::factory()->published()->create(['publish_up' => now()->addDay()]),
            'published' => Article::factory()->published()->create(),
            'expired' => Article::factory()->published()->create(['publish_down' => now()->subDay()]),
        ];

        foreach ($articles as $state => $article) {
            Livewire::test(ListArticles::class)
                ->filterTable('publication_state', $state)
                ->assertCanSeeTableRecords([$article])
                ->assertCanNotSeeTableRecords(array_values(array_diff_key($articles, [$state => true])));
        }
    }

    public function test_category_and_featured_filters(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $category = Category::factory()->create();
        $inCategory = Article::factory()->for($category)->create();
        $featured = Article::factory()->featured()->create();

        Livewire::test(ListArticles::class)
            ->filterTable('category_id', $category->id)
            ->assertCanSeeTableRecords([$inCategory])
            ->assertCanNotSeeTableRecords([$featured])
            ->resetTableFilters()
            ->filterTable('featured', true)
            ->assertCanSeeTableRecords([$featured])
            ->assertCanNotSeeTableRecords([$inCategory]);
    }

    public function test_empty_list_shows_guidance_until_first_article_exists(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        app()->setLocale('pl');

        $page = Livewire::test(ListArticles::class)
            ->assertActionHidden('create')
            ->assertSeeText('Nie utworzono jeszcze żadnego artykułu.')
            ->assertSee('href="'.ArticleResource::getUrl('create').'"', false);

        $article = Article::factory()->create();

        $page->refresh()
            ->assertCanSeeTableRecords([$article])
            ->assertActionVisible('create')
            ->filterTable('publication_state', 'expired')
            ->assertCanNotSeeTableRecords([$article])
            ->assertDontSeeText('Nie utworzono jeszcze żadnego artykułu.');
    }

    public function test_featured_toggle_requires_update_permission(): void
    {
        $article = Article::factory()->create();
        $reader = User::factory()->create();
        $reader->assignRole(Role::findOrCreate('panel_user', 'web'));
        $reader->givePermissionTo(Permission::findOrCreate('ViewAny:Article', 'web'));
        $this->actingAs($reader);

        Livewire::test(ListArticles::class)
            ->call('updateTableColumnState', 'featured', (string) $article->getKey(), true);

        $this->assertFalse($article->refresh()->featured);

        $this->actingAs($this->createPanelAdministrator());

        Livewire::test(ListArticles::class)
            ->call('updateTableColumnState', 'featured', (string) $article->getKey(), true);

        $this->assertTrue($article->refresh()->featured);
    }

    public function test_bulk_delete_removes_selected_articles(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $selected = Article::factory()->count(2)->create();
        $remaining = Article::factory()->create();

        Livewire::test(ListArticles::class)
            ->selectTableRecords($selected->modelKeys())
            ->callAction(TestAction::make('delete')->table()->bulk())
            ->assertNotified();

        foreach ($selected as $article) {
            $this->assertModelMissing($article);
        }
        $this->assertModelExists($remaining);
    }

    public function test_list_offers_agreed_page_sizes(): void
    {
        $this->actingAs($this->createPanelAdministrator());

        $table = Livewire::test(ListArticles::class)->instance()->getTable();

        $this->assertSame([10, 20, 50, 100], $table->getPaginationPageOptions());
        $this->assertSame(20, $table->getDefaultPaginationPageOption());
    }

    public function test_edit_keeps_alias_and_regenerates_it_from_title_on_demand(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $article = Article::factory()->create(['title' => 'Stary tytuł', 'alias' => 'stary-alias']);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['title' => 'Nowy tytuł'])
            ->assertSchemaStateSet(['alias' => 'stary-alias'])
            ->callAction(TestAction::make('regenerateAlias')->schemaComponent('alias'))
            ->assertSchemaStateSet(['alias' => 'nowy-tytul']);
    }

    public function test_second_article_with_same_title_requires_another_alias(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Article::factory()->create(['title' => 'Mecz otwarcia', 'alias' => 'mecz-otwarcia']);

        Livewire::test(CreateArticle::class)
            ->fillForm(['title' => 'Mecz otwarcia', 'content' => '<p>Relacja</p>'])
            ->assertSchemaStateSet(['alias' => 'mecz-otwarcia'])
            ->callAction('create')
            ->assertHasFormErrors(['alias' => 'unique']);

        $this->assertDatabaseCount('articles', 1);
    }
}
