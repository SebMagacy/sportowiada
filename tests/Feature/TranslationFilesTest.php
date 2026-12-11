<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationFilesTest extends TestCase
{
    /** @var array<int, string> */
    private const array LOCALES = ['pl', 'en', 'de'];

    public function test_every_translation_file_exists_in_all_panel_languages(): void
    {
        $fileNames = collect(self::LOCALES)
            ->flatMap(fn (string $locale): array => array_map('basename', File::glob(lang_path("{$locale}/*.php"))))
            ->unique()
            ->values();

        $this->assertNotEmpty($fileNames);

        foreach (self::LOCALES as $locale) {
            foreach ($fileNames as $fileName) {
                $this->assertFileExists(lang_path("{$locale}/{$fileName}"));
            }
        }
    }

    public function test_translation_files_have_the_same_filled_keys_in_all_panel_languages(): void
    {
        foreach (File::glob(lang_path('pl/*.php')) as $polishFile) {
            $fileName = basename($polishFile);
            $polishKeys = array_keys(Arr::dot(File::getRequire($polishFile)));

            foreach (self::LOCALES as $locale) {
                $path = lang_path("{$locale}/{$fileName}");
                $this->assertFileExists($path);

                $translations = Arr::dot(File::getRequire($path));
                $emptyKeys = array_keys(array_filter(
                    $translations,
                    fn (mixed $translation): bool => is_string($translation) && trim($translation) === '',
                ));

                $this->assertEqualsCanonicalizing($polishKeys, array_keys($translations), "{$locale}/{$fileName}");
                $this->assertSame([], $emptyKeys, "{$locale}/{$fileName}");
            }
        }
    }
}
