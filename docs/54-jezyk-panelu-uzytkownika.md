# 54. Język panelu zapisany przy użytkowniku — issue #60

## Cel i uzgodniony zakres

[Issue #60](https://github.com/SebMagacy/sportowiada/issues/60) wydzielono 05.12.2026 z rozmowy o #59. Panel administratora otrzyma przełącznik PL | EN | DE w menu użytkownika: osobny wyśrodkowany wiersz pod wyborem motywu i nad wylogowaniem, z wyróżnieniem aktywnego języka. Preferencja `users.panel_locale` będzie zapisywana dla zalogowanego użytkownika w bazie, działała po ponownym logowaniu i na innych urządzeniach. Nie obejmuje publicznej witryny. Null oznacza domyślny język aplikacji.

## Aktualny status po weryfikacji asystenta

Mechanizm języka PL/EN/DE działa w uzgodnionym zakresie panelu. Ręczne próby użytkownika opisano poniżej. Końcowy zestaw automatyczny: 29 testów i 103 asercje zakończone sukcesem; PHPStan 0 błędów; formatowanie wykonane. Dodano testy w tests/Feature/FilamentPanelLocaleTest.php. Pozostałe tłumaczenia odłożone decyzją użytkownika do porządkowania widoków; nie deklarujemy pełnego DE. Kod #60 opublikowano w commicie 1806e61, dokumentację publikacji w 3ac3603. GitHub dla 3ac3603: 255 passed, 2 skipped, 1629 assertions; build zakończony sukcesem. Issue pozostaje otwarte do zamknięcia przez użytkownika. Starsze sekcje dokumentują stan na danym kroku i nie zastępują tego statusu.

## Wykonane: przygotowanie migracji

Użytkownik uruchomił `php artisan make:migration add_panel_locale_to_users_table --table=users --no-interaction` we właściwym projekcie. Wynik potwierdził utworzenie `database/migrations/2026_12_05_105228_add_panel_locale_to_users_table.php`.

Użytkownik uzupełnił metody, a asystent potwierdził zapisany kod odczytem:

```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table): void {
        $table->string('panel_locale', 2)->nullable();
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table): void {
        $table->dropColumn('panel_locale');
    });
}
```

Pole tekstowe mieści pl/en/de. Nullable pozwala istniejącym kontom korzystać z języka domyślnego. Migracja nie ogranicza zbioru kodów językowych; ograniczenie będzie częścią walidacji zapisu preferencji. Cofnięcie migracji usuwa także zapisane preferencje.

## Potwierdzone wykonanie migracji i pozostały zakres

Użytkownik potwierdził wykonanie polecenia `php artisan migrate --path=database/migrations/2026_12_05_105228_add_panel_locale_to_users_table.php --no-interaction` we właściwym projekcie. Przekazany wynik: `2026_12_05_105228_add_panel_locale_to_users_table ... 229.24ms DONE`. Jest to potwierdzenie wykonania migracji pochodzące z terminala użytkownika; asystent nie uruchamiał migracji ani osobnej kontroli schematu. Nie wdrożono przełącznika, zapisu preferencji, stosowania locale ani tłumaczeń DE. Nie uruchomiono testów tego etapu.

## Wykonane: utworzenie szkieletu middleware

Użytkownik uruchomił `php artisan make:middleware SetPanelLocale --no-interaction`. Terminal potwierdził utworzenie `app/Http/Middleware/SetPanelLocale.php`. Asystent odczytał plik: zawiera standardową metodę `handle()` przekazującą żądanie dalej przez `$next($request)`. Nie ma jeszcze logiki języka ani rejestracji middleware w panelu. Samo utworzenie pliku nie zmienia zachowania aplikacji.

## Wykonane: logika middleware i korekta dla Livewire

Użytkownik uzupełnił `SetPanelLocale.php`; asystent potwierdził kod odczytem. Middleware pobiera użytkownika przez `Filament::auth()`, akceptuje tylko `pl`, `en`, `de` z porównaniem ścisłym i przy braku poprawnej preferencji zachowuje dotychczasowe locale. Pierwsza wersja zawierała `try/finally` przywracające locale po `$next()`.

Odczyt zainstalowanego Livewire ujawnił problem tej wersji: persistent middleware wykonuje się w osobnym przebiegu przed obsługą komponentu (`snapshot-verified`, `applyPersistentMiddleware()`). Przywrócenie locale w `finally` nastąpiłoby za wcześnie, przed tłumaczeniem komponentu. Użytkownik usunął przywracanie locale; asystent potwierdził odczytem metodę bez `try/finally`. Aktualny kod ustawia dozwoloną preferencję albo zachowuje język zastany na początku obsługi i przekazuje żądanie dalej. Nie uznajemy obsługi Livewire za wdrożoną ani sprawdzoną. Użytkownik zarejestrował middleware po `Authenticate::class` w `authMiddleware([...], isPersistent: true)` w `AdminPanelProvider.php`; asystent potwierdził import i konfigurację odczytem. Użytkownik zgłosił, że na tę chwilę wszystko pozostaje bez zmian. Potwierdza to brak zauważonej zmiany podczas otwarcia panelu, ale nie dowodzi działania preferencji ani żądań Livewire. Nie uruchomiono testów.

## Wykonane: utworzenie widoku przełącznika

Użytkownik wykonał `php artisan make:view filament.panel-locale-switcher --no-interaction`. Terminal potwierdził utworzenie `resources/views/filament/panel-locale-switcher.blade.php`; asystent odczytał standardowy szkielet. Użytkownik uzupełnił widok; asystent potwierdził odczytem pętlę PL/EN/DE, wyśrodkowanie, separatory, wyróżnienie bieżącego locale, aria-pressed, nazwy języków oraz przekazanie argumentu locale do mountAction(). Widok nie jest jeszcze podłączony do menu i nie zapisuje preferencji. Nie sprawdzono renderowania ani kliknięć w przeglądarce.

Odczyt Filamentu 5.11.3 potwierdził publiczne `userMenuItems()`, `Action::view()` i `mountAction(string $name, array $arguments = [], array $context = [])`. Pozycje z nieujemnym sortowaniem trafiają pod motyw, a standardowe wylogowanie ma sortowanie `PHP_INT_MAX`. Pozwala to użyć małego widoku jako pozycji menu oraz standardowej akcji do obsługi argumentu locale, bez nowego komponentu Livewire i bez kopiowania menu. Jest to wybrane podejście, a nie potwierdzone działanie przełącznika.

## Plan: ostrzeżenie przed odświeżeniem formularza

Odczyt `unsaved-changes-alert.js` wykazał, że standardowy alert Filamentu pomija ostrzeżenie, gdy komponent ma efekt redirect. Nie można uznać samego włączenia `unsavedChangesAlerts()` za ochronę przy zmianie języka z przekierowaniem. Przed podłączeniem zapisu przygotować tłumaczenia potwierdzenia zmiany języka na stronach tworzenia i edycji. Planowane potwierdzenie będzie ostrzegać na tych stronach niezależnie od tego, czy dane zostały zmienione; nie jest to wykrywanie niezapisanych zmian. Użyć standardowego okna akcji Filamentu.

## Wykonane: tłumaczenia potwierdzenia

Użytkownik dodał klucze `locale.heading`, `locale.description`, `locale.confirm` do `lang/pl/panel.php` i `lang/en/panel.php`, zachowując `sidebar.toggle`. Utworzył `lang/de/panel.php` z niemieckimi odpowiednikami i tłumaczeniem przełączania menu. Asystent potwierdził zawartość wszystkich trzech plików odczytem. Są to tłumaczenia potwierdzenia i przełączania menu, a nie komplet niemieckich tłumaczeń aplikacji. Nie sprawdzono jeszcze okna w przeglądarce.

## Wykonane: podłączenie akcji i pierwsza próba — kliknięcia niesprawne

Użytkownik dodał do `AdminPanelProvider.php` akcję `panel_locale` z własnym widokiem, sortowaniem 0, potwierdzeniem na stronach tworzenia/edycji, walidacją locale do pl/en/de, zapisem pola bieżącego zalogowanego modelu User i przekierowaniem do oryginalnego adresu. Asystent potwierdził zapisany kod odczytem. Nie zmieniano Fillable; pole przypisywane jest bezpośrednio, a tożsamość użytkownika pochodzi z uwierzytelniania panelu.

Użytkownik zgłosił brak działania przycisków i przekazał zrzut. Zrzut potwierdza wiersz pod motywem i nad wylogowaniem oraz wyróżnione PL, ale wiersz jest wyrównany do lewej. Nie potwierdzono zapisu ani przełączenia języka.

Asystent znalazł konkretną przyczynę kliknięć w skompilowanym widoku Blade: atrybut wire:click zawiera dosłowne `mountAction(@js($action->getName()), @js(...))`. Dyrektywy @js wewnątrz tego atrybutu komponentu Blade nie zostały przetworzone. Proponowana korekta: bindowany atrybut `:wire:click` i publiczne API Action::arguments()->getLivewireClickHandler() na klonie akcji, osobno dla każdego języka. Klon chroni oryginalną akcję przed nadpisaniem argumentów podczas renderowania. Wynik poprawki pozostaje do potwierdzenia. Wyrównanie wymaga osobnego sprawdzenia po naprawie kliknięć.

## Diagnoza po pierwszej korekcie kliknięcia

Użytkownik zapisał bindowany atrybut z klonowaniem i `arguments()`; asystent potwierdził to odczytem. Użytkownik zgłosił reakcję na kliknięcie, lecz panel pozostał polski. Nie potwierdzono zapisu preferencji.

Dalszy odczyt zainstalowanego `Action::getJsClickHandler()` wykazał, że generowanie kliknięcia korzysta z `getInvokedArguments()`, a nie z `getArguments()`. Wcześniejsza propozycja z `arguments()` była błędna: nie przekazywała locale w wywołaniu mountAction. Publiczne wywołanie `$action(['locale' => $locale])` uruchamia `HasMountableArguments::__invoke()`, które samo klonuje akcję i ustawia argumenty wywołania. Następny krok to użycie tego mechanizmu w atrybucie kliknięcia, bez ręcznego klonowania. Wynik wymaga ponownej próby użytkownika.

## Potwierdzona próba: przełączenie języka

Po zmianie obsługi kliknięcia na `$action(['locale' => $locale])->getLivewireClickHandler()` użytkownik potwierdził: „teraz zadziałało”. Próba dotyczyła zaproponowanego wyboru EN. Potwierdza ręcznie przełączenie języka, ale nie potwierdza jeszcze trwałości po wylogowaniu, innego urządzenia, wszystkich żądań Livewire, walidacji ani ochrony formularzy. Użytkownik poprosił następnie o wyśrodkowanie wiersza i graficzne oddzielenie go od wylogowania.

## Wykonane: oddzielenie wylogowania i wyśrodkowanie

Użytkownik poprawił konfigurację menu do dwóch grup: pierwsza zawiera akcję języka, druga jest pusta i otrzymuje standardową akcję wylogowania. Asystent potwierdził konfigurację odczytem. Zrzut użytkownika potwierdza poziomą linię nad wylogowaniem oraz aktywne DE i niemiecki tekst wylogowania. Przyciski nadal są wyrównane do lewej.

Asystent potwierdził w widoku klasy `flex w-full items-center justify-center gap-2 py-2`. W aktualnym pliku CSS motywu panelu wskazanym przez manifest nie znaleziono `.justify-center` (występuje tylko w osobnym app.css). Źródła skanowania motywu obejmują ten widok. Zaproponowano `npm run build`, ale użytkownik wyjaśnił, że korzysta z `npm run dev`. Po zaleceniu ponownego uruchomienia tego procesu i odświeżenia przez Ctrl+F5 użytkownik przekazał „Gotowe” oraz zrzut. Zrzut potwierdza wyśrodkowanie wiersza, odstępy pionowe, linię nad wylogowaniem, wyróżnione EN i angielski tekst Sign out. Nie dodano kolejnego CSS. Nie otrzymano wyniku produkcyjnego builda; nie uznajemy go za wykonany.

## Potwierdzona próba: anulowanie zmiany języka na formularzu

Użytkownik sprawdził formularz dodawania użytkownika z wpisanym próbnym imieniem, bez zapisywania. Po wyborze PL przy aktywnym EN potwierdził wyświetlenie komunikatu ostrzegawczego. Następnie na pytanie o anulowanie odpowiedział „Sukces”: okno znika, język pozostaje EN, a wpisane imię pozostaje w formularzu. Wynik pochodzi z ręcznej próby użytkownika. Nie potwierdzono jeszcze zatwierdzenia zmiany języka na formularzu ani próby na stronie edycji. Nie potwierdzono osobno języka treści ostrzeżenia.

## Potwierdzona próba: zatwierdzenie zmiany języka na formularzu

Użytkownik ponownie wybrał PL w tym samym formularzu dodawania użytkownika i zatwierdził ostrzeżenie. Odpowiedział „Ok. sukces” na kryteria: panel odświeża się po polsku, PL jest wyróżnione, niezapisane próbne imię znika, a nowe konto nie zostaje utworzone. Wynik pochodzi z ręcznej próby użytkownika. Próba nie potwierdza jeszcze zachowania strony edycji ani trwałości preferencji po ponownym logowaniu.

## Potwierdzona próba: trwałość po ponownym logowaniu

Użytkownik wybrał EN na liście użytkowników, wylogował się i ponownie zalogował na to samo konto. Potwierdził „Sukces”: panel po zalogowaniu jest angielski, a EN pozostaje wyróżnione. Wynik pochodzi z ręcznej próby użytkownika. Nie potwierdzono jeszcze odrębnej sesji przeglądarki ani innego urządzenia.

## Potwierdzona próba: niezależna sesja

Na polecenie otwarcia okna prywatnego lub drugiej przeglądarki i zalogowania na to samo konto użytkownik odpowiedział „Sukces”: panel otwiera się po angielsku bez ponownego wyboru, a EN jest wyróżnione. Potwierdzono niezależną sesję; użytkownik nie wskazał, którego wariantu użył. Nie oznacza to osobnej próby na innym fizycznym urządzeniu.

## Potwierdzona próba częściowa: język podczas wyszukiwania

W odpowiedzi na próbę Livewire użytkownik przekazał zrzut listy użytkowników z wyszukiwanym tekstem `zzzzlocale60`. Zrzut potwierdza angielski komunikat „No Users”, angielskie nagłówki tabeli i filtr wyszukiwania. Jest to obserwacja wyniku wyszukiwania; sam zrzut nie pokazuje przebiegu żądania ani braku pełnego przeładowania. Nie potwierdzono jeszcze wyniku po wyczyszczeniu wyszukiwania ani wszystkich operacji Livewire.

## Potwierdzona próba: wyczyszczenie wyszukiwania

Użytkownik potwierdził „Sukces” po wyczyszczeniu wyszukiwania bez ręcznego odświeżania strony: użytkownicy ponownie pojawili się w tabeli, a nagłówki i pozostałe teksty pozostały angielskie. Wraz z wcześniejszym zrzutem stanowi to ręczne potwierdzenie utrzymania EN w sprawdzonym przebiegu wyszukiwania Livewire. Nie zastępuje testów automatycznych ani weryfikacji pozostałych żądań Livewire.

## Potwierdzona próba: anulowanie na stronie edycji

Użytkownik otworzył edycję własnego konta, zmienił roboczo imię bez zapisywania, wybrał PL w menu avatara i anulował ostrzeżenie. Potwierdził „Sukces”: język pozostaje EN, a robocza zmiana imienia nadal jest w formularzu. Wynik pochodzi z ręcznej próby użytkownika. Nie potwierdzono jeszcze zatwierdzenia przełączenia języka na tej stronie.

## Potwierdzona próba: zatwierdzenie na stronie edycji

Użytkownik wybrał PL w formularzu edycji własnego konta i zatwierdził ostrzeżenie bez zapisywania konta. Potwierdził „Sukces”: strona odświeżyła się po polsku, PL jest wyróżnione, a imię ponownie pokazuje pierwotną zapisaną wartość. Wynik pochodzi z ręcznej próby użytkownika.

## Odczyt pokrycia tłumaczeń aplikacji

Asystent sprawdził katalog lang: w de istnieje obecnie tylko panel.php. Brakuje niemieckich odpowiedników pozostałych plików aplikacji, w tym users.php, disciplines.php, leagues.php, seasons.php i roles.php oraz tekstów auth, passwords, pagination i validation. Następny mały krok to dodanie users.php z zachowaniem kluczy obecnych w PL/EN. Nie deklarujemy kompletności niemieckich tłumaczeń aplikacji ani pakietów.

## Wykonane: niemieckie teksty użytkowników

Użytkownik utworzył `lang/de/users.php` z odpowiednikami kluczy PL/EN, w tym etykietami listy, formularzy, opcji zapisu, przypisywania ról i komunikatów. Asystent potwierdził zawartość odczytem. Użytkownik potwierdził „Sukces” dla próby po wybraniu DE: lista pokazuje m.in. „Benutzer hinzufügen”, „Vollständiger Name” i „Rollen”. Wynik nie potwierdza jeszcze wszystkich komunikatów ani pełnego pokrycia tłumaczeń panelu.

## Zmiana zakresu: dyscypliny odłożone

Na wyraźne polecenie użytkownika nie dodajemy teraz `lang/de/disciplines.php`. Niemieckie tłumaczenia dyscyplin zostają odłożone do etapu porządkowania ich według wzorca users. Asystent potwierdził odczytem, że w lang/de istnieją panel.php i users.php. To świadome ograniczenie zakresu #60; nie deklarujemy pełnego DE całego panelu.

## Sprawdzone: klucze niemieckich tłumaczeń pakietów

Asystent porównał rekurencyjnie klucze tablic EN i DE w zainstalowanych pakietach, bez zmian vendor i bez uruchamiania testów. Wersje ponownie potwierdzone: Filament 5.11.3 i Shield 4.3.1. Porównanie sprawdza obecność kluczy, nie jakość tłumaczeń ani użycie każdego klucza w interfejsie.

| Pakiet Filament | Klucze EN | Brakujące klucze DE |
| --- | ---: | ---: |
| actions | 131 | 0 |
| filament (panel) | 252 | 6 |
| forms | 279 | 17 |
| infolists | 8 | 0 |
| notifications | 7 | 0 |
| query-builder | 169 | 1 |
| schemas | 12 | 2 |
| support | 21 | 2 |
| tables | 84 | 16 |
| widgets | 6 | 1 |
| Shield | 36 | 3 |

Filament ma łącznie 45 brakujących kluczy DE względem EN. Obejmują m.in. komunikaty globalnego wyszukiwania, dostępności, zmiany kolejności i błędów komponentów. W Shield brakuje `column.team`, `field.team`, `field.team.placeholder`; pozostałe klucze EN mają odpowiedniki DE. Pakiety mają własne katalogi DE, a Shield rejestruje je przez hasTranslations(). Nie kopiowano tłumaczeń vendor i nie uznano samej obecności plików za kompletność. Braki wymagają oceny użycia i ewentualnego uzupełnienia w aplikacji.

## Wykonane: niemieckie teksty ról

Użytkownik utworzył `lang/de/roles.php` z kluczami create_title i empty odpowiadającymi wersji EN. Asystent potwierdził zawartość odczytem. Użytkownik potwierdził „Sukces”: przy aktywnym DE na liście ról przycisk pokazuje „Rolle hinzufügen”. Nie jest to potwierdzenie wszystkich tekstów Shield ani komunikatów pustej listy.

## Aktualny zakres po decyzji użytkownika

Użytkownik odłożył wszystkie pozostałe tłumaczenia do etapów porządkowania odpowiednich widoków, nie tylko dyscypliny. W #60 pozostają obecne niemieckie panel.php, users.php i roles.php; odczyt katalogu potwierdził brak leagues.php. Nie dodajemy teraz pozostałych plików DE ani uzupełnień tłumaczeń vendor. Pełne pokrycie DE całego panelu nie jest rezultatem tego etapu. Kontynuujemy weryfikację mechanizmu preferencji, autoryzacji, fallbacku i zakresu panel/Livewire.

Na prośbę „Zrób to za mnie” użytkownik delegował asystentowi dalsze prace w tym zakresie. Nie obejmuje to cofania zmian #59 ani publikowania ich razem z #60.

## Wykonane przez asystenta: testy mechanizmu preferencji

Na podstawie delegacji użytkownika asystent utworzył przez Artisan i uzupełnił `tests/Feature/FilamentPanelLocaleTest.php`. Testy wykonują rzeczywiste żądania aplikacji: pobierają podpisany snapshot komponentu ze strony i wysyłają go do zarejestrowanego endpointu Livewire. Jest to potrzebne do sprawdzenia persistent middleware, które zwykłe testy komponentów Livewire pomijają. Nazwa komponentu jest ustalana przez publiczne API Livewire, zgodnie z zainstalowaną wersją 4.

Zakres 16 przypadków: wyświetlanie PL/EN/DE; fallback dla null i błędnego xx; zapis każdego dozwolonego języka przez panel_user bez uprawnień edycji kont; ignorowanie podanego cudzego user_id i dodatkowego first_name; odrzucenie null/fr/EN/tablicy bez zmiany zapisanej preferencji; odmowa zapisu po wygaśnięciu sesji i utracie roli dostępu do panelu; zastosowanie EN w prawdziwym żądaniu wyszukiwania Livewire startującym z domyślnego PL; zachowanie języka strony publicznej.

Pierwsza próba uruchomienia nie doszła do testów z powodu odczytu vendor/autoload.php w ograniczonym środowisku. Po uzyskaniu dostępu uruchomiono bezpośrednio PHPUnit. Pierwszy przebieg ujawnił nieprawidłowe założenie testu o nazwie komponentu w Livewire 4 (5 przypadków przeszło, potem brak dopasowania komponentu). Poprawiono pomocnicze rozpoznawanie nazwy, bez zmian kodu aplikacji. Następny przebieg: **16 passed, 61 assertions, 117.971 s**.

Analiza PHPStan aplikacji zakończona: **0 błędów**. Wymagany `pint --dirty --format agent` uporządkował wyłącznie końce linii w niemieckich plikach panel/roles/users i nowym teście oraz końcową pustą linię users.php. Formatter nie zmienił plików #59. `git diff --check` nie zgłosił błędów. Przegląd kodu nie wykazał potrzeby nowych klas, pakietów ani kopiowania vendor. Nie zmieniano logiki aplikacji w tym kroku.

Po formatowaniu końcowy zestaw obejmujący nowy test preferencji oraz istniejące FilamentPanelAccessTest i PublicHomeTest zakończył się wynikiem **29 passed, 103 assertions, 163.511 s**, kod wyjścia 0. Wynik pochodzi z uruchomienia asystenta. Nie uruchomiono całej pozostałej suite ani produkcyjnego builda. Publikację commita 1806e61 potwierdzono poniżej; issue pozostaje otwarte, a pełne DE odłożono zgodnie z decyzją użytkownika.

## Potwierdzona publikacja kodu #60

Użytkownik przygotował dokładnie 12 plików #60. Asystent sprawdził listę i staged diff-check: poza commitem pozostały CreateUser.php, rozdział 53 oraz lang/pl/users.php i lang/en/users.php należące do #59. Użytkownik utworzył commit `1806e6172116b1f67d6e256f408f4cde75dbd0fb` — „Zapisz jezyk panelu w preferencjach uzytkownika”, `Refs #60`; 12 plików, 539 dodanych linii i 1 usunięta. Hook GrumPHP/PHPStan przeszedł.

Użytkownik wykonał push i przekazał wynik `0b6c0f5..1806e61 main -> main`. Asystent potwierdził lokalnie HEAD i origin/main na tym samym commicie oraz wyłącznie cztery niezacommitowane pliki #59. Kontrola GitHub nie wykazała uruchomienia workflow dla tego push; istniejący tests-trial.yml ma wyłącznie workflow_dispatch, więc testy wymagają ręcznego uruchomienia. Nie deklarujemy przejścia pełnej suite GitHub dla tego commita ani zamknięcia issue. Ten wpis dokumentacji powstał po publikacji kodu i wymaga osobnego commita dokumentacyjnego #60.

## Potwierdzona końcowa weryfikacja GitHub

Użytkownik opublikował dokumentacyjny commit `3ac3603f3affc7ab5db47b8020a251ff9aeff60f` i uruchomił `gh workflow run tests-trial.yml --ref main`. Wynik push: `1806e61..3ac3603 main -> main`. Workflow [47521745288](https://github.com/SebMagacy/sportowiada/actions/runs/47521745288) dotyczy tego commita. Asystent sprawdził powiązanie SHA, kroki zadania i log; użytkownik przekazał również zrzut statusu Success.

Budowanie zasobów (`npm run build`) i pełny zestaw testów zakończyły się sukcesem. Log pełnej suite: **255 passed, 2 skipped, 1629 assertions, 39.94 s**. Pominiętych testów nie oznaczamy jako zaliczone. Wynik dotyczy opublikowanego kodu #60 i wcześniejszych commitów; nie obejmuje czterech lokalnych, niezacommitowanych plików #59. Nie zamknięto jeszcze issue. Przy zamknięciu należy wyraźnie wskazać uzgodnione odłożenie pozostałych tłumaczeń do porządkowania widoków, bez deklarowania pełnego pokrycia DE.

## Plan kolejnych małych kroków

1. Wykonano odczyt stanu Git, issue i wersji: Laravel 13.42.0, Filament 5.11.3, PHP 8.5.12. Użytkownik potwierdził wykonanie migracji wynikiem DONE.
2. Wykonano: menu korzysta z publicznych Action::view(), argumentów wywołania akcji i grup userMenuItems(); bez kopiowania szablonu lub edycji vendor.
3. Wykonano: middleware panelu i persistent middleware Livewire, fallback null/xx; potwierdzono testami HTTP.
4. Wykonano: przełącznik i walidowany zapis własnej preferencji pl/en/de bez wymagania uprawnienia edycji innych kont; potwierdzono izolację i odmowę dostępu w testach.
5. Zachować dodane DE panel/users/roles i wykonane sprawdzenie pakietów. Pozostałe tłumaczenia odłożone decyzją użytkownika do porządkowania widoków.
6. Potwierdzono ręcznie wygląd, trwałość w niezależnej sesji i zachowanie formularzy. Testy preferencji i powiązane: 29 passed / 103 assertions; PHPStan 0 błędów; Pint i diff-check wykonane. Opublikowano osobny zestaw #60 w commicie 1806e61. Pełna weryfikacja GitHub dla 3ac3603 zakończyła się sukcesem. Pozostaje opublikowanie końcowego wyniku dokumentacji i zamknięcie issue z jawnym zaznaczeniem odłożenia pozostałych tłumaczeń.

## Granice i przekazanie

Właściwy katalog aplikacji i Git: `D:\Development\Laravel\sportowiada`. `D:\Development\Joomleague` jest tylko referencją. Nie tworzyć worktree. Użytkownik wykonuje edycje, komendy i Git, chyba że wyraźnie deleguje. Odczyty można wykonywać samodzielnie. Prowadzić po polsku, jeden mały krok z celem, mechanizmem, kodem/czynnością i kryterium sukcesu, potem czekać na wynik.

#59 pozostaje osobnym, niezakończonym etapem. Zachować jego lokalne zmiany grupowania, ikon, wyrównania menu, tłumaczeń i dokumentacji. Wynik 239 passed, 2 skipped, 1568 assertions dotyczy wcześniejszego commita `0b6c0f5`, nie przełącznika języka ani późniejszego grupowania. Rozdział 53 pozostaje historią #59.
