<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('mysql')]
class CategoryPathMysqlTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('mysql', config('database.default'));

        $this->assertSame(
            'sportowiada_test_a1b2',
            DB::connection()->getDatabaseName(),
        );
    }

    public function test_deep_branch_with_long_names_can_be_created_renamed_and_moved(): void
    {
        $parent = null;

        foreach (range(1, 8) as $level) {
            $parent = Category::factory()->create([
                'name' => str_pad((string) $level, 255, 'x'),
                'alias' => 'poziom-'.$level,
                'parent_id' => $parent?->id,
            ]);
        }

        $this->assertSame(8 * 255 + 7 * 3, mb_strlen($parent->path));

        $root = Category::query()->where('alias', 'poziom-1')->sole();
        $root->update(['name' => str_pad('Z', 255, 'y')]);

        $newRoot = Category::factory()->create(['name' => str_pad('A', 255, 'a'), 'alias' => 'nowy']);
        $root->update(['parent_id' => $newRoot->id]);

        $this->assertSame(9 * 255 + 8 * 3, mb_strlen($parent->refresh()->path));
        $this->assertSame(8, $parent->depth);
    }
}
