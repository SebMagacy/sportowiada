<?php

namespace Tests\Feature;

use App\Filament\Tables\LocalizedCollationSort;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalizedCollationSortTest extends TestCase
{
    #[DataProvider('collationProvider')]
    public function test_collation_matches_locale(
        string $locale,
        string $expected,
    ): void {
        $this->assertSame(
            $expected,
            LocalizedCollationSort::collationFor($locale),
        );
    }

    public static function collationProvider(): array
    {
        return [
            'polish' => ['pl', 'utf8mb4_polish_ci'],
            'polish region' => ['pl_PL', 'utf8mb4_polish_ci'],
            'polish hyphen' => ['pl-PL', 'utf8mb4_polish_ci'],
            'uppercase' => ['PL', 'utf8mb4_polish_ci'],
            'german' => ['de', 'utf8mb4_german2_ci'],
            'german region' => ['de-DE', 'utf8mb4_german2_ci'],
            'english' => ['en', 'utf8mb4_unicode_ci'],
            'unknown' => ['fr', 'utf8mb4_unicode_ci'],
        ];
    }

    #[DataProvider('directionProvider')]
    public function test_sqlite_sorting(
        string $direction,
        string $expected,
    ): void {
        $query = LocalizedCollationSort::apply(
            User::query(),
            ['last_name', 'first_name'],
            $direction,
        );

        $this->assertSame(
            'select * from "users" order by '
                ."\"last_name\" {$expected}, "
                ."\"first_name\" {$expected}",
            $query->toSql(),
        );
    }

    public static function directionProvider(): array
    {
        return [
            'ascending' => ['asc', 'asc'],
            'descending' => ['desc', 'desc'],
            'uppercase' => ['DESC', 'desc'],
            'invalid' => ['invalid', 'asc'],
            'injection attempt' => ['drop table users', 'asc'],
        ];
    }

    public function test_sorting_callback(): void
    {
        $callback = LocalizedCollationSort::by(['email']);

        $query = $callback(User::query(), 'asc');

        $this->assertSame(
            'select * from "users" order by "email" asc',
            $query->toSql(),
        );
    }
}
