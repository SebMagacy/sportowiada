# Środowisko

Zweryfikowano: 2026-12-29 @ f966b80 + #106 (część)

## Lokalnie

- Windows, WAMP, PHP 8.5 (`C:/wamp64/bin/php/php8.5.12/php.exe`). Adres: `https://sportowiada.local`. (`php artisan about`, `docs/00-kontekst-projektu.md` §4)
- Baza: MySQL `sportowiada`. Cache, sesje i kolejka w bazie, poczta w logu (`storage/logs`). (`php artisan about`, rozdz. 03–04)
- `.env` nie czytaj. Parametry odczytuj przez `php artisan about`.

## Testy

- PHPUnit, SQLite `:memory:` (`phpunit.xml`). Domyślne testy nie dotykają lokalnego MySQL.
- Grupa `mysql`: `phpunit.xml` ją pomija, `phpunit.mysql.xml` uruchamia tylko ją na MySQL, w bazie `sportowiada_test_a1b2`: `vendor/bin/phpunit --configuration=phpunit.mysql.xml`. Test sprawdza połączenie i nazwę bazy w `beforeRefreshingDatabase()`, zanim `RefreshDatabase` ją wyczyści. (`tests/Feature/LocalizedCollationSortMysqlTest.php`, #71)
- Lokalnie uruchamiaj plik lub `--filter`. Pełny zestaw z `XDEBUG_MODE=off` ok. 3,5 min, z Xdebugiem ok. 20 min i przerywa się awarią procesu PHP (#78). Na GitHubie ok. 1 min: workflow `tests-trial.yml`, ręcznie (`gh workflow run tests-trial.yml --ref <gałąź>`, kod musi być wypchnięty). Pełny zestaw tylko przed PR lub na prośbę.
- Testy kompilują widoki do `storage/framework/testing/views` (`VIEW_COMPILED_PATH` w `phpunit*.xml`), bo wspólny katalog na Linuksie daje błąd witryny `touch(): Utime failed`. `view:clear` go nie czyści: po aktualizacji pakietów `rm -rf storage/framework/testing/views`. Uruchamiaj testy z katalogu projektu. Po `config:cache`, `view:cache` lub `optimize` najpierw `php artisan config:clear` i `view:clear` (pulapki.md). (#106)
- CI przy pushu: `audyt.yml` sprawdza PSR-4, kolizje wielkości liter w nazwach plików i odwołania do widoków. Linux rozróżnia wielkość liter, Windows nie. (`.github/workflows/`)
- Lokalny PHP ma `xdebug.mode=develop`, co spowalnia testy. Z `XDEBUG_MODE=off` są wielokrotnie szybsze (#66). Codex ustawia zmienną w `.codex/config.toml`. W PowerShell: `$env:XDEBUG_MODE='off'; php artisan test --compact <plik>`.
- `DeleteDisciplinesConcurrencyTest` jest pomijany na SQLite. Wymaga MySQL i bazy `sportowiada_test_<hex>`, np.:
  `DB_CONNECTION=mysql DB_DATABASE=sportowiada_test_a1b2 php artisan test --compact tests/Feature/DeleteDisciplinesConcurrencyTest.php` (rozdz. 47)
- Testy persistent middleware Livewire wymagają prawdziwych żądań HTTP ze snapshotem, nie `Livewire::test()`. Wzór: `tests/Feature/FilamentPanelLocaleTest.php`. (rozdz. 54)

## Jakość

- Pint: `vendor/bin/pint --dirty --format agent`.
- PHPStan (Larastan, poziom 5, `app`): `vendor/bin/phpstan analyse --memory-limit=1G`. (`phpstan.neon`)
- GrumPHP uruchamia PHPStan w hooku commita (limit 512M). Błąd startu aplikacji przerywa commit. (`grumphp.yml`, rozdz. 48)

## Frontend

- Wejścia Vite: `resources/css/app.css`, `resources/js/app.js`, motyw panelu. Brak zmian w UI: sprawdź `npm run build` lub `npm run dev`. (`vite.config.js`, rozdz. 46)
- Strona publiczna: Vue 3. (`package.json`, rozdz. 07)
