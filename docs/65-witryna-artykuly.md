# 65. Witryna: strona główna i artykuły — issue #46

## Cel

Publiczna strona główna, lista artykułów i strona artykułu. Zakres i zaakceptowany plan opisuje [#46](https://github.com/SebMagacy/sportowiada/issues/46). Artykuły i ich publikację opisuje [rozdział 63](63-artykuly-i-publikacja.md), zdjęcia [rozdział 64](64-zdjecia-artykulow.md).

Stan: wszystkie kroki wykonane. Nie sprawdzono na fizycznym telefonie (#80).

## Decyzje

- Witryna pokazuje tylko artykuły opublikowane, w języku witryny lub dla wszystkich języków.
- Niedostępny artykuł zwraca 404 każdemu, także redaktorowi. Podglądu szkicu nie ma. Po zmianie aliasu stary adres zwraca 404, bez przekierowania.
- Data artykułu to początek publikacji, a bez niego data utworzenia. Kolejność: od najnowszej daty, potem od najwyższego ID. Datę pokazujemy w strefie Europe/Warsaw.
- Strona główna: do 3 wyróżnionych i do 6 najnowszych. Najnowsze pomijają tylko pokazane wyróżnione, więc czwarty wyróżniony może się w nich znaleźć.
- Lista: 12 artykułów na stronę.
- Dane publiczne: tytuł, treść, zdjęcia, kategoria (bez linku), imię i nazwisko autora, data. Bez adresu e-mail i ostatniego redaktora. Brak autora ukrywa to pole.
- Oryginalne pliki zdjęć zostają bez zmian. Kadr 16:9 na karcie to tylko CSS.
- Strona publiczna działa w Blade, bez JavaScriptu. Demonstracja i pakiety Vue zostały usunięte.

## Kroki

| Krok | Zmiana | Stan |
| --- | --- | --- |
| 1 | Widoczność, kolejność i wprowadzenie w modelu | wykonany |
| 2 | Trasy i kontroler artykułów | wykonany |
| 3 | Wspólna oprawa witryny | wykonany |
| 4 | Usunięcie Vue | wykonany |
| 5 | Data, kategoria, autor i zdjęcia | wykonany |
| 6 | Karta artykułu z „Czytaj więcej” | wykonany |
| 7 | Strona główna | wykonany |
| 8 | Testy zmiany aliasu i wycofania, fokus w treści | wykonany |
| 9 | Pełny zestaw testów i końcowe sprawdzenie | wykonany |

## Model

W [`Article`](../app/Models/Article.php):

- **`visibleOnSite()`** to jedyna reguła widoczności na witrynie. Korzysta z `wherePublicationState()`.
- **`latestFirst()`** i **`publishedAt()`** opisują tę samą datę w SQL i dla rekordu, więc muszą pozostać zgodne.
- **`renderIntro()`** zwraca oczyszczony HTML sprzed separatora „Czytaj więcej”, a bez separatora całą treść. Gdy separator jest na początku, wynik jest pusty.
- **`setUpRichContent()`** rejestruje separator raz, dla edytora i witryny. Na witrynie jest niewidoczny.

## Trasy i widoki

| Adres | Nazwa | Kontroler |
| --- | --- | --- |
| `/` | `home` | [`HomeController`](../app/Http/Controllers/HomeController.php) |
| `/artykuly` | `articles.index` | [`ArticleController`](../app/Http/Controllers/ArticleController.php) |
| `/artykuly/{alias}` | `articles.show` | [`ArticleController`](../app/Http/Controllers/ArticleController.php) |

Strona główna i lista wczytują kategorie, autorów i zdjęcia razem z artykułami, bez osobnych zapytań dla każdej karty.

Komponenty w `resources/views/components`:

- **`site-layout`**: nagłówek z nawigacją, logowanie, rejestracja i wylogowanie, link „Przejdź do treści”. Bieżąca pozycja ma `aria-current="page"`.
- **`article-card`**: karta na liście i stronie głównej. Parametr `heading` ustawia poziom nagłówka: `h2` na liście, `h3` w sekcjach strony głównej. Karta pokazuje tylko zdjęcie wprowadzenia.
- **`article-meta`**: data, kategoria i autor.

Strona artykułu wybiera zdjęcie przez `fullImage()` i pokazuje je w całości.

## Sprawdzono

- **Testy automatyczne** (Sebastian, 2026-12-31): `ArticleControllerTest` i `PublicHomeTest`, 27 zaliczonych, Pint bez uwag. Wcześniej w ramach #46 przeszły też `ArticleTest`, `FilamentArticleTest`, `ReadMoreBlockTest`, `TranslationFilesTest`, `FilamentPanelLocaleTest` i `FilamentRegistrationTest`.
- **Przeglądarka** (Sebastian, 2026-12-29–31): separator w edytorze, aktywna pozycja nawigacji, wylogowanie, „Przejdź do treści” i widoczny fokus, zdjęcie na stronie artykułu, wygląd listy, wyróżnione bez powtórzeń w najnowszych, strona główna przy 320 px bez przewijania w poziomie, 404 po wycofaniu publikacji.
- **Debugbar** (Sebastian): jedno zapytanie o media na liście.
- **Pełny zestaw testów** na GitHubie, uruchomienie [52989036626](https://github.com/SebMagacy/sportowiada/actions/runs/52989036626) na `f257b76`: 460 zaliczonych, 2 pominięte. Audyt struktury zaliczony. PHPStan bez błędów (Sebastian).
- **Końcowe sprawdzenie w przeglądarce** (Sebastian, 2027-01-02):
  - pełny przebieg: szkic niewidoczny i 404, publikacja, zmiana tytułu i aliasu (stary adres 404), wycofanie,
  - lista i artykuł ze zdjęciem przy 320, 375 i 390 px bez przewijania w poziomie,
  - „Przejdź do treści” z klawiatury pomija nawigację.
- **Niesprawdzone:** fizyczny telefon (#80).

## Odłożone

- Docelowy wygląd news/magazine. Obecna ciemna oprawa jest tymczasowa.
- Edytor przycinania zdjęć. Gotowy edytor Filamenta zastępuje oryginał przyciętym plikiem, co jest sprzeczne z decyzją z rozdziału 64.
- Podgląd szkicu, strony kategorii, tagi, przełącznik języka i optymalizacja plików zdjęć.
