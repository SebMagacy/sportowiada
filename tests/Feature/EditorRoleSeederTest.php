<?php

namespace Tests\Feature;

use Database\Seeders\EditorRoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EditorRoleSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_editor_role_with_content_permissions(): void
    {
        $this->seed(EditorRoleSeeder::class);

        $this->assertTrue(Role::query()->where('name', 'panel_user')->exists());
        $this->assertEqualsCanonicalizing([
            'ViewAny:Category', 'View:Category', 'Create:Category', 'Update:Category', 'Delete:Category', 'DeleteAny:Category',
            'ViewAny:Article', 'View:Article', 'Create:Article', 'Update:Article', 'Delete:Article', 'DeleteAny:Article',
        ], Role::findByName('editor', 'web')->permissions->pluck('name')->all());
    }

    public function test_rerun_keeps_permissions_added_by_administrator(): void
    {
        $this->seed(EditorRoleSeeder::class);
        Role::findByName('editor', 'web')->givePermissionTo(Permission::findOrCreate('ViewAny:Season', 'web'));

        $this->seed(EditorRoleSeeder::class);

        $editor = Role::findByName('editor', 'web');
        $this->assertSame(1, Role::query()->where('name', 'editor')->count());
        $this->assertTrue($editor->hasPermissionTo('ViewAny:Season'));
        $this->assertCount(13, $editor->permissions);
    }
}
