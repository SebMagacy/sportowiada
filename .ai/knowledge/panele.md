# Panele Filament

Zweryfikowano: 2026-12-08 @ 97b0183

## Panel administracyjny

- `AdminPanelProvider`: id `panel`, ścieżka `/admin`, marka „Rogacki”, globalne wyszukiwanie wyłączone. Własne strony logowania, rejestracji i resetu hasła w `app/Filament/Pages`. Logowanie, rejestracja i reset hasła działają tylko w Filamencie, bez osobnych tras Blade. (`app/Providers/Filament/AdminPanelProvider.php`, rozdz. 48–49)
- Publiczna część poza Filamentem: tylko `/` (Blade + Vue) i `POST /logout`. (`routes/web.php`)
- Wspólny pasek list i akcje zbiorcze: `App\Filament\Actions\CatalogBulkActionGroup`, używany we wszystkich zasobach. (rozdz. 43, 45, #29)
- Lista użytkowników: sortowalne kolumny Imię i nazwisko (`last_name`, potem `first_name`, bo `full_name` to akcesor), E-mail i ID. Role bez sortowania, domyślnie `defaultSort('id')`, przy którym żaden nagłówek nie jest oznaczony jako aktywny. Imię i nazwisko oraz E-mail sortuje `LocalizedCollationSort`: na MySQL collation według języka panelu. (`UserResource.php`, `app/Filament/Tables/`, rozdz. 57, #69, #71)

## Motyw

- Oba panele używają `resources/css/filament/panel/theme.css` przez `viteTheme()`. Plik jest wejściem w `vite.config.js`. Zmiana stylów wymaga `npm run build` lub `npm run dev`. (rozdz. 46, #36)

## Język panelu

- Preferencja w `users.panel_locale` (`pl` / `en` / `de`), wybierana w menu użytkownika. Puste pole oznacza język domyślny. (rozdz. 54, #60)
- `SetPanelLocale` działa jako persistent middleware Livewire (`isPersistent: true`). Nie przywraca locale w `finally`, bo Livewire uruchamia persistent middleware przed obsługą komponentu. (rozdz. 54)
- Tłumaczenia tylko w `lang/{pl,en,de}/*.php`. Pliki `lang/*.json` usunięto, żeby tłumaczenia miały jedno źródło. Każdy nowy klucz trzeba dodać we wszystkich trzech językach. (#68)

## Panel Pomoc

- `PomocPanelProvider`: id `pomoc`, ścieżka `/pomoc`, `KnowledgeBasePlugin` (Guava). Panel admin łączy się z nim przez `KnowledgeBaseCompanionPlugin`. (rozdz. 55)
- Artykuły: `docs/pomoc/{pl,en,de}/<id>.md`, tytuł w polu `title`. Pomoc kontekstowa przez `ContextHelpAction::make('<id>')` (akcja `help`), używana w `CreateUser` i `ListUsers`. (`app/Filament/Actions/ContextHelpAction.php`, rozdz. 55–56, #61, #66)
- `catalog-toolbar` przenosi każdą `HelpAction` do kontenera `.catalog-toolbar-end` przy prawej krawędzi paska, za „Działaniami”. Przycisk nie ma własnej klasy CSS. (`resources/views/components/catalog-toolbar.blade.php`, rozdz. 56)
- `ContextHelpAction` ustawia na oknie `autofocus` i `tabindex="-1"`. Bez tego Filament ustawia fokus na „Zamknij” w stopce i przewija artykuł do końca. Klasa okna `catalog-help-modal` daje przyciskom pierścień fokusu `primary-600`. (`app/Filament/Actions/ContextHelpAction.php`, `resources/css/filament.css`, rozdz. 56)
- Artykuł musi istnieć we wszystkich trzech językach. Brak wersji językowej powoduje wyjątek przy budowaniu akcji. (rozdz. 55)
