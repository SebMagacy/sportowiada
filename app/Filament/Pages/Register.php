<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class Register extends BaseRegister
{
    protected ?bool $hasDatabaseTransactions = true;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): User
    {
        $user = User::create($data);

        $user->assignRole(Role::findOrCreate('user', 'web'));

        return $user;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')
                ->label(__('users.first_name'))
                ->required()
                ->maxLength(255)
                ->autofocus()
                ->rule('string'),
            TextInput::make('last_name')
                ->label(__('users.last_name'))
                ->required()
                ->maxLength(255)
                ->rule('string'),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        $component = parent::getPasswordFormComponent();

        if ($component instanceof TextInput) {
            $component->helperText(__('auth.password_hint', ['min' => 15]));
        }

        return $component;
    }
}
