<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ArticleStatus;
use App\Enums\ContentLanguage;
use App\Models\Article;
use App\Models\User;
use Database\Seeders\EditorRoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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
}
