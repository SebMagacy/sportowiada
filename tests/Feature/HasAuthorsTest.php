<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HasAuthorsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authenticated_user_becomes_author_and_editor_of_new_record(): void
    {
        $author = User::factory()->create();
        $this->actingAs($author);

        $category = Category::factory()->create();

        $this->assertSame($author->id, $category->created_by);
        $this->assertSame($author->id, $category->updated_by);
        $this->assertTrue($category->creator->is($author));
    }

    public function test_update_changes_only_editor(): void
    {
        $author = User::factory()->create();
        $editor = User::factory()->create();
        $this->actingAs($author);
        $category = Category::factory()->create();

        $this->actingAs($editor);
        $category->update(['description' => 'Nowy opis']);

        $category->refresh();
        $this->assertSame($author->id, $category->created_by);
        $this->assertSame($editor->id, $category->updated_by);
        $this->assertTrue($category->updater->is($editor));
    }

    public function test_record_created_without_authenticated_user_has_no_author(): void
    {
        $category = Category::factory()->create();

        $this->assertNull($category->created_by);
        $this->assertNull($category->updated_by);
    }
}
