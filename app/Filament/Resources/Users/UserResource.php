<?php

namespace App\Filament\Resources\Users;

use App\Filament\Actions\AssignUserRolesAction;
use App\Filament\Actions\CatalogBulkActionGroup;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Tables\LocalizedCollationSort;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

    public static function getModelLabel(): string
    {
        return __('users.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('users.plural_model_label');
    }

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
                TextColumn::make('full_name')
                    ->label(__('users.full_name'))
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(
                        query: LocalizedCollationSort::by([
                            'last_name',
                            'first_name',
                        ]),
                    ),

                TextColumn::make('email')
                    ->label(__('users.email'))
                    ->searchable()
                    ->sortable(
                        query: LocalizedCollationSort::by(['email']),
                    ),

                TextColumn::make('roles.name')
                    ->label(__('users.roles'))
                    ->badge()
                    ->placeholder(__('users.no_roles')),

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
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
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
