<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentCategoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
    }

    public function test_guest_and_regular_user_cannot_open_category_pages(): void
    {
        $category = Category::factory()->create();

        foreach (['index', 'create', 'edit'] as $page) {
            $this->get(CategoryResource::getUrl($page, ['record' => $category]))
                ->assertRedirect(route('filament.panel.auth.login'));
        }

        $this->actingAs(User::factory()->create());

        foreach (['index', 'create', 'edit'] as $page) {
            $this->get(CategoryResource::getUrl($page, ['record' => $category]))->assertForbidden();
        }
    }

    public function test_admin_sees_categories_in_content_navigation_group(): void
    {
        $this->signInAdmin();
        $category = Category::factory()->create();

        $this->get(CategoryResource::getUrl('index'))
            ->assertOk()
            ->assertSeeText('Treści')
            ->assertSeeText('Kategorie');
        $this->get(CategoryResource::getUrl('create'))->assertOk();
        $this->get(CategoryResource::getUrl('edit', ['record' => $category]))->assertOk();
    }

    public function test_list_shows_tree_with_indentation_by_default(): void
    {
        $this->signInAdmin();
        [$alfa, $child, $default, $zeta] = $this->createTree();

        Livewire::test(ListCategories::class)
            ->assertCanSeeTableRecords([$alfa, $child, $default, $zeta], inOrder: true)
            ->assertSee('padding-inline-start: 1.5rem', false)
            ->assertDontSeeText('Alfa / Beta');
    }

    public function test_search_by_name_or_alias_shows_category_path(): void
    {
        $this->signInAdmin();
        [$alfa, $child, $default, $zeta] = $this->createTree();

        Livewire::test(ListCategories::class)
            ->searchTable('Beta')
            ->assertCanSeeTableRecords([$child])
            ->assertCanNotSeeTableRecords([$alfa, $default, $zeta])
            ->assertSeeText('Alfa / Beta')
            ->searchTable('zeta-alias')
            ->assertCanSeeTableRecords([$zeta])
            ->assertCanNotSeeTableRecords([$child]);
    }

    public function test_sorting_by_name_is_flat_and_shows_paths(): void
    {
        $this->signInAdmin();
        [$alfa, $child, $default, $zeta] = $this->createTree();

        Livewire::test(ListCategories::class)
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords([$zeta, $default, $child, $alfa], inOrder: true)
            ->assertSeeText('Alfa / Beta');
    }

    public function test_list_sorts_by_author_modification_date_and_id(): void
    {
        $adam = User::factory()->create(['first_name' => 'Adam', 'last_name' => 'Zieliński']);
        $ewa = User::factory()->create(['first_name' => 'Ewa', 'last_name' => 'Adamska']);
        $this->actingAs($adam);
        $first = Category::factory()->create(['updated_at' => now()->subDay()]);
        $this->actingAs($ewa);
        $second = Category::factory()->create(['updated_at' => now()]);
        $this->signInAdmin();

        Livewire::test(ListCategories::class)
            ->sortTable('creator.full_name')
            ->assertCanSeeTableRecords([$second, $first], inOrder: true)
            ->sortTable('updated_at', 'desc')
            ->assertCanSeeTableRecords([$second, $first], inOrder: true)
            ->sortTable('id', 'desc')
            ->assertCanSeeTableRecords([$second, $first], inOrder: true)
            ->assertSeeText('Ewa Adamska');
    }

    public function test_list_shows_dates_in_warsaw_time(): void
    {
        $this->signInAdmin();
        Category::factory()->create(['updated_at' => '2026-07-01 22:30:00']);

        Livewire::test(ListCategories::class)
            ->assertSeeText('00:30:00')
            ->assertDontSeeText('22:30:00');
    }

    public function test_list_offers_agreed_page_sizes(): void
    {
        $this->signInAdmin();

        $table = Livewire::test(ListCategories::class)->instance()->getTable();

        $this->assertSame([10, 20, 50, 100], $table->getPaginationPageOptions());
        $this->assertSame(20, $table->getDefaultPaginationPageOption());
    }

    public function test_create_generates_alias_and_records_author(): void
    {
        $admin = $this->signInAdmin();
        $parent = Category::factory()->create(['name' => 'Sport', 'alias' => 'sport']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Piłka nożna'])
            ->assertSchemaStateSet(['alias' => 'pilka-nozna'])
            ->fillForm(['parent_id' => $parent->id])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', [
            'name' => 'Piłka nożna',
            'alias' => 'pilka-nozna',
            'parent_id' => $parent->id,
            'path' => 'Sport / Piłka nożna',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
    }

    public function test_alias_must_be_unique_within_parent_only(): void
    {
        $this->signInAdmin();
        $parent = Category::factory()->create(['name' => 'Sport', 'alias' => 'sport']);
        Category::factory()->create(['name' => 'Wyniki', 'alias' => 'wyniki']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Wyniki 2', 'alias' => 'wyniki'])
            ->callAction('create')
            ->assertHasFormErrors(['alias' => 'unique']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Wyniki 2', 'alias' => 'wyniki', 'parent_id' => $parent->id])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['alias' => 'wyniki', 'parent_id' => $parent->id]);
    }

    public function test_category_cannot_be_moved_below_its_descendant(): void
    {
        $this->signInAdmin();
        $parent = Category::factory()->create(['name' => 'Rodzic', 'alias' => 'rodzic']);
        $child = Category::factory()->childOf($parent)->create(['name' => 'Dziecko', 'alias' => 'dziecko']);

        Livewire::test(EditCategory::class, ['record' => $parent->getRouteKey()])
            ->fillForm(['parent_id' => $child->id])
            ->callAction('save')
            ->assertHasFormErrors(['parent_id']);

        $this->assertNull($parent->refresh()->parent_id);
    }

    public function test_edit_form_shows_read_only_author_information(): void
    {
        $author = User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Autorska']);
        $this->actingAs($author);
        $category = Category::factory()->create();
        $editor = $this->signInAdmin();
        $editor->update(['first_name' => 'Edward', 'last_name' => 'Edytor']);
        $category->update(['description' => 'Zmiana']);
        app()->setLocale('pl');

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->assertSeeText(['Informacje', 'Autor', 'Anna Autorska', 'Utworzono', 'Zmodyfikował', 'Edward Edytor', 'Data modyfikacji']);

        Livewire::test(EditCategory::class, ['record' => Category::query()->where('is_default', true)->sole()->getRouteKey()])
            ->assertSeeText('—');

        Livewire::test(CreateCategory::class)
            ->assertDontSeeText('Informacje');
    }

    public function test_default_category_has_no_parent_field(): void
    {
        $this->signInAdmin();
        $default = Category::query()->where('is_default', true)->sole();

        Livewire::test(EditCategory::class, ['record' => $default->getRouteKey()])
            ->assertFormFieldHidden('parent_id')
            ->fillForm(['name' => 'Inne'])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Inne', $default->refresh()->name);
    }

    public function test_bulk_delete_removes_selected_leaf_categories(): void
    {
        $this->signInAdmin();
        $selected = Category::factory()->count(2)->create();
        $remaining = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->selectTableRecords($selected->modelKeys())
            ->callAction(TestAction::make('delete')->table()->bulk())
            ->assertNotified();

        foreach ($selected as $category) {
            $this->assertModelMissing($category);
        }
        $this->assertModelExists($remaining);
    }

    public function test_bulk_delete_with_protected_category_deletes_nothing(): void
    {
        $this->signInAdmin();
        $default = Category::query()->where('is_default', true)->sole();
        $parent = Category::factory()->create();
        Category::factory()->childOf($parent)->create();
        $withArticle = Category::factory()->create();
        Article::factory()->for($withArticle)->create();
        $leaf = Category::factory()->create();

        foreach ([$default, $parent, $withArticle] as $protected) {
            Livewire::test(ListCategories::class)
                ->selectTableRecords([$leaf->id, $protected->id])
                ->callAction(TestAction::make('delete')->table()->bulk())
                ->assertNotified(__('categories.bulk_delete_blocked_title'));

            $this->assertModelExists($protected);
            $this->assertModelExists($leaf);
        }
    }

    public function test_read_only_user_cannot_create_or_delete(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('panel_user', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('ViewAny:Category', 'web'));
        $this->actingAs($user);

        Livewire::test(ListCategories::class)
            ->assertOk()
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('delete')->table()->bulk());

        $this->get(CategoryResource::getUrl('create'))->assertForbidden();
    }

    /**
     * @return array{0: Category, 1: Category, 2: Category, 3: Category}
     */
    private function createTree(): array
    {
        $alfa = Category::factory()->create(['name' => 'Alfa', 'alias' => 'alfa']);
        $child = Category::factory()->childOf($alfa)->create(['name' => 'Beta', 'alias' => 'beta']);
        $zeta = Category::factory()->create(['name' => 'Zeta', 'alias' => 'zeta-alias']);
        $default = Category::query()->where('is_default', true)->sole();

        return [$alfa, $child, $default, $zeta];
    }

    private function signInAdmin(): User
    {
        $admin = $this->createPanelAdministrator();
        $this->actingAs($admin);

        return $admin;
    }
}
