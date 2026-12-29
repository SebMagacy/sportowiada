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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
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

    public function test_site_shows_only_published_articles_in_site_language_or_all_languages(): void
    {
        $all = Article::factory()->published()->create(['language' => ContentLanguage::All]);
        $polish = Article::factory()->published()->create(['language' => ContentLanguage::Pl]);
        $english = Article::factory()->published()->create(['language' => ContentLanguage::En]);
        Article::factory()->create(['language' => ContentLanguage::All]);

        app()->setLocale('pl');
        $this->assertEqualsCanonicalizing([$all->id, $polish->id], Article::query()->visibleOnSite()->pluck('id')->all());

        app()->setLocale('en');
        $this->assertEqualsCanonicalizing([$all->id, $english->id], Article::query()->visibleOnSite()->pluck('id')->all());
    }

    public function test_latest_articles_are_ordered_by_publication_or_creation_date_then_id(): void
    {
        $oldDraft = Article::factory()->create(['created_at' => '2027-01-01 09:00:00', 'publish_up' => null]);
        $newest = Article::factory()->create(['created_at' => '2026-12-01 09:00:00', 'publish_up' => '2027-01-03 09:00:00']);
        $sameDateLowerId = Article::factory()->create(['created_at' => '2027-01-02 09:00:00', 'publish_up' => null]);
        $sameDateHigherId = Article::factory()->create(['created_at' => '2026-12-01 09:00:00', 'publish_up' => '2027-01-02 09:00:00']);

        $this->assertSame(
            [$newest->id, $sameDateHigherId->id, $sameDateLowerId->id, $oldDraft->id],
            Article::query()->latestFirst()->pluck('id')->all(),
        );
        $this->assertSame('2027-01-03 09:00:00', $newest->publishedAt()->toDateTimeString());
        $this->assertSame('2027-01-01 09:00:00', $oldDraft->publishedAt()->toDateTimeString());
    }

    public function test_category_with_articles_cannot_be_deleted_in_database(): void
    {
        $category = Category::factory()->create();
        Article::factory()->create(['category_id' => $category->id]);

        $this->expectException(QueryException::class);

        $category->delete();
    }

    /**
     * @return array<string, array{string, bool, string}>
     */
    public static function introductions(): array
    {
        $separator = '<div data-type="customBlock" data-config="null" data-id="read_more"></div>';

        return [
            'text before separator' => ["<p>Wstęp</p>{$separator}<p>Reszta</p>", true, '<p>Wstęp</p>'],
            'script before separator' => ["<p>Wstęp<script>alert(1)</script></p>{$separator}<p>Reszta</p>", true, '<p>Wstęp</p>'],
            'separator first' => ["{$separator}<p>Reszta</p>", true, ''],
            'empty paragraph before separator' => ["<p></p>{$separator}<p>Reszta</p>", true, ''],
            'no separator' => ['<p>Treść</p>', false, '<p>Treść</p>'],
            'nested separator' => ["<blockquote><p>A</p>{$separator}</blockquote><p>B</p>", false, '<blockquote><p>A</p></blockquote><p>B</p>'],
        ];
    }

    #[DataProvider('introductions')]
    public function test_introduction_uses_top_level_read_more_separator(string $content, bool $hasReadMore, string $intro): void
    {
        $article = Article::factory()->make(['content' => $content]);

        $this->assertSame($hasReadMore, $article->hasReadMore());
        $this->assertSame($intro, $article->renderIntro());
    }

    public function test_rendered_content_is_sanitized_and_has_no_separator(): void
    {
        $article = Article::factory()->make([
            'content' => '<p>Wstęp</p>'
                .'<div data-type="customBlock" data-config="null" data-id="read_more"></div>'
                .'<p>Reszta<script>alert(1)</script> <a href="javascript:alert(1)">odnośnik</a></p>',
        ]);

        $html = $article->renderRichContent('content');

        $this->assertStringContainsString('<p>Wstęp</p><p>Reszta', $html);
        $this->assertStringContainsString('odnośnik', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_article_without_images_has_no_full_image(): void
    {
        $article = Article::factory()->create()->refresh();

        $this->assertNull($article->images);
        $this->assertNull($article->fullImage());
    }

    public function test_full_image_falls_back_to_intro_image_with_its_own_texts(): void
    {
        Storage::fake('public');
        $article = Article::factory()->create(['images' => [
            'intro_alt' => 'Intro alt',
            'intro_caption' => 'Intro caption',
        ]])->refresh();
        $intro = $this->addImage($article, 'intro_image');

        $image = $article->fullImage();

        $this->assertTrue($intro->is($image));
        $this->assertSame(['alt' => 'Intro alt', 'caption' => 'Intro caption'], $article->imageText($image));
    }

    public function test_full_image_without_caption_does_not_use_intro_caption(): void
    {
        Storage::fake('public');
        $article = Article::factory()->create(['images' => [
            'intro_alt' => 'Intro alt',
            'intro_caption' => 'Intro caption',
            'full_alt' => 'Full alt',
        ]])->refresh();
        $intro = $this->addImage($article, 'intro_image');
        $full = $this->addImage($article, 'full_image');

        $image = $article->fullImage();

        $this->assertTrue($full->is($image));
        $this->assertSame(['alt' => 'Full alt', 'caption' => null], $article->imageText($image));
        $this->assertSame(['alt' => 'Intro alt', 'caption' => 'Intro caption'], $article->imageText($intro));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function imageCollections(): array
    {
        return [
            'intro image' => ['intro_image', 'full_image'],
            'full image' => ['full_image', 'intro_image'],
        ];
    }

    #[DataProvider('imageCollections')]
    public function test_replacing_one_image_keeps_the_other(string $replacedCollection, string $otherCollection): void
    {
        $disk = Storage::fake('public');
        $article = Article::factory()->create();
        $old = $this->addImage($article, $replacedCollection);
        $other = $this->addImage($article, $otherCollection);

        $new = $this->addImage($article, $replacedCollection);
        $article->refresh();

        $this->assertSame([$new->id], $article->getMedia($replacedCollection)->modelKeys());
        $this->assertSame([$other->id], $article->getMedia($otherCollection)->modelKeys());
        $disk->assertMissing($old->getPathRelativeToRoot());
        $disk->assertExists([$new->getPathRelativeToRoot(), $other->getPathRelativeToRoot()]);
    }

    private function addImage(Article $article, string $collection): Media
    {
        return $article
            ->addMedia(UploadedFile::fake()->image('photo.jpg'))
            ->toMediaCollection($collection, 'public');
    }
}
