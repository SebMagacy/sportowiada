---
tags:
  - filament
  - panel
  - uklad
---

# 52. Wspólne nagłówki stron tworzenia i edycji

## Cel i status

Notatka z 01.12.2026 opisuje zakończone [#57 — Panel: wspólne położenie nagłówka w edycji użytkownika i nowych widokach](https://github.com/SebMagacy/sportowiada/issues/57). Zmiany aplikacji opublikowano na `main` w commicie [04a3fd3](https://github.com/SebMagacy/sportowiada/commit/04a3fd3). Ten rozdział powstał później, na osobną prośbę użytkownika, i nie jest częścią tego commita.

Początkowym celem był nagłówek edycji użytkownika w tym samym miejscu co nagłówek listy. W rozmowie zakres rozszerzono na istniejące strony tworzenia i edycji użytkowników, dyscyplin, lig, sezonów i ról oraz ukrycie sidebara na tych stronach. Reguła wspólnego nagłówka obowiązuje również nowe strony panelu.

Etap jest odrębny od #56, dotyczącego formularza edycji użytkownika. Nie zmieniano modelu nazwy użytkownika, walidacji ani uprawnień.

## Podłączenie istniejącego nagłówka

W klasach stron dodano import kontraktu widoku i publiczną metodę Filamentu:

```php
use Illuminate\Contracts\View\View as BladeView;

public function getHeader(): BladeView
{
    return view('filament.catalog-header');
}
```

Filament udostępnia `getHeader()` do zastąpienia nagłówka strony. Aplikacja wybiera istniejący wspólny widok, zamiast kopiować układ do każdej strony. Formularz, zapis, anulowanie, walidacja i autoryzacja nadal korzystają z mechanizmów Filamentu i dotychczasowego kodu zasobów.

Widok `resources/views/filament/catalog-header.blade.php` przenosi tytuł przez Alpine `x-teleport` do `#catalog-page-heading`. Kontener jest już wstawiany przez `TOPBAR_START` w `AdminPanelProvider`. Okruszki i podtytuł korzystają z komponentu nagłówka Filamentu, a `catalog-toolbar` renderuje `getCachedHeaderActions()` przez komponent akcji Filamentu.

Nie dodawano nowego JS, CSS ani lokalnej kopii szablonu pakietu. Rozważane globalne nadpisanie komponentu Filamentu odrzucono: użytkownik wybrał jawne podłączanie wspólnego widoku w klasach stron, aby uniknąć utrzymywania kopii szablonu przy aktualizacjach pakietu.

## Ikona stron edycji

Wspólny widok rozpoznaje stronę dziedziczącą po `Filament\Resources\Pages\EditRecord` i wybiera `Filament\Support\Icons\Heroicon::OutlinedPencilSquare`. Ikona jest elementem tytułu, nie przyciskiem. Pozostałe strony zachowują ikonę nawigacyjną zasobu lub strony. Przyszłe strony edycji dostaną ołówek po podłączeniu tego samego widoku.

## Role i dziedziczenie Shield

Dodano klasy aplikacji `Roles/Pages/CreateRole.php` i `Roles/Pages/EditRole.php`. Dziedziczą odpowiednio po `CreateRole` i `EditRole` pakietu Shield, wskazują `App\Filament\Resources\Roles\RoleResource` oraz zwracają wspólny nagłówek. `RoleResource::getPages()` zastępuje wpisy `create` i `edit` z `parent::getPages()` tymi klasami.

Rozszerzenia mają konkretny cel: dostosowanie prezentacji bez kopiowania zapisu i synchronizacji uprawnień Shield. Nie zastępują formularza pakietu ani jego akcji. Standardowa akcja usuwania jest dziedziczona. W edycji dyscypliny pozostawiono dotychczasową blokadę usuwania dyscypliny używanej przez ligi.

Shield rejestruje również stronę podglądu roli. Nie dodano jej lokalnego rozszerzenia ani nowej akcji podglądu: użytkownik nie ma takiej akcji w interfejsie i strona została pozostawiona poza zakresem.

## Formularze bez sidebara

W `app/Providers/Filament/AdminPanelProvider.php` rozszerzono istniejącą konfigurację:

```php
->sidebarCollapsibleOnDesktop(
    fn (): bool => ! original_request()->routeIs(
        'filament.panel.resources.*.create',
        'filament.panel.resources.*.edit',
    ),
)
->navigation(
    fn (): bool => ! original_request()->routeIs(
        'filament.panel.resources.*.create',
        'filament.panel.resources.*.edit',
    ),
)
```

`routeIs()` jest mechanizmem Laravela dopasowującym nazwy tras. Użytkownik potwierdził standardowe nazwy tras poleceniem `artisan route:list`. Wzorce obejmują obecne i przyszłe standardowe strony tworzenia oraz edycji zasobów, bez dopisywania klas do providera. Filament wyłącza nawigację; konfiguracja panelu już zawiera `maxContentWidth(Width::Full)`. Usunięto zbędny import `CreateUser`.

Ukrywanie sidebara jest niezależne od podłączenia nagłówka: sam warunek trasy nie zmienia miejsca tytułu. To wyjaśnia zauważony podczas pracy przypadek edycji roli bez sidebara, ale ze starym nagłówkiem nad formularzem.

## Zmienione pliki

- `app/Filament/Resources/{Users,Disciplines,Leagues,Seasons}/Pages/`: dodano `getHeader()` i import `BladeView` w stronach tworzenia i edycji, łącznie osiem plików.
- `app/Filament/Resources/Roles/Pages/{CreateRole,EditRole}.php`: dwa rozszerzenia stron Shield.
- `app/Filament/Resources/Roles/RoleResource.php`: podłączenie tych stron.
- `resources/views/filament/catalog-header.blade.php`: wybór ikony edycji.
- `app/Providers/Filament/AdminPanelProvider.php`: wspólne warunki ukrywania nawigacji.
- `.ai/rules/views.md` i `.ai/rules/index.md`: opis mechanizmu dla nowych stron oraz przypisanie reguły także do `app/Filament/**`.

Listy i Dashboard korzystały ze wspólnego nagłówka już wcześniej. Przegląd zmian nie wykazał potrzeby nowych serwisów, zapytań ani kopiowania logiki pakietów.

## Weryfikacja i jej granice

Wyniki ręczne pochodzą od użytkownika. Potwierdził przejście lista → edycja użytkownika → lista, poprawne położenie nagłówka, ikonę oraz obecność akcji. Następnie zgłosił, że ukrywanie sidebara działa w sprawdzonych widokach. Problem nagłówka roli wskazał na zrzucie; po uzupełnieniu stron potwierdził działanie tworzenia roli. Krótkich odpowiedzi „gotowe” po edycji kodu nie traktowano jako osobnych testów wszystkich operacji formularza.

Użytkownik uruchomił Pint dla aktualnego kodu: wynik `fixed` dotyczył końcowych pustych linii w dwóch nowych klasach ról oraz kolejności importów w `RoleResource`. Następnie PHPStan zakończył się komunikatem `[OK] No errors`. Asystent sprawdził diff i `git diff --check`; podczas commita hook GrumPHP ponownie uruchomił PHPStan z wynikiem poprawnym. Push na `origin/main` został potwierdzony, a po publikacji katalog roboczy był czysty i lokalne `HEAD` zgodne z `origin/main`.

Nie dodawano testów automatycznych dla zmian układu, zgodnie z regułami projektu. Nie uruchomiono pełnego zestawu testów w tym etapie ani osobnych nowych testów zapisu, usuwania i autoryzacji każdego zasobu. Wyniki testów #56 dotyczą poprzedniego etapu, nie nowego nagłówka. Nie potwierdzono osobno bezpośredniego wejścia i odświeżenia wszystkich stron.

## Dalsze prace

Wąskie ekrany mają istniejące osobne zgłoszenie; na polecenie użytkownika usunięto ten wymóg z zakresu #57. Nie sprawdzano ich w tym etapie i nie utworzono kolejnego zgłoszenia dotyczącego tego samego tematu.

Nienaturalne automatyczne tytuły wydzielono do [#58 — Panel: jawne i poprawne językowo tytuły tworzenia i edycji w PL/EN](https://github.com/SebMagacy/sportowiada/issues/58). Uzgodniono „Dodaj użytkownika” / „Add user” oraz „Edytuj użytkownika” / „Edit user”. Zaproponowano użycie publicznego `getTitle()` i istniejących kluczy tłumaczeń, ale nie wdrożono tego w commicie #57. Sprawdzenia tytułów w obu językach pozostają w #58.
