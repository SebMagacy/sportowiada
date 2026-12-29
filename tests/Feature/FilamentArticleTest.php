<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\RichContent\ReadMoreBlock;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\RichEditor;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_content_editor_offers_read_more_separator(): void
    {
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test(CreateArticle::class)
            ->assertFormFieldExists(
                'content',
                fn (RichEditor $field): bool => $field->getCustomBlocks() === [ReadMoreBlock::class],
            );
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

    public function test_images_are_saved_in_their_collections_with_texts(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());
        $texts = [
            'intro_alt' => 'Drużyna na boisku',
            'intro_caption' => 'Przed meczem',
            'full_alt' => 'Radość po golu',
            'full_caption' => 'Bramka w 90. minucie',
        ];

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Mecz otwarcia',
                'content' => '<p>Relacja</p>',
                'intro_image' => [UploadedFile::fake()->image('intro.jpg')],
                'full_image' => [UploadedFile::fake()->image('full.jpg')],
                'images' => $texts,
            ])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $article = Article::query()->sole();
        $intro = $article->getMedia('intro_image')->sole();
        $full = $article->getMedia('full_image')->sole();

        $this->assertSame('intro', $intro->name);
        $this->assertSame('full', $full->name);
        $disk->assertExists([$intro->getPathRelativeToRoot(), $full->getPathRelativeToRoot()]);
        $this->assertEquals($texts, $article->images);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->assertSchemaStateSet([
                'intro_image' => $intro->uuid,
                'full_image' => $full->uuid,
                'images' => $texts,
            ]);
    }

    public function test_article_created_before_images_can_be_edited_without_them(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $article = Article::factory()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['title' => 'Nowy tytuł'])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nowy tytuł', $article->refresh()->title);
        $this->assertNull($article->fullImage());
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

    public function test_added_image_requires_alt_text_but_not_caption(): void
    {
        Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Mecz otwarcia',
                'content' => '<p>Relacja</p>',
                'intro_image' => [UploadedFile::fake()->image('intro.jpg')],
            ])
            ->callAction('create')
            ->assertHasFormErrors(['images.intro_alt' => 'required'])
            ->assertHasNoFormErrors(['images.intro_caption', 'images.full_alt'])
            ->fillForm(['images' => ['intro_alt' => 'Drużyna na boisku']])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('articles', 1);
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function acceptedImages(): array
    {
        return [
            'png' => ['photo.png', 20, 'image/png'],
            'webp' => ['photo.webp', 20, 'image/webp'],
            'jpeg at size limit' => ['photo.jpg', 5000, 'image/jpeg'],
        ];
    }

    #[DataProvider('acceptedImages')]
    public function test_supported_image_is_saved(string $name, int $kilobytes, string $mimeType): void
    {
        Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Mecz otwarcia',
                'content' => '<p>Relacja</p>',
                'intro_image' => [UploadedFile::fake()->create($name, $kilobytes, $mimeType)],
                'images' => ['intro_alt' => 'Drużyna na boisku'],
            ])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $this->assertCount(1, Article::query()->sole()->getMedia('intro_image'));
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function rejectedImages(): array
    {
        return [
            'document' => ['document.pdf', 20, 'application/pdf'],
            'unsupported image format' => ['animation.gif', 20, 'image/gif'],
            'image over size limit' => ['large.jpg', 5001, 'image/jpeg'],
        ];
    }

    #[DataProvider('rejectedImages')]
    public function test_invalid_image_is_rejected_without_saving(string $name, int $kilobytes, string $mimeType): void
    {
        $disk = Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Mecz otwarcia',
                'content' => '<p>Relacja</p>',
                'full_image' => [UploadedFile::fake()->create($name, $kilobytes, $mimeType)],
                'images' => ['full_alt' => 'Radość po golu'],
            ])
            ->callAction('create')
            ->assertHasFormErrors(['full_image']);

        $this->assertDatabaseCount('articles', 0);
        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_removing_image_deletes_its_file_and_texts_only(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());
        $article = $this->createArticleWithImages();
        $intro = $article->getFirstMedia('intro_image');
        $full = $article->getFirstMedia('full_image');

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['intro_image' => []])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $article->refresh();
        $this->assertModelMissing($intro);
        $this->assertModelExists($full);
        $disk->assertMissing($intro->getPathRelativeToRoot());
        $disk->assertExists($full->getPathRelativeToRoot());
        $this->assertEquals([
            'intro_alt' => null,
            'intro_caption' => null,
            'full_alt' => 'Radość po golu',
            'full_caption' => 'Bramka w 90. minucie',
        ], $article->images);
    }

    public function test_replacing_image_deletes_old_file_and_keeps_texts(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());
        $article = $this->createArticleWithImages();
        $texts = $article->images;
        $old = $article->getFirstMedia('intro_image');

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['intro_image' => [UploadedFile::fake()->image('new.jpg')]])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $article->refresh();
        $new = $article->getMedia('intro_image')->sole();
        $this->assertSame('new', $new->name);
        $disk->assertMissing($old->getPathRelativeToRoot());
        $disk->assertExists($new->getPathRelativeToRoot());
        $this->assertEquals($texts, $article->images);
    }

    public function test_bulk_delete_removes_article_images(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs($this->createPanelAdministrator());
        $article = $this->createArticleWithImages();

        Livewire::test(ListArticles::class)
            ->selectTableRecords([$article->getKey()])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertModelMissing($article);
        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], $disk->allFiles());
    }

    private function createArticleWithImages(): Article
    {
        $article = Article::factory()->create(['images' => [
            'intro_alt' => 'Drużyna na boisku',
            'intro_caption' => 'Przed meczem',
            'full_alt' => 'Radość po golu',
            'full_caption' => 'Bramka w 90. minucie',
        ]]);

        foreach (['intro_image', 'full_image'] as $collection) {
            $article->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection($collection, 'public');
        }

        return $article->refresh();
    }
}
