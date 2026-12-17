<?php

namespace App\Filament\Schemas\Components;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

/**
 * Read-only "Information" section of edit forms for models using HasAuthors.
 */
class AuthorsSection
{
    public static function make(): Section
    {
        return Section::make(__('panel.authors.heading'))
            ->schema([
                TextEntry::make('creator.full_name')
                    ->label(__('panel.authors.created_by'))
                    ->placeholder('—'),
                TextEntry::make('created_at')
                    ->label(__('panel.authors.created_at'))
                    ->dateTime()
                    ->placeholder('—'),
                TextEntry::make('updater.full_name')
                    ->label(__('panel.authors.updated_by'))
                    ->placeholder('—'),
                TextEntry::make('updated_at')
                    ->label(__('panel.authors.updated_at'))
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->columns(2)
            ->visibleOn('edit');
    }
}
