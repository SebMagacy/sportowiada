<?php

namespace Tests\Feature;

use App\Actions\RebuildCategoryTree;
use App\Exceptions\CategoryCannotBeDeletedException;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class CategoryTreeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_default_category_exists_as_root(): void
    {
        $default = Category::query()->where('is_default', true)->sole();

        $this->assertSame('Bez kategorii', $default->name);
        $this->assertSame('bez-kategorii', $default->alias);
        $this->assertNull($default->parent_id);
        $this->assertSame('Bez kategorii', $default->path);
    }

    public function test_tree_is_ordered_alphabetically_within_parent(): void
    {
        $zeta = Category::factory()->create(['name' => 'Zeta', 'alias' => 'zeta']);
        $alfa = Category::factory()->create(['name' => 'Alfa', 'alias' => 'alfa']);
        Category::factory()->childOf($alfa)->create(['name' => 'Beta', 'alias' => 'beta']);
        Category::factory()->childOf($alfa)->create(['name' => 'Aaa', 'alias' => 'aaa']);
        Category::factory()->childOf($zeta)->create(['name' => 'Alfa', 'alias' => 'alfa']);

        $this->assertSame([
            [0, 'Alfa'],
            [1, 'Alfa / Aaa'],
            [1, 'Alfa / Beta'],
            [0, 'Bez kategorii'],
            [0, 'Zeta'],
            [1, 'Zeta / Alfa'],
        ], $this->tree());
    }

    public function test_moving_and_renaming_parent_updates_whole_branch(): void
    {
        $sport = Category::factory()->create(['name' => 'Sport', 'alias' => 'sport']);
        $football = Category::factory()->childOf($sport)->create(['name' => 'Piłka nożna', 'alias' => 'pilka-nozna']);
        Category::factory()->childOf($football)->create(['name' => 'Ekstraklasa', 'alias' => 'ekstraklasa']);
        $news = Category::factory()->create(['name' => 'Aktualności', 'alias' => 'aktualnosci']);

        $football->update(['parent_id' => $news->id]);
        $news->update(['name' => 'Wiadomości']);

        $this->assertSame([
            [0, 'Bez kategorii'],
            [0, 'Sport'],
            [0, 'Wiadomości'],
            [1, 'Wiadomości / Piłka nożna'],
            [2, 'Wiadomości / Piłka nożna / Ekstraklasa'],
        ], $this->tree());
    }

    public function test_fields_without_effect_on_tree_do_not_rebuild_it(): void
    {
        $category = Category::factory()->create();

        $this->mock(RebuildCategoryTree::class)->shouldNotReceive('handle');

        $category->update(['alias' => 'nowy-alias', 'description' => 'Opis']);

        $this->assertSame('nowy-alias', $category->refresh()->alias);
    }

    public function test_category_cannot_be_moved_below_itself_or_descendant(): void
    {
        $parent = Category::factory()->create(['name' => 'Rodzic', 'alias' => 'rodzic']);
        $child = Category::factory()->childOf($parent)->create(['name' => 'Dziecko', 'alias' => 'dziecko']);

        foreach ([$parent->id, $child->id] as $newParentId) {
            try {
                $parent->refresh()->update(['parent_id' => $newParentId]);
                $this->fail('Invalid parent was accepted.');
            } catch (InvalidArgumentException) {
                $this->assertNull($parent->refresh()->parent_id);
            }
        }
    }

    public function test_default_category_cannot_have_parent(): void
    {
        $parent = Category::factory()->create();
        $default = Category::query()->where('is_default', true)->sole();

        $this->expectException(InvalidArgumentException::class);

        $default->update(['parent_id' => $parent->id]);
    }

    public function test_default_category_cannot_be_deleted_directly(): void
    {
        $default = Category::query()->where('is_default', true)->sole();

        try {
            $default->delete();
            $this->fail('Default category was deleted.');
        } catch (CategoryCannotBeDeletedException) {
            $this->assertModelExists($default);
        }
    }

    public function test_failed_rebuild_rolls_back_structure_change(): void
    {
        $parent = Category::factory()->create(['name' => 'Rodzic', 'alias' => 'rodzic']);
        $category = Category::factory()->create(['name' => 'Kategoria', 'alias' => 'kategoria']);

        $this->mock(RebuildCategoryTree::class)
            ->shouldReceive('handle')
            ->andThrow(new RuntimeException('Rebuild failed.'));

        try {
            $category->update(['parent_id' => $parent->id]);
            $this->fail('Rebuild failure was not propagated.');
        } catch (RuntimeException) {
            $this->assertDatabaseHas('categories', ['id' => $category->id, 'parent_id' => null, 'path' => 'Kategoria']);
        }
    }

    public function test_alias_is_unique_within_parent_in_database(): void
    {
        $first = Category::factory()->create(['name' => 'Pierwsza', 'alias' => 'wspolny']);
        Category::factory()->childOf($first)->create(['name' => 'Podkategoria', 'alias' => 'wspolny']);

        $this->expectException(QueryException::class);

        Category::factory()->create(['name' => 'Druga', 'alias' => 'wspolny']);
    }

    /**
     * @return list<array{0: int, 1: string}>
     */
    private function tree(): array
    {
        return Category::query()
            ->orderBy('tree_position')
            ->get()
            ->map(fn (Category $category): array => [$category->depth, $category->path])
            ->all();
    }
}
