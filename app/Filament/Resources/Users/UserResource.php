<?php

namespace App\Filament\Resources\Users;

use App\Filament\Actions\AssignUserRolesAction;
use App\Filament\Actions\CatalogBulkActionGroup;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'użytkownik';

    protected static ?string $pluralModelLabel = 'Użytkownicy';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_name')
                    ->label(__('users.first_name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('last_name')
                    ->label(__('users.last_name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label(__('users.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectable()
            ->columns([
                TextColumn::make('name')
                    ->label('Nazwa')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable(),

                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->placeholder('Brak ról'),

                TextColumn::make('id')
                    ->label('ID'),
            ])
            ->defaultSort('id')
            ->recordActions([
                AssignUserRolesAction::make(),
            ])
            ->toolbarActions([
                CatalogBulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading(__('users.delete_selected_title')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
        ];
    }
}
