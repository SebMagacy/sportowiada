# 61. Katalog kategorii artykułów — issue #85

## Cel

Pierwszy etap obszaru publikacyjnego (rozdz. 60): hierarchiczny katalog kategorii artykułów w panelu, wzorowany na Joomla. Zakres i kryteria opisuje [#85](https://github.com/SebMagacy/sportowiada/issues/85), a decyzje dla listy [#81](https://github.com/SebMagacy/sportowiada/issues/81).

## Model i baza

Tabela `categories` ([migracja](../database/migrations/2026_12_17_200708_create_categories_table.php), typ `path` zmieniony [osobną migracją](../database/migrations/2026_12_17_202812_change_path_to_text_in_categories_table.php)):

| Kolumna | Znaczenie |
| --- | --- |
| `parent_id` | kategoria nadrzędna; `null` oznacza kategorię główną. Klucz obcy blokuje usunięcie rodzica. |
| `parent_key` | kolumna generowana `coalesce(parent_id, 0)`, wyłącznie na potrzeby indeksu |
| `name`, `alias`, `description` | nazwa, alias (unikalny w obrębie rodzica), opis |
| `is_default` | „Bez kategorii” |
| `depth`, `path`, `tree_position` | zapisany porządek drzewa: głębokość, ścieżka „Sport / Piłka nożna” (`TEXT`), pozycja na liście |
| `created_by`, `updated_by` | autor i osoba modyfikująca |

Unikalność aliasu w obrębie rodzica zapewnia indeks `unique(parent_key, alias)`. Zwykły indeks na `(parent_id, alias)` nie wystarczy, bo MySQL dopuszcza powtórzenia, gdy `parent_id` jest `NULL`. Ten sam warunek sprawdza formularz (`unique()` z `parent_key`).

Migracja tworzy kategorię „Bez kategorii” (`is_default`). Kategoria ta nie ma pola rodzica w formularzu i nie można jej usunąć. Nazwę i opis można zmieniać. Model dodatkowo odrzuca przypisanie jej rodzica, a zdarzenie `deleting` rzuca `CategoryCannotBeDeletedException` przy próbie usunięcia jej przez `delete()` na modelu.

`path` ma typ `TEXT`. Pierwotny `varchar(2000)` nie mieścił np. ośmiu poziomów nazw po 255 znaków (2061 znaków). MySQL w trybie `strict` odrzucał wtedy zapis, także przy przenoszeniu gałęzi i zmianie nazwy rodzica. Kolumna służy tylko do wyświetlania, bez indeksu i sortowania. Nowy rekord dostaje w modelu wartości początkowe `depth`, `path` i `tree_position` (`$attributes`), ponieważ `TEXT` w MySQL nie ma wartości domyślnej. Właściwe wartości ustawia przebudowa drzewa.

## Porządek drzewa

Filament nie sortuje tabeli jako drzewa, więc porządek jest zapisany w kolumnach. [`RebuildCategoryTree`](../app/Actions/RebuildCategoryTree.php) przelicza `depth`, `path` i `tree_position`, alfabetycznie w obrębie rodzica według sortowania bazy. Blokuje przy tym wiersze kategorii (`lockForUpdate`).

`Category::save()` obejmuje zapis i przebudowę jedną transakcją. Błąd przebudowy wycofuje więc również zmianę rekordu. Przebudowa odbywa się tylko dla nowej kategorii albo przy zmianie `parent_id` lub `name`. Zmiana aliasu lub opisu jej nie uruchamia. Usunięcie kategorii bez podkategorii nie zmienia porządku pozostałych, więc nie wymaga przebudowy.

Kategorii nie można przenieść pod nią samą ani pod jej potomka. Formularz nie oferuje takich opcji, a Filament odrzuca wartość spoza listy. Model sprawdza ten sam warunek przy zapisie.

## Autor i osoba modyfikująca

Trait [`HasAuthors`](../app/Models/Concerns/HasAuthors.php) uzupełnia `created_by` i `updated_by` identyfikatorem zalogowanego użytkownika oraz udostępnia relacje `creator` i `updater`. Kolejne encje MVP mają z niego korzystać. Model `User` zachowuje dotychczasowy mechanizm (`CreateUser`).

Wspólny komponent [`AuthorsSection`](../app/Filament/Schemas/Components/AuthorsSection.php) dodaje do formularza edycji sekcję „Informacje” z polami tylko do odczytu: Autor, Utworzono, Zmodyfikował, Data modyfikacji. Brak wartości oznacza „—”. Przy dodawaniu sekcji nie ma. Tłumaczenia: `panel.authors.*`.

## Panel

[`CategoryResource`](../app/Filament/Resources/Categories/CategoryResource.php) w nowej grupie menu „Treści” / „Content” / „Inhalte” (`panel.navigation.content`).

- **Formularz:** nazwa, alias (przy dodawaniu generowany z nazwy, od #100 wspólnym komponentem `AliasInput`, rozdz. 62), kategoria nadrzędna (opcje ze ścieżką, w porządku drzewa), opis. Wspólny pasek akcji z #74. Pomoc kontekstowa: `null` (rozdz. 60).
- **Lista według decyzji #81:**
  - domyślnie porządek drzewa z wcięciami;
  - przy wyszukiwaniu (nazwa, alias) lub sortowaniu po kolumnie pełna ścieżka zamiast wcięć;
  - kolumny: nazwa, alias, autor, data modyfikacji, ID;
  - sortowanie po nazwie i autorze przez `LocalizedCollationSort`, po dacie i ID standardowo;
  - limity 10/20/50/100, domyślnie 20.
- **Usuwanie** tylko z listy przez „Działania”. [`DeleteCategories`](../app/Actions/DeleteCategories.php) działa jak `DeleteDisciplines`: w transakcji, z autoryzacją każdego rekordu. Zaznaczenie „Bez kategorii” lub kategorii mającej podkategorie blokuje całą operację z komunikatem. Blokadę kategorii z artykułami doda #86. Kontrola `is_default` w akcji pozostaje obok zabezpieczenia w modelu.
- **Brak widoku pustego katalogu,** bo „Bez kategorii” istnieje zawsze.
- **Uprawnienia:** `CategoryPolicy` i 12 uprawnień `*:Category` wygenerowane przez `shield:generate`. Lokalnie przypisano je roli `super_admin`. Rolę „Redaktor” doda #86.

## Znane ograniczenia

- **Usuwanie zapytaniem.** `Category::query()->…->delete()` omija zdarzenia modelu, więc także zabezpieczenie „Bez kategorii”. Kategorie usuwamy wyłącznie przez `DeleteCategories` lub `delete()` na modelu.
- **Równoczesne przenoszenie.** Dwie jednoczesne edycje przenoszące kategorie pod siebie nawzajem mogą przejść sprawdzenie w modelu. Przebudowa wykrywa wtedy cykl i wycofuje drugą zmianę z błędem serwera zamiast komunikatu. Dane pozostają spójne.

## Weryfikacja

| Sprawdzenie | Wynik |
| --- | --- |
| `HasAuthorsTest`, `CategoryTreeTest` | 11 testów zaliczonych |
| `FilamentCategoryTest` | 14 testów zaliczonych (98 asercji) |
| `RecordFormToolbarTest`, `TranslationFilesTest` | zaliczone, z kategoriami w zestawach danych |
| Drzewo, sortowanie polskich nazw i indeks aliasu na MySQL (tinker, transakcja wycofana) | poprawne; duplikat aliasu w kategorii głównej odrzucony przez bazę |
| Pint, PHPStan | bez uwag |
| Pełny zestaw (`XDEBUG_MODE=off`) | 340 zaliczonych, 2 pominięte |
| Poprawki po review: `CategoryTreeTest`, `FilamentCategoryTest`, `HasAuthorsTest`, `TranslationFilesTest` | 29 testów zaliczonych |
| `CategoryPathMysqlTest` (grupa `mysql`): 8 poziomów po 255 znaków, zmiana nazwy i przeniesienie gałęzi | zaliczony |
| Pełny zestaw po poprawkach | 342 zaliczone, 2 pominięte |
| Pint, PHPStan po poprawkach | bez uwag |

Sprawdzenie w przeglądarce (Sebastian, 2026-12-19): wszystkie punkty zaliczone.

1. Menu „Treści” → „Kategorie” w PL, EN i DE.
2. Drzewo alfabetyczne z wcięciami, „Bez kategorii” na liście.
3. Wyszukiwanie po nazwie i aliasie oraz sortowanie kolumnami: płaska lista ze ścieżkami, powrót do drzewa, rozmiary strony 10/20/50/100 (domyślnie 20).
4. Alias z nazwy, unikalność w obrębie rodzica.
5. Lista rodziców bez samej kategorii i potomków. Zmiana nazwy i przeniesienie gałęzi aktualizują ścieżki.
6. Sekcja „Informacje” w edycji, „—” przy braku autora, brak sekcji przy dodawaniu.
7. „Bez kategorii”: brak pola rodzica, edycja nazwy i opisu.
8. Usuwanie: zwykła kategoria usunięta. „Bez kategorii”, kategoria z podkategoriami i zaznaczenie mieszane zablokowane bez zmian.
9. Brak uprawnień: brak pozycji w menu, 403 dla adresu listy.
