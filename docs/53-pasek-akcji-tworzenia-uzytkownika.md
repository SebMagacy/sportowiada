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

Użytkownik uruchomił przez PHP 8.5.12 polecenie `artisan test --compact tests/Feature/FilamentCreateUserTest.php`. Wynik: **15 passed, 133 assertions**, czas 186.57 s. Jest to wynik istniejących testów tworzenia, uzupełniający ręczne próby paska; nie potwierdza jeszcze przyszłej akcji „Zastosuj” ani pełnej suity. Użytkownik uruchomił `vendor/bin/pint --dirty --format agent`; wynik: `passed`. Asystent ponownie przejrzał diff aplikacji: zmiana obejmuje wyłącznie dwie metody rozmieszczenia standardowych akcji; logika tworzenia pozostaje bez zmian. `git diff --check` nie zgłosił błędów białych znaków w śledzonych zmianach. Użytkownik uruchomił `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`; wynik: `[OK] No errors`. Kontrola przy commicie oraz publikacja pozostają do potwierdzenia.

## Uzgodnienie następnego kroku

Użytkownik zaakceptował ukrywanie przyszłej akcji „Zastosuj” przed osobami bez prawa edycji użytkowników. Implementacja pozostaje niewykonana. Przed jej rozpoczęciem użytkownik zdecydował opublikować dotychczasowe przeniesienie akcji i dokumentację na GitHub. Jest to częściowa realizacja #59, bez zamykania zgłoszenia.

