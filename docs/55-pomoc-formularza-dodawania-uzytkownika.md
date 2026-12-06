# 55. Pomoc w formularzu „Dodaj użytkownika” — issue #61

## Cel

Osoba tworząca konto może sprawdzić wymagania formularza w trakcie wpisywania danych. Przycisk „Pomoc” znajduje się po prawej stronie paska akcji opisanego w [rozdziale 53](53-pasek-akcji-tworzenia-uzytkownika.md). Zakres prac i kryteria akceptacji zapisano w [zgłoszeniu #61](https://github.com/SebMagacy/sportowiada/issues/61).

## Jak działa pomoc

Kliknięcie przycisku lub naciśnięcie Enter po ustawieniu na nim fokusu otwiera okno modalne Filamentu nad formularzem. Okno zawiera tytuł i treść artykułu. Użytkownik może je zamknąć przyciskiem „Zamknij” lub klawiszem Escape i wrócić do wpisanych danych. Otwarcie instrukcji nie uruchamia zapisu ani walidacji. Podczas prac sprawdzono również otwieranie pełnej strony podręcznika w osobnej karcie. Wybrano podgląd modalny, aby instrukcja była dostępna bez przełączania kart.

Instrukcja opisuje trzy wymagane pola (imię, nazwisko i e-mail), ustawienie hasła przez link wysyłany po utworzeniu konta oraz rezultat każdej akcji zapisu.

| Akcja | Dokąd trafia osoba tworząca konto |
|---|---|
| Zapisz | Do edycji utworzonego konta, jeśli ma uprawnienie do edycji. |
| Zapisz i zamknij | Do listy użytkowników. |
| Zapisz i dodaj kolejnego | Do pustego formularza kolejnego użytkownika. |

## Integracja z Filamentem

[PomocPanelProvider.php](../app/Providers/Filament/PomocPanelProvider.php) rejestruje panel o identyfikatorze `pomoc` z wtyczką `KnowledgeBasePlugin`. Laravel ładuje ten provider przez [bootstrap/providers.php](../bootstrap/providers.php). W [AdminPanelProvider.php](../app/Providers/Filament/AdminPanelProvider.php) wtyczka `KnowledgeBaseCompanionPlugin` wskazuje ten panel przez `knowledgeBasePanelId('pomoc')`. Ustawienie `modalPreviews()` włącza podgląd, a `disableKnowledgeBasePanelButton()` usuwa dodatkowy odnośnik z menu bocznego.

W [CreateUser.php](../app/Filament/Resources/Users/Pages/CreateUser.php) na końcu `getHeaderActions()` dodano akcję:

```php
HelpAction::forDocumentable('dodawanie-uzytkownika', 'pomoc')
    ->name('help')
    ->generic()
    ->extraAttributes(['class' => 'create-user-help']),
```

Pierwszy argument wskazuje artykuł, drugi — panel podręcznika. Metoda `generic()` ustawia wygląd przycisku, ikonę i przetłumaczoną etykietę. Guava pobiera tytuł i treść okna z artykułu, dzięki czemu wcześniejsze teksty modalu w pliku tłumaczeń stały się zbędne.

## Gdzie aktualizować instrukcję

Każdy język ma własny plik Markdown o tym samym identyfikatorze. Tytuł okna pochodzi z pola `title` na początku pliku. Przy zmianie pól formularza, sposobu ustawiania hasła lub wariantów zapisu należy zaktualizować trzy wersje: [polską](pomoc/pl/dodawanie-uzytkownika.md), [angielską](pomoc/en/dodawanie-uzytkownika.md) i [niemiecką](pomoc/de/dodawanie-uzytkownika.md).

Obecność tłumaczeń ma znaczenie już przy otwieraniu formularza. Podczas pierwszej próby polski wariant działał, a angielski kończył się wyjątkiem przy budowaniu akcji, ponieważ Guava nie znalazła artykułu dla tego języka. Dodanie wersji EN i DE zapewniło pomoc dla wszystkich języków panelu opisanych w [rozdziale 54](54-jezyk-panelu-uzytkownika.md).

## Wygląd artykułu

Oba panele korzystają ze [wspólnego motywu](../resources/css/filament/panel/theme.css). Włączono w nim `@tailwindcss/typography` i skanowanie plików Guavy, aby nagłówki, akapity i tabela otrzymały style. W [filament.css](../resources/css/filament.css) wyrównano przycisk do prawej strony paska. W modalu znaki `#` przy nagłówkach zajmują miejsce w wierszu, a treść może wykorzystać całą dostępną szerokość. Reguły działają również poniżej desktopowego progu szerokości.

## Weryfikacja

- Ręcznie sprawdzono otwarcie instrukcji klawiaturą, zamknięcie przez Escape i powrót do częściowo wypełnionego formularza. Wpisane imię pozostało w polu, a otwarcie pomocy nie wywołało komunikatów walidacji.
- Po dodaniu tłumaczeń polecenie `php artisan test --filter=FilamentCreateUserTest` zakończyło się wynikiem **21 zaliczonych testów i 214 asercji**. Zestaw obejmuje m.in. zapis formularza w językach polskim i angielskim. Obsługę klawiatury sprawdzono ręcznie.
- W panelu niemieckim użytkownik potwierdził otwarcie artykułu „Benutzer hinzufügen” z przycisku „Hilfe”.
