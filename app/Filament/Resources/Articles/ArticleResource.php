<?php

namespace App\Filament\Resources\Articles;

use App\Enums\ArticlePublicationState;
use App\Enums\ArticleStatus;
use App\Enums\ContentLanguage;
use App\Filament\Actions\CatalogBulkActionGroup;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\RichContent\ReadMoreBlock;
use App\Filament\Schemas\Components\AliasInput;
use App\Filament\Schemas\Components\AuthorsSection;
use App\Filament\Tables\LocalizedCollationSort;
use App\Models\Article;
use App\Models\Category;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Js;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): string
    {
        return __('panel.navigation.content');
    }

    public static function getPluralModelLabel(): string
    {
        return __('articles.title');
    }

    public static function getModelLabel(): string
    {
        return __('articles.singular');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                AliasInput::source(
                    TextInput::make('title')
                        ->label(__('articles.fields.title'))
                        ->required()
                        ->maxLength(255),
                ),

                AliasInput::make('title')->unique(),

                Tabs::make()
                    ->tabs([
                        Tab::make(__('articles.tabs.content'))
                            ->columns(4)
                            ->schema([
                                RichEditor::make('content')
                                    ->label(__('articles.fields.content'))
                                    ->required()
                                    ->customBlocks([ReadMoreBlock::class])
                                    ->disableToolbarButtons(['attachFiles'])
                                    ->rules([
                                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                            if (blank($value)) {
                                                return;
                                            }

                                            if (ReadMoreBlock::isEmpty($value)) {
                                                $fail('validation.required')->translate();

                                                return;
                                            }

                                            $separatorCount = ReadMoreBlock::countIn($value);

                                            if ($separatorCount > 1) {
                                                $fail(__('articles.read_more_limit'));

                                                return;
                                            }

                                            if ($separatorCount === 1 && ReadMoreBlock::introFrom($value) === null) {
                                                $fail(__('articles.read_more_top_level'));
                                            }
                                        },
                                    ])
                                    ->columnSpan(3),

                                Group::make([
                                    Select::make('status')
                                        ->label(__('articles.fields.status'))
                                        ->options(ArticleStatus::class)
                                        ->default(ArticleStatus::Unpublished)
                                        ->selectablePlaceholder(false)
                                        ->required(),
                                    Select::make('category_id')
                                        ->label(__('articles.fields.category'))
                                        ->relationship('category', 'path', fn (Builder $query): Builder => $query->orderBy('tree_position'))
                                        ->default(fn (): ?int => Category::query()->where('is_default', true)->value('id'))
                                        ->searchable()
                                        ->preload()
                                        ->required(),
                                    Toggle::make('featured')
                                        ->label(__('articles.fields.featured'))
                                        ->default(false),
                                    Select::make('language')
                                        ->label(__('articles.fields.language'))
                                        ->options(ContentLanguage::class)
                                        ->default(ContentLanguage::All)
                                        ->selectablePlaceholder(false)
                                        ->required(),
                                ]),
                            ]),

                        Tab::make(__('articles.tabs.images'))
                            ->columns(2)
                            ->schema([
                                self::imageSection('intro'),
                                self::imageSection('full'),
                            ]),

                        Tab::make(__('articles.tabs.publishing'))
                            ->columns(2)
                            ->schema([
                                DateTimePicker::make('publish_up')
                                    ->label(__('articles.fields.publish_up'))
                                    ->seconds(false),
                                DateTimePicker::make('publish_down')
                                    ->label(__('articles.fields.publish_down'))
                                    ->seconds(false)
                                    ->after('publish_up')
                                    ->validationMessages(['after' => __('articles.publish_down_after')]),
                                AuthorsSection::make()
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Image of the "{$prefix}_image" media collection with its texts from the "images" column.
     */
    private static function imageSection(string $prefix): Section
    {
        $labels = Js::from([
            'labelFileTypeNotAllowed' => __('articles.images.type_not_allowed'),
            'fileValidateTypeLabelExpectedTypes' => __('articles.images.allowed_types'),
        ]);

        $textOfImage = fn (?string $state, Get $get): ?string => filled($get("{$prefix}_image")) ? $state : null;

        return Section::make(__("articles.images.{$prefix}"))
            ->schema([
                SpatieMediaLibraryFileUpload::make("{$prefix}_image")
                    ->label(__('articles.images.file'))
                    ->collection("{$prefix}_image")
                    ->disk('public')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5000)
                    ->imagePreviewHeight('200')
                    ->extraAlpineAttributes([
                        'x-init' => "\$watch('pond', (pond) => pond?.setOptions({$labels}))",
                    ]),
                TextInput::make("images.{$prefix}_alt")
                    ->label(__('articles.images.alt'))
                    ->required(fn (Get $get): bool => filled($get("{$prefix}_image")))
                    ->dehydrateStateUsing($textOfImage),
                TextInput::make("images.{$prefix}_caption")
                    ->label(__('articles.images.caption'))
                    ->dehydrateStateUsing($textOfImage),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->label(__('articles.fields.title'))
                    ->searchable(['title', 'alias'])
                    ->sortable(query: LocalizedCollationSort::by(['title'])),

                TextColumn::make('category.path')
                    ->label(__('articles.fields.category')),

                TextColumn::make('publication_state')
                    ->label(__('articles.fields.publication_state'))
                    ->state(fn (Article $record): ArticlePublicationState => $record->publicationState())
                    ->badge(),

                ToggleColumn::make('featured')
                    ->label(__('articles.fields.featured'))
                    ->disabled(fn (Article $record): bool => ! static::canEdit($record)),

                TextColumn::make('language')
                    ->label(__('articles.fields.language')),

                TextColumn::make('creator.full_name')
                    ->label(__('panel.authors.created_by'))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => LocalizedCollationSort::apply(
                        $query
                            ->leftJoin('users as authors', 'authors.id', '=', 'articles.created_by')
                            ->select('articles.*'),
                        ['authors.last_name', 'authors.first_name'],
                        $direction,
                    )),

                TextColumn::make('updated_at')
                    ->label(__('panel.authors.updated_at'))
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('publication_state')
                    ->label(__('articles.fields.publication_state'))
                    ->options(ArticlePublicationState::class)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->wherePublicationState(ArticlePublicationState::from($data['value']))
                        : $query),

                SelectFilter::make('category_id')
                    ->label(__('articles.fields.category'))
                    ->relationship('category', 'path', fn (Builder $query): Builder => $query->orderBy('tree_position'))
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('featured')
                    ->label(__('articles.fields.featured')),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([10, 20, 50, 100])
            ->defaultPaginationPageOption(20)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                CatalogBulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}
