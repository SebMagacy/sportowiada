# 62. Wspólne pole aliasu w formularzach panelu — issue #100

## Cel

Jedno pole aliasu dla formularzy panelu: alias generowany z nazwy lub tytułu, wspólna walidacja i tłumaczenia. Zasady unikalności zostają w zasobach. Zakres i decyzje opisuje [#100](https://github.com/SebMagacy/sportowiada/issues/100). Komponent jest przygotowany pod artykuły ([#86](https://github.com/SebMagacy/sportowiada/issues/86)).

## Komponent

[`AliasInput`](../app/Filament/Schemas/Components/AliasInput.php):

| Metoda | Działanie |
| --- | --- |
| `make(string $source = 'name', string $name = 'alias')` | Pole aliasu: wymagane, format `PATTERN` (`a-z0-9` z pojedynczymi myślnikami), maks. `MAX_LENGTH` (255) znaków, wspólna podpowiedź. Ikona „Wygeneruj alias ponownie” (`suffixAction`) przy dodawaniu i edycji. |
| `source(TextInput $field, string $alias = 'alias')` | Pole źródłowe z `live(onBlur: true)`. Przy dodawaniu ustawia alias po opuszczeniu pola. Zwraca `Group` z polem źródłowym i ukrytym `alias_generated`. |
| `generate(?string $value)` | `Str::slug()`, skrócenie do 255 znaków, usunięcie końcowego myślnika. Zwraca pusty tekst, gdy nie ma poprawnych znaków. |

Zasady generowania:

- Alias jest automatyczny, gdy jest pusty albo równy ostatniej wartości wygenerowanej automatycznie. Tę wartość przechowuje ukryte pole `alias_generated` z `dehydrated(false)`, więc nie trafia do zapisu.
- Każdy inny alias jest ręczny i zmiana nazwy go nie nadpisuje. Dotyczy to także aliasu wpisanego przed nazwą.
- Gdy z nazwy nie da się wygenerować aliasu (np. „!!!”), alias się nie zmienia, zarówno automatycznie, jak i po kliknięciu ikony.
- Przy edycji alias zmienia się tylko ręcznie albo ikoną. Ikona zapamiętuje wygenerowaną wartość, więc przywraca tryb automatyczny.

Porównanie z poprzednią nazwą (`$old`) odrzucono. Po nazwie bez poprawnych znaków, np. „!!!”, alias przestałby nadążać za kolejnymi zmianami.

## Użycie w zasobach

```php
AliasInput::source(
    TextInput::make('name')->label(__('categories.name'))->required()->maxLength(255),
),

AliasInput::make()
    ->unique(modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('parent_key', $get('parent_id') ?? 0))
    ->helperText(__('categories.alias_help')),
```

- [`CategoryResource`](../app/Filament/Resources/Categories/CategoryResource.php): unikalność w obrębie rodzica, podpowiedź `categories.alias_help`. Dotychczasowe generowanie z `afterStateUpdated` i `Str::slug` przeniesiono do komponentu.
- [`DisciplineResource`](../app/Filament/Resources/Disciplines/DisciplineResource.php): `->unique()` w całej tabeli. Dyscypliny po raz pierwszy generują alias.
- Artykuły (#86): `AliasInput::source(TextInput::make('title')…)` i `AliasInput::make('title')`.

## Tłumaczenia

Wspólne klucze `panel.alias.*` w PL, EN i DE: `label`, `help`, `regenerate`. Kolumny tabel kategorii i dyscyplin też korzystają z `panel.alias.label`. Usunięto nieużywane klucze `categories.alias`, `disciplines.alias` i `disciplines.alias_help`. Odwołania sprawdzono w `app`, `resources`, `tests`, `routes` i `config`. Wzmianki zostają tylko w historycznych rozdziałach 30 i 32.

## Testy

[`FilamentAliasInputTest`](../tests/Feature/FilamentAliasInputTest.php) sprawdza kategorie i dyscypliny w zestawach danych:

- generowanie przy dodawaniu, scenariusz „Sport” → „!!!” → „Sport lokalny” i ochronę ręcznej zmiany;
- alias wpisany przed nazwą;
- ikonę: przywrócenie trybu automatycznego i brak zmiany przy niepoprawnym źródle;
- edycję: alias bez zmian, generowanie ikoną;
- pole źródłowe `title` w formularzu testowym [`AliasInputTitleForm`](../tests/Fixtures/AliasInputTitleForm.php), bez katalogu artykułów;
- `generate()`: polskie znaki, symbole, pusty wynik, skrócenie bez końcowego myślnika.

Walidację formatu i długości obejmuje dotychczasowy `FilamentDisciplineTest`.

## Weryfikacja

| Sprawdzenie | Wynik |
| --- | --- |
| `FilamentCategoryTest` po podłączeniu komponentu | 15 zaliczonych (Sebastian) |
| `FilamentDisciplineTest`, `DisciplinePersistenceTest` | 35 zaliczonych (Sebastian) |
| `TranslationFilesTest`, `FilamentCategoryTest`, `FilamentDisciplineTest` po usunięciu kluczy | 51 zaliczonych (Sebastian) |
| `FilamentAliasInputTest` | 14 zaliczonych (Sebastian i asystent) |
| Kategorie, dyscypliny, tłumaczenia, `RecordFormToolbarTest` | 62 zaliczone (asystent) |
| Pint, PHPStan | bez uwag (asystent) |
| Pełny zestaw w GitHub Actions (`tests-trial`, gałąź `100-alias-input`, `7c5059a`) | 356 zaliczonych, 2 pominięte (Sebastian) |

Sprawdzenie w przeglądarce (Sebastian, 2026-12-20, kategorie i dyscypliny): wszystkie punkty zaliczone.

1. Dodawanie: „Sport” → „!!!” → „Sport lokalny” daje `sport`, `sport`, `sport-lokalny`.
2. Ręczny alias, także wpisany przed nazwą, nie jest nadpisywany.
3. Ikona ustawia alias z nazwy i przywraca tryb automatyczny. Przy „!!!” nic nie zmienia.
4. Ikona ma podpowiedź, fokus i działa z klawiatury (Enter, spacja).
5. Edycja: zmiana nazwy nie zmienia aliasu, ikona generuje nowy.
6. PL/EN/DE: etykieta, podpowiedzi, nazwa ikony, kolumna „Alias”.
7. Zapis z wygenerowanym aliasem, unikalność bez zmian (kategorie w obrębie rodzica, dyscypliny globalnie).
