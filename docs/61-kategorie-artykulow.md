# 61. Katalog kategorii artykułów — issue #85

## Cel

Pierwszy etap obszaru publikacyjnego (rozdz. 60): hierarchiczny katalog kategorii artykułów w panelu, wzorowany na Joomla. Zakres i kryteria opisuje [#85](https://github.com/SebMagacy/sportowiada/issues/85), a decyzje dla listy [#81](https://github.com/SebMagacy/sportowiada/issues/81).

## Model i baza

Tabela `categories` ([migracja](../database/migrations/2026_12_17_200708_create_categories_table.php)):

| Kolumna | Znaczenie |
| --- | --- |
| `parent_id` | kategoria nadrzędna; `null` oznacza kategorię główną. Klucz obcy blokuje usunięcie rodzica. |
| `parent_key` | kolumna generowana `coalesce(parent_id, 0)`, wyłącznie na potrzeby indeksu |
| `name`, `alias`, `description` | nazwa, alias (unikalny w obrębie rodzica), opis |
| `is_default` | „Bez kategorii” |
| `depth`, `path`, `tree_position` | zapisany porządek drzewa: głębokość, ścieżka „Sport / Piłka nożna”, pozycja na liście |
| `created_by`, `updated_by` | autor i osoba modyfikująca |

Unikalność aliasu w obrębie rodzica zapewnia indeks `unique(parent_key, alias)`. Zwykły indeks na `(parent_id, alias)` nie wystarczy, bo MySQL dopuszcza powtórzenia, gdy `parent_id` jest `NULL`. Ten sam warunek sprawdza formularz (`unique()` z `parent_key`).

Migracja tworzy kategorię „Bez kategorii” (`is_default`). Kategoria ta nie ma pola rodzica w formularzu i nie można jej usunąć. Nazwę i opis można zmieniać. Model dodatkowo odrzuca przypisanie jej rodzica.

## Porządek drzewa

Filament nie sortuje tabeli jako drzewa, więc porządek jest zapisany w kolumnach. [`RebuildCategoryTree`](../app/Actions/RebuildCategoryTree.php) przelicza `depth`, `path` i `tree_position`, alfabetycznie w obrębie rodzica według sortowania bazy. Blokuje przy tym wiersze kategorii (`lockForUpdate`).

`Category::save()` obejmuje zapis i przebudowę jedną transakcją. Błąd przebudowy wycofuje więc również zmianę rekordu. Przebudowa odbywa się tylko dla nowej kategorii albo przy zmianie `parent_id` lub `name`. Zmiana aliasu lub opisu jej nie uruchamia. Usunięcie kategorii bez podkategorii nie zmienia porządku pozostałych, więc nie wymaga przebudowy.

Kategorii nie można przenieść pod nią samą ani pod jej potomka. Formularz nie oferuje takich opcji, a Filament odrzuca wartość spoza listy. Model sprawdza ten sam warunek przy zapisie.

## Autor i osoba modyfikująca

Trait [`HasAuthors`](../app/Models/Concerns/HasAuthors.php) uzupełnia `created_by` i `updated_by` identyfikatorem zalogowanego użytkownika oraz udostępnia relacje `creator` i `updater`. Kolejne encje MVP mają z niego korzystać. Model `User` zachowuje dotychczasowy mechanizm (`CreateUser`).

## Panel

[`CategoryResource`](../app/Filament/Resources/Categories/CategoryResource.php) w nowej grupie menu „Treści” / „Content” / „Inhalte” (`panel.navigation.content`).

- **Formularz:** nazwa, alias (przy dodawaniu generowany z nazwy, jeśli pusty), kategoria nadrzędna (opcje ze ścieżką, w porządku drzewa), opis. Wspólny pasek akcji z #74. Pomoc kontekstowa: `null` (rozdz. 60).
- **Lista według decyzji #81:**
  - domyślnie porządek drzewa z wcięciami;
  - przy wyszukiwaniu (nazwa, alias) lub sortowaniu po kolumnie pełna ścieżka zamiast wcięć;
  - kolumny: nazwa, alias, autor, data modyfikacji, ID;
  - sortowanie po nazwie i autorze przez `LocalizedCollationSort`, po dacie i ID standardowo;
  - limity 10/20/50/100, domyślnie 20.
- **Usuwanie** tylko z listy przez „Działania”. [`DeleteCategories`](../app/Actions/DeleteCategories.php) działa jak `DeleteDisciplines`: w transakcji, z autoryzacją każdego rekordu. Zaznaczenie „Bez kategorii” lub kategorii mającej podkategorie blokuje całą operację z komunikatem. Blokadę kategorii z artykułami doda #86.
- **Brak widoku pustego katalogu,** bo „Bez kategorii” istnieje zawsze.
- **Uprawnienia:** `CategoryPolicy` i 12 uprawnień `*:Category` wygenerowane przez `shield:generate`. Lokalnie przypisano je roli `super_admin`. Rolę „Redaktor” doda #86.

## Weryfikacja

| Sprawdzenie | Wynik |
| --- | --- |
| `HasAuthorsTest`, `CategoryTreeTest` | 11 testów zaliczonych |
| `FilamentCategoryTest` | 14 testów zaliczonych (98 asercji) |
| `RecordFormToolbarTest`, `TranslationFilesTest` | zaliczone, z kategoriami w zestawach danych |
| Drzewo, sortowanie polskich nazw i indeks aliasu na MySQL (tinker, transakcja wycofana) | poprawne; duplikat aliasu w kategorii głównej odrzucony przez bazę |
| Pint, PHPStan | bez uwag |
| Pełny zestaw (`XDEBUG_MODE=off`) | 340 zaliczonych, 2 pominięte |

Do wykonania: sprawdzenie w przeglądarce (lista #85).
