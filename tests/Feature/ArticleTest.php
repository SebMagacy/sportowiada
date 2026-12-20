<?php

namespace Tests\Feature;

use App\Enums\ArticlePublicationState;
use App\Enums\ArticleStatus;
use App\Enums\ContentLanguage;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_article_has_unpublished_defaults_and_authors(): void
    {
        $author = User::factory()->create();
        $this->actingAs($author);

        $article = Article::factory()->create()->refresh();

        $this->assertSame(ArticleStatus::Unpublished, $article->status);
        $this->assertSame(ContentLanguage::All, $article->language);
        $this->assertFalse($article->featured);
        $this->assertTrue($article->category->is_default);
        $this->assertSame($author->id, $article->created_by);
        $this->assertSame($author->id, $article->updated_by);
    }

    /**
     * Minutes relative to the checked moment; null means an empty date.
     *
     * @return array<string, array{ArticleStatus, ?int, ?int, ArticlePublicationState}>
     */
    public static function publicationStates(): array
    {
        return [
            'unpublished with current dates' => [ArticleStatus::Unpublished, -60, 60, ArticlePublicationState::Unpublished],
            'published without dates' => [ArticleStatus::Published, null, null, ArticlePublicationState::Published],
            'starts exactly now' => [ArticleStatus::Published, 0, null, ArticlePublicationState::Published],
            'starts in a minute' => [ArticleStatus::Published, 1, null, ArticlePublicationState::Scheduled],
            'ends in a minute' => [ArticleStatus::Published, -60, 1, ArticlePublicationState::Published],
            'ends exactly now' => [ArticleStatus::Published, null, 0, ArticlePublicationState::Expired],
            'ended yesterday' => [ArticleStatus::Published, -2880, -1440, ArticlePublicationState::Expired],
        ];
    }

    #[DataProvider('publicationStates')]
    public function test_publication_state_and_query_scope_agree(
        ArticleStatus $status,
        ?int $publishUpMinutes,
        ?int $publishDownMinutes,
        ArticlePublicationState $expected,
    ): void {
        $at = CarbonImmutable::parse('2027-01-10 09:00:00', 'UTC');
        $article = Article::factory()->create([
            'status' => $status,
            'publish_up' => $publishUpMinutes === null ? null : $at->addMinutes($publishUpMinutes),
            'publish_down' => $publishDownMinutes === null ? null : $at->addMinutes($publishDownMinutes),
        ]);

        foreach ([$at, $at->setTimezone('Europe/Warsaw')] as $moment) {
            $this->assertSame($expected, $article->publicationState($moment));

            foreach (ArticlePublicationState::cases() as $state) {
                $this->assertSame(
                    $state === $expected,
                    Article::query()->wherePublicationState($state, $moment)->whereKey($article)->exists(),
                    "State {$state->value} for moment in {$moment->getTimezone()->getName()}",
                );
            }
        }
    }

    public function test_category_with_articles_cannot_be_deleted_in_database(): void
    {
        $category = Category::factory()->create();
        Article::factory()->create(['category_id' => $category->id]);

        $this->expectException(QueryException::class);

        $category->delete();
    }

    public function test_intro_content_uses_read_more_separator(): void
    {
        $separator = '<div data-type="customBlock" data-config="null" data-id="read_more"></div>';

        $split = Article::factory()->make(['content' => '<p>Wstęp</p>'.$separator.'<p>Reszta</p>']);
        $whole = Article::factory()->make(['content' => '<p>Treść</p>']);

        $this->assertTrue($split->hasReadMore());
        $this->assertSame('<p>Wstęp</p>', $split->introContent());
        $this->assertFalse($whole->hasReadMore());
        $this->assertSame('<p>Treść</p>', $whole->introContent());
    }
}
