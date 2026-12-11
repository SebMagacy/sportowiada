# 58. Wspólny pasek akcji formularzy i pomoc kontekstowa — issue #74

## Cel

Formularze dodawania i edycji wszystkich zasobów panelu mają jeden pasek akcji nad formularzem: Zastosuj, przycisk „Opcje zapisu” z menu (Zapisz i zamknij, Zapisz i dodaj następny), Zamknij oraz Pomoc po prawej stronie. Usuwanie rekordów odbywa się wyłącznie z poziomu list. Pomoc kontekstowa jest obsługiwana centralnie i ukrywana, gdy artykuł nie istnieje. Zakres, decyzje i kryteria akceptacji zapisano w [zgłoszeniu #74](https://github.com/SebMagacy/sportowiada/issues/74).

## Wykonane kroki

1. Aktualizacja zgłoszenia #74 o zaakceptowane decyzje i utworzenie gałęzi `74-pasek-akcji-formularzy`.
2. Centralizacja pomocy kontekstowej w `ContextHelpAction`.
3. Rejestracja pomocy na wszystkich listach.
4. Wspólne tłumaczenia akcji formularzy.
5. Traity wspólnego paska akcji formularzy.
6. Migracja formularzy użytkowników.
7. Test pomocy brakującej tylko w bieżącym języku.
8. Ostrzeżenie o niezapisanych zmianach.
9. Migracja formularzy dyscyplin.
10. Migracja formularzy lig.
11. Migracja formularzy sezonów.
12. Migracja formularzy ról i jawne przekierowanie po dodaniu.
13. Pełna weryfikacja przed PR.

## Pomoc kontekstowa bez artykułu

Wcześniej [ContextHelpAction.php](../app/Filament/Actions/ContextHelpAction.php) przekazywał identyfikator artykułu do `HelpAction::forDocumentable()`. Gdy artykułu brakowało w bieżącym języku, Guava zgłaszała wyjątek i strona się nie otwierała.

Teraz metoda `make(?string $article): Action` sama sprawdza artykuł:

```php
$documentable = $article === null
    ? null
    : KnowledgeBase::model()::query()->find(self::PANEL_ID.'.'.$article);

if ($documentable === null) {
    return Action::make('help')->hidden();
}

return HelpAction::forDocumentable($documentable, self::PANEL_ID)
```

- `KnowledgeBase::model()` zwraca model Guavy z artykułami z `docs/pomoc/<język>`. `find()` wykonuje to samo wyszukiwanie co Guava, ale przy braku wyniku zwraca `null` zamiast zgłaszać wyjątek.
- Znaleziony artykuł trafia do `forDocumentable()` jako gotowy obiekt, więc Guava nie wyszukuje go ponownie.
- Brak artykułu albo `null` daje ukrytą zwykłą akcję o nazwie `help`. Strony nie sprawdzają dostępności pomocy, tylko podają identyfikator artykułu. Po dodaniu artykułu przycisk pojawi się bez zmian w kodzie.
- `catalog-toolbar` przenosi na prawą stronę tylko `HelpAction`. Ukryta zwykła akcja trafia do lewej grupy, ale się nie wyświetla.
- Konfiguracja okna (`generic()`, fokus, klasa `catalog-help-modal`) pozostała bez zmian.

Wyjątek pilnował wcześniej kompletności tłumaczeń. Teraz brak wersji językowej ukryłby przycisk tylko w jednym języku, dlatego test sprawdza, że katalogi `docs/pomoc/pl`, `en` i `de` zawierają te same pliki.

Model artykułów Guavy (`FlatfileNode`) to model Sushi. Przy uruchomieniu wczytuje do pamięci artykuły z katalogu bieżącego języka. Na język zapasowy przechodzi tylko wtedy, gdy brakuje całego katalogu, a nie pojedynczego pliku. Test `test_article_missing_only_in_current_language_builds_hidden_help_action` sprawdza to na tymczasowym katalogu poza repozytorium:

- w `en/` jest artykuł, w `pl/` go brakuje;
- w języku `en` powstaje `HelpAction`, co potwierdza, że fixture działa;
- w języku `pl` akcja `help` jest ukryta, bez wyjątku i bez wersji angielskiej.

Po zmianie języka test wywołuje `Model::clearBootedModels()`, żeby Sushi wczytał artykuły ponownie. W `tearDown()` przywraca ścieżkę dokumentacji, język i stan modeli oraz usuwa katalog tymczasowy.

## Pomoc na listach

Każda lista rejestruje pomoc w `getHeaderActions()` za akcją dodawania, z jawnym identyfikatorem artykułu:

| Lista | Identyfikator | Artykuł |
| --- | --- | --- |
| `ListUsers` | `lista-uzytkownikow` | jest |
| `ListDisciplines` | `lista-dyscyplin` | brak |
| `ListLeagues` | `lista-lig` | brak |
| `ListSeasons` | `lista-sezonow` | brak |
| `ListRoles` | `lista-rol` | brak |

Bez artykułu przycisk jest ukryty. Po dodaniu pliku `docs/pomoc/{pl,en,de}/<identyfikator>.md` przycisk pojawi się bez zmian w kodzie.

## Wspólne tłumaczenia akcji

Etykiety paska akcji są w `lang/{pl,en,de}/actions.php`, wspólnym dla wszystkich zasobów i neutralnym względem rodzaju rekordu:

| Klucz | PL | EN | DE |
| --- | --- | --- | --- |
| `apply` | Zastosuj | Apply | Übernehmen |
| `save_and_close` | Zapisz i zamknij | Save and close | Speichern und schließen |
| `save_options` | Opcje zapisu | Save options | Speicheroptionen |
| `save_and_create_another` | Zapisz i dodaj następny | Save and add another | Speichern und neu anlegen |
| `close` | Zamknij | Close | Schließen |

`CreateUser` korzysta już z kluczy `actions.*`, a odpowiadające im klucze usunięto z `users.php`. Przycisk dawniej opisany jako „Zapisz” ma teraz etykietę „Zastosuj”. Klucz `close` wykorzysta wspólny pasek akcji w kolejnym kroku.

`ActionTranslationsTest` czyta pliki `actions.php` bezpośrednio przez `File::getRequire()`, a nie przez `__()`. Przy brakującym kluczu `__()` podstawiłby tekst z języka zapasowego i test fałszywie by przeszedł.

## Traity paska akcji

Pasek buduje trzy traity w `app/Filament/Resources/Pages/Concerns/`. Wybrano traity zamiast klas bazowych, ponieważ strony ról dziedziczą po klasach Filament Shield.

| Trait | Odpowiedzialność |
| --- | --- |
| `HasRecordFormToolbar` | `catalog-header`, brak akcji pod formularzem, kolejność przycisków, przycisk „Opcje zapisu” z menu (wygląd jak przycisk akcji na liście: szary, ikona `EllipsisVertical`), Zamknij → lista, Pomoc, przekierowanie po zapisie |
| `HasCreateRecordToolbar` | Zastosuj (`apply`); w menu: Zapisz i zamknij (`create`), Zapisz i dodaj następny (`createAnother`, natywnie czyści formularz) |
| `HasEditRecordToolbar` | Zastosuj (`save`); w menu: Zapisz i zamknij (`saveAndClose`), Zapisz i dodaj następny (`saveAndCreateAnother`, przekierowuje do dodawania, widoczne z uprawnieniem `canCreate()`) |

Strona dodaje jeden trait i podaje identyfikator artykułu w `getHelpArticle()`.

Filament zapewnia samodzielnie:

- zapis, walidację, transakcję i powiadomienia (`create()`, `save()`, `createAnother()`);
- brak przekierowania po „Zastosuj” w edycji;
- działanie klawisza Enter jak „Zastosuj”, ponieważ `wire:submit` formularza wywołuje te same metody;
- skróty `mod+s` (Zastosuj) i `mod+shift+s` (Zapisz i dodaj następny).

Własny kod obejmuje tylko:

- układ paska;
- „Zamknij”, które zawsze prowadzi na listę, zamiast natywnego `history.back()`;
- „Zapisz i zamknij” oraz „Zapisz i dodaj następny” w edycji;
- przekierowanie po dodaniu rekordu (`HasCreateRecordToolbar::getRedirectUrl()`).

Przekierowanie po dodaniu jest zapisane jawnie: najpierw `$redirectAfterSavePage` (np. lista po „Zapisz i zamknij”), potem edycja, gdy `canEdit($record)`, a w pozostałych przypadkach lista. Wcześniej trait korzystał z natywnego `CreateRecord::getRedirectUrl()`. Natywna metoda wybiera jednak stronę `view`, jeśli zasób ją ma, przed edycją. Role dziedziczą po Shieldzie stronę `ViewRole`, więc „Zastosuj” i Enter otwierałyby podgląd zamiast edycji.

Metoda `saveAndRedirectTo($page, $save)` ustawia `$redirectAfterSavePage` (`index` albo `create`) na czas zapisu i zeruje ją w `finally`, więc błąd walidacji nie zmienia zachowania kolejnego „Zastosuj”. Adres powstaje przez `static::getResource()::getUrl()`, bo `getResourceUrl()` na stronie edycji dokleja parametr `record`. `getRedirectUrl()` jest w traitach szczegółowych, ponieważ przy dodawaniu zwraca `string`, a przy edycji `?string`.

Metoda zdefiniowana w klasie strony ma pierwszeństwo przed metodą traitu. Dlatego przy migracji usuwa się ze stron własne `getHeader()`, `getHeaderActions()` i `getRedirectUrl()`.

Akcje wywołują metody strony przez closure, np. `->action(fn () => $this->create())`. Zapis `->action('create')` z nazwą metody działa tylko jako `wire:click` w przeglądarce. W testach `callAction()` niczego by wtedy nie wywołało.

## Formularze użytkowników

`CreateUser` i `EditUser` są wzorcem migracji:

- `CreateUser` używa `HasCreateRecordToolbar`. Własne `getHeader()`, `getHeaderActions()`, `getFormActions()` i `getRedirectUrl()` oraz flagę `$redirectToEdit` usunięto. Logika domenowa pozostała: hasło, rola, autorzy, link do ustawienia hasła i powiadomienie.
- `EditUser` używa `HasEditRecordToolbar`. Akcję „Usuń” usunięto; użytkowników usuwa się z listy przez `DeleteBulkAction` z uprawnieniem `DeleteAny:User` (testy w `FilamentUserTest`).
- Strony podają artykuły pomocy `dodawanie-uzytkownika` i `edycja-uzytkownika`. Drugi artykuł nie istnieje, więc przycisk w edycji jest ukryty.
- Zmiana zachowania: „Zastosuj” przy dodawaniu jest widoczne także bez uprawnienia do edycji. Po utworzeniu rekordu przekierowuje wtedy na listę.

Testy:

| Test | Sprawdza |
| --- | --- |
| `test_toolbar_shows_standard_actions_without_form_actions` (dodawanie i edycja) | kolejność: Zastosuj, „Opcje zapisu” z dwiema pozycjami, `cancel`, `help`; etykiety; Zamknij w kolorze `danger` z adresem listy; brak `delete` i brak `fi-sc-actions` pod formularzem |
| `test_save_and_create_another_saves_and_opens_create_form`, `…_is_hidden_without_create_permission` (edycja) | zapis i przejście do dodawania; ukrycie bez uprawnienia do dodawania |
| `test_apply_after_failed_save_and_close_opens_edit_form` / `…_stays_on_edit_form` | nieudane „Zapisz i zamknij”, potem poprawne „Zastosuj”: flaga została wyzerowana |
| `test_form_submit_works_like_apply` | Enter (`create()`) przekierowuje do edycji |
| `test_apply_without_update_permission_creates_account_and_returns_to_list` | brak uprawnienia do edycji → lista |
| `test_apply_saves_and_stays_on_edit_form`, `test_save_and_close_saves_and_returns_to_list` | warianty zapisu w edycji |

Brak klasy `fi-sc-actions` potwierdza brak dolnych przycisków. Tymczasowy test potwierdził, że niezmigrowana strona `EditLeague` tę klasę renderuje, więc asercja nie przechodzi na pusto.

## Formularze dyscyplin

`CreateDiscipline` i `EditDiscipline` używają traitów paska i podają artykuły `dodawanie-dyscypliny` oraz `edycja-dyscypliny`. Usunięto z nich `getHeader()`, przekierowanie na listę po dodaniu i akcję „Usuń”.

Dyscypliny usuwa się wyłącznie z listy przez `DeleteBulkAction`, który korzysta z `DeleteDisciplines`. Blokada usuwania dyscypliny używanej przez ligi i jej komunikaty działają bez zmian. Klucze `disciplines.delete_blocked_title` i `delete_blocked_body` należały tylko do usuniętej akcji w edycji, dlatego je usunięto. Lista korzysta z kluczy `bulk_delete_blocked_*`.

Zmiany w `FilamentDisciplineTest`:

- usuwanie rekordu z mediami i plikiem sprawdza teraz lista;
- usunięto testy usuwania z edycji: odmowę z ligą po polsku i angielsku pokrywa `test_bulk_delete_preserves_mixed_selection_and_media`, a uprawnienia `test_bulk_delete_requires_individual_delete_permission…`;
- test nieprzechwytywania niezwiązanego błędu bazy obejmuje tylko listę.

Nowy `RecordFormToolbarTest` sprawdza pasek wszystkich zmigrowanych zasobów przez data provider: kolejność akcji, pozycje menu „Opcje zapisu”, „Zamknij” na listę w kolorze `danger`, brak `delete` i brak przycisków pod formularzem. Warianty zapisu i przekierowań sprawdzają testy użytkowników, ponieważ pochodzą z tych samych traitów.

## Formularze lig

`CreateLeague` i `EditLeague` używają traitów paska i podają artykuły `dodawanie-ligi` oraz `edycja-ligi`. Usunięto z nich `getHeader()`, akcję „Usuń” i `EditLeague::getRedirectUrl()`. To przekierowanie prowadziło po każdym zapisie na listę, co jest sprzeczne z zachowaniem „Zastosuj”.

Zmiany w `FilamentLeagueTest`:

- zapis w edycji (`save`) nie przekierowuje;
- testy potwierdzenia, anulowania i potwierdzonego usuwania działają na liście (`DeleteBulkAction`): ligę usuwa się dopiero po potwierdzeniu, a jej dyscyplina zostaje.

Okno potwierdzenia akcji Filament 5 renderuje jako osobny fragment Livewire (`action-modals`), a nie w głównym HTML strony. Dlatego test sprawdza przycisk „Anuluj” przez `assertMountedActionModalSee()`, a nie `assertSeeText()`.

`RecordFormToolbarTest` obejmuje pasek lig i wszystkie warianty zapisu z przekierowaniami:

| Akcja | Dodawanie | Edycja |
| --- | --- | --- |
| Zastosuj | edycja nowej ligi | bez przekierowania |
| Zapisz i zamknij | lista | lista |
| Zapisz i dodaj następny | bez przekierowania, wyczyszczony formularz | formularz dodawania |

## Formularze sezonów

`CreateSeason` i `EditSeason` używają traitów paska i podają artykuły `dodawanie-sezonu` oraz `edycja-sezonu`. Usunięto z nich `getHeader()`, stałe przekierowanie na listę po dodaniu i akcję „Usuń”.

Zmiany w `FilamentSeasonTest`:

- test dodawania z powrotem na listę wywołuje akcję „Zapisz i zamknij” (`callAction('create')`);
- usunięto test usuwania z edycji. Usuwanie z listy, autoryzację, anulowanie i ponowną próbę sprawdzają testy `DeleteBulkAction`.

`RecordFormToolbarTest` sprawdza pasek sezonów, w tym brak akcji `delete` w edycji. Pełnych wariantów zapisu nie powielono, bo sprawdzają je testy lig i użytkowników tych samych traitów.

## Formularze ról

`CreateRole` i `EditRole` nadal dziedziczą po klasach Filament Shield. Dodają trait paska i artykuły `dodawanie-roli` oraz `edycja-roli`. Hooki Shielda zapisujące uprawnienia (`mutateFormDataBeforeCreate/Save`, `afterCreate`, `afterSave`) działają bez zmian. Shieldowa akcja „Usuń” z `getActions()` zniknęła, ponieważ trait nadpisuje `getHeaderActions()`. Role usuwa się z listy akcją przy wierszu albo akcją zbiorczą, obie pochodzą z tabeli Shielda.

Zmiany w `FilamentRoleTest`:

- testy korzystają ze stron aplikacji, a nie z klas Shielda. Wcześniej sprawdzały strony, których panel nie używa;
- „Zastosuj” przy dodawaniu zapisuje rolę z uprawnieniem (hook `afterCreate`) i otwiera edycję, a nie podgląd;
- „Zapisz i zamknij” prowadzi na listę;
- „Zastosuj” w edycji zapisuje nazwę i uprawnienia (hook `afterSave`) i nie przekierowuje;
- usuwanie roli działa z listy.

`RecordFormToolbarTest` sprawdza pasek obu stron ról w osobnym teście, bo model `Role` ze Spatie nie ma fabryki potrzebnej w `editPages()`.

### Usunięcie podglądu ról (#76)

Strona podglądu `ViewRole` z Shielda (`/admin/shield/roles/{id}`) pokazywała formularz edycji z zablokowanymi polami. Nie prowadził do niej żaden przycisk ani przekierowanie. `RoleResource::getPages()` wymienia teraz jawnie tylko strony `index`, `create` i `edit`, bez stron dziedziczonych z Shielda, więc adres podglądu zwraca 404. Jawne przekierowanie po dodaniu w `HasCreateRecordToolbar` zostaje jako standard, niezależny od obecności strony `view`.

`FilamentRoleTest` sprawdza, że lista, dodawanie i edycja ról się otwierają, a podgląd nie istnieje (`hasPage('view')` zwraca `false`, adres zwraca 404).

Weryfikacja (użytkownik): `FilamentRoleTest` i `RecordFormToolbarTest`: 26 testów zaliczonych; Pint i PHPStan bez uwag.

## Ostrzeżenie o niezapisanych zmianach

`AdminPanelProvider` włącza natywne `->unsavedChangesAlerts()`. Filament zapamiętuje hash danych formularza (`savedDataHash`) przy otwarciu strony i po każdym zapisie. Przy próbie opuszczenia strony ze zmienionymi danymi przeglądarka pyta o potwierdzenie. Dotyczy to „Zamknij”, linków, menu i zamknięcia karty. Po „Zastosuj” i innych wariantach zapisu pytanie się nie pojawia.

Panel nie działa w trybie SPA, więc Filament korzysta ze zdarzenia `beforeunload`. Wygląd i treść okna ustala przeglądarka, a strona nie może ich zmienić. Dlatego okno różni się od powiadomień Filamenta. Sebastian zaakceptował to natywne zachowanie. Tryb SPA i własne okno pozostają poza zakresem #74.

`test_edit_form_tracks_unsaved_changes` w `FilamentEditUserTest` sprawdza konfigurację panelu i ustawienie `savedDataHash` na stronie edycji. Samo okno przeglądarki sprawdzono ręcznie.

## Weryfikacja

| Sprawdzenie | Wynik | Źródło |
| --- | --- | --- |
| `ContextHelpActionTest`: widoczna akcja dla istniejącego artykułu, ukryta dla brakującego i `null`, zgodność plików PL/EN/DE | 4 testy zaliczone | użytkownik |
| Testy pomocy w `FilamentUserTest` (`--filter=help`) | 6 testów zaliczonych | użytkownik |
| Testy pomocy w `FilamentCreateUserTest` (`--filter=help`) | 1 test zaliczony | użytkownik |
| `vendor/bin/pint --dirty --format agent` | bez uwag | użytkownik |
| `ContextHelpActionTest` po kroku 3: akcja `help` zarejestrowana i ukryta na listach dyscyplin, lig, sezonów i ról | 8 testów zaliczonych | użytkownik |
| Testy dyscyplin, lig, sezonów i ról po dodaniu pomocy do list | 106 testów zaliczonych | użytkownik |
| `vendor/bin/pint --dirty --format agent` po kroku 3 | bez uwag | użytkownik |
| `ActionTranslationsTest` i `FilamentCreateUserTest` po kroku 4 | 23 testy zaliczone | użytkownik |
| `vendor/bin/pint --dirty --format agent` po kroku 4 | poprawione końce linii, bez innych uwag | użytkownik |
| Pint i `php -l` dla trzech traitów (krok 5) | bez uwag | asystent |
| `FilamentCreateUserTest`, `FilamentEditUserTest`, `FilamentUserTest`, `ContextHelpActionTest` (krok 6) | 68 testów zaliczonych (po zmianie na przycisk „Opcje zapisu”) | asystent |
| `vendor/bin/phpstan analyse` (krok 6) | 0 błędów | asystent |
| Sprawdzenie w przeglądarce: formularze dodawania i edycji użytkownika | wygląd i działanie poprawne | użytkownik |
| `ContextHelpActionTest` z testem artykułu brakującego tylko w bieżącym języku | 9 testów zaliczonych | użytkownik |
| `vendor/bin/pint --dirty --format agent` po teście częściowego tłumaczenia | bez uwag | użytkownik |
| `test_edit_form_tracks_unsaved_changes` i Pint | 1 test zaliczony, Pint bez uwag | użytkownik |
| Przeglądarka: opuszczenie zmienionego formularza | okno potwierdzenia przeglądarki pojawia się | użytkownik |
| `FilamentDisciplineTest` i `RecordFormToolbarTest` po migracji dyscyplin | 36 testów zaliczonych, Pint bez uwag | użytkownik |
| `FilamentLeagueTest` i `RecordFormToolbarTest` po migracji lig | 36 testów zaliczonych, Pint bez uwag | użytkownik |
| `FilamentSeasonTest` i `RecordFormToolbarTest` po migracji sezonów | 32 testy zaliczone, Pint bez uwag | użytkownik |
| `FilamentRoleTest`, `RecordFormToolbarTest`, `FilamentCreateUserTest` po migracji ról i zmianie przekierowania | 50 testów zaliczonych, Pint posortował importy | użytkownik |
| `vendor/bin/phpstan analyse` (pełna analiza, commit `59d89e4`) | bez błędów | użytkownik |
| `php artisan test --compact` (pełny zestaw) | 308 zaliczonych, 2 pominięte (`DeleteDisciplinesConcurrencyTest` wymaga osobnej bazy MySQL, niezwiązane z #74) | użytkownik |
| Przeglądarka: formularze dodawania i edycji dyscyplin, lig, sezonów i ról | wygląd i działanie poprawne | użytkownik |
