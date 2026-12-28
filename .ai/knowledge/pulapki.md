# Pułapki i odrzucone rozwiązania

Zweryfikowano: 2026-12-28 @ 3ff3cde + #86

Format: „Nie rób X, bo Y (źródło)”.

- Nie przywracaj legacy-admin, `users.is_admin` ani Gate `access-admin`. Zastąpiły je Filament, role i polityki. (#26, rozdz. 40)
- Nie traktuj `docs/00-kontekst-projektu.md` ani starszych rozdziałów jako opisu stanu obecnego. To historia, a część rozdziałów opisuje usunięty panel legacy-admin. (`docs/README.md`)
- Nie licz na rollback transakcji przy usuwaniu modeli z mediami. MediaLibrary usuwa pliki w zdarzeniu `deleting`, więc warunki sprawdzaj przed usunięciem. (rozdz. 47)
- Nie przywracaj locale w `finally` w `SetPanelLocale`, bo Livewire tłumaczy komponent później. (rozdz. 54)
- Nie dodawaj artykułu pomocy tylko w jednym języku. Brak EN lub DE powoduje wyjątek `HelpAction`. (rozdz. 55)
- Nie zakładaj, że Linux i CI zachowają się jak Windows przy wielkości liter w nazwach klas, plików i widoków. Pilnuje tego `audyt.yml`. (`.github/workflows/audyt.yml`)
- Nie zmieniaj wykonanych migracji. Zmiany schematu tylko nową migracją. (rozdz. 40)
- Nie oceniaj zmian w CSS bez świeżego builda Vite. Nieaktualny build już dawał fałszywe wyniki. (`docs/00-kontekst-projektu.md` §8)
- Ostrzeżenie edytora `css(unknownAtRules)` przy składni Tailwind nie oznacza błędu aplikacji. (`docs/00-kontekst-projektu.md` §8)
- Nie wdrażaj encji z #43 (`Project`, drużyny) bez decyzji w issue. To plan, nie zakres bieżący. (#25, #43)
- Nie porównuj dat z `DateTimePicker` przez `after(fn (Get $get) => $get(…))`. `$get()` zwraca UTC, a walidowana wartość jest w `Europe/Warsaw`. Podaj nazwę pola: `after('publish_up')`. (`ArticleResource.php`, #86, rozdz. 63)
