# Architektura i zasady rozwoju

Standard uzgodniony 2026-12-20 (konsultacja architektury przed #86, punkt odniesienia `main` @ `c07eb12`). Opisuje granice odpowiedzialności, wspólne mechanizmy i decyzje przekrojowe. Zasady pracy z kodem: [`.ai/rules/`](../.ai/rules/index.md). Zakres MVP: [rozdział 60](60-zakres-pierwszej-wersji.md).

## Kierunek

Jedna aplikacja Laravel w standardowym układzie katalogów. Panel w Filament, witryna publiczna w Blade. Obszary poniżej to podział pojęciowy: nie tworzymy dla nich osobnych katalogów, przestrzeni nazw ani pakietów.

| Obszar | Zawartość | Odpowiedzialność |
| --- | --- | --- |
| Administracja | konta, role, uprawnienia, język panelu | kto może wykonać operację |
| Publikacja | kategorie, artykuły, autorstwo, widoczność | które treści i kiedy można pokazać |
| Sport | dyscypliny, ligi, sezony, edycje, drużyny, mecze | wyniki i wyliczona tabela |
| Witryna | strona główna, listy, szczegóły | prezentacja danych dostępnych publicznie |

## Gdzie umieścić kod

Najpierw konfiguracja Laravel lub Filament, potem istniejący mechanizm projektu, na końcu własna klasa uzasadniona konkretną regułą (`.ai/rules/praca-z-issue.md`).

| Potrzeba | Miejsce |
| --- | --- |
| Tworzenie, edycja, lista | Resource i natywne strony Filament (`app/Filament/Resources`) |
| Zachowanie jednego ekranu | klasa strony w `Pages`, wspólne zachowanie kilku stron w traicie (`Resources/Pages/Concerns`) |
| Wspólne pole lub sekcja formularza | `app/Filament/Schemas/Components` |
| Przycisk lub okno panelu | `app/Filament/Actions` |
| Operacja z regułą biznesową lub kilkoma zapisami | `app/Actions`. Komunikat dla użytkownika przygotowuje zasób. |
| Relacje, typy, reguły rekordu | model Eloquent. Integralność wyrażalną w bazie chroni też migracja. |
| Dostęp | Policy i `can()`, uprawnienia Shield przypisane rolom |
| Wspólny warunek odczytu (np. widoczność artykułu) | zakres zapytania w modelu |
| Odczyt publiczny | trasa, kontroler, Eloquent, Blade |

Nie tworzymy na zapas zestawu kontroler, serwis, repozytorium i akcja dla każdego modelu. Przykład: status artykułu to pole formularza, a nie klasa `PublishArticle`.

## Wspólne mechanizmy panelu

| Mechanizm | Moduł przekazuje | Wyjątki |
| --- | --- | --- |
| `filament.catalog-header`, `catalog-toolbar` | tytuł, ikonę, akcje | — |
| `HasCreateRecordToolbar`, `HasEditRecordToolbar` (rozdz. 58) | szczególne zachowanie zapisu | — |
| `ContextHelpAction` | identyfikator artykułu pomocy albo `null` | — |
| `CatalogBulkActionGroup` | akcje zbiorcze, ochronę zależności | — |
| `<x-catalog-empty>` | treść, możliwość tworzenia | kategorie: zawsze istnieje „Bez kategorii” |
| `HasAuthors`, `AuthorsSection` | — | `User`: autor zapisywany w `CreateUser` |
| `AliasInput` (rozdz. 62) | pole źródłowe, zakres unikalności | — |
| `LocalizedCollationSort` | kolumny, domyślny porządek | kategorie: domyślnie porządek drzewa |

Zmiana wspólnego mechanizmu obejmuje wszystkie moduły, które z niego korzystają. Funkcje ekranu wynikają z jego potrzeb, nie z symetrii z innymi ekranami.

## Decyzje przekrojowe

| Decyzja | Uzasadnienie | Konsekwencja | Weryfikacja |
| --- | --- | --- | --- |
| Witryna MVP w Blade | rozdz. 60 | strony publiczne renderowane po stronie serwera, bez rozbudowy Vue | testy HTTP listy i szczegółów (#46) |
| Dostęp do panelu: rola `super_admin` lub `panel_user`. Zakres pracy określają uprawnienia ról. | natywny mechanizm Shield, `User::canAccessPanel()` bez zmian, zero migracji | Redaktor dostaje `panel_user` i `editor`. Inne role bez `super_admin` także łączymy z `panel_user`. Powrót do uprawnienia `Access:Panel`, gdy pojawi się kilka ról panelowych lub różny dostęp do paneli `panel` i `pomoc` (#44) | testy dostępu i odmowy, w tym sama rola zakresu bez `panel_user` (#86) |
| Role odtwarzalne seederem | demo (#91) i nowa instalacja | seeder idempotentny, nie odbiera uprawnień dodanych przez administratora | ponowne uruchomienie seedera nie zmienia przypisań (#86) |
| Daty w bazie w UTC, wyświetlane w `Europe/Warsaw` | `app.timezone = UTC`, redakcja pracuje w czasie polskim | daty publikacji porównywane w UTC | granice widoczności przy znanej godzinie (#86) |
| Tabela liczona przy odczycie: 3/1/0, potem różnica bramek, bramki zdobyte, nazwa | rozdz. 60 | wynik meczu jest jedynym źródłem tabeli. Jedno obliczenie dla widoku edycji i panelu artykułu, poza Blade | korekta wyniku widoczna przy kolejnym odczycie (#89, #90) |

Nowa decyzja przekrojowa trafia do tej tabeli w tym samym formacie. Decyzje dotyczące jednej funkcji zapisujemy w jej zgłoszeniu.
