<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ArticleStatus;
use App\Enums\ContentLanguage;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\EditorRoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ArticleControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_visible_article_is_shown_to_guest(): void
    {
        $article = Article::factory()->published()->create([
            'title' => 'Finał <pucharu>',
            'content' => '<p>Relacja z <strong>meczu</strong></p>',
        ]);

        $this->get(route('articles.show', $article->alias))
            ->assertOk()
            ->assertSee('Finał <pucharu>')
            ->assertSee('<p>Relacja z <strong>meczu</strong></p>', false);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function hiddenArticles(): array
    {
        return [
            'draft' => [['status' => ArticleStatus::Unpublished]],
            'scheduled' => [['publish_up' => '2027-01-10 09:01:00']],
            'expired' => [['publish_down' => '2027-01-10 09:00:00']],
            'other language' => [['language' => ContentLanguage::En]],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('hiddenArticles')]
    public function test_hidden_article_returns_404_to_guest_and_editor(array $attributes): void
    {
        $this->travelTo('2027-01-10 09:00:00');
        $this->seed(EditorRoleSeeder::class);
        $editor = User::factory()->create()->assignRole(['panel_user', 'editor']);
        $article = Article::factory()->published()->create($attributes);

        $this->get(route('articles.show', $article->alias))->assertNotFound();
        $this->actingAs($editor)->get(route('articles.show', $article->alias))->assertNotFound();
    }

    public function test_unknown_alias_returns_404(): void
    {
        $this->get(route('articles.show', 'nie-istnieje'))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('hiddenArticles')]
    public function test_list_omits_hidden_article(array $attributes): void
    {
        $this->travelTo('2027-01-10 09:00:00');
        $visible = Article::factory()->published()->create();
        $hidden = Article::factory()->published()->create($attributes);

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee($visible->title)
            ->assertDontSee($hidden->title);
    }

    public function test_list_shows_12_latest_articles_and_the_rest_on_the_next_page(): void
    {
        $this->freezeSecond();
        $newestFirst = Article::factory()->published()->count(13)->create()->modelKeys();
        rsort($newestFirst);

        $firstPage = $this->get(route('articles.index'))->assertOk()->viewData('articles');
        $secondPage = $this->get(route('articles.index', ['page' => 2]))->assertOk()->viewData('articles');

        $this->assertSame(array_slice($newestFirst, 0, 12), $firstPage->modelKeys());
        $this->assertSame(array_slice($newestFirst, 12), $secondPage->modelKeys());
    }

    public function test_empty_list_shows_message(): void
    {
        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee(__('site.articles_empty'));
    }

    public function test_site_header_offers_login_to_guest_and_logout_to_user(): void
    {
        $user = User::factory()->create();

        $this->get(route('articles.index'))
            ->assertSee(route('filament.panel.auth.login'))
            ->assertSee(route('filament.panel.auth.register'))
            ->assertDontSee(route('logout'));

        $this->actingAs($user)->get(route('articles.index'))
            ->assertSee($user->full_name)
            ->assertDontSee($user->email)
            ->assertSee(route('logout'))
            ->assertDontSee(route('filament.panel.auth.login'));
    }

    public function test_articles_navigation_item_is_current_on_list_and_article(): void
    {
        $article = Article::factory()->published()->create();

        $this->get(route('articles.index'))->assertSee('aria-current="page"', false);
        $this->get(route('articles.show', $article->alias))->assertSee('aria-current="page"', false);
    }

    public function test_list_and_article_show_warsaw_date_category_and_author_without_private_data(): void
    {
        $this->travelTo('2027-01-11 12:00:00');
        $author = User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Autorska']);
        $editor = User::factory()->create(['first_name' => 'Ewa', 'last_name' => 'Edytorska']);
        $article = Article::factory()->published()->create([
            'category_id' => Category::factory()->create(['name' => 'Piłka nożna']),
            'publish_up' => '2027-01-10 23:30:00',
            'created_by' => $author->id,
            'updated_by' => $editor->id,
        ]);

        foreach ([route('articles.index'), route('articles.show', $article->alias)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('11 stycznia 2027')
                ->assertSee('Piłka nożna')
                ->assertSee('Anna Autorska')
                ->assertDontSee($author->email)
                ->assertDontSee('Ewa Edytorska')
                ->assertDontSee($editor->email);
        }
    }

    public function test_article_without_author_is_shown_on_list_and_page(): void
    {
        $article = Article::factory()->published()->create(['created_by' => null]);

        $this->get(route('articles.index'))->assertOk()->assertSee($article->title);
        $this->get(route('articles.show', $article->alias))->assertOk()->assertSee($article->title);
    }

    public function test_article_shows_full_image_and_falls_back_to_intro_image(): void
    {
        Storage::fake('public');
        $article = Article::factory()->published()->create([
            'images' => [
                'intro_alt' => 'Opis wprowadzenia',
                'intro_caption' => 'Podpis wprowadzenia',
                'full_alt' => 'Opis <pełny>',
                'full_caption' => 'Podpis <pełny>',
            ],
        ]);
        $intro = $article->addMedia(UploadedFile::fake()->image('intro.jpg'))->toMediaCollection('intro_image', 'public');
        $full = $article->addMedia(UploadedFile::fake()->image('full.jpg'))->toMediaCollection('full_image', 'public');

        $this->get(route('articles.show', $article->alias))
            ->assertOk()
            ->assertSee($full->getUrl())
            ->assertSee('Opis <pełny>')
            ->assertSee('Podpis <pełny>')
            ->assertDontSee($intro->getUrl())
            ->assertDontSee('Podpis wprowadzenia');

        $full->delete();

        $this->get(route('articles.show', $article->alias))
            ->assertOk()
            ->assertSee($intro->getUrl())
            ->assertSee('Opis wprowadzenia')
            ->assertSee('Podpis wprowadzenia')
            ->assertDontSee('Podpis <pełny>');
    }

    public function test_article_without_images_has_no_figure(): void
    {
        $article = Article::factory()->published()->create();

        $this->get(route('articles.show', $article->alias))
            ->assertOk()
            ->assertDontSee('<figure', false);
    }

    public function test_list_shows_only_intro_image_with_its_texts(): void
    {
        Storage::fake('public');
        $article = Article::factory()->published()->create([
            'images' => [
                'intro_alt' => 'Opis <wprowadzenia>',
                'intro_caption' => 'Podpis <wprowadzenia>',
                'full_caption' => 'Podpis pełny',
            ],
        ]);
        $intro = $article->addMedia(UploadedFile::fake()->image('intro.jpg'))->toMediaCollection('intro_image', 'public');
        $full = $article->addMedia(UploadedFile::fake()->image('full.jpg'))->toMediaCollection('full_image', 'public');

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee($intro->getUrl())
            ->assertSee('Opis <wprowadzenia>')
            ->assertSee('Podpis <wprowadzenia>')
            ->assertDontSee($full->getUrl())
            ->assertDontSee('Podpis pełny');

        $intro->delete();

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee($article->title)
            ->assertDontSee('<figure', false);
    }

    public function test_list_links_to_the_rest_only_for_article_with_separator(): void
    {
        $separator = '<div data-type="customBlock" data-config="null" data-id="read_more"></div>';
        $article = Article::factory()->published()->create([
            'content' => '<p>Wstęp</p>'.$separator.'<p>Dalsza część</p>',
        ]);

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee('Wstęp')
            ->assertSee(__('articles.read_more'))
            ->assertDontSee('Dalsza część');

        $article->update(['content' => $separator.'<p>Dalsza część</p>']);

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee(__('articles.read_more'))
            ->assertDontSee('Dalsza część');

        $article->update(['content' => '<p>Cała treść</p>']);

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee('Cała treść')
            ->assertDontSee(__('articles.read_more'));
    }

    public function test_changed_alias_replaces_the_old_address(): void
    {
        $article = Article::factory()->published()->create(['alias' => 'stary-alias']);
        $this->get(route('articles.show', 'stary-alias'))->assertOk();

        $article->update(['alias' => 'nowy-alias']);

        $this->get(route('articles.show', 'stary-alias'))->assertNotFound();
        $this->get(route('articles.show', 'nowy-alias'))->assertOk()->assertSee($article->title);
    }

    public function test_withdrawn_article_disappears_from_the_whole_site(): void
    {
        $article = Article::factory()->published()->create();
        $this->get(route('home'))->assertSee($article->title);
        $this->get(route('articles.index'))->assertSee($article->title);
        $this->get(route('articles.show', $article->alias))->assertOk();

        $article->update(['status' => ArticleStatus::Unpublished]);

        $this->get(route('home'))->assertOk()->assertDontSee($article->title);
        $this->get(route('articles.index'))->assertOk()->assertDontSee($article->title);
        $this->get(route('articles.show', $article->alias))->assertNotFound();
    }
}
