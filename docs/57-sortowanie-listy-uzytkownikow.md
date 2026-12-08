# 57. Sortowanie listy użytkowników — issue #69

## Cel

Osoba przeglądająca listę użytkowników może zmienić kolejność rekordów, klikając nagłówek kolumny. Sortowanie korzysta z wbudowanego mechanizmu tabel Filament, bez własnych przycisków. Zakres i kryteria akceptacji zapisano w [zgłoszeniu #69](https://github.com/SebMagacy/sportowiada/issues/69).

## Sortowalne kolumny

Kolumny ustawiono w [UserResource.php](../app/Filament/Resources/Users/UserResource.php):

| Kolumna | Konfiguracja | Kolejność |
| --- | --- | --- |
| Imię i nazwisko | `sortable(query: LocalizedCollationSort::by(['last_name', 'first_name']))` | najpierw nazwisko, potem imię |
| E-mail | `sortable(query: LocalizedCollationSort::by(['email']))` | według adresu |
| ID | `sortable()` | według identyfikatora |

`full_name` to akcesor modelu, a nie kolumna bazy, dlatego sortowanie wskazuje kolumny `last_name` i `first_name` wprost. Kolumna Role (`roles.name`) nie jest sortowalna, ponieważ pochodzi z relacji wiele-do-wielu i jej kolejność byłaby niejednoznaczna.

Pierwsze kliknięcie nagłówka sortuje rosnąco, kolejne odwraca kierunek. Bez wybranego sortowania obowiązuje dotychczasowa kolejność `defaultSort('id')`.

## Kolejność zgodna z językiem panelu — issue #71

Kolumny tekstowe sortuje [LocalizedCollationSort](../app/Filament/Tables/LocalizedCollationSort.php). Metoda `by()` zwraca funkcję przekazywaną do `sortable(query: ...)`. Filament wywołuje ją z zapytaniem i kierunkiem sortowania.

Na MySQL i MariaDB każda kolumna jest sortowana przez `ORDER BY kolumna COLLATE ...` z collation wybraną według języka panelu (`app()->getLocale()`):

| Język | Collation |
| --- | --- |
| `pl` | `utf8mb4_polish_ci` |
| `de` | `utf8mb4_german2_ci` |
| pozostałe | `utf8mb4_unicode_ci` |

Na innych bazach, np. SQLite w testach, klasa używa zwykłego `orderBy`. Kierunek inny niż `desc` jest traktowany jako `asc`, więc do zapytania nie trafia tekst z zewnątrz.

## Pomoc

Artykuł listy ma sekcję o sortowaniu w wersji [polskiej](pomoc/pl/lista-uzytkownikow.md), [angielskiej](pomoc/en/lista-uzytkownikow.md) i [niemieckiej](pomoc/de/lista-uzytkownikow.md).

## Weryfikacja

- Testy w `FilamentUserTest` sprawdzają sortowanie rosnąco i malejąco po imieniu i nazwisku (z dwiema osobami o tym samym nazwisku), po adresie e-mail oraz domyślną kolejność po ID i sortowanie malejące. Test `test_sorting_applies_to_search_results` sprawdza, że sortowanie porządkuje wyniki wyszukiwania i nie przywraca odfiltrowanych kont.
- Polecenie `php artisan test --compact --filter="test_users_are_sorted|test_sorting_applies_to_search_results" tests/Feature/FilamentUserTest.php` zakończyło się wynikiem **4 zaliczonych testów i 19 asercji**.
- Ręcznie sprawdzono, że przy samym `defaultSort('id')` żaden nagłówek nie jest oznaczony jako aktywny. Filament wskazuje kolumnę i kierunek dopiero po kliknięciu nagłówka. Zgadza się to z kryterium akceptacji: bez aktywnego sortowania obowiązuje kolejność domyślna.
- Kolumny `first_name`, `last_name` i `email` w MySQL mają collation `utf8mb4_unicode_ci`. Zapytanie porównawcze wykazało, że ta collation nie odróżnia liter Ć, Ś, Ź i Ż od liter bez znaków diakrytycznych, np. Śliwa trafia przed Sowę, a Ćwik przed Czarneckiego. Ł jest sortowane poprawnie. Collation `utf8mb4_polish_ci` daje kolejność zgodną z polskim alfabetem. Poprawkę opisuje sekcja o kolejności zgodnej z językiem panelu (#71).
- `LocalizedCollationSortTest` sprawdza dobór collation i zapytanie na SQLite. `LocalizedCollationSortMysqlTest` sprawdza rzeczywistą kolejność w MySQL dla języka polskiego, niemieckiego i angielskiego oraz sortowanie kolumny Imię i nazwisko na liście użytkowników Filament (Czarnecki, Ćwik, Sowa, Śliwa, Żak). Przed odświeżeniem bazy test MySQL sprawdza, że połączenie to `mysql`, a baza to `sportowiada_test_a1b2`.
- Testy MySQL należą do grupy `mysql`. `phpunit.xml` ją pomija, a `phpunit.mysql.xml` uruchamia tylko ją: `vendor/bin/phpunit --configuration=phpunit.mysql.xml`.
- Użytkownik potwierdził przejście testów SQLite i MySQL, w tym testu sortowania listy użytkowników w Filament.
