# 56. Pomoc na liście użytkowników — issue #66

## Cel

Osoba przeglądająca listę użytkowników może otworzyć instrukcję bezpośrednio z paska akcji, tak jak w formularzu „Dodaj użytkownika” opisanym w [rozdziale 55](55-pomoc-formularza-dodawania-uzytkownika.md). Zakres prac i kryteria akceptacji zapisano w [zgłoszeniu #66](https://github.com/SebMagacy/sportowiada/issues/66).

## Jak działa pomoc

Przycisk „Pomoc” stoi przy prawej krawędzi paska akcji. Po lewej pozostają „Dodaj użytkownika” i menu „Działania”. Przycisk otwiera okno modalne z artykułem o liście. Okno działa tak samo jak w formularzu dodawania: otwiera się klawiszem Enter, a zamyka przyciskiem „Zamknij” lub klawiszem Escape.

Przycisk jest widoczny również przy pustym katalogu. Menu „Działania” wtedy nie występuje, ponieważ bez tabeli nie ma rekordów do zaznaczenia.

Po otwarciu fokus trafia na samo okno, dlatego artykuł zawsze zaczyna się od początku. Wcześniej Filament ustawiał fokus na pierwszym dostępnym przycisku, czyli „Zamknij” w stopce, a przeglądarka przewijała treść do końca. Klawisz Tab przechodzi przez treść do przycisku „Zamknij”, który ma pierścień fokusu w kolorze motywu, tak jak przyciski paska akcji.

Artykuł opisuje funkcje listy: wyszukiwanie po imieniu, nazwisku i adresie e-mail, przejście do edycji, akcję „Role”, usuwanie zaznaczonych kont, przycisk „Dodaj użytkownika” i komunikat przy pustym katalogu. Dostępność akcji „Role”, usuwania i dodawania zależy od uprawnień, co artykuł zaznacza.

## Wspólna fabryka akcji

[ContextHelpAction.php](../app/Filament/Actions/ContextHelpAction.php) buduje akcję pomocy kontekstowej z artykułu panelu `pomoc`:

```php
ContextHelpAction::make('lista-uzytkownikow'),
```

Fabryka nadaje akcji nazwę `help` i wygląd `generic()`. Ustawia też atrybuty okna: `autofocus` i `tabindex="-1"` przenoszą początkowy fokus na okno, a klasa `catalog-help-modal` pozwala regule w [filament.css](../resources/css/filament.css) wyróżnić fokus przycisków. Domyślny pierścień szarego przycisku Filamenta różni się od zwykłej obwódki tylko grubością i jest praktycznie niewidoczny. Korzystają z niej [ListUsers.php](../app/Filament/Resources/Users/Pages/ListUsers.php) i [CreateUser.php](../app/Filament/Resources/Users/Pages/CreateUser.php), dlatego konfiguracja z rozdziału 55 nie jest już powtarzana w stronach. Kolejne widoki mogą dodać pomoc jedną linią, podając identyfikator artykułu.

## Układ paska akcji

Komponent [catalog-toolbar.blade.php](../resources/views/components/catalog-toolbar.blade.php) rozdziela akcje nagłówka na dwie grupy. Akcje `HelpAction` trafiają do osobnego kontenera `catalog-toolbar-end` na końcu paska, za miejscem na menu „Działania”. Reguła w [filament.css](../resources/css/filament.css) przesuwa ten kontener do prawej krawędzi.

Kolejność elementów w kodzie strony odpowiada kolejności wizualnej, więc klawisz Tab przechodzi przez „Dodaj użytkownika”, „Działania” i „Pomoc”. Rozwiązanie zastępuje klasę `create-user-help` z rozdziału 55. Przycisk nie potrzebuje już własnej klasy CSS, a układ działa w każdym widoku korzystającym z nagłówka `filament.catalog-header`.

## Gdzie aktualizować instrukcję

Artykuł istnieje w trzech wersjach: [polskiej](pomoc/pl/lista-uzytkownikow.md), [angielskiej](pomoc/en/lista-uzytkownikow.md) i [niemieckiej](pomoc/de/lista-uzytkownikow.md). Przy zmianie kolumn wyszukiwania, akcji wiersza lub akcji zbiorczych należy zaktualizować wszystkie trzy. Brak którejkolwiek wersji powoduje wyjątek przy otwieraniu listy w tym języku.

## Weryfikacja

- Ręcznie sprawdzono układ paska z rekordami i przy pustym katalogu oraz nieaktywne menu „Działania” bez zaznaczenia. Na liście sprawdzono też obsługę klawiatury: kolejność Tab, otwarcie pomocy klawiszem Enter, zamknięcie klawiszem Escape z powrotem fokusu na przycisk „Pomoc” oraz nawigację w oknie modalnym.
- Przed poprawką `document.activeElement` po otwarciu pomocy wskazywał przycisk „Zamknij” w stopce okna. Po poprawce artykuł otwiera się od początku na liście i w formularzu, a przycisk „Zamknij” ma widoczny pierścień fokusu.
- Testy w `FilamentUserTest` sprawdzają akcję `help` na liście w językach polskim, angielskim i niemieckim, również przy pustym katalogu. Test w `FilamentCreateUserTest` sprawdza pomoc w formularzu po przejściu na fabrykę.
- Polecenie `php artisan test --compact tests/Feature/FilamentUserTest.php tests/Feature/FilamentCreateUserTest.php` zakończyło się wynikiem **36 zaliczonych testów i 294 asercji**.
- Kontrola negatywna: po tymczasowej zmianie nazwy niemieckiego artykułu 5 testów pomocy przeszło, a 2 przypadki niemieckie zakończyły się oczekiwanym błędem. Po przywróceniu pliku wszystkie 7 testów przeszło (42 asercje), a artykuł nie różnił się od wersji w Git.
