# 58. Wspólny pasek akcji formularzy i pomoc kontekstowa — issue #74

## Cel

Formularze dodawania i edycji wszystkich zasobów panelu mają jeden pasek akcji nad formularzem: Zastosuj, Zapisz i zamknij, opcjonalne menu dodatkowych opcji zapisu, Zamknij oraz Pomoc po prawej stronie. Usuwanie rekordów odbywa się wyłącznie z poziomu list. Pomoc kontekstowa jest obsługiwana centralnie i ukrywana, gdy artykuł nie istnieje. Zakres, decyzje i kryteria akceptacji zapisano w [zgłoszeniu #74](https://github.com/SebMagacy/sportowiada/issues/74).

## Wykonane kroki

1. Aktualizacja zgłoszenia #74 o zaakceptowane decyzje i utworzenie gałęzi `74-pasek-akcji-formularzy`.
2. Centralizacja pomocy kontekstowej w `ContextHelpAction`.
3. Rejestracja pomocy na wszystkich listach.
4. Wspólne tłumaczenia akcji formularzy.

## Pomoc kontekstowa bez artykułu

Wcześniej [ContextHelpAction.php](../app/Filament/Actions/ContextHelpAction.php) przekazywał identyfikator artykułu do `HelpAction::forDocumentable()`. Gdy artykułu brakowało w bieżącym języku, Guava zgłaszała wyjątek i strona się nie otwierała.

Teraz metoda `make(?string $article): Action` sama sprawdza artykuł:

```php
$documentable = $article === null
    ? null
    : KnowledgeBase::model()::query()->find(self::PANEL_ID.'.'.$article);

if ($documentable === null) {
    return Action::make('help')->hidden();
}

return HelpAction::forDocumentable($documentable, self::PANEL_ID)
```

- `KnowledgeBase::model()` zwraca model Guavy z artykułami z `docs/pomoc/<język>`. `find()` wykonuje to samo wyszukiwanie co Guava, ale przy braku wyniku zwraca `null` zamiast zgłaszać wyjątek.
- Znaleziony artykuł trafia do `forDocumentable()` jako gotowy obiekt, więc Guava nie wyszukuje go ponownie.
- Brak artykułu albo `null` daje ukrytą zwykłą akcję o nazwie `help`. Strony nie sprawdzają dostępności pomocy, tylko podają identyfikator artykułu. Po dodaniu artykułu przycisk pojawi się bez zmian w kodzie.
- `catalog-toolbar` przenosi na prawą stronę tylko `HelpAction`. Ukryta zwykła akcja trafia do lewej grupy, ale się nie wyświetla.
- Konfiguracja okna (`generic()`, fokus, klasa `catalog-help-modal`) pozostała bez zmian.

Wyjątek pilnował wcześniej kompletności tłumaczeń. Teraz brak wersji językowej ukryłby przycisk tylko w jednym języku, dlatego test sprawdza, że katalogi `docs/pomoc/pl`, `en` i `de` zawierają te same pliki.

## Pomoc na listach

Każda lista rejestruje pomoc w `getHeaderActions()` za akcją dodawania, z jawnym identyfikatorem artykułu:

| Lista | Identyfikator | Artykuł |
| --- | --- | --- |
| `ListUsers` | `lista-uzytkownikow` | jest |
| `ListDisciplines` | `lista-dyscyplin` | brak |
| `ListLeagues` | `lista-lig` | brak |
| `ListSeasons` | `lista-sezonow` | brak |
| `ListRoles` | `lista-rol` | brak |

Bez artykułu przycisk jest ukryty. Po dodaniu pliku `docs/pomoc/{pl,en,de}/<identyfikator>.md` przycisk pojawi się bez zmian w kodzie.

## Wspólne tłumaczenia akcji

Etykiety paska akcji są w `lang/{pl,en,de}/actions.php`, wspólnym dla wszystkich zasobów i neutralnym względem rodzaju rekordu:

| Klucz | PL | EN | DE |
| --- | --- | --- | --- |
| `apply` | Zastosuj | Apply | Übernehmen |
| `save_and_close` | Zapisz i zamknij | Save and close | Speichern und schließen |
| `save_options` | Opcje zapisu | Save options | Speicheroptionen |
| `save_and_create_another` | Zapisz i dodaj następny | Save and add another | Speichern und neu anlegen |
| `close` | Zamknij | Close | Schließen |

`CreateUser` korzysta już z kluczy `actions.*`, a odpowiadające im klucze usunięto z `users.php`. Przycisk dawniej opisany jako „Zapisz” ma teraz etykietę „Zastosuj”. Klucz `close` wykorzysta wspólny pasek akcji w kolejnym kroku.

`ActionTranslationsTest` czyta pliki `actions.php` bezpośrednio przez `File::getRequire()`, a nie przez `__()`. Przy brakującym kluczu `__()` podstawiłby tekst z języka zapasowego i test fałszywie by przeszedł.

## Weryfikacja

| Sprawdzenie | Wynik | Źródło |
| --- | --- | --- |
| `ContextHelpActionTest`: widoczna akcja dla istniejącego artykułu, ukryta dla brakującego i `null`, zgodność plików PL/EN/DE | 4 testy zaliczone | użytkownik |
| Testy pomocy w `FilamentUserTest` (`--filter=help`) | 6 testów zaliczonych | użytkownik |
| Testy pomocy w `FilamentCreateUserTest` (`--filter=help`) | 1 test zaliczony | użytkownik |
| `vendor/bin/pint --dirty --format agent` | bez uwag | użytkownik |
| `ContextHelpActionTest` po kroku 3: akcja `help` zarejestrowana i ukryta na listach dyscyplin, lig, sezonów i ról | 8 testów zaliczonych | użytkownik |
| Testy dyscyplin, lig, sezonów i ról po dodaniu pomocy do list | 106 testów zaliczonych | użytkownik |
| `vendor/bin/pint --dirty --format agent` po kroku 3 | bez uwag | użytkownik |
| `ActionTranslationsTest` i `FilamentCreateUserTest` po kroku 4 | 23 testy zaliczone | użytkownik |
| `vendor/bin/pint --dirty --format agent` po kroku 4 | poprawione końce linii, bez innych uwag | użytkownik |
