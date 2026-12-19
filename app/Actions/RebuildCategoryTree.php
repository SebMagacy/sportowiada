<?php

namespace App\Actions;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Recomputes the stored tree order of categories: depth, path and position,
 * alphabetically within each parent. Must run inside a database transaction.
 */
class RebuildCategoryTree
{
    public const string PATH_SEPARATOR = ' / ';

    private int $position = 0;

    public function handle(): void
    {
        $categories = Category::query()
            ->orderBy('name')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'parent_id', 'name', 'depth', 'path', 'tree_position']);

        $this->position = 0;
        $this->visit($categories->groupBy(fn (Category $category): int => $category->parent_id ?? 0)->all(), 0, 0, null);

        if ($this->position !== $categories->count()) {
            throw new LogicException('Category tree contains a cycle.');
        }
    }

    /**
     * @param  array<array-key, iterable<int, Category>>  $childrenByParent
     */
    private function visit(array $childrenByParent, int $parentKey, int $depth, ?string $parentPath): void
    {
        foreach ($childrenByParent[$parentKey] ?? [] as $category) {
            $values = [
                'depth' => $depth,
                'path' => $parentPath === null ? $category->name : $parentPath.self::PATH_SEPARATOR.$category->name,
                'tree_position' => ++$this->position,
            ];

            if ($category->depth !== $values['depth'] || $category->path !== $values['path'] || $category->tree_position !== $values['tree_position']) {
                DB::table('categories')->where('id', $category->id)->update($values);
            }

            $this->visit($childrenByParent, $category->id, $depth + 1, $values['path']);
        }
    }
}
