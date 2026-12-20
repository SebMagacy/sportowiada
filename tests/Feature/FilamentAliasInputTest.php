<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Disciplines\Pages\CreateDiscipline;
use App\Filament\Resources\Disciplines\Pages\EditDiscipline;
use App\Filament\Schemas\Components\AliasInput;
use App\Models\Category;
use App\Models\Discipline;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\AliasInputTitleForm;
use Tests\TestCase;

class FilamentAliasInputTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
    }

    /**
     * @return array<string, array{class-string, class-string, class-string}>
     */
    public static function resourcePages(): array
    {
        return [
            'categories' => [CreateCategory::class, EditCategory::class, Category::class],
            'disciplines' => [CreateDiscipline::class, EditDiscipline::class, Discipline::class],
        ];
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function createPages(): array
    {
        return [
            'categories' => [CreateCategory::class],
            'disciplines' => [CreateDiscipline::class],
        ];
    }

    #[DataProvider('createPages')]
    public function test_create_follows_source_until_alias_is_changed_manually(string $create): void
    {
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test($create)
            ->fillForm(['name' => 'Sport'])
            ->assertSchemaStateSet(['alias' => 'sport'])
            ->fillForm(['name' => '!!!'])
            ->assertSchemaStateSet(['alias' => 'sport'])
            ->fillForm(['name' => 'Sport lokalny'])
            ->assertSchemaStateSet(['alias' => 'sport-lokalny'])
            ->fillForm(['alias' => 'moj-alias'])
            ->fillForm(['name' => 'Inna nazwa'])
            ->assertSchemaStateSet(['alias' => 'moj-alias']);
    }

    #[DataProvider('createPages')]
    public function test_alias_typed_before_name_is_kept(string $create): void
    {
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test($create)
            ->fillForm(['alias' => 'wlasny'])
            ->fillForm(['name' => 'Piłka nożna'])
            ->assertSchemaStateSet(['alias' => 'wlasny']);
    }

    #[DataProvider('createPages')]
    public function test_regenerate_restores_automatic_alias_and_keeps_it_for_invalid_source(string $create): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $regenerate = TestAction::make('regenerateAlias')->schemaComponent('alias');

        Livewire::test($create)
            ->fillForm(['name' => 'Piłka nożna'])
            ->fillForm(['alias' => 'reczny'])
            ->callAction($regenerate)
            ->assertSchemaStateSet(['alias' => 'pilka-nozna'])
            ->fillForm(['name' => 'Siatkówka'])
            ->assertSchemaStateSet(['alias' => 'siatkowka'])
            ->fillForm(['name' => '!!!'])
            ->callAction($regenerate)
            ->assertSchemaStateSet(['alias' => 'siatkowka']);
    }

    #[DataProvider('resourcePages')]
    public function test_edit_keeps_alias_and_regenerates_it_on_demand(string $create, string $edit, string $model): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $record = $model::factory()->create(['name' => 'Stara nazwa', 'alias' => 'stary-alias']);

        Livewire::test($edit, ['record' => $record->getRouteKey()])
            ->fillForm(['name' => 'Nowa nazwa'])
            ->assertSchemaStateSet(['alias' => 'stary-alias'])
            ->callAction(TestAction::make('regenerateAlias')->schemaComponent('alias'))
            ->assertSchemaStateSet(['alias' => 'nowa-nazwa']);
    }

    public function test_title_can_be_the_source_field(): void
    {
        Livewire::test(AliasInputTitleForm::class)
            ->fillForm(['title' => 'Mecz derbowy'])
            ->assertSchemaStateSet(['alias' => 'mecz-derbowy'])
            ->fillForm(['alias' => 'derby'])
            ->fillForm(['title' => 'Mecz derbowy 2'])
            ->assertSchemaStateSet(['alias' => 'derby'])
            ->callAction(TestAction::make('regenerateAlias')->schemaComponent('alias'))
            ->assertSchemaStateSet(['alias' => 'mecz-derbowy-2']);
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function generatedAliases(): array
    {
        return [
            'polish characters' => ['Piłka nożna Łódź', 'pilka-nozna-lodz'],
            'symbols and spaces' => ['  Sport -- & Zdrowie! ', 'sport-zdrowie'],
            'no valid characters' => ['!!!', ''],
            'empty value' => [null, ''],
            'truncated without trailing hyphen' => [str_repeat('a', 254).' '.str_repeat('b', 50), str_repeat('a', 254)],
        ];
    }

    #[DataProvider('generatedAliases')]
    public function test_generate_converts_text_to_alias(?string $value, string $expected): void
    {
        $this->assertSame($expected, AliasInput::generate($value));
    }
}
