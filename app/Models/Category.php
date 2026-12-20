<?php

namespace App\Models;

use App\Actions\RebuildCategoryTree;
use App\Exceptions\CategoryCannotBeDeletedException;
use App\Models\Concerns\HasAuthors;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable(['parent_id', 'name', 'alias', 'description'])]

class Category extends Model
{
    use HasAuthors;

    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Tree columns are filled in by RebuildCategoryTree after the record is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'depth' => 0,
        'path' => '',
        'tree_position' => 0,
    ];

    protected static function booted(): void
    {
        static::deleting(function (Category $category): void {
            if ($category->is_default) {
                throw new CategoryCannotBeDeletedException;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'is_default' => 'boolean',
            'depth' => 'integer',
            'tree_position' => 'integer',
        ];
    }

    /**
     * Saves the category and, when the hierarchy, order or paths may change,
     * rebuilds the stored tree in the same transaction.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $this->assertValidParent();

            $affectsTree = ! $this->exists || $this->isDirty(['parent_id', 'name']);

            if (! parent::save($options)) {
                return false;
            }

            if ($affectsTree) {
                app(RebuildCategoryTree::class)->handle();
                $this->refresh();
            }

            return true;
        });
    }

    /**
     * @return list<int>
     */
    public function descendantIds(): array
    {
        if (! $this->exists) {
            return [];
        }

        $childrenByParent = static::query()
            ->whereNotNull('parent_id')
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');

        $descendantIds = [];
        $pending = [$this->getKey()];

        while ($pending !== []) {
            $parentId = array_pop($pending);

            foreach ($childrenByParent->get($parentId, collect()) as $child) {
                $descendantIds[] = $child->id;
                $pending[] = $child->id;
            }
        }

        return $descendantIds;
    }

    private function assertValidParent(): void
    {
        if ($this->parent_id === null || ! $this->isDirty('parent_id')) {
            return;
        }

        if ($this->is_default) {
            throw new InvalidArgumentException('The default category cannot have a parent.');
        }

        if (in_array($this->parent_id, [$this->getKey(), ...$this->descendantIds()], true)) {
            throw new InvalidArgumentException('A category cannot be moved below itself or its descendant.');
        }
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
