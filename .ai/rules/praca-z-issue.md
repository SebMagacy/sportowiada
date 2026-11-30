# Praca ze zgłoszeniami GitHub

## Prosty i zrozumiały kod

- Najpierw sprawdź możliwości zainstalowanych frameworków, pakietów i istniejącego kodu projektu. Preferuj ich publiczne API oraz konfigurację zamiast własnej implementacji tego samego mechanizmu.
- Wprowadzaj najmniejszą zrozumiałą zmianę wystarczającą do uzgodnionego celu. Przykład: nagłówek potwierdzenia ustaw przez `modalHeading()` i tłumaczenia, zamiast tworzyć własne okno lub klasę akcji.
- W Filamencie zacznij od standardowych akcji i stron zasobu oraz ponownego użycia jego formularza. Korzystaj z obsługi zapisu, anulowania, walidacji i autoryzacji dostarczanej przez pakiet. Własne hooki lub nadpisania dodawaj wyłącznie dla brakującego zachowania aplikacji; nie kopiuj formularzy ani nie dopisuj kontrolerów i serwisów do standardowej operacji zasobu.
- Własne klasy, serwisy, traity i abstrakcje dodawaj tylko wtedy, gdy rozwiązują konkretną potrzebę, której nie pokrywa istniejący mechanizm, albo usuwają rzeczywiste powielanie kodu. Wyjaśnij ich potrzebę przed proponowaniem implementacji.
- Korzystaj z istniejących uprawnień zarządzanych przez role, Filament Shield i Spatie Laravel Permission. Dostęp do operacji sprawdzaj przez polityki Laravela i `can()`/Gate, a przypisania uprawnień konfiguruj przez istniejący system. Nie zastępuj tych uprawnień sprawdzaniem nazw ról ani równoległym systemem autoryzacji. Najpierw sprawdź konfigurację i rzeczywiste działanie gotowych mechanizmów. Dodatkowe reguły domenowe wprowadzaj tylko dla wyraźnie uzgodnionych wymagań, których istniejące uprawnienia nie wyrażają; wyjaśnij ich potrzebę i zachowaj autoryzację po stronie serwera.
- Prowadź zmiany krok po kroku zgodnie z zasadami poniżej. Wyjaśniaj cel i działanie dodawanych linii oraz wskazuj, co zapewnia framework, a co jest własnym kodem aplikacji. Kod ma pozostać czytelny dla użytkownika.
- Przed zaproponowaniem kodu i przed zakończeniem zmiany przeanalizuj go pod kątem „AI slop”: zbędnych abstrakcji, klas bez odpowiedzialności, powielania logiki frameworka, niepotrzebnych zapytań, martwego kodu, nieużywanych importów, pozostałości po porzuconych rozwiązaniach oraz komentarzy powtarzających kod. Sprawdź też, czy konfiguracja istniejącego mechanizmu nie rozwiązuje problemu prościej.
- Oceniaj konkretne fragmenty i ich uzasadnienie, nie pochodzenie kodu ani samą liczbę linii. Zgłaszaj znalezione uproszczenia i ich wpływ na działanie. Nie usuwaj potrzebnych zabezpieczeń, walidacji ani testów tylko dla skrócenia kodu i nie rozszerzaj przeglądu w nieuzgodnioną refaktoryzację całej aplikacji.
- Przy proponowaniu fragmentu krótko wyjaśnij, które zachowanie zapewnia Laravel lub Filament i dlaczego potrzebny jest dopisywany kod. Gdy gotowy mechanizm spełnia wymaganie, pozostaw jego standardową obsługę. Po zmianie podejścia usuń w zakresie bieżącej zmiany porzucone klasy, wyjątki, importy i konfigurację, zamiast pozostawiać równoległe implementacje.

## Realizacja zgłoszenia

Jedno issue traktujemy jako jeden etap pracy. Domyślnie realizujemy jedno zgłoszenie naraz, wybrane przez użytkownika.

1. Przeczytaj aktualny opis issue i kryteria akceptacji. Sprawdź instrukcje projektu, status Git, kod i wersje zależności potrzebnych do zadania. Zachowaj istniejące zmiany.
2. Prowadź po polsku, po jednym małym kroku: cel, wyjaśnienie mechanizmu, konkretna zmiana lub polecenie i kryterium sukcesu. Następnie poczekaj na wynik użytkownika.
3. Użytkownik wykonuje edycje aplikacji, polecenia i operacje Git. Asystent wykonuje je tylko na wyraźną prośbę. Odczyt i przegląd kodu może wykonywać samodzielnie.
4. Uzupełniaj istniejącą dokumentację etapu po potwierdzonych krokach zgodnie z [regułą dokumentowania](dokumentowanie-krokow.md). Nowy rozdział twórz na wyraźną prośbę użytkownika; wpisz w nim numer i odnośnik do issue. Issue określa cel i warunki ukończenia, a dokumentacja wyjaśnia kod i zapisuje wyniki.
5. Przed ukończeniem porównaj rezultat z każdym kryterium akceptacji. Checklistę aktualizuj wyłącznie na podstawie wykonanych zmian i potwierdzonych sprawdzeń; samo przejście niezwiązanych testów nie wystarcza.
6. Wykonaj uzgodnioną weryfikację, przegląd zmian i wymagane kontrole projektu. Następnie poprowadź użytkownika przez commit i push. Powiąż commit ze zgłoszeniem, np. przez `Refs #5`.
7. Po spełnieniu kryteriów i potwierdzeniu publikacji zmian zamknijcie issue z krótkim podsumowaniem, wynikiem weryfikacji i numerem commita. Nie oznaczaj zgłoszenia jako ukończonego, jeśli wymagane sprawdzenia lub zmiany pozostają niewykonane. Zmiany w GitHub wykonuj w zakresie zlecenia użytkownika; nie twierdź, że checklistę lub stan issue zmieniono, jeśli operacja nie została potwierdzona.

Problemy i pomysły wykraczające poza zakres zaproponuj jako osobne issue, zamiast rozszerzać bieżący etap bez uzgodnienia. Nie zmieniaj zależności ani nie instaluj Filament tylko dlatego, że służy jako wzór wizualny.
