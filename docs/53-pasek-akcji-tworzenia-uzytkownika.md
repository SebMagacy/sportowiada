---
tags:
  - filament
  - uzytkownicy
  - formularz
---

# 53. Pasek akcji formularza tworzenia użytkownika — issue #59

## Cel i status

Etap dotyczy [#59 — Użytkownicy: pasek akcji nad formularzem tworzenia konta](https://github.com/SebMagacy/sportowiada/issues/59). Rozpoczęty 02.12.2026; przeniesienie trzech akcji wdrożone przez użytkownika, układ potwierdzony. Walidacja pustego formularza potwierdzona przez użytkownika; zapis i powrót do listy również potwierdzone; pozostałe operacje pozostają do sprawdzenia. Jest odrębny od #58 dotyczącego tytułów PL/EN.

## Potwierdzony stan początkowy

Asystent odczytał issue, instrukcje, lokalne reguły i kod. Przed utworzeniem tego rozdziału Git był czysty: `main...origin/main`, HEAD `eb485bb`. Zainstalowane wersje: Laravel 13.42.0, Filament 5.11.3, Shield 4.3.1. Domyślne PHP CLI to 8.4.22; dostępne PHP aplikacji: `C:/wamp64/bin/php/php8.5.12/php.exe` (8.5.12).

W stanie początkowym `CreateUser` nie nadpisywał `getHeaderActions()` ani `getFormActions()`. Wspólny `filament.catalog-header` przekazuje `getCachedHeaderActions()` do `catalog-toolbar`. Tytuł pozostaje teleportowany do istniejącego nagłówka panelu.

Odczyt lokalnego vendor potwierdził: standardowy formularz ma `id('form')` i obsługę `create`; akcja tworzenia używa `submit()`, a `formId('form')` przekazuje do przycisku atrybut HTML `form="form"`. Akcja dodania kolejnego wywołuje `createAnother`; akcje nagłówka są rejestrowane przez Filament. Nie jest to potwierdzenie działania w przeglądarce.

## Krok 1 — wykonany: przeniesienie akcji

Użytkownik dodał w `app/Filament/Resources/Users/Pages/CreateUser.php`, po `getHeader()`:

```php
protected function getHeaderActions(): array
{
    return [
        $this->getCreateFormAction()->formId('form'),
        ...($this->canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
        $this->getCancelFormAction(),
    ];
}

protected function getFormActions(): array
{
    return [];
}
```

Pierwsza metoda umieszcza standardowe akcje w istniejącym pasku; powiązanie z formularzem jest potrzebne, ponieważ przycisk tworzenia znajduje się poza nim. Druga usuwa dolny zestaw przycisków. Pozostają fabryki akcji i mechanizmy Filamentu, w tym skróty. Nie kopiujemy `create()` ani walidacji i autoryzacji.

Kryterium tego kroku: po otwarciu tworzenia użytkownika trzy dotychczasowe akcje są nad polami, brak dolnego duplikatu, tytuł i ikona zachowują położenie. Na tym kroku nie tworzymy konta.

## Dalszy plan — niewykonany

Wykonać właściwe testy i kontrole projektu przed zakończeniem etapu. Ręczne próby trzech przeniesionych akcji oraz obu skrótów zostały potwierdzone. Zachować losowe hasło, autorów rekordu, domyślną rolę, transakcję, wysyłkę linku po zatwierdzeniu i komunikaty wyniku wysyłki.

Następnie małymi krokami uzgodnić i wdrożyć: „Zastosuj” z uwzględnieniem prawa edycji, „Zapisz i zamknij”, „Zapisz i dodaj kolejnego” oraz „Anuluj”. Standardowe anulowanie Filamentu korzysta z historii przeglądarki; docelowy jednoznaczny powrót do listy wymaga osobnego kroku. Grupowanie, ikony, kolory i EN dopracować później. Lista użytkowników pozostaje poza zakresem; weryfikacja mobilna ma istniejące #51/#12.

## Wykonane zmiany i weryfikacja

Asystent utworzył ten rozdział i odnośnik w `docs/README.md`. Użytkownik wykonał zmianę `CreateUser` i potwierdził sukces zrzutem ekranu. Zrzut pokazuje trzy akcje nad polami, brak dolnego duplikatu oraz zachowane położenie tytułu i ikony. Asystent odczytał kod i potwierdził obecność obu metod zgodnych z opisem. Na etapie potwierdzania układu nie uruchamiano testów ani formatowania. Wynik późniejszego uruchomienia testów opisano poniżej. Użytkownik potwierdził ręczne sprawdzenie walidacji: kliknięcie „Utwórz” przy pustych polach pozostawia formularz otwarty, pokazuje informacje o wymaganych polach i nie wyświetla komunikatu utworzenia konta. Nie weryfikowano osobno bazy danych. Użytkownik potwierdził sukces rzeczywistego zapisu przez górny przycisk „Utwórz”: powrót do listy, obecność nowego użytkownika i komunikat wyniku operacji. Użytkownik następnie potwierdził, że zarówno „Utwórz”, jak i „Utwórz i utwórz kolejny” wyświetlają komunikat o wysłaniu linku do ustawienia hasła. Potwierdzenie dotyczy komunikatu aplikacji; dostarczenia wiadomości nie sprawdzono osobno. Użytkownik jednoznacznie potwierdził również, że po „Utwórz i utwórz kolejny” pozostaje na stronie dodawania, a wszystkie pola formularza są wyczyszczone. Użytkownik potwierdził działanie anulowania w opisanej próbie wejścia z listy: powrót bez zapisu. Nie sprawdzono osobno anulowania po bezpośrednim wejściu na adres formularza ani po dodaniu kolejnego konta. Użytkownik potwierdził działanie Ctrl+S z wypełnionym formularzem: utworzenie konta, powrót do listy i komunikat wyniku, bez okna zapisywania strony przeglądarki. Użytkownik potwierdził pełny sukces próby Ctrl+Shift+S: utworzenie konta z komunikatem, pozostanie na stronie dodawania i wyczyszczenie pól, bez otwierania okna przeglądarki.

## Testy istniejącej logiki tworzenia

Użytkownik uruchomił przez PHP 8.5.12 polecenie `artisan test --compact tests/Feature/FilamentCreateUserTest.php`. Wynik: **15 passed, 133 assertions**, czas 186.57 s. Jest to wynik istniejących testów tworzenia, uzupełniający ręczne próby paska; nie potwierdza jeszcze przyszłej akcji „Zastosuj” ani pełnej suity. Użytkownik uruchomił `vendor/bin/pint --dirty --format agent`; wynik: `passed`. Asystent ponownie przejrzał diff aplikacji: zmiana obejmuje wyłącznie dwie metody rozmieszczenia standardowych akcji; logika tworzenia pozostaje bez zmian. `git diff --check` nie zgłosił błędów białych znaków w śledzonych zmianach. Użytkownik uruchomił `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`; wynik: `[OK] No errors`. Użytkownik utworzył commit `1678178` (Refs #59); GrumPHP uruchomił PHPStan z wynikiem poprawnym. Następnie użytkownik potwierdził push `eb485bb..1678178 main -> main`. Asystent sprawdził po publikacji: katalog roboczy czysty i `main...origin/main`. Ten zapis wyniku publikacji dodano później lokalnie, więc nie jest częścią commita `1678178`. Nie sprawdzono jeszcze wyniku CI dla tego commita.

## Uzgodnienie następnego kroku

Użytkownik zaakceptował ukrywanie przyszłej akcji „Zastosuj” przed osobami bez prawa edycji użytkowników. Implementacja pozostaje niewykonana. Przed jej rozpoczęciem użytkownik zdecydował opublikować dotychczasowe przeniesienie akcji i dokumentację na GitHub. Jest to częściowa realizacja #59, bez zamykania zgłoszenia.


## Krok 2 — wykonany: etykieta zapisu z powrotem do listy

03.12.2026 użytkownik dodał klucz `users.save_and_close` w `lang/pl/users.php` („Zapisz i zamknij”) i `lang/en/users.php` („Save and close”). W `CreateUser::getHeaderActions()` standardowa akcja tworzenia otrzymała `->label(__('users.save_and_close'))`, zachowując `formId('form')`. Asystent potwierdził kod odczytem; użytkownik potwierdził pełny sukces ręcznej próby obu języków, położenie akcji nad polami i brak dolnego duplikatu. Zmiana dotyczy etykiety, bez nowej logiki zapisu. Wcześniejsze testy i kontrole dotyczą wersji sprzed tej zmiany; nie uruchamiano ich ponownie na tym kroku.

## Krok 3 — wykonany: etykieta dodawania kolejnego

Użytkownik dodał `users.save_and_create_another` w PL („Zapisz i dodaj kolejnego”) i EN („Save and add another”), a standardowej akcji `getCreateAnotherFormAction()` przypisał tę etykietę przez `label()`. Asystent potwierdził kod odczytem; użytkownik potwierdził pełny sukces ręcznej próby etykiet PL/EN. Mechanizm `createAnother` pozostał bez zmian. Następny krok to implementacja „Zastosuj”; jej działanie nie zostało jeszcze wdrożone ani sprawdzone.

## Krok 4 — implementacja „Zapisz”, działanie do sprawdzenia

Użytkownik wdrożył akcję o technicznej nazwie `apply` i zmienił jej uzgodnioną etykietę z „Zastosuj” na „Zapisz” / „Save”. Nazwy mają tworzyć spójny zestaw z „Zapisz i zamknij” oraz „Zapisz i dodaj kolejnego”. Istniejący klucz tłumaczenia to `users.apply`.

Asystent potwierdził odczytem import `Action`, chronioną flagę `$redirectToEdit`, akcję wywołującą standardowe `create()` i zerowanie flagi w `finally`. `getRedirectUrl()` wybiera edycję, jeśli flaga jest ustawiona, rekord istnieje i `UserResource::canEdit($record)` pozwala na edycję; pozostałe przypadki prowadzą do listy. Przed zapisem akcja korzysta z `authorize(fn (): bool => UserResource::canEdit(new User))`; obecna polityka sprawdza samo `Update:User`. Nie skopiowano logiki zapisu Filamentu.

Użytkownik potwierdził wygląd etykiet „Zapisz” / „Save”. Nie traktujemy tego jako potwierdzenia zapisu nową akcją, jej walidacji ani ukrywania i blokowania bez prawa edycji. Te próby i znaczące testy nowego zachowania pozostają do wykonania. Wyniki testów wcześniejszego commita nie obejmują tej implementacji.

## Walidacja nowej akcji — sprostowanie i wynik

Użytkownik wyjaśnił, że wcześniejszy komunikat utworzenia konta pojawił się po wpisaniu danych, więc nie dowodził ominięcia walidacji pustego formularza. Następnie przekazał zrzut strony tworzenia z pustymi polami i błędami wymaganych pól imienia, nazwiska oraz e-maila, bez widocznego komunikatu sukcesu. Zrzut potwierdza wynik próby walidacji w interfejsie; nie sprawdzano osobno bazy danych. Nie stwierdzono na tej podstawie błędu wymagającego poprawki. Użytkownik następnie potwierdził pełny sukces próby z poprawnymi danymi: „Zapisz” tworzy konto, pokazuje komunikat wyniku i otwiera edycję utworzonego użytkownika, z tytułem „Edytuj użytkownika”, adresem kończącym się `/edit` i zapisanymi danymi. Użytkownik potwierdził również próbę zmiany wariantu zapisu: po kliknięciu „Zapisz” na pustym formularzu i błędach walidacji, bez odświeżenia uzupełnił dane i wybrał „Zapisz i zamknij”. Konto zostało utworzone, a przekierowanie prowadziło do listy, zgodnie z wybranym wariantem. Wynik próby widoczności bez prawa edycji opisano poniżej; blokowanie niedozwolonego wywołania po stronie serwera wymaga pokrycia testem.


## Próba bez prawa edycji — przyczyna wyjaśniona, ukrywanie potwierdzone

Użytkownik skonfigurował rolę `panel_user`; na zrzucie sekcji Użytkownik zaznaczone są podgląd listy i tworzenie, a edycja jest wyłączona. Następny zrzut formularza na koncie testowym (inicjały PK) nadal pokazuje „Zapisz”. Nie potwierdzono poprawnego ukrywania akcji. Odczyt kodu potwierdza istniejące `authorize()` i politykę opartą na `Update:User`; Filament uwzględnia wynik autoryzacji przy widoczności. Użytkownik pokazał przypisanie wyłącznie roli `panel_user` kontu 44. Następnie wykonał odczyt przez Tinker: rola, efektywne uprawnienie konta i polityka zwróciły `true` dla edycji. Użytkownik wyjaśnił, że nie zapisał zmiany roli. Po zapisaniu potwierdził poprawne działanie próby: „Zapisz” jest ukryte, pozostałe trzy akcje widoczne. Przyczyną była niezapisana konfiguracja, nie błąd kodu; nie wprowadzano poprawki. Nie wykonano jeszcze testu wymuszonego wywołania niedozwolonej akcji po stronie serwera.


## Zapis bez prawa edycji — potwierdzony ręcznie

Użytkownik na koncie testowym bez `Update:User` potwierdził pełny sukces próby „Zapisz i zamknij”: konto zostało utworzone, pojawił się komunikat wyniku, nastąpił powrót do listy użytkowników. Ograniczenie nowej akcji „Zapisz” nie blokuje dozwolonego tworzenia. Automatyczne pokrycie nowej akcji i jej autoryzacji pozostaje do uzupełnienia.

## Automatyczne testy nowego zachowania — przygotowane przez asystenta

Na wyraźne zlecenie użytkownika asystent dodał 6 metod do `tests/Feature/FilamentCreateUserTest.php`: zapis i przekierowanie do edycji na koncie panelowym z prawem edycji; odrzucenie pustego formularza bez zapisu i wysyłki; powrót do listy po zmianie wariantu zapisu po błędzie; ukrywanie i blokada bezpośredniego montowania akcji bez prawa edycji; dozwolone tworzenie z powrotem do listy bez prawa edycji; dozwolone tworzenie kolejnego z wyczyszczeniem formularza bez prawa edycji. Dwa ostatnie warianty mają osobne testy, bo różnią się wynikiem. Wspólny lokalny helper tworzy konto `panel_user` z prawem listy i tworzenia. Wysyłka powiadomień jest izolowana przez fake; testy sprawdzają bazę i odpowiednie skutki uboczne.

Użytkownik ustalił: lokalnie tylko pojedynczy test blokady; pełny zestaw na GitHub. Początkowe uruchomienie całego pliku przerwano bez raportu po tej dyspozycji. Pierwszą próbę pojedynczego testu zablokował odczyt `vendor/autoload.php`; po ponowieniu z szerszym dostępem test `test_save_without_update_permission_is_hidden_and_cannot_create_account` przeszedł: **1 passed, 8 assertions, 18.967 s**. Pozostałe nowe przypadki nie zostały uruchomione lokalnie i oczekują na GitHub Actions. Nie przypisujemy im jeszcze wyniku zaliczenia.

Po przygotowaniu testów asystent uruchomił Pint dla zmienionych plików: `passed`. Użytkownik uruchomił `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`: `[OK] No errors`. Asystent przejrzał zmianę aplikacji i tłumaczeń, potwierdził zachowanie istniejącej logiki tworzenia oraz brak błędów w `git diff --check`. Te wyniki dotyczą bieżących zmian z nową akcją i testami; wynik pełnej suity na GitHub pozostaje do potwierdzenia po publikacji.

## Publikacja wariantów zapisu

Użytkownik utworzył commit `cb6442b` (Refs #59); GrumPHP uruchomił PHPStan poprawnie. Asystent sprawdził następnie lokalny stan: `HEAD` i `origin/main` wskazują `cb6442bf5e76a9bfa673791b273e3b48e5ed2502`, katalog roboczy był czysty. Odczyt GitHub nie wykazał przebiegu `push` ani `workflow_dispatch` dla tego commita w chwili sprawdzenia. Workflow „Próba testów Laravel” ma wyłącznie ręczny wyzwalacz `workflow_dispatch`, więc sam push go nie uruchamia. Pełne testy nadal oczekują na ręczne uruchomienie. Ten wpis dokumentacji dodano po commicie i pozostaje lokalną zmianą.

## Wynik pełnej suity na GitHub i poprawka testu

Użytkownik przekazał wynik dla opublikowanego kodu: **1 failed, 2 skipped, 238 passed, 1562 assertions**, czas 55.39 s. Nie przeszedł nowy test dodawania kolejnego bez prawa edycji: pole `first_name` nadal zawierało „Anna” zamiast pustego stanu.

Asystent ustalił przyczynę w teście: `callAction('createAnother')` uruchamia mechanizm montowanych akcji, podczas gdy standardowa akcja Filamentu ma `action('createAnother')` jako nazwę metody Livewire. W lokalnym vendor `HasAction::getActionFunction()` zwraca callback tylko dla Closure; przycisk ze stringiem kieruje kliknięcie do metody Livewire. Poprawiono wyłącznie test na `call('createAnother')`, pozostawiając asercje resetu formularza, zapisu i wysyłki. Nie zmieniono aplikacji ani vendor. Próba uruchomienia poprawionego testu przez asystenta została przerwana przed uzyskaniem wyniku; użytkownik następnie uruchomił tylko poprawiony test i potwierdził **1 passed, 14 assertions**, czas 3.84 s. Pełna suita po poprawce nadal oczekuje na ponowienie na GitHub.


## Pełna suita po poprawce testu — zaliczona

Użytkownik przekazał wynik ponownego przebiegu na GitHub: **239 passed, 2 skipped, 1568 assertions**, czas 29.59 s. Asystent sprawdził lokalnie: `HEAD` i `origin/main` wskazują commit `0b6c0f50a6d62af16a9cf4aa5c0ed26ff5cf2bff` z poprawką testu; katalog roboczy był czysty przed niniejszym wpisem. Wynik pełnej suity pochodzi od użytkownika. Kolejne grupowanie akcji i ikony nie są jeszcze częścią tej zweryfikowanej wersji.

## Grupowanie opcji zapisu — wygląd potwierdzony

05.12.2026 użytkownik potwierdził sukces otwarcia formularza i rozwijania menu „Opcje zapisu” z dwoma wariantami. Asystent odczytał kod: `ActionGroup` zawiera standardową akcję tworzenia z `submit(null)->action('create')` oraz warunkową akcję dodawania kolejnego; „Zapisz” i „Anuluj” pozostają poza grupą. Klucz `users.save_options` istnieje w PL i EN. Nie potwierdzono osobno angielskiego widoku ani działania zapisów i skrótów po przeniesieniu do menu. Formatowanie metody i kolejność importów wymagają Pint przed publikacją. Pełna suita poprzedniego commita nie obejmuje grupowania.

## Zapis z menu — potwierdzony ręcznie

Użytkownik potwierdził sukces „Opcje zapisu → Zapisz i zamknij” z poprawnymi danymi: utworzenie konta, komunikat wyniku i powrót do listy. Przekazał zrzuty porównujące menu „Działania” na liście oraz „Opcje zapisu” formularza i wskazał potrzebę dopracowania wyglądu. Kolejny krok obejmie ikony akcji formularza; nie zmieniamy listy użytkowników. Dodawanie kolejnego z menu i skróty po grupowaniu nadal wymagają osobnych prób.

## Ikony i kolor anulowania — potwierdzone

Użytkownik dodał ikony Heroicons: BookmarkSquare dla „Zapisz”, CheckCircle dla „Zapisz i zamknij”, PlusCircle dla dodania kolejnego i XMark dla anulowania. „Anuluj” otrzymało `color('danger')` na wyraźną prośbę użytkownika. Asystent potwierdził kod odczytem; zrzut użytkownika pokazuje ikony i czerwony przycisk anulowania. Użytkownik zaakceptował ogólny wygląd i poprosił o wyrównanie menu. Proponowany kolejny krok: `dropdownPlacement('bottom-start')` w istniejącym ActionGroup, aby lewa krawędź menu pokrywała się z lewą krawędzią przycisku „Opcje zapisu”. Wyrównanie nie jest jeszcze wykonane ani potwierdzone.


## Wyrównanie i dodawanie kolejnego z menu — potwierdzone

Użytkownik wdrożył `dropdownPlacement('bottom-start')` i potwierdził poprawne wyrównanie menu do przycisku; wcześniejszy opis planu wyrównania jest już wykonany. Asystent potwierdził konfigurację odczytem kodu. Użytkownik następnie potwierdził sukces „Opcje zapisu → Zapisz i dodaj kolejnego”: utworzenie konta z komunikatem wyniku, pozostanie na stronie dodawania i wyczyszczenie wszystkich pól. Skróty po grupowaniu pozostają do sprawdzenia.

## Klawiatura po grupowaniu — częściowo potwierdzona

Użytkownik potwierdził Ctrl+S z wypełnionym formularzem i zamkniętym menu „Opcje zapisu”: utworzenie konta, komunikat wyniku i powrót do listy, bez okna zapisywania strony. Dodatkowo potwierdził działanie wyboru opcji klawiaturą; nie podał konkretnych użytych klawiszy, więc nie przypisujemy wyniku osobnym kombinacjom. Użytkownik następnie potwierdził Ctrl+Shift+S przy zamkniętym menu: utworzenie konta z komunikatem wyniku, pozostanie na stronie dodawania i wyczyszczenie pól, bez okna przeglądarki.


## Końcowy wygląd EN — potwierdzony

Użytkownik potwierdził sukces i przekazał zrzut formularza z rozwiniętym menu po przełączeniu na EN: „Save”, „Save options”, czerwone „Cancel”, „Save and close” oraz „Save and add another”. Widoczne ikony i wyrównanie menu są zgodne z polskim wariantem. Próba dotyczy wyglądu; nie przypisujemy jej ponownego sprawdzenia zapisu. Grupowanie i oprawa pozostają do końcowych kontroli oraz publikacji. Pomoc z opisem widoku do pracy inżynierskiej jest odrębnym planem, jeszcze niewdrożonym.

## Końcowe kontrole grupowania i oprawy

Użytkownik uruchomił `vendor/bin/pint --dirty --format agent` dla bieżącej wersji: `passed`. Nie zgłoszono poprawek formatowania. Użytkownik uruchomił następnie `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`: `[OK] No errors`. Asystent przejrzał końcowy diff aplikacji i tłumaczeń: zakres obejmuje grupowanie, ikony, kolor anulowania i etykietę opcji zapisu, bez zmian logiki tworzenia kont. `git diff --check` nie zgłosił błędów białych znaków. Stan Git obejmuje cztery pliki #59, bez lokalnych zmian #60. Kontrola przy commicie, publikacja oraz pełna suita dla grupowania i ikon pozostają do potwierdzenia; wcześniejszy wynik 239 passed nie obejmuje tych zmian.


## Publikacja i końcowy wynik pełnej suity

Użytkownik utworzył commit `21d6680` („Zgrupuj opcje zapisu użytkownika i dopracuj pasek akcji”, Refs #59). GrumPHP uruchomił PHPStan z wynikiem poprawnym. Użytkownik potwierdził push `1319bca..21d6680 main -> main`. Asystent sprawdził następnie czysty katalog roboczy oraz zgodność HEAD i origin/main z `21d6680f1200f1fe6fea2f257c792878853b14f1`.

Użytkownik uruchomił pełne testy na GitHub i przekazał wynik: **255 passed, 2 skipped, 1629 assertions**, czas **57.17 s**. Ten wynik obejmuje końcowe grupowanie i oprawę paska, w odróżnieniu od wcześniejszego wyniku dla `0b6c0f5`. Nie ustalano ponownie przyczyny dwóch pominiętych testów i nie traktujemy ich jako zaliczonych.

Zakres #59 został wdrożony i zweryfikowany opisanymi próbami ręcznymi, testami oraz kontrolami. Ostateczne nazwy to „Zapisz” (pierwotnie „Zastosuj”), „Opcje zapisu” z wariantami „Zapisz i zamknij” i „Zapisz i dodaj kolejnego” oraz czerwone „Anuluj”. Nowa akcja respektuje prawo edycji. Nie kopiowano mechanizmu tworzenia Filamentu. Pomoc z opisem widoku pozostaje odrębnym, niewdrożonym planem.

Ten zapis powstał po publikacji kodu; pozostaje do osobnego commita dokumentacji. Zamknięcie issue #59 nie zostało jeszcze wykonane.
