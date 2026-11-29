---
tags:
  - filament
  - panel
  - uklad
---

# 51. Stabilny nagłówek i sterowanie sidebarem panelu

## Cel i status

Rozdział utworzono 29.11.2026 na wyraźne zlecenie użytkownika dla [#55 — Panel: stabilny nagłówek i sterowanie sidebarem na laptopie](https://github.com/SebMagacy/sportowiada/issues/55). Etap obejmuje przebudowę wspólnego układu oraz ręczne sprawdzenie na laptopie użytkownika. Implementacji jeszcze nie rozpoczęto.

Numer rozdziału 51 nie jest numerem issue. Weryfikacja większych ekranów ma osobne [#54](https://github.com/SebMagacy/sportowiada/issues/54), mobilna pozostaje w [#51](https://github.com/SebMagacy/sportowiada/issues/51), a pełny audyt klawiatury w [#52](https://github.com/SebMagacy/sportowiada/issues/52).

## Uzgodniony kierunek

- Przycisk zwijania i rozwijania umieszczamy na górze sidebara, wzorem Joomla Atum.
- W obszarze marki górnego paska pokazujemy pełne logo przy rozwinięciu, samą ikonę R po zwinięciu.
- Formularz bez sidebara zachowuje samo R, brak sterowania menu i pełną dostępną szerokość treści.
- Układ ma być elastyczny, bez wiązania z jedną rozdzielczością laptopa. Sprawdzenia monitorów, telewizorów i 3K wykonamy później w #54; nie uznajemy ich za potwierdzone w tym etapie.
- Wspólny wzorzec dostosujemy we wszystkich objętych widokach. Najpierw sprawdzamy mechanizmy Filamentu, bez edycji vendor i bez dokładania kolejnych doraźnych przesunięć.

## Stan zastany i analiza Joomla

Użytkownik zgłosił utratę położenia nagłówka na większym ekranie. Nie zapisano jeszcze zrzutu problemu, viewportu, skalowania ani zoomu. Przyczyna wymaga odtworzenia.

Własny nagłówek Sportowiady przenosi tytuł przez Alpine `x-teleport` do `#catalog-page-heading`. Arkusz `resources/css/filament.css` wyznacza miejsce marki z użyciem szerokości sidebara i obliczeń uwzględniających centrowanie kontenera `80rem`. Wcześniejsze wyniki i ograniczenia opisuje [rozdział 45](45-pasek-narzedzi-list-filament.md). Nie przesądzono jeszcze docelowego rozwiązania.

Asystent odczytał lokalny szablon Joomla w `D:\Development\Joomla`: `administrator/templates/atum/index.php` oraz style nagłówka i sidebara w `media/templates/administrator/atum/scss/blocks/`. Logo i sidebar korzystają ze wspólnych zmiennych szerokości (w skompilowanym CSS 18rem i 3rem). Tytuł jest obok logo w układzie flex; narzędzia mają automatyczny margines. Treść znajduje się w płynnym `container-fluid`. W sprawdzonym nagłówku nie ma odpowiednika wyliczania przesunięcia tytułu względem wyśrodkowanego kontenera 80rem. To odniesienie architektoniczne, nie gotowa implementacja Filamentu.

## Sposób realizacji i pierwszy krok

Praca po polsku, po jednym małym kroku: cel, wyjaśnienie, konkretna czynność i kryterium sukcesu, następnie oczekiwanie na wynik. Użytkownik wykonuje edycje aplikacji, polecenia i Git, chyba że deleguje je wprost. Asystent uzupełnia ten rozdział po potwierdzonych krokach. Najpierw próby ręczne, potem odpowiednie testy.

Pierwszym krokiem jest odczyt instrukcji, aktualnego kodu i zgłoszeń, a następnie uzyskanie zrzutu panelu na laptopie przy rozwiniętym sidebarze oraz danych viewportu, zoomu i skalowania. Nie wykonywać zmian układu przed ustaleniem aktualnego stanu i docelowego wyrównania.

## Pierwszy zrzut laptopa — rozwinięty sidebar

Użytkownik przesłał pierwszy zrzut pulpitu panelu z rozwiniętym sidebarem, w ciemnym motywie. Asystent zaobserwował pełne logo, przycisk zwijania w topbarze przed logo oraz tytuł „Panel” wizualnie wyrównany do lewej krawędzi karty „Witaj”. W tym statycznym widoku nie widać nakładania tytułu na logo ani narzędzia. Nie jest to potwierdzenie zachowania po zwinięciu, odświeżeniu lub przejściu na inne strony.

Użytkownik podał viewport **1447 × 779 px CSS**. Zrzut inspektora pokazywał rozmiar elementu `body` 1447,2 × 779,2 px; nie był to bezpośredni odczyt `window.innerWidth/innerHeight`. Kolejne zrzuty potwierdziły **zoom Firefoksa 100%**, **skalowanie Windows 125%**, **rozdzielczość ekranu 1920 × 1080** oraz orientację poziomą. Rozmiar obrazu zrzutu nie jest utożsamiany z viewportem.

Samodzielna próba odczytu przez asystenta została zatrzymana przez narzędzie Computer Use z powodu braku obsługi kontroli adresów URL dla tej przeglądarki na Windows. Parametry opierają się na informacji i zrzutach użytkownika. Nie zmieniano kodu aplikacji; docelowe wyrównanie i mechanizm przebudowy pozostają do ustalenia. Następna próba ręczna to porównanie pulpitu po zwinięciu sidebara przy zachowaniu tych samych ustawień okna.

## Porównanie po zwinięciu sidebara

Użytkownik przesłał kolejny zrzut pulpitu po zwinięciu menu. Asystent potwierdził wizualnie samo R bez napisu „ogacki”, sidebar z ikonami oraz tytuł „Panel” wyrównany do lewej krawędzi karty „Witaj”. Przycisk rozwijania pozostaje w topbarze przed R. W obu przekazanych statycznych stanach pulpitu na laptopie nie widać rozjazdu tego wyrównania ani nakładania elementów. Nie potwierdza to odświeżenia, przebiegu animacji, przejść między stronami ani większych ekranów. Kod aplikacji pozostaje bez zmian.

Przed implementacją pozostaje uzgodnienie docelowej relacji tytułu do treści: zachowanie widocznego na obu zrzutach wyrównania lewej krawędzi tytułu do lewej krawędzi karty, przy przeniesieniu sterowania na górę sidebara i zastąpieniu obecnych obliczeń mechanizmem wspólnego układu.

## Uzgodnione umiejscowienie kontrolki i odczyt Filamentu

Użytkownik wybrał kontrolkę jako pierwszy element nawigacji, przed „Panel”, poniżej topbara. Logo pozostaje w topbarze: pełne po rozwinięciu, samo R po zwinięciu. Zachowujemy widoczne na zrzutach wyrównanie tytułu do treści.

Asystent sprawdził dokumentację render hooków Filamentu 5.x oraz lokalne źródła wersji 5.11.3. Hook `PanelsRenderHook::SIDEBAR_NAV_START` znajduje się wewnątrz `nav.fi-sidebar-nav`, przed listą grup. Pozwala dodać własny mały widok bez kopiowania szablonu sidebara. Natywne przyciski używają `$store.sidebar.open()` i `.close()`, które aktualizują także zapamiętany stan desktopowy. Dotychczasowa kontrolka desktopowa w topbarze ma kontener `.fi-topbar-collapse-sidebar-btn-ctn`. Planowany krok to dodanie kontrolki przez hook oraz ukrycie dotychczasowej tylko w wariancie desktopowym z nawigacją; implementacja i próba ręczna nie zostały jeszcze wykonane.

## Dodanie wspólnej kontrolki — kod zapisany

Po potwierdzeniu „gotowe” asystent odczytał kod i stwierdził wykonanie wszystkich trzech proponowanych zmian przez użytkownika:

- `resources/views/filament/sidebar-toggle.blade.php` zawiera jeden przycisk Filamentu, warunek zwijania na desktopie, dynamiczne `aria-expanded` i etykietę oraz wywołania istniejących metod `open()` / `close()`.
- `app/Providers/Filament/AdminPanelProvider.php` dołącza ten widok przez `SIDEBAR_NAV_START`, wspólnie dla panelu.
- `resources/css/filament.css` pokazuje kontrolkę od `64rem`, centruje ją w zwiniętym sidebarze, obraca ikonę oraz ukrywa dotychczasowy kontener sterowania w topbarze desktopowym z nawigacją.

To potwierdzenie zapisu kodu, nie wyniku działania. Nie potwierdzono jeszcze zbudowania zasobów ani próby ręcznej nowej kontrolki. Nie uruchamiano testów i nie wykonywano commita. Obecne obliczenia wyrównania nagłówka pozostają w kodzie; ich uproszczenie nie zostało wykonane.

## Tłumaczenie napisu kontrolki

Po potwierdzeniu użytkownika asystent odczytał `lang/pl/panel.php` i `lang/en/panel.php`: oba zawierają `sidebar.toggle`, odpowiednio „Przełącz menu” i „Toggle menu”. Etykiety czynności rozwinięcia i zwinięcia wykorzystają istniejące klucze `filament-panels::layout.actions.sidebar.expand.label` oraz `collapse.label`, bez ich powielania w aplikacji. Użytkownik poprosił także o symbol przełącznika wzorem Joomla i mniejsze odstępy nad i pod kontrolką. Te zmiany wyglądu pozostają do wykonania; zrzut Joomla jest referencją, nie potwierdzeniem nowego wyglądu Sportowiady.

## Wygląd przełącznika — potwierdzony przez użytkownika

Użytkownik potwierdził „sukces” i przesłał dwa zrzuty panelu. Przy rozwinięciu widać pełne logo oraz wiersz „Przełącz menu” z symbolem przełącznika przed pierwszą pozycją nawigacji. Przy zwinięciu pozostają R oraz sam symbol; poniżej widać ikony menu, a obok listę użytkowników. Zrzuty pokazują zaakceptowane mniejsze odstępy. Nie obejmują pełnego topbara ani wszystkich widoków.

Asystent odczytał zapisany kod: `sidebar-toggle.blade.php` używa jednego natywnego przycisku HTML z dynamicznymi `aria-expanded`, `aria-label` i `title`, tłumaczeniami czynności z Filamentu oraz własnym `panel.sidebar.toggle`. Symbol jest rysowany przez CSS i pseudoelement, a jego położenie zależy od klasy stanu sidebara. CSS ustawia górny padding nawigacji na `0.5rem` i odstęp przed grupami na `0.25rem`, bez zmiany odstępów między grupami. Po zwinięciu ukrywa napis i centruje symbol. Nie dodano biblioteki ani komunikacji z serwerem przy przełączaniu.

Potwierdzenie użytkownika i zrzuty stanowią wynik ręcznej próby wyglądu obu stanów w ciemnym motywie na laptopie. Nie otrzymano osobnego wyniku polecenia budowania. Podpowiedzi, wersja angielska, fokus klawiatury, zapamiętanie po odświeżeniu i przejścia między stronami pozostają do sprawdzenia. Nie wykonano testów automatycznych, commita ani publikacji tego kroku.

## Odświeżenie ze zwiniętym menu — potwierdzone

Użytkownik potwierdził próbę odświeżenia strony ze zwiniętym sidebarem: menu pozostaje zwinięte, logo pokazuje samo R, a napis „ogacki” nie pojawia się chwilowo. Wynik pochodzi z obserwacji użytkownika na laptopie. Asystent ponownie odczytał widoki kontrolki i marki: kontrolka korzysta z istniejącego stanu Filamentu, a napis marki zachowuje `x-cloak` i `x-show`. Nie wprowadzano zmian kodu w tym kroku. Przejścia pomiędzy stronami, pozostałe próby i uproszczenie układu nagłówka pozostają do wykonania.

## Przejścia ze zwiniętym menu — potwierdzone

Użytkownik potwierdził sukces próby przejścia kolejno do Dyscyplin, Lig, Sezonów i Ról ze zwiniętym menu: stan pozostaje zachowany, przełącznik jest dostępny, tytuł nie nachodzi na logo ani narzędzia. Jest to ręczne potwierdzenie użytkownika na laptopie dla tych czterech widoków. Nie oznacza próby rozwiniętego menu na wszystkich stronach ani kontroli większych ekranów. Asystent odczytał konfigurację providera: formularz `CreateUser` nadal wyłącza nawigację i zwijanie desktopowe. Sprawdzenie tego formularza w przeglądarce pozostaje następną próbą; kodu aplikacji nie zmieniano.

## Formularz bez sidebara — obserwacja zrzutu

Na przesłanym przez użytkownika fragmencie formularza tworzenia użytkownika asystent zaobserwował samo R w topbarze, brak sidebara i kontrolki oraz treść przy lewej krawędzi z normalnym odstępem, bez pasa zarezerwowanego na sidebar. Prawa część strony jest poza kadrem, dlatego zrzut nie potwierdza pełnej szerokości ani braku poziomego przepełnienia całego formularza. Lokalny `CreateUser` zachowuje `$maxContentWidth = Width::Full`. Nie potwierdzono powrotu do listy z zachowaniem stanu menu ani zapisu danych. Kod aplikacji pozostaje bez zmian.

## Powrót z formularza — potwierdzony

Użytkownik potwierdził sukces próby kliknięcia „Anuluj” w formularzu: powrót prowadzi do listy użytkowników, sidebar pozostaje zwinięty, a przełącznik jest ponownie dostępny. Wynik pochodzi z ręcznej próby użytkownika na laptopie. Nie zmieniano kodu i nie wykonywano zapisu formularza w ramach tej próby. Następna kontrola dotyczy fokusu oraz aktywacji nowej kontrolki klawiszami Enter i Spacja; nie zastępuje pełnego audytu klawiatury z #52.

## Aktywacja klawiaturą — Enter i Spacja

Użytkownik potwierdził działanie przełącznika zarówno klawiszem Enter, jak i Spacją. Odczytany widok nadal używa natywnego `button type="button"`, bez osobnych handlerów klawiatury. W kolejnym potwierdzeniu użytkownik stwierdził, że po dojściu Tabem obrys jest widoczny i pozostaje widoczny po zwinięciu oraz rozwinięciu menu. Brak przewijania po Spacji nie został osobno potwierdzony. Pełny audyt klawiatury pozostaje w #52. Kodu aplikacji nie zmieniano.

## Podpowiedzi kontrolki — potwierdzone

Użytkownik potwierdził sukces próby podpowiedzi po najechaniu: przy rozwiniętym menu „Zwiń pasek boczny”, przy zwiniętym „Rozwiń pasek boczny”. Wynik dotyczy polskiej wersji na laptopie. Wersja angielska i jasny motyw nie zostały jeszcze ręcznie potwierdzone. Nie zmieniano kodu aplikacji.

## Jasny motyw — rozwinięte menu

Na kolejnym zrzucie użytkownika asystent zaobserwował jasny motyw listy użytkowników z rozwiniętym sidebarem: czytelny symbol i napis „Przełącz menu”, widoczny pomarańczowy obrys oraz podpowiedź „Zwiń pasek boczny”. Pełne logo pozostaje w topbarze, a tytuł jest wizualnie wyrównany do lewej krawędzi karty listy. Zrzut potwierdza wygląd tego stanu; nie rozstrzyga osobno podświetlenia hover ani wyglądu zwiniętej kontrolki w jasnym motywie. Nie zmieniano kodu aplikacji.

## Jasny motyw — zwinięte menu

Użytkownik potwierdził poprawny wygląd zwiniętej kontrolki w jasnym motywie: sam symbol jest czytelny, a obrys po dojściu Tabem widoczny. Potwierdza to drugi stan kontrolki w tym motywie na laptopie. Przebudowa układu nagłówka i usunięcie zależności od obliczeń `80rem` nadal nie zostały wykonane; nie uznajemy #55 za ukończone. Nie zmieniano kodu aplikacji.

## Uproszczenie wyrównania nagłówka — wykonane

Asystent sprawdził natywną konfigurację szerokości w dokumentacji Filamentu 5.x oraz lokalny layout i style. Użytkownik dodał import `Filament\Support\Enums\Width` i `->maxContentWidth(Width::Full)` w `AdminPanelProvider.php`. Ustawienie obejmuje wspólnie strony panelu korzystające z jego domyślnej szerokości; formularz `CreateUser` już wcześniej jawnie używał `Width::Full`.

W `resources/css/filament.css` użytkownik zastąpił desktopowe obliczenia z `80rem` prostą szerokością obszaru marki: `var(--sidebar-width)` przy rozwinięciu oraz `var(--sidebar-collapsed-width)` przy zwinięciu, z marginesem końcowym `1rem`. Treść nie jest już centrowana w ograniczeniu `80rem`, więc nie trzeba odtwarzać jej przesunięcia w topbarze. Zachowano istniejący flex Filamentu, `catalog-header`, teleport tytułu i wspólny toolbar, bez kopiowania szablonów vendor. Asystent potwierdził zapis tych zmian w kodzie.

Użytkownik potwierdził sukces ręcznej próby pulpitu: tytuł „Panel” jest wyrównany do lewej krawędzi karty „Witaj” w obu stanach menu. Nie przesłał nowych zrzutów ani osobnego wyniku budowania. Po tej zmianie należy jeszcze sprawdzić listy i formularz bez sidebara; wcześniejsze próby dotyczyły poprzedniego układu szerokości. Kontrole kodu i testy pozostają do wykonania, a większe ekrany nadal należą do #54.

## Ikony stron we wspólnym nagłówku

Na prośbę użytkownika dodano ikonę nawigacji przed tytułem strony w `catalog-header.blade.php`. Dla stron zasobów pochodzi z `getResource()::getNavigationIcon()`, a dla pulpitu z `getNavigationIcon()` strony. Nie powielamy konfiguracji ikon w osobnych widokach. Komponent `x-filament::icon` jest dekoracyjny (`aria-hidden="true"`), a tekst tytułu pozostaje w `span` wewnątrz `h1` przenoszonego do topbara.

W `resources/css/filament.css` nagłówek korzysta z flex, pionowego centrowania i odstępu `0.75rem`. Po prośbie o większe ikony użytkownik ustawił `.catalog-heading-icon` na `2rem × 2rem` z `flex-shrink: 0` i potwierdził „gotowe”. Asystent odczytał i potwierdził zapis obu plików. Nie otrzymano zrzutu po powiększeniu ani potwierdzenia pełnej próby wszystkich list w obu stanach menu. Następna próba obejmuje wspólny nagłówek z ikoną i wyrównanie po zmianie szerokości treści.

## Pięć list po zmianie szerokości i dodaniu ikon — potwierdzone

Użytkownik potwierdził sukces sprawdzenia Użytkowników, Dyscyplin, Lig, Sezonów i Ról przy rozwiniętym oraz zwiniętym menu. Każda strona pokazuje właściwą ikonę; lewa krawędź ikony jest wyrównana do głównej karty treści, a nagłówek nie nachodzi na logo ani wyszukiwarkę. Wynik pochodzi z ręcznej próby użytkownika na laptopie po uproszczeniu szerokości i ustawieniu ikon na `2rem`. Nie obejmuje większych ekranów, telefonu ani wszystkich stanów danych. Ponowne sprawdzenie formularza bez sidebara po zmianie szerokości pozostaje do wykonania. Kodu aplikacji nie zmieniano w tym kroku.

## Formularz po zmianie szerokości — potwierdzony

Użytkownik potwierdził sukces ponownej próby formularza „Dodaj użytkownika” po ustawieniu pełnej szerokości panelu: samo R, brak sidebara i przełącznika, brak pustego pasa po menu oraz poziomego przewijania. Po „Anuluj” wraca lista z poprzednim stanem sidebara. Próba była ręczna na laptopie i nie obejmowała zapisu formularza. Następny krok to formatowanie zmienionych plików PHP; kontrole automatyczne tego etapu nie zostały jeszcze wykonane. Nie zmieniano kodu aplikacji w ramach zapisu wyniku.

## Formatowanie PHP — Pint

Użytkownik wykonał `vendor/bin/pint --dirty --format agent`. Wynik `fixed` potwierdza zakończenie formatowania: `AdminPanelProvider.php` (m.in. kolejność importów, odstępy i puste linie) oraz `lang/en/panel.php` i `lang/pl/panel.php` (zakończenia linii i koniec pliku). Asystent odczytał rezultat w plikach: import `Width` jest uporządkowany, hook i `maxContentWidth(Width::Full)` zachowane, tłumaczenia niezmienione znaczeniowo. Pint nie potwierdza działania layoutu ani przejścia testów. Analiza statyczna i odpowiednie testy regresji pozostają do wykonania.

## Analiza statyczna — PHPStan

Użytkownik wykonał `vendor/bin/phpstan analyse --memory-limit=512M`. Wynik: **42/42 pliki, [OK] No errors**. Konfiguracja `phpstan.neon` obejmuje katalog `app` na poziomie 5; wynik nie oznacza analizy widoków Blade ani kontroli CSS. Asystent przejrzał istniejące testy list: kolejny krok to regresja pięciu list oraz formularza tworzenia użytkownika. Nie uruchamiano testów w tym kroku.

## Regresja list i formularza — testy zaliczone

Użytkownik wykonał `php artisan test --compact` dla sześciu plików w `tests/Feature`: `FilamentUserTest.php`, `FilamentDisciplineTest.php`, `FilamentLeagueTest.php`, `FilamentSeasonTest.php`, `FilamentRoleTest.php` i `FilamentCreateUserTest.php`. Wynik: **127 passed, 889 assertions, 910,41 s** (około 15 min 10 s). W trakcie terminal pokazywał kolejne kropki postępu. Przyczyny długiego wykonania nie diagnozowano.

Jest to wynik istniejących testów regresji, nie testów przeglądarkowych CSS ani Alpine; te zachowania opierają się na opisanych próbach ręcznych użytkownika. Nie dodawano nowych testów dla samej zmiany wyglądu. Bez kolejnych zmian lub wykrytych problemów nie ma potrzeby ponawiać tego zestawu. Przegląd końcowy, commit i publikacja pozostają do wykonania.

## Przegląd przed commitem

Użytkownik wykonał `git diff --check` bez komunikatów. Asystent odczytał końcowe zmiany providera, CSS, wspólnego nagłówka, nowej kontrolki, obu tłumaczeń oraz wpisu spisu treści. Nie stwierdził problemu blokującego zapis sprawdzonego zakresu. Zakres obejmuje osiem plików wraz z tym rozdziałem; nie zawiera zmian zależności, testów ani workflow. Nie wykonywano operacji Git zmieniających stan repozytorium.

Zgodnie z doprecyzowaniem użytkownika dalsze długie testy wykonujemy na GitHub Actions. Lokalnej regresji trwającej 910,41 s nie powtarzamy. Odczytany `.github/workflows/tests-trial.yml` jest uruchamiany ręcznie, buduje zasoby i uruchamia pełny zestaw testów. Jego uruchomienie dla nowych zmian wymaga najpierw commita i push; wynik CI oraz publikacja tego etapu nie zostały jeszcze potwierdzone. Ręczna wersja angielska pozostaje niesprawdzona, a większe ekrany, telefon i pełny audyt klawiatury zachowują osobne zakresy #54, #51/#12 i #52.

## Commit implementacji

Użytkownik utworzył commit **`3dc880d` — „Ustabilizuj nagłówek i przenieś sterowanie sidebarem”**, z `Refs #55`: osiem plików, 315 dodanych i 12 usuniętych linii. PHPStan w pre-commit GrumPHP przeszedł. Asystent potwierdził lokalny HEAD i czysty status przed dopisaniem tego wyniku. Push oraz CI dla tego commita pozostają do potwierdzenia. Ten dopisek powstał po commicie i będzie wymagał późniejszego zapisu wraz z wynikiem publikacji i CI.

## Publikacja implementacji

Użytkownik wykonał `git push origin main`. Przekazany wynik `e07cfbe..3dc880d main -> main` potwierdza publikację commita implementacji w repozytorium GitHub. Nie oznacza wdrożenia na serwer aplikacji. Pełny workflow dla opublikowanego kodu pozostaje do uruchomienia i potwierdzenia; lokalne dopiski dokumentacji po commicie nie są jeszcze opublikowane.

## Pełny zestaw testów na GitHub Actions — przekazany wynik

Po publikacji implementacji użytkownik przekazał wynik kroku `php artisan test --compact` z GitHub Actions: **215 passed, 2 skipped, 1341 assertions, 31,26 s**. To poprawny wynik pełnego zestawu testów, bez ponawiania lokalnej regresji. Sam fragment logu nie zawiera adresu przebiegu, SHA ani wyniku pozostałych kroków workflow, dlatego powiązanie z `3dc880d` i sukces całego workflow wymagają jeszcze odczytu konkretnego przebiegu. Nie przypisujemy automatycznie przyczyny dwóch pominięć na podstawie tego podsumowania.

## Potwierdzenie całego workflow

Na zrzucie podsumowania GitHub Actions asystent odczytał **„Próba testów Laravel #6”**, commit **`3dc880d`**, gałąź **`main`**, status **Success** oraz łączny czas **1 min 6 s**. Zadanie `test` również ma zielony wynik (1 min 3 s). Potwierdza to powiązanie wcześniej przekazanych wyników testów z opublikowaną implementacją oraz powodzenie całego workflow, obejmującego budowanie zasobów. Adres przebiegu nie jest widoczny na zrzucie, więc go nie odtwarzamy. Nie ma potrzeby ponawiania testów dla samych dopisków dokumentacji.

## Pozostałe prace i Git

Prace użytkowników w #19 pozostają osobnym, nieukończonym etapem opisanym w [rozdziale 50](50-uzytkownicy-pasek-akcji-i-operacja-zbiorcza.md). Własne powiadomienie `SetInitialPassword` jest nadal szkieletem. Ostatni potwierdzony pełny przebieg CI: 215 zaliczonych, 1341 asercji, 2 pominięte MySQL, 32,50 s testów, około 63 s całego workflow. Aktualizację `setup-node` do v7 zapisano później; nie utożsamiać tego wyniku z weryfikacją aktualizacji akcji.

Przed utworzeniem tego rozdziału status Git wskazywał czyste `main`, zgodne z `origin/main`. Utworzenie dokumentacji nie zmienia kodu aplikacji i nie oznacza wykonania testów układu. Nowy rozdział i wpis spisu treści wymagają późniejszego commita.
