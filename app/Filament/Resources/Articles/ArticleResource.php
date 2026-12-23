<?php

namespace App\Filament\Resources\Articles;

use App\Enums\ArticleStatus;
use App\Enums\ContentLanguage;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\RichContent\ReadMoreBlock;
use App\Filament\Schemas\Components\AliasInput;
use App\Filament\Schemas\Components\AuthorsSection;
use App\Models\Article;
use App\Models\Category;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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

                AliasInput::make()->unique(),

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

                                            if (ReadMoreBlock::countIn($value) > 1) {
                                                $fail(__('articles.read_more_limit'));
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

                        Tab::make(__('articles.tabs.publishing'))
                            ->columns(2)
                            ->schema([
                                DateTimePicker::make('publish_up')
                                    ->label(__('articles.fields.publish_up'))
                                    ->seconds(false),
                                DateTimePicker::make('publish_down')
                                    ->label(__('articles.fields.publish_down'))
                                    ->seconds(false)
                                    ->after(fn (Get $get): ?string => $get('publish_up'))
                                    ->validationMessages(['after' => __('articles.publish_down_after')]),
                                AuthorsSection::make()
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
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
