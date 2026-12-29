# Środowisko

Zweryfikowano: 2026-12-29 @ 83ac621 + #109, #46 (część)

## Lokalnie

- Windows, WAMP, PHP 8.5 (`C:/wamp64/bin/php/php8.5.12/php.exe`). Adres: `https://sportowiada.local`. (`php artisan about`, `docs/00-kontekst-projektu.md` §4)
- Baza: MySQL `sportowiada`. Cache, sesje i kolejka w bazie, poczta w logu (`storage/logs`). (`php artisan about`, rozdz. 03–04)
- `.env` nie czytaj. Parametry odczytuj przez `php artisan about`.

## Testy

- PHPUnit, SQLite `:memory:` (`phpunit.xml`).
- Grupa `mysql`: `phpunit.xml` ją pomija, `phpunit.mysql.xml` uruchamia tylko ją na MySQL, w bazie `sportowiada_test_a1b2`: `vendor/bin/phpunit --configuration=phpunit.mysql.xml`. Test dodatkowo sprawdza bazę w `beforeRefreshingDatabase()`. (`tests/Feature/LocalizedCollationSortMysqlTest.php`, #71)
- Lokalnie uruchamiaj plik lub `--filter`. Pełny zestaw z `XDEBUG_MODE=off` ok. 3,5 min, z Xdebugiem ok. 20 min i przerywa się awarią procesu PHP (#78). Na GitHubie ok. 1 min: workflow `tests-trial.yml`, ręcznie (`gh workflow run tests-trial.yml --ref <gałąź>`, kod musi być wypchnięty).
- Testy kompilują widoki do `storage/framework/testing/views` (`VIEW_COMPILED_PATH` w `phpunit*.xml`). `view:clear` go nie czyści: po aktualizacji pakietów `rm -rf storage/framework/testing/views`. Po `view:cache` najpierw `view:clear`. Uruchamiaj testy z katalogu projektu. (#106)
- `Tests\TestCase::createApplication()` przerywa test przy cache konfiguracji, środowisku innym niż `testing` lub bazie innej niż SQLite `:memory:` i MySQL `sportowiada_test_<hex>`. Bazę sprawdza, bo zmienne `DB_*` z powłoki mają pierwszeństwo przed `phpunit.xml`. Działa po bootstrapie aplikacji, przed traitami, więc nie chroni zapytań ze startu providerów. (`tests/Feature/TestEnvironmentGuardTest.php`, #109)
- CI przy pushu: `audyt.yml` sprawdza PSR-4, kolizje wielkości liter w nazwach plików i odwołania do widoków. (`.github/workflows/`)
- `XDEBUG_MODE=off` wielokrotnie przyspiesza testy (#66). Codex ustawia ją w `.codex/config.toml`. W PowerShell: `$env:XDEBUG_MODE='off'; php artisan test --compact <plik>`.
- `DeleteDisciplinesConcurrencyTest` jest pomijany na SQLite. Wymaga MySQL i bazy `sportowiada_test_<hex>`, np.:
  `DB_CONNECTION=mysql DB_DATABASE=sportowiada_test_a1b2 php artisan test --compact tests/Feature/DeleteDisciplinesConcurrencyTest.php` (rozdz. 47)
- Testy persistent middleware Livewire wymagają prawdziwych żądań HTTP ze snapshotem, nie `Livewire::test()`. Wzór: `tests/Feature/FilamentPanelLocaleTest.php`. (rozdz. 54)

## Jakość

- Pint: `vendor/bin/pint --dirty --format agent`.
- PHPStan (Larastan, poziom 5, `app`): `vendor/bin/phpstan analyse --memory-limit=1G`. (`phpstan.neon`)
- GrumPHP uruchamia PHPStan w hooku commita (limit 512M). Błąd startu aplikacji przerywa commit. (`grumphp.yml`, rozdz. 48)

## Frontend

- Wejścia Vite: `resources/css/app.css`, motyw panelu. Brak zmian w UI: `npm run build`. (`vite.config.js`, rozdz. 46)
- Strona publiczna: Blade w `<x-site-layout>`, treść w `prose`, bez JS. (#46)
