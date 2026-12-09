<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ActionTranslationsTest extends TestCase
{
    public function test_action_labels_are_complete_in_all_panel_languages(): void
    {
        $labels = fn (string $locale): array => File::getRequire(lang_path("{$locale}/actions.php"));

        $polishKeys = array_keys($labels('pl'));

        $this->assertNotEmpty($polishKeys);

        foreach (['pl', 'en', 'de'] as $locale) {
            $this->assertEqualsCanonicalizing($polishKeys, array_keys($labels($locale)), $locale);
            $this->assertNotContains('', $labels($locale), $locale);
        }
    }
}
