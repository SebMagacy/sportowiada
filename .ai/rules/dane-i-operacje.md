---
paths:
  - 'app/Models/**'
  - 'app/Actions/**'
  - 'app/Filament/**'
  - 'database/migrations/**'
---

# Dane i operacje na rekordach

## Autorstwo

Nowa encja z `created_by` i `updated_by` używa traitu `HasAuthors`, a jej formularz edycji sekcji `AuthorsSection`. Wyjątek: `User` zapisuje autora w `CreateUser`.

## Alias

Pole aliasu buduj przez `AliasInput::source()` (pole nazwy lub tytułu) i `AliasInput::make()`. Unikalność określa zasób przez `->unique()`, a migracja ma zgodny indeks unikalny. Nie generuj aliasu w modelu.

## Usuwanie rekordów z zależnościami

Zależność chroni klucz obcy `restrictOnDelete()`. Gdy wystarcza on razem ze standardowym `DeleteBulkAction`, nie dodawaj własnego kodu. Klasę w `app/Actions`, transakcję i `lockForUpdate()` dodawaj tylko z rzeczywistej potrzeby: reguły biznesowej (np. blokada całej operacji z komunikatem), integralności danych niewyrażalnej w bazie albo współbieżnych zmian. Wzór: `DeleteCategories`, `DeleteDisciplines`. Gdy reguły są w zdarzeniach modelu, zmiany i usuwanie wykonuj przez model, nie zapytaniem zbiorczym.
