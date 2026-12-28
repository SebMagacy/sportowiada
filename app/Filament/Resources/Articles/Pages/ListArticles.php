<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View as BladeView;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    public function isCatalogEmpty(): bool
    {
        return ! ArticleResource::getEloquentQuery()->exists();
    }

    public function content(Schema $schema): Schema
    {
        if (! $this->isCatalogEmpty()) {
            return parent::content($schema);
        }

        return $schema
            ->components([
                View::make('filament.articles.empty')
                    ->viewData([
                        'canCreate' => ArticleResource::canCreate(),
                        'createUrl' => ArticleResource::getUrl('create'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('articles.create_title'))
                ->hidden(fn (): bool => $this->isCatalogEmpty()),
        ];
    }

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
