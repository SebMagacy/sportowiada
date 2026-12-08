<?php

namespace App\Filament\Tables;

use Closure;
use Illuminate\Database\Eloquent\Builder;

final class LocalizedCollationSort
{
    /**
     * @param  list<string>  $columns
     */
    public static function by(array $columns): Closure
    {
        return fn (Builder $query, string $direction): Builder => self::apply($query, $columns, $direction);
    }

    /**
     * @param  list<string>  $columns
     */
    public static function apply(
        Builder $query,
        array $columns,
        string $direction,
    ): Builder {
        $direction = strtolower($direction) === 'desc'
            ? 'desc'
            : 'asc';

        $driver = $query->getModel()->getConnection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($columns as $column) {
                $query->orderBy($column, $direction);
            }

            return $query;
        }

        $grammar = $query->getQuery()->getGrammar();
        $collation = self::collationFor(app()->getLocale());

        foreach ($columns as $column) {
            $column = $grammar->wrap($column);

            $query->orderByRaw(
                "{$column} collate {$collation} {$direction}"
            );
        }

        return $query;
    }

    public static function collationFor(string $locale): string
    {
        $language = str($locale)
            ->replace('-', '_')
            ->before('_')
            ->lower()
            ->toString();

        return match ($language) {
            'pl' => 'utf8mb4_polish_ci',
            'de' => 'utf8mb4_german2_ci',
            default => 'utf8mb4_unicode_ci',
        };
    }
}
