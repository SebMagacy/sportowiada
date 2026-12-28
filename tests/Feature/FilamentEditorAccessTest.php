<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Disciplines\DisciplineResource;
use App\Filament\Resources\Leagues\LeagueResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Article;
use App\Models\User;
use Database\Seeders\EditorRoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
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

        foreach ([
            DisciplineResource::class,
            LeagueResource::class,
            SeasonResource::class,
            UserResource::class,
            RoleResource::class,
        ] as $resource) {
            $this->get($resource::getUrl('index'))->assertForbidden();
        }
    }

    public function test_editor_updates_and_deletes_article(): void
    {
        $this->seed(EditorRoleSeeder::class);
        $editor = User::factory()->create();
        $editor->assignRole(['panel_user', 'editor']);
        $this->actingAs($editor);
        $article = Article::factory()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['title' => 'Poprawiony tytuł'])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Poprawiony tytuł', $article->refresh()->title);

        Livewire::test(ListArticles::class)
            ->selectTableRecords([$article->id])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertModelMissing($article);
    }

    public function test_editor_can_open_help_panel(): void
    {
        $this->seed(EditorRoleSeeder::class);
        $editor = User::factory()->create();
        $editor->assignRole(['panel_user', 'editor']);

        $this->actingAs($editor)
            ->followingRedirects()
            ->get('/pomoc')
            ->assertOk();
    }

    public function test_editor_role_alone_does_not_open_panel(): void
    {
        $this->seed(EditorRoleSeeder::class);
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $this->actingAs($editor)
            ->get(ArticleResource::getUrl('index'))
            ->assertForbidden();
    }
}
