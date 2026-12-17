# 60. Zakres pierwszej wersji — issue #42

## Cel

Rozdział zapisuje decyzje [#42](https://github.com/SebMagacy/sportowiada/issues/42) z 17.12.2026: zakres pierwszej wersji publicznej, uproszczenia, kolejność etapów i scenariusz demonstracyjny. Jest punktem odniesienia dla zgłoszeń etapów i dla syntezy pracy inżynierskiej (#45).

## Produkt i odbiorcy

Sportowiada to portal sportowo-informacyjny, który łączy zarządzanie rozgrywkami sportowymi z zarządzaniem treścią. Rogacki to marka producenta oprogramowania. Sportsztyn to planowana regionalna witryna korzystająca ze Sportowiady (rozdz. 44).

Pierwsza wersja służy dwóm odbiorcom:

- redakcji, która prowadzi rozgrywki i publikuje artykuły w panelu;
- odwiedzającym, którzy czytają artykuły oraz sprawdzają tabele, terminarze i wyniki na witrynie.

Pierwszą treścią są artykuły.

## Zakres

| Obszar | MVP | Rozszerzony | Docelowy |
| --- | --- | --- | --- |
| Administracja | użytkownicy, role, uprawnienia (wdrożone); `created_by` i `updated_by` w nowych encjach; rola „Redaktor” (#86) | — | organizacje i członkostwo, uprawnienia do rekordów (#44) |
| Sport | dyscypliny, ligi, sezony (wdrożone); edycje (#25); drużyny i udział w edycji (#87); terminarz i wyniki (#88); tabela liczona automatycznie (#89) | kluby (#93); punktacja per edycja (#97) | składy, zawodnicy i osoby, statystyki, puchary, historia zasad (#43) |
| Publikacja | kategorie hierarchiczne z „Bez kategorii” (#85); artykuły: jedna wymagana kategoria, statusy, wyróżnienie, daty publikacji, autor, pole języka (#86); powiązanie z edycją (#90) | tagi (#92); statusy „Archiwum” i „Kosz” (#95); wersje językowe (#94) | wiele powiązań z encjami sportowymi, wersje artykułów, status publikacji per kategoria |
| Witryna | strona główna, lista i strona artykułu (#46); strona edycji i panel kontekstowy (#90) | strony kategorii (#96); przełącznik języka (#94) | Sportsztyn, kreator witryn, bilety, płatności |
| Demo | dane i scenariusz demonstracyjny (#91) | — | — |

Wymagania odłożone (rozszerzone i docelowe) pozostają w swoich zgłoszeniach. Poza tymi zgłoszeniami nic nie usuwamy.

## Uproszczenia MVP

| Uproszczenie | Skutek |
| --- | --- |
| Treść artykułu jest jednojęzyczna. Pole języka istnieje od początku: „Wszystkie” (`*`, domyślnie), PL, EN, DE. | Powiązania wersji językowych w #94. |
| Pomoc kontekstowa nowych formularzy: `ContextHelpAction::make(null)` | Przycisk ukryty, bez artykułów pomocy. |
| Tłumaczenia interfejsu PL/EN/DE | Wymagane przez `TranslationFilesTest`. |
| Edytor treści: `RichEditor` Filamenta | Bez nowych zależności. |
| Statusy artykułu: „Nieopublikowany” (domyślny) i „Opublikowany” | Archiwum i kosz w #95. |
| Tabela liczona przy odczycie: 3/1/0; kolejność: punkty, różnica bramek, bramki zdobyte, nazwa | Bez snapshotów; punktacja per edycja w #97. |
| Role globalne Shield: `super_admin` i „Redaktor” (kategorie, artykuły); sport tymczasowo tylko `super_admin` | Decyzja MVP w #44. |
| Witryna publiczna w Blade | Bez rozbudowy Vue. |
| Dokumentacja techniczna zwięzła: jeden rozdział na zgłoszenie, wynik zamiast dziennika kroków | Więcej czasu na #45. |

## Kolejność etapów

| Etap | Zakres | Zgłoszenie | Wymaga |
| --- | --- | --- | --- |
| przed 1 | decyzje dla pierwszej nowej listy | #81 | — |
| 1 | kategorie artykułów | #85 | #81 |
| 2 | artykuły i publikacja | #86 | #85 |
| 3 | witryna: strona główna i artykuły | #46 | #86 |
| przed 4 | model MVP części sportowej | #43 | — |
| 4 | edycje rozgrywek, drużyny | #25, #87 | #43 |
| 5 | terminarz i wyniki | #88 | #87 |
| 6 | automatyczna tabela ligowa | #89 | #88 |
| 7 | integracja: powiązanie artykułu z edycją, strona edycji, panel kontekstowy | #90 | #46, #89 |
| po 7 | dane i scenariusz demonstracyjny | #91 | #90 |

Panel kontekstowy przy artykule pokazuje tabelę powiązanej edycji, wyniki ostatniej rozegranej kolejki i terminarz najbliższej kolejki. Powiązanie artykułu z edycją powstaje dopiero po utworzeniu modelu edycji (etap 7).

## Harmonogram

Harmonogram jest orientacyjny. Realizujemy kolejne działające etapy. Każdy kończy się działającą aplikacją, testami i krótkim rozdziałem.

- Zakończenie implementacji: roboczo **10.01.2027**.
- Termin oddania projektu i dokumentacji: roboczo 24.01.2027, do potwierdzenia z promotorem (#45).
- Dokumentacja inżynierska (#45) powstaje równolegle z etapami.

Jeśli 10.01 nie wszystkie etapy są gotowe, wersja pierwsza kończy się na ostatnim działającym etapie. Pozostałe przechodzą do zakresu rozszerzonego.

## Scenariusz demonstracyjny

1. Utworzenie rozgrywek: liga, sezon, edycja.
2. Przypisanie drużyn do edycji.
3. Wprowadzenie terminarza i wyników.
4. Automatyczna aktualizacja tabeli.
5. Publikacja artykułu podsumowującego kolejkę, powiązanego z edycją.
6. Prezentacja na witrynie: artykuł z panelem kontekstowym, strona edycji z tabelą, wynikami i terminarzem.

Dane i opis pokazu przygotowuje #91.

## Źródła

[#42](https://github.com/SebMagacy/sportowiada/issues/42), rozdział 44, #25, #43, #44, #45, #46, #81, #85–#97.
