<?php

namespace App\Filament\Resources\Categories;

use App\Actions\DeleteCategories;
use App\Exceptions\CategoryCannotBeDeletedException;
use App\Filament\Actions\CatalogBulkActionGroup;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Schemas\Components\AuthorsSection;
use App\Filament\Tables\LocalizedCollationSort;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string
    {
        return __('panel.navigation.content');
    }

    public static function getPluralModelLabel(): string
    {
        return __('categories.title');
    }

    public static function getModelLabel(): string
    {
        return __('categories.singular');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('categories.name'))
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                        if ($operation === 'create' && blank($get('alias'))) {
                            $set('alias', Str::slug($state ?? ''));
                        }
                    }),

                TextInput::make('alias')
                    ->label(__('categories.alias'))
                    ->required()
                    ->maxLength(255)
                    ->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')
                    ->unique(modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('parent_key', $get('parent_id') ?? 0))
                    ->helperText(__('categories.alias_help')),

                Select::make('parent_id')
                    ->label(__('categories.parent'))
                    ->placeholder(__('categories.parent_placeholder'))
                    ->relationship(
                        'parent',
                        'path',
                        modifyQueryUsing: fn (Builder $query, ?Category $record): Builder => $query
                            ->when($record, fn (Builder $query, Category $record): Builder => $query->whereKeyNot([$record->getKey(), ...$record->descendantIds()]))
                            ->orderBy('tree_position'),
                    )
                    ->searchable()
                    ->preload()
                    ->live()
                    ->hidden(fn (?Category $record): bool => (bool) $record?->is_default),

                Textarea::make('description')
                    ->label(__('categories.description'))
                    ->rows(4),

                AuthorsSection::make(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('categories.name'))
                    ->formatStateUsing(fn (Category $record, ListCategories $livewire): HtmlString|string => self::isTreeView($livewire)
                        ? new HtmlString('<span style="padding-inline-start: '.($record->depth * 1.5).'rem">'.e($record->name).'</span>')
                        : $record->path)
                    ->searchable()
                    ->sortable(query: LocalizedCollationSort::by(['name'])),

                TextColumn::make('alias')
                    ->label(__('categories.alias'))
                    ->searchable(),

                TextColumn::make('creator.full_name')
                    ->label(__('categories.author'))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => LocalizedCollationSort::apply(
                        $query
                            ->leftJoin('users as authors', 'authors.id', '=', 'categories.created_by')
                            ->select('categories.*'),
                        ['authors.last_name', 'authors.first_name'],
                        $direction,
                    )),

                TextColumn::make('updated_at')
                    ->label(__('categories.updated_at'))
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('tree_position'))
            ->paginated([10, 20, 50, 100])
            ->defaultPaginationPageOption(20)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                CatalogBulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(function (
                            DeleteBulkAction $action,
                            Collection $records,
                            DeleteCategories $deleteCategories,
                        ): void {
                            try {
                                $action->reportBulkProcessingSuccessfulRecordsCount(
                                    $deleteCategories->handle($records->modelKeys()),
                                );
                            } catch (CategoryCannotBeDeletedException) {
                                Notification::make()
                                    ->title(__('categories.bulk_delete_blocked_title'))
                                    ->body(__('categories.bulk_delete_blocked_body'))
                                    ->danger()
                                    ->send();

                                $action->halt();
                            }
                        }),
                ]),
            ]);
    }

    /**
     * The hierarchy is shown with indentation only in the default tree order;
     * searching or sorting by a column shows the full category path instead.
     */
    private static function isTreeView(ListCategories $livewire): bool
    {
        return blank($livewire->getTableSearch()) && blank($livewire->getTableSortColumn());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
