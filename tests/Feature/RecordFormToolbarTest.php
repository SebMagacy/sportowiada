<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Disciplines\DisciplineResource;
use App\Filament\Resources\Disciplines\Pages\CreateDiscipline;
use App\Filament\Resources\Disciplines\Pages\EditDiscipline;
use App\Filament\Resources\Leagues\LeagueResource;
use App\Filament\Resources\Leagues\Pages\CreateLeague;
use App\Filament\Resources\Leagues\Pages\EditLeague;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Seasons\Pages\CreateSeason;
use App\Filament\Resources\Seasons\Pages\EditSeason;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Discipline;
use App\Models\League;
use App\Models\Season;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RecordFormToolbarTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
        $this->actingAs($this->createPanelAdministrator());
    }

    /**
     * @param  class-string  $page
     * @param  class-string  $resource
     */
    #[DataProvider('createPages')]
    public function test_create_page_shows_standard_toolbar(string $page, string $resource): void
    {
        $this->assertStandardToolbar(Livewire::test($page), $resource, 'apply', ['create', 'createAnother']);
    }

    /**
     * @return array<string, array{0: class-string, 1: class-string}>
     */
    public static function createPages(): array
    {
        return [
            'disciplines' => [CreateDiscipline::class, DisciplineResource::class],
            'leagues' => [CreateLeague::class, LeagueResource::class],
            'seasons' => [CreateSeason::class, SeasonResource::class],
            'categories' => [CreateCategory::class, CategoryResource::class],
            'articles' => [CreateArticle::class, ArticleResource::class],
        ];
    }

    /**
     * @param  class-string  $page
     * @param  class-string  $resource
     * @param  class-string<Model>  $model
     */
    #[DataProvider('editPages')]
    public function test_edit_page_shows_standard_toolbar(string $page, string $resource, string $model): void
    {
        $record = $model::factory()->create();

        $this->assertStandardToolbar(
            Livewire::test($page, ['record' => $record->getRouteKey()]),
            $resource,
            'save',
            ['saveAndClose', 'saveAndCreateAnother'],
        );
    }

    /**
     * @return array<string, array{0: class-string, 1: class-string, 2: class-string<Model>}>
     */
    public static function editPages(): array
    {
        return [
            'disciplines' => [EditDiscipline::class, DisciplineResource::class, Discipline::class],
            'leagues' => [EditLeague::class, LeagueResource::class, League::class],
            'seasons' => [EditSeason::class, SeasonResource::class, Season::class],
            'categories' => [EditCategory::class, CategoryResource::class, Category::class],
            'articles' => [EditArticle::class, ArticleResource::class, Article::class],
        ];
    }

    public function test_league_create_save_variants_follow_standard_redirects(): void
    {
        $discipline = Discipline::factory()->create();
        $data = fn (string $name): array => ['name' => $name, 'discipline_id' => $discipline->id];

        $apply = Livewire::test(CreateLeague::class)
            ->fillForm($data('Liga Zastosuj'))
            ->callAction('apply')
            ->assertHasNoFormErrors();
        $apply->assertRedirect(LeagueResource::getUrl('edit', ['record' => League::where('name', 'Liga Zastosuj')->sole()]));

        Livewire::test(CreateLeague::class)
            ->fillForm($data('Liga Zamknij'))
            ->callAction('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(LeagueResource::getUrl('index'));

        Livewire::test(CreateLeague::class)
            ->fillForm($data('Liga Następna'))
            ->callAction('createAnother')
            ->assertHasNoFormErrors()
            ->assertNoRedirect()
            ->assertFormSet(['name' => null]);

        $this->assertDatabaseCount('leagues', 3);
    }

    public function test_league_edit_save_variants_follow_standard_redirects(): void
    {
        $league = League::factory()->create(['name' => 'Liga przed zmianą']);
        $edit = fn () => Livewire::test(EditLeague::class, ['record' => $league->getRouteKey()]);

        $edit()->fillForm(['name' => 'Liga Zastosuj'])
            ->callAction('save')
            ->assertHasNoFormErrors()
            ->assertNoRedirect();
        $this->assertSame('Liga Zastosuj', $league->fresh()->name);

        $edit()->fillForm(['name' => 'Liga Zamknij'])
            ->callAction('saveAndClose')
            ->assertHasNoFormErrors()
            ->assertRedirect(LeagueResource::getUrl('index'));
        $this->assertSame('Liga Zamknij', $league->fresh()->name);

        $edit()->fillForm(['name' => 'Liga Następna'])
            ->callAction('saveAndCreateAnother')
            ->assertHasNoFormErrors()
            ->assertRedirect(LeagueResource::getUrl('create'));
        $this->assertSame('Liga Następna', $league->fresh()->name);
    }

    public function test_role_pages_show_standard_toolbar(): void
    {
        $role = Role::findOrCreate('match_editor', 'web');

        $this->assertStandardToolbar(Livewire::test(CreateRole::class), RoleResource::class, 'apply', ['create', 'createAnother']);
        $this->assertStandardToolbar(
            Livewire::test(EditRole::class, ['record' => $role->getRouteKey()]),
            RoleResource::class,
            'save',
            ['saveAndClose', 'saveAndCreateAnother'],
        );
    }

    /**
     * @param  class-string  $resource
     * @param  array<string>  $saveOptions
     */
    private function assertStandardToolbar(Testable $page, string $resource, string $apply, array $saveOptions): void
    {
        $page
            ->assertActionHasUrl('cancel', $resource::getUrl('index'))
            ->assertActionHasColor('cancel', 'danger')
            ->assertActionDoesNotExist('delete')
            ->assertDontSee('fi-sc-actions', false);

        [$applyAction, $saveOptionsGroup, $close, $help] = $page->instance()->getCachedHeaderActions();

        $this->assertSame($apply, $applyAction->getName());
        $this->assertInstanceOf(ActionGroup::class, $saveOptionsGroup);
        $this->assertSame(
            $saveOptions,
            array_map(fn (Action $action): string => $action->getName(), $saveOptionsGroup->getActions()),
        );
        $this->assertSame(['cancel', 'help'], [$close->getName(), $help->getName()]);
    }
}
