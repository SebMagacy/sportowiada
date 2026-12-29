<?php

namespace App\Models;

use App\Enums\ArticlePublicationState;
use App\Enums\ArticleStatus;
use App\Enums\ContentLanguage;
use App\Filament\RichContent\ReadMoreBlock;
use App\Models\Concerns\HasAuthors;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['category_id', 'title', 'alias', 'content', 'images', 'status', 'featured', 'publish_up', 'publish_down', 'language'])]
class Article extends Model implements HasMedia
{
    use HasAuthors;

    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    use InteractsWithMedia;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ArticleStatus::Unpublished->value,
        'featured' => false,
        'language' => ContentLanguage::All->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'images' => 'array',
            'status' => ArticleStatus::class,
            'featured' => 'boolean',
            'publish_up' => 'datetime',
            'publish_down' => 'datetime',
            'language' => ContentLanguage::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('intro_image')
            ->singleFile();

        $this->addMediaCollection('full_image')
            ->singleFile();
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function hasReadMore(): bool
    {
        return ReadMoreBlock::countIn($this->content) > 0;
    }

    /**
     * Introduction for article lists: content before the separator, the whole content without one.
     */
    public function introContent(): string
    {
        return ReadMoreBlock::introFrom($this->content) ?? $this->content;
    }

    /**
     * Image for the full article view: the full image, the intro image without one.
     */
    public function fullImage(): ?Media
    {
        return $this->getFirstMedia('full_image') ?? $this->getFirstMedia('intro_image');
    }

    /**
     * Texts of the given image, chosen by its collection, never taken from the other image.
     *
     * @return array{alt: ?string, caption: ?string}
     */
    public function imageText(Media $image): array
    {
        $prefix = $image->collection_name === 'full_image' ? 'full' : 'intro';

        return [
            'alt' => $this->images["{$prefix}_alt"] ?? null,
            'caption' => $this->images["{$prefix}_caption"] ?? null,
        ];
    }

    /**
     * Publication state derived from the status and publication dates.
     * Must stay consistent with wherePublicationState().
     */
    public function publicationState(?CarbonInterface $at = null): ArticlePublicationState
    {
        $at ??= now();

        if ($this->status === ArticleStatus::Unpublished) {
            return ArticlePublicationState::Unpublished;
        }

        if ($this->publish_up?->greaterThan($at)) {
            return ArticlePublicationState::Scheduled;
        }

        if ($this->publish_down?->lessThanOrEqualTo($at)) {
            return ArticlePublicationState::Expired;
        }

        return ArticlePublicationState::Published;
    }

    /**
     * Limits the query to articles in the given publication state.
     * The only SQL definition of the states; public visibility uses ArticlePublicationState::Published.
     *
     * @param  Builder<Article>  $query
     */
    #[Scope]
    protected function wherePublicationState(Builder $query, ArticlePublicationState $state, ?CarbonInterface $at = null): void
    {
        $at = CarbonImmutable::instance($at ?? now())->setTimezone(config('app.timezone'));

        if ($state === ArticlePublicationState::Unpublished) {
            $query->where('status', ArticleStatus::Unpublished);

            return;
        }

        $query->where('status', ArticleStatus::Published);

        if ($state === ArticlePublicationState::Scheduled) {
            $query->where('publish_up', '>', $at);

            return;
        }

        $query->where(fn (Builder $query): Builder => $query->whereNull('publish_up')->orWhere('publish_up', '<=', $at));

        if ($state === ArticlePublicationState::Expired) {
            $query->where('publish_down', '<=', $at);
        } else {
            $query->where(fn (Builder $query): Builder => $query->whereNull('publish_down')->orWhere('publish_down', '>', $at));
        }
    }
}
