<?php

namespace App\Filament\Schemas\Components;

use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Shared alias field generated from a source field (name, title).
 * Uniqueness rules are defined by each resource.
 */
class AliasInput
{
    public const string PATTERN = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    public const int MAX_LENGTH = 255;

    /**
     * Alias field with an action regenerating it from the source field.
     */
    public static function make(string $source = 'name', string $name = 'alias'): TextInput
    {
        return TextInput::make($name)
            ->label(__('panel.alias.label'))
            ->required()
            ->maxLength(self::MAX_LENGTH)
            ->regex(self::PATTERN)
            ->helperText(__('panel.alias.help'))
            ->suffixAction(
                Action::make('regenerateAlias')
                    ->label(__('panel.alias.regenerate'))
                    ->tooltip(__('panel.alias.regenerate'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->action(function (Get $get, Set $set) use ($source, $name): void {
                        $alias = self::generate($get($source));

                        if ($alias !== '') {
                            $set($name, $alias);
                            $set($name.'_generated', $alias);
                        }
                    }),
            );
    }

    /**
     * Configures the source field so that it fills the alias while
     * creating a record. The last generated alias is kept in a
     * hidden, non-saved field.
     */
    public static function source(TextInput $field, string $alias = 'alias'): Group
    {
        $generated = $alias.'_generated';

        return Group::make([
            $field
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) use ($alias, $generated): void {
                    $value = self::generate($state);

                    if ($operation !== 'create' || $value === '') {
                        return;
                    }

                    $current = $get($alias);

                    if (blank($current) || $current === $get($generated)) {
                        $set($alias, $value);
                        $set($generated, $value);
                    }
                }),

            Hidden::make($generated)
                ->dehydrated(false),
        ]);
    }

    /**
     * Converts text into an alias: lowercase ASCII, single hyphens,
     * at most MAX_LENGTH characters.
     */
    public static function generate(?string $value): string
    {
        return rtrim(mb_substr(Str::slug($value ?? ''), 0, self::MAX_LENGTH), '-');
    }
}
