# 63. Artykuły i publikacja — issue #86

## Cel

Tworzenie i publikowanie artykułów w panelu, wzorowane na Joomla. Zakres, kryteria i decyzje opisuje [#86](https://github.com/SebMagacy/sportowiada/issues/86), a zasady architektury [`architektura.md`](architektura.md). Artykuły korzystają z kategorii (rozdz. 61) i wspólnego pola aliasu (rozdz. 62).

Stan: kroki 1–12 wykonane, wszystkie kryteria akceptacji #86 potwierdzone.

## Kroki

| Krok | Zmiana | Commit |
| --- | --- | --- |
| 1 | Enumy statusu, stanu publikacji i języka | `9184814` |
| 2 | Model, migracja, fabryka, stany publikacji | `59d3825` |
| 3 | Separator „Czytaj więcej” | `e1dd239` |
| 4 | Blokada usuwania kategorii z artykułami | `743f971` |
| 5 | Zasób Filamenta i polityka Shield | `3027436` |
| 6 | Seeder roli Redaktor | `da437db` |
| 7 | Daty panelu w czasie `Europe/Warsaw` | `b06e35e` |
| 8 | Formularz z zakładkami „Treść” i „Publikacja” | `0aab1ee` |
| 9 | Lista ze stanem publikacji i wyróżnieniem | `132992f` |
| 10 | Filtry i widok pustej listy | `1a698be` |
| 11 | Uzupełnienie testów dostępu i aliasu, PHPDoc, baza wiedzy | `3ff3cde` |
| 12 | Poprawki po przeglądzie: poziom separatora, porównanie dat, testy | `f48ea06` |

## 1. Enumy

- [`ArticleStatus`](../app/Enums/ArticleStatus.php): `unpublished`, `published`. To wartość zapisana w bazie.
- [`ArticlePublicationState`](../app/Enums/ArticlePublicationState.php): `unpublished`, `scheduled`, `published`, `expired`. Stan jest wyliczany ze statusu i dat, nie ma kolumny. Enum podaje też kolor plakietki.
- [`ContentLanguage`](../app/Enums/ContentLanguage.php): `*` (wszystkie), `pl`, `en`, `de`. To język treści, niezależny od języka panelu.

Etykiety pochodzą z `lang/{pl,en,de}/articles.php` przez `getLabel()`, więc Filament używa ich w polach, kolumnach i filtrach.

## 2. Model i stany publikacji

Tabela `articles` ([migracja](../database/migrations/2026_12_20_152224_create_articles_table.php)):

| Kolumna | Znaczenie |
| --- | --- |
| `category_id` | wymagana kategoria, `restrictOnDelete()` |
| `title`, `alias` | tytuł i alias, alias unikalny globalnie |
| `content` | cała treść w HTML, razem z separatorem „Czytaj więcej” |
| `status`, `featured`, `language` | domyślnie `unpublished`, `false`, `*` |
| `publish_up`, `publish_down` | opcjonalny początek i koniec publikacji, zapis w UTC |
| `created_by`, `updated_by` | autor i osoba modyfikująca (`HasAuthors`), `nullOnDelete()` |

Indeks `(status, publish_up)` obejmuje kolumny używane w zapytaniach o stan.

Stan zależy od statusu i dat:

| Stan | Warunek |
| --- | --- |
| Nieopublikowany | status `unpublished`, bez względu na daty |
| Zaplanowany | `publish_up` później niż teraz |
| Wygasły | `publish_down` teraz lub wcześniej, a początek już minął lub jest pusty |
| Opublikowany | pozostałe przypadki. Równość `publish_up` z chwilą bieżącą oznacza już publikację. |

W [`Article`](../app/Models/Article.php) reguła ma dwie postacie. `publicationState()` wylicza stan jednego rekordu dla kolumny listy. Zakres `wherePublicationState()` jest jedyną definicją w SQL: używa go filtr, a w przyszłości widoczność publiczna. Zgodność obu sprawdza [`ArticleTest`](../tests/Feature/ArticleTest.php) na wspólnych danych, z granicami równymi chwili bieżącej, pustymi datami i chwilą podaną w UTC oraz w `Europe/Warsaw`.

Wariant z wyrażeniem `CASE` odrzucono (surowe SQL, brak użycia indeksu), dlatego lista nie sortuje po stanie.

W `phpstan.neon` włączono `parseModelCastsMethod`, żeby PHPStan odczytywał typy z metody `casts()`.

## 3. Separator „Czytaj więcej”

[`ReadMoreBlock`](../app/Filament/RichContent/ReadMoreBlock.php) to własny blok edytora Filamenta, bez rozszerzenia TipTap. Linię poziomą odrzucono, bo służy też jako zwykły rozdzielacz.

- `countIn()` liczy separatory, także zagnieżdżone.
- `introFrom()` zwraca treść przed pierwszym separatorem na głównym poziomie albo `null`.
- `isEmpty()` sprawdza, czy treść ma jakikolwiek tekst, z pominięciem separatorów.
- `toHtml()` zwraca pusty tekst. Separator znika z HTML artykułu tylko wtedy, gdy blok jest zarejestrowany: `RichContentRenderer::make($content)->customBlocks([ReadMoreBlock::class])->toHtml()`. Bez rejestracji w wyniku zostaje pusty `<div>`.

Model udostępnia `hasReadMore()` i `introContent()`. Bez separatora wprowadzeniem jest cała treść. Wynik `introContent()` jest w formacie edytora i przed wyświetleniem trzeba go przepuścić przez `RichContentRenderer::toHtml()`.

## 4. Usuwanie kategorii

[`DeleteCategories`](../app/Actions/DeleteCategories.php) blokuje operację także wtedy, gdy któraś z zaznaczonych kategorii ma artykuły. Nie usuwa wtedy żadnej i pokazuje komunikat. Klucz obcy z `restrictOnDelete()` chroni dane również poza tą akcją.

## 5. Zasób i uprawnienia

[`ArticleResource`](../app/Filament/Resources/Articles/ArticleResource.php) należy do grupy „Treści”. Strony dodawania i edycji używają wspólnego paska akcji (rozdz. 58). Pomoc kontekstowa jest wyłączona (`getHelpArticle()` zwraca `null`), bo nie ma jeszcze artykułu pomocy.

[`ArticlePolicy`](../app/Policies/ArticlePolicy.php) sprawdza uprawnienia Shield przez `can()`, np. `ViewAny:Article`.

## 6. Rola Redaktor

[`EditorRoleSeeder`](../database/seeders/EditorRoleSeeder.php) tworzy rolę `editor` z uprawnieniami `ViewAny`, `View`, `Create`, `Update`, `Delete` i `DeleteAny` dla kategorii i artykułów oraz rolę `panel_user`, jeśli jej brakuje:

```bash
php artisan db:seed --class=EditorRoleSeeder
```

Ponowne uruchomienie nie tworzy duplikatów i nie odbiera uprawnień dodanych przez administratora. Przywraca natomiast uprawnienia z listy, jeśli administrator je odebrał.

Redaktor potrzebuje obu ról: `panel_user` daje dostęp do panelu, `editor` do treści. `User::canAccessPanel()` pozostał bez zmian.

## 7. Strefa czasowa

`FilamentTimezone::set('Europe/Warsaw')` w [`AppServiceProvider`](../app/Providers/AppServiceProvider.php) przelicza daty z godziną w całym panelu, nie tylko w artykułach. W bazie pozostaje UTC: `2027-01-10 09:00` wpisane w formularzu zapisuje się jako `08:00`.

## 8. Formularz

- Nad zakładkami: tytuł i alias (`AliasInput`, unikalny globalnie).
- „Treść”: edytor po lewej, a po prawej status, kategoria, wyróżnienie i język. Domyślna kategoria to „Bez kategorii”, a lista kategorii pokazuje ścieżki w kolejności drzewa.
- „Publikacja”: początek i koniec publikacji oraz `AuthorsSection`.

Walidacja treści odrzuca brak tekstu (puste akapity, sam separator), więcej niż jeden separator oraz separator wewnątrz cytatu, listy lub tabeli. Koniec publikacji musi być późniejszy niż początek, równe daty są odrzucane. Dodawanie obrazów w edytorze jest wyłączone (`attachFiles`), zdjęcia obejmuje #103.

W tym kroku metody `ReadMoreBlock` zaczęły przyjmować także tablicę, bo edytor przekazuje do walidacji treść w tej postaci.

## 9. Lista

- Kolumny: tytuł, kategoria (ścieżka), stan publikacji, wyróżnienie, język, autor, data modyfikacji, ID.
- Domyślnie od najwyższego ID. Strony po 10, 20, 50 lub 100, domyślnie 20.
- Wyszukiwanie po tytule i aliasie.
- Sortowanie tytułu i autora przez `LocalizedCollationSort` (rozdz. 57).
- Wyróżnienie zmienia się na liście przez `ToggleColumn`. Bez uprawnienia `Update:Article` przełącznik jest zablokowany, także po stronie serwera.

## 10. Filtry i pusta lista

- **Stan publikacji:** cztery stany. Filtr nie ma własnej kolumny, więc przez `->query()` wywołuje `wherePublicationState()`.
- **Kategoria:** ścieżki w kolejności drzewa. Filtruje dokładnie wybraną kategorię, bez podkategorii.
- **Wyróżnienie:** `TernaryFilter` (wszystkie, tak, nie).

Gdy nie ma żadnego artykułu, [`ListArticles`](../app/Filament/Resources/Articles/Pages/ListArticles.php) zamiast tabeli pokazuje [zachętę](../resources/views/filament/articles/empty.blade.php) do dodania pierwszego, tak jak w sezonach. `isCatalogEmpty()` nie uwzględnia filtrów ani wyszukiwania, więc filtr bez wyników pokazuje pustą tabelę.

## 11. Uzupełnienie testów

Przegląd kryteriów #86 wykazał przypadki bez testu. Dodano sprawdzenia:

- Redaktor dostaje 403 także na dyscyplinach, ligach i rolach, a panel pomocy otwiera;
- sama rola `editor`, bez `panel_user`, dostaje 403;
- drugi artykuł o tym samym tytule dostaje w formularzu błąd unikalności aliasu.

Testy przeszły bez zmian w działaniu aplikacji. W `DeleteCategories` poprawiono tylko położenie PHPDoc.

## 12. Poprawki po przeglądzie

- **Separator tylko na głównym poziomie.** Edytor pozwala wstawić blok do cytatu, listy i tabeli. `hasReadMore()` zwracało wtedy `true`, a `introContent()` całą treść. Formularz odrzuca teraz taki zapis (`articles.read_more_top_level`).
- **Porównanie dat.** `after()` z domknięciem `$get('publish_up')` porównywało początek w UTC z końcem w czasie warszawskim. Formularz przyjmował przez to daty równe oraz koniec wcześniejszy od początku o niecałą godzinę zimą i niecałe dwie latem. `after('publish_up')` porównuje oba pola w tej samej postaci. Pusty początek nadal jest dozwolony.
- **Testy:** zagnieżdżony separator, równe daty, HTML artykułu z `RichContentRenderer` oraz edycja i usuwanie artykułu przez Redaktora.

Do #46 odłożono rejestrację bloku w modelu (`HasRichContent`), oparcie `hasReadMore()` na `introFrom()` i puste wprowadzenie, gdy separator otwiera treść.

## Weryfikacja

Testy uruchomił asystent 2026-12-28 po kroku 12:

| Sprawdzenie | Zakres | Wynik |
| --- | --- | --- |
| `ArticleTest` | wartości domyślne, stany, klucz obcy, wprowadzenie | 10 zaliczonych |
| `ReadMoreBlockTest` | liczenie, wprowadzenie, pusta treść, HTML | 7 zaliczonych |
| `EditorRoleSeederTest` | uprawnienia i ponowne uruchomienie | 2 zaliczone |
| `FilamentEditorAccessTest` | Redaktor: treści (także edycja i usuwanie artykułu) i pomoc tak, pozostałe zasoby 403; sam `editor` 403 | 4 zaliczone |
| `FilamentArticleTest` | dostęp, formularz, alias, lista, filtry, pusty widok | 17 zaliczonych |
| `FilamentCategoryTest` | blokada usuwania, czas warszawski | 16 zaliczonych |
| `RecordFormToolbarTest` | pasek akcji, także w artykułach | 13 zaliczonych |
| `TranslationFilesTest` | zgodność kluczy PL/EN/DE | 2 zaliczone |
| Pint, PHPStan | zmienione pliki, `app` | bez błędów |
| Pełny zestaw w GitHub Actions | `tests-trial`, gałąź `86-artykuly`, `f48ea06`, [uruchomienie 52300653312](https://github.com/SebMagacy/sportowiada/actions/runs/52300653312) | 399 zaliczonych, 2 pominięte |

### Testy manualne w przeglądarce

Testy funkcjonalne przeprowadził osobiście Sebastian na kodzie po kroku 12 i potwierdził ich wynik 2026-12-28: wszystkie 8 etapów zaliczone. Zakres objął funkcje #86 razem z poprawkami kroku 12, czyli położeniem separatora „Czytaj więcej” i porównaniem dat publikacji.
