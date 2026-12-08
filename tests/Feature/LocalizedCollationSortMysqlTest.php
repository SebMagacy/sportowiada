<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Tables\LocalizedCollationSort;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('mysql')]
class LocalizedCollationSortMysqlTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('mysql', config('database.default'));

        $this->assertSame(
            'sportowiada_test_a1b2',
            DB::connection()->getDatabaseName(),
        );
    }

    #[DataProvider('directionProvider')]
    public function test_polish_sorting(
        string $direction,
        array $expected,
    ): void {
        app()->setLocale('pl');

        foreach (['Żak', 'Łukasik', 'Zieliński', 'Lis', 'Źrebak', 'Nowak', 'Zając'] as $name) {
            User::factory()->create(['last_name' => $name]);
        }

        $actual = LocalizedCollationSort::apply(
            User::query(),
            ['last_name'],
            $direction,
        )->pluck('last_name')->all();

        $this->assertSame($expected, $actual);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function directionProvider(): array
    {
        $ascending = [
            'Lis',
            'Łukasik',
            'Nowak',
            'Zając',
            'Zieliński',
            'Źrebak',
            'Żak',
        ];

        return [
            'ascending' => ['asc', $ascending],
            'descending' => ['desc', array_reverse($ascending)],
        ];
    }

    public function test_german_sorting(): void
    {
        app()->setLocale('de');

        foreach (['Müller', 'Muller', 'Mueller'] as $name) {
            User::factory()->create(['last_name' => $name]);
        }

        $actual = LocalizedCollationSort::apply(
            User::query(),
            ['last_name'],
            'asc',
        )->orderBy('id')->pluck('last_name')->all();

        $this->assertSame(
            ['Müller', 'Mueller', 'Muller'],
            $actual,
        );
    }

    public function test_english_sorting(): void
    {
        app()->setLocale('en');

        foreach (['Smith', 'Brown', 'Adams'] as $name) {
            User::factory()->create(['last_name' => $name]);
        }

        $actual = LocalizedCollationSort::apply(
            User::query(),
            ['last_name'],
            'asc',
        )->pluck('last_name')->all();

        $this->assertSame(
            ['Adams', 'Brown', 'Smith'],
            $actual,
        );
    }

    public function test_user_list_sorts_full_name_in_polish_order(): void
    {
        app()->setLocale('pl');

        $administrator = $this->createPanelAdministrator();
        $administrator->update([
            'first_name' => 'Jan',
            'last_name' => 'Żak',
        ]);

        $sowa = User::factory()->create(['last_name' => 'Sowa']);
        $sliwa = User::factory()->create(['last_name' => 'Śliwa']);
        $czarnecki = User::factory()->create(['last_name' => 'Czarnecki']);
        $cwik = User::factory()->create(['last_name' => 'Ćwik']);

        $this->actingAs($administrator);
        Filament::setCurrentPanel('panel');

        Livewire::test(ListUsers::class)
            ->sortTable('full_name')
            ->assertCanSeeTableRecords(
                [$czarnecki, $cwik, $sowa, $sliwa, $administrator],
                inOrder: true,
            );
    }
}
