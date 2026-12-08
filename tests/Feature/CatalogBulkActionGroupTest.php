<?php

namespace Tests\Feature;

use App\Filament\Actions\CatalogBulkActionGroup;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogBulkActionGroupTest extends TestCase
{
    #[TestWith(['pl', 'Działania'])]
    #[TestWith(['en', 'Actions'])]
    #[TestWith(['de', 'Aktionen'])]
    public function test_label_uses_current_language(string $locale, string $label): void
    {
        app()->setLocale($locale);

        $this->assertSame($label, CatalogBulkActionGroup::make([])->getLabel());
    }
}
