<?php

namespace App\Actions;

use App\Exceptions\CategoryCannotBeDeletedException;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class DeleteCategories
{
    /**
     * Deletes the categories only if none of them is the default category
     * or has subcategories; otherwise nothing is deleted.
     *
     * @param  list<int>  $categoryIds
     */
    public function handle(array $categoryIds): int
    {
        return DB::transaction(function () use ($categoryIds): int {
            $categories = Category::query()
                ->whereKey($categoryIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($categories as $category) {
                Gate::authorize('delete', $category);
            }

            /**
             * Deletes the categories only if none of them is the default category,
             * has subcategories or contains articles; otherwise nothing is deleted.
             *
             * @param  list<int>  $categoryIds
             */
            $hasProtectedCategory = $categories->contains('is_default', true)
                || Category::query()->whereIn('parent_id', $categories->modelKeys())->exists()
                || Article::query()->whereIn('category_id', $categories->modelKeys())->exists();

            if ($hasProtectedCategory) {
                throw new CategoryCannotBeDeletedException;
            }

            foreach ($categories as $category) {
                if (! $category->delete()) {
                    throw new RuntimeException('Category deletion failed.');
                }
            }

            return $categories->count();
        });
    }
}
