<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\ContextHelpAction;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View as BladeView;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }

    public function content(Schema $schema): Schema
    {
        if (! $this->isCatalogEmpty()) {
            return parent::content($schema);
        }

        return $schema
            ->components([
                View::make('filament.users.empty'),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('users.create_title')),
            ContextHelpAction::make('lista-uzytkownikow'),
        ];
    }

    public function isCatalogEmpty(): bool
    {
        return ! UserResource::getEloquentQuery()->exists();
    }
}
