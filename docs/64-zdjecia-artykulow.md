# 64. Zdjęcia artykułów — issue #103

## Cel

Opcjonalne zdjęcie wprowadzenia i zdjęcie pełnego artykułu, wzorowane na Joomla. Zakres i kryteria opisuje [#103](https://github.com/SebMagacy/sportowiada/issues/103). Pliki obsługuje Spatie Media Library, tak jak ikonę dyscypliny (rozdz. 33). Artykuły opisuje [rozdział 63](63-artykuly-i-publikacja.md).

Stan: wszystkie kroki wykonane, kryteria akceptacji #103 potwierdzone.

## Decyzje

- JPEG, PNG i WebP, do 5 MB na zdjęcie. Oba zdjęcia opcjonalne.
- Tekst alternatywny wymagany po dodaniu zdjęcia, podpis opcjonalny. Usunięcie zdjęcia czyści oba teksty.
- Brak zdjęcia pełnego: używane jest zdjęcie wprowadzenia razem z jego tekstami.
- Zachowujemy oryginalne pliki. Proporcje, kadrowanie, skalowanie, kompresja i warianty WebP są odłożone do projektu witryny. Wyświetlanie należy do #46.

## Kroki

| Krok | Zmiana | Stan |
| --- | --- | --- |
| 1 | Kolumna `images` w tabeli `articles` | wykonany |
| 2 | Kolekcje mediów, `fullImage()` i `imageText()` w modelu | wykonany |
| 3 | Zakładka „Obrazy i odnośniki” | wykonany |
| 4 | Walidacja i czyszczenie tekstów | wykonany |
| 5 | Tłumaczenia PL, EN, DE | wykonany w krokach 3 i 4 |
| 6 | Testy | wykonany |
| 7 | Kontrola jakości i testy manualne | wykonany |
| 8 | Dokumentacja (uzupełniana na bieżąco) | wykonany |

## 1. Migracja

[Migracja](../database/migrations/2026_12_28_144700_add_images_to_articles_table.php) dodaje do `articles` kolumnę JSON `images` z dozwolonym `NULL`. Kolumna przechowa tylko teksty zdjęć (`intro_alt`, `intro_caption`, `full_alt`, `full_caption`). Pliki i ich dane zapisuje Media Library w tabeli `media`.

`NULL` oznacza artykuł bez tekstów zdjęć, więc istniejące artykuły nie wymagają uzupełniania danych. Cofnięcie migracji usuwa kolumnę razem z tekstami.

Sprawdzono (Claude, tymczasowa baza SQLite): wykonanie, cofnięcie i ponowne wykonanie przy istniejącym artykule, który zachował dane i ma `images = NULL`. Na lokalnej bazie MySQL `sportowiada` migracja wykonana 2026-12-28 (tabela `articles` była pusta). `ArticleTest`: 10 zaliczonych.

## 2. Model

[`Article`](../app/Models/Article.php) korzysta z `HasMedia` i `InteractsWithMedia`. Kolumna `images` jest rzutowana na tablicę.

- **Kolekcje** `intro_image` i `full_image` mają `singleFile()`: nowy plik zastępuje poprzedni tylko w swojej kolekcji.
- **`fullImage()`** zwraca zdjęcie pełne, w razie jego braku zdjęcie wprowadzenia, a bez obu `null`. To jedyne miejsce z regułą zastępowania.
- **`imageText($image)`** zwraca `alt` i `caption` przekazanego zdjęcia. Wybiera je po kolekcji zdjęcia, więc nie powtarza reguły zastępowania. Brakujący tekst to `null`, nigdy tekst drugiego zdjęcia.

Użycie w widoku (#46): `$image = $article->fullImage()`, a gdy nie jest `null`, `$article->imageText($image)`.

Sprawdzono (Claude): `ArticleTest` 14 zaliczonych, w tym 4 nowe (brak zdjęć, zastępowanie z tekstami, zdjęcie pełne bez podpisu, niezależna podmiana), `FilamentArticleTest` 17 zaliczonych, Pint i PHPStan czyste.

## 3. Formularz

Zakładka „Obrazy i odnośniki” stoi między „Treścią” a „Publikacją”. Zawiera dwie sekcje: obok siebie na szerokim ekranie, jedna pod drugą na wąskim. Każda ma zdjęcie z podglądem, tekst alternatywny i podpis.

Obie sekcje buduje prywatna metoda `imageSection()` w [`ArticleResource`](../app/Filament/Resources/Articles/ArticleResource.php), bo różnią się tylko przedrostkiem `intro` lub `full`. Pola tekstowe mają nazwy `images.intro_alt` itd., więc Filament sam zapisuje je w kolumnie JSON. Plik zapisuje, podmienia i usuwa `SpatieMediaLibraryFileUpload`.

Etykiety są w `articles.images.*` w trzech językach. Formaty, limit rozmiaru, wymagany tekst alternatywny i czyszczenie tekstów należą do kroku 4.

Sprawdzono (Claude): `FilamentArticleTest` 19 zaliczonych, w tym 2 nowe (zapis i wczytanie obu zdjęć z tekstami, edycja artykułu bez zdjęć), `ArticleTest` 14, `TranslationFilesTest` 2, Pint i PHPStan czyste.

Sprawdzono w przeglądarce (Sebastian, 2026-12-29): zapis i ponowne otwarcie artykułu z dwoma zdjęciami poniżej 2 MB i czterema tekstami, układ sekcji na wąskim ekranie.

## 4. Walidacja

- **4a. Pliki:** `acceptedFileTypes()` przepuszcza JPEG, PNG i WebP, a `maxSize(5000)` ogranicza rozmiar do 5 MB. Wartość 5000, a nie 5120, bo pole liczy 1 MB jako 1000 KB i pokazywałoby „5.1 MB”. Rozmiar jest sprawdzany przed formatem, więc duży plik innego typu dostaje komunikat o rozmiarze. Pole w przeglądarce przyjmuje do 5 000 000 bajtów, walidacja serwera do 5 120 000 (1 KB = 1024 bajty), a PHP do 5 242 880. Dla użytkownika decyduje limit w przeglądarce.
- **4b. Komunikat o formacie:** napisy pola pochodzą z biblioteki FilePond w pakiecie Filamenta i nie mają ustawienia w PHP. Własne teksty (`articles.images.type_not_allowed`, `allowed_types`) przekazuje `extraAlpineAttributes()` przez `setOptions()`. Rozwiązanie używa wewnętrznej nazwy `pond`. Gdy zmieni się po aktualizacji Filamenta, wróci domyślny napis i może pojawić się błąd w konsoli przeglądarki, a walidacja będzie działać dalej. Po aktualizacji sprawdź komunikat ręcznie.
- **4c. Tekst alternatywny:** wymagany tylko wtedy, gdy ta sama sekcja ma zdjęcie. Podpis jest opcjonalny.
- **4d. Czyszczenie tekstów:** `dehydrateStateUsing()` zapisuje `null` w obu tekstach, gdy sekcja nie ma zdjęcia. Dzieje się to przy zapisie, więc podmiana zdjęcia zachowuje teksty.

Sprawdzono w przeglądarce (Sebastian, 2026-12-29): komunikaty o formacie i rozmiarze, wymagany tekst alternatywny, czyszczenie tekstów po usunięciu i zachowanie ich po podmianie. Log Apache potwierdza przyjęcie plików po zmianie limitu PHP.

## 6. Testy

- **6a. Walidacja:** wymagany tekst alternatywny przy opcjonalnym podpisie oraz odrzucenie dokumentu PDF, formatu GIF i pliku ponad limit bez zapisu w bazie i na dysku. Wynik (Sebastian, 2026-12-29): `FilamentArticleTest` 23 zaliczone.
- **6b. Usuwanie i podmiana:** usunięcie zdjęcia razem z plikiem i tekstami bez wpływu na drugie zdjęcie, podmiana z zachowaniem tekstów, usunięcie artykułu bez pozostawionych mediów. Wynik (Sebastian, 2026-12-29): `FilamentArticleTest` 26 zaliczonych.

## 7. Kontrola jakości

- **7a. Kontrola automatyczna** (Sebastian, 2026-12-29): Pint i PHPStan bez błędów, 59 testów obszaru zaliczonych (`ArticleTest`, `FilamentArticleTest`, `FilamentEditorAccessTest`, `RecordFormToolbarTest`, `TranslationFilesTest`).
- **7b. Przeglądarka** (Sebastian, 2026-12-29), 6 z 6 punktów: artykuł tylko ze zdjęciem wprowadzenia, format WebP, etykiety i komunikat o formacie po angielsku i niemiecku, dodanie zdjęcia przez Redaktora, usunięcie artykułu ze zdjęciami.
- **7c. Przegląd** (Codex, uwagi zweryfikował Claude, 2026-12-29): kod aplikacji bez zmian. Dodano testy przyjmowania PNG, WebP i JPEG 5000 KB oraz podmiany w obu kolekcjach. Wynik (Claude): 63 testy obszaru zaliczone, Pint i PHPStan bez błędów.
- **7d. Pełny zestaw testów** na GitHubie, uruchomienie [52497282258](https://github.com/SebMagacy/sportowiada/actions/runs/52497282258) na `1c51413`: 416 zaliczonych, 2 pominięte. Audyt struktury zaliczony.

## Znane ograniczenie

Przy edycji wtyczka Filamenta usuwa stare zdjęcie i zapisuje nowe przed aktualizacją artykułu. Tak samo działa ikona dyscypliny. Skutki awarii odtworzone testem diagnostycznym (Claude, 2026-12-29):

- Błąd bazy po walidacji: zostaje nowe zdjęcie ze starymi tekstami. Zwykle wystarczy ponowić zapis.
- Błąd dysku: stare zdjęcie jest utracone, trzeba dodać je ponownie. Nowy artykuł powstaje bez zdjęcia.
- Samo włączenie transakcji w panelu nie pomaga: po błędzie bazy wpis starego zdjęcia wskazuje na usunięty plik.

Rozwiązanie wymagałoby własnego mechanizmu dla wszystkich modułów z mediami, więc jest poza #103.

## Wymaganie środowiska

Witryna lokalna działa przez PHP-FPM 8.5. Odczytane limity:

| Ustawienie | Wartość | Dla zdjęcia 5 MB |
| --- | --- | --- |
| PHP `upload_max_filesize` | 5 MB (domyślnie 2 MB) | wystarcza, zmienione lokalnie 2026-12-29 |
| PHP `post_max_size` | 8 MB | wystarcza, pliki są przesyłane pojedynczo |
| Livewire, plik tymczasowy | 12 MB (12288 KB) | wystarcza |
| Media Library `max_file_size` | 10 MB | wystarcza |

Przy domyślnym limicie 2 MB PHP odrzucało zdjęcie 2,1 MB (odpowiedź `422`), a pole pokazywało tylko „Przesyłanie nie powiodło się”. Testy automatyczne tego nie wykrywają. To samo ustawienie jest potrzebne na każdym środowisku z panelem.
