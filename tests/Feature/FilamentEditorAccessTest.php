<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Database\Seeders\EditorRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FilamentEditorAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
    }

    public function test_editor_manages_content_but_not_other_resources(): void
    {
        $this->seed(EditorRoleSeeder::class);
        $editor = User::factory()->create();
        $editor->assignRole(['panel_user', 'editor']);
        $this->actingAs($editor);

        foreach ([ArticleResource::class, CategoryResource::class] as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();
            $this->get($resource::getUrl('create'))->assertOk();
        }

        foreach ([SeasonResource::class, UserResource::class] as $resource) {
            $this->get($resource::getUrl('index'))->assertForbidden();
        }
    }
}
