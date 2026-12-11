# Panele Filament

Zweryfikowano: 2026-12-11 @ 8036503 + #76

## Panel administracyjny

- `AdminPanelProvider`: id `panel`, ścieżka `/admin`, marka „Rogacki”, globalne wyszukiwanie wyłączone. Logowanie, rejestracja i reset hasła tylko jako własne strony Filamenta w `app/Filament/Pages`, bez tras Blade. (`app/Providers/Filament/AdminPanelProvider.php`, rozdz. 48–49)
- Publiczna część poza Filamentem: tylko `/` (Blade + Vue) i `POST /logout`. (`routes/web.php`)
- Wspólny pasek list i akcje zbiorcze: `App\Filament\Actions\CatalogBulkActionGroup`, używany we wszystkich zasobach. (rozdz. 43, 45, #29)
- Pasek formularzy wszystkich zasobów (role: trait w klasach Shield): traity w `app/Filament/Resources/Pages/Concerns/`, bez „Usuń” (tylko z list). Po dodaniu edycja przy `canEdit`, inaczej lista. Role bez strony `view`. (rozdz. 58, #74, #76)
- Lista użytkowników: sortowanie po Imię i nazwisko (`last_name`, `first_name`; `full_name` to akcesor), E-mail i ID, domyślnie `defaultSort('id')` bez aktywnego nagłówka. Tekst sortuje `LocalizedCollationSort` (collation MySQL według języka panelu). (`UserResource.php`, `app/Filament/Tables/`, rozdz. 57, #71)

## Motyw

- Oba panele używają `resources/css/filament/panel/theme.css` przez `viteTheme()`. Plik jest wejściem w `vite.config.js`. Zmiana stylów wymaga `npm run build` lub `npm run dev`. (rozdz. 46, #36)

## Język panelu

- Preferencja w `users.panel_locale` (`pl` / `en` / `de`), wybierana w menu użytkownika. Puste pole oznacza język domyślny. (rozdz. 54, #60)
- `SetPanelLocale` działa jako persistent middleware Livewire (`isPersistent: true`). Nie przywraca locale w `finally`, bo Livewire uruchamia persistent middleware przed obsługą komponentu. (rozdz. 54)
- Tłumaczenia tylko w `lang/{pl,en,de}/*.php`. Pliki `lang/*.json` usunięto, żeby tłumaczenia miały jedno źródło. Każdy nowy klucz trzeba dodać we wszystkich trzech językach. (#68)

## Panel Pomoc

- `PomocPanelProvider`: id `pomoc`, ścieżka `/pomoc`, `KnowledgeBasePlugin` (Guava). Panel admin łączy się z nim przez `KnowledgeBaseCompanionPlugin`. (rozdz. 55)
- Artykuły: `docs/pomoc/{pl,en,de}/<id>.md`, tytuł w `title`. Pomoc przez `ContextHelpAction::make(?string)` (akcja `help`) na listach i w formularzach z paskiem. Brak artykułu w bieżącym języku lub `null` → ukryta akcja. (rozdz. 55–56, 58, #74)
- `catalog-toolbar` przenosi każdą `HelpAction` do kontenera `.catalog-toolbar-end` przy prawej krawędzi paska, za „Działaniami”. Przycisk nie ma własnej klasy CSS. (`resources/views/components/catalog-toolbar.blade.php`, rozdz. 56)
- `ContextHelpAction` ustawia na oknie `autofocus` i `tabindex="-1"`; bez tego fokus trafia na „Zamknij” w stopce i artykuł przewija się do końca. Klasa `catalog-help-modal` daje przyciskom fokus `primary-600`. (`resources/css/filament.css`, rozdz. 56)
- Artykuł musi istnieć w trzech językach; brak wersji ukrywa przycisk w tym języku. Zgodność plików PL/EN/DE sprawdza `ContextHelpActionTest`. (rozdz. 58, #74)
