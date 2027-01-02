# Sportowiada — dokumentacja

Dokumentacja tworzenia i rozwoju aplikacji krok po kroku.

Aktualny stan projektu w skrócie: [baza wiedzy `.ai/knowledge/`](../.ai/knowledge/index.md). [Kontekst projektu](00-kontekst-projektu.md) jest archiwum ustaleń do 06.12.2026. Rozdziały zachowują historię nauki; opisany w nich własny panel (legacy-admin) został usunięty. Aktualny `/admin` obsługuje Filament z rolami i Policies. Status wykonania i weryfikacji sprawdzaj w treści rozdziału.

[Słownik pojęć](slownik-pojec.md) · [Architektura i zasady rozwoju](architektura.md)

## Kierunek produktu

- [44. Sportowiada — koncepcja produktu i kierunek projektowania](44-koncepcja-produktu-sportowiada.md) — firma Rogacki, produkt Sportowiada, witryna Sportsztyn oraz docelowe moduły i zasady współpracy organizacji. Koncepcja do wykorzystania przy przyszłym projektowaniu, nie opis wdrożonych funkcji.

## Spis treści

1. [Przygotowanie projektu](01-przygotowanie-projektu.md)
2. [Narzędzia deweloperskie](02-narzedzia-deweloperskie.md)
3. [Konfiguracja połączenia z MySQL](03-konfiguracja-mysql.md)
4. [Osobny użytkownik bazy i pierwsze migracje](04-uzytkownik-bazy-i-migracje.md)
5. [Konfiguracja domeny lokalnej](05-konfiguracja-domeny-lokalnej.md)
   - [Odtworzenie projektu na Windows z WampServer](srodowisko-windows-wampserver.md) — historyczny zapis konfiguracji i działania panelu; pełny zestaw testów miał jedno niepowodzenie.
6. [Trasa i widok strony głównej](06-trasa-i-widok-strony-glownej.md)
7. [JavaScript, Vite i Vue na stronie publicznej](07-javascript-vite-vue-strona-publiczna.md)
8. [Układ panelu administratora](08-uklad-panelu-administratora.md)
9. [Kontrola dostępu do panelu administratora](09-kontrola-dostępu-do-panelu-administratora.md)
10. [Logowanie użytkowników](10-logowanie-uzytkownikow.md)
11. [Rejestracja użytkowników](11-rejestracja-uzytkownikow.md)
12. [Wylogowanie użytkowników](12-wylogowanie-uzytkownikow.md)
13. [Widok użytkowników w panelu administratora](13-widok-uzytkownikow.md)
14. [Lista użytkowników w panelu administratora](14-lista-uzytkownikow.md)
15. [Polskie tłumaczenia aplikacji](15-polskie-tlumaczenia.md)
16. [Testy automatyczne aplikacji](16-testy-automatyczne-aplikacji.md)
17. [Przykładowi użytkownicy](17-przykladowi-uzytkownicy.md)
18. [Wyszukiwanie użytkowników](18-wyszukiwanie-uzytkownikow.md)
19. [Sortowanie kolumn listy użytkowników — issue #5](19-sortowanie-uzytkownikow.md)
20. [Filtrowanie użytkowników według typu konta — issue #6](20-filtrowanie-uzytkownikow.md)
21. [Panel filtrów użytkowników — issue #11](21-panel-filtrow-uzytkownikow.md)
22. [Czyszczenie wyszukiwania użytkowników — issue #8](22-czyszczenie-wyszukiwania-uzytkownikow.md)
23. [Wybór liczby użytkowników na stronę — issue #7](23-liczba-uzytkownikow-na-strone.md)

24. [Edycja użytkownika](24-edycja-uzytkownika.md)
25. [Ikony nagłówków panelu](25-ikony-naglowkow-panelu.md)
26. [Górny pasek panelu](26-gorny-pasek-panelu.md)
27. [Zaznaczanie użytkowników](27-zaznaczanie-uzytkownikow.md)

## Domena sportowa

28. [Wymagania dyscyplin sportowych](28-definiowanie-dyscyplin-sportowych.md)
29. [Lista dyscyplin](29-widok-dyscyplin.md)
30. [Dodawanie dyscypliny — etap częściowy](30-dodawanie-dyscypliny.md)
35. [Wspólny katalog sezonów](35-katalog-sezonow.md)

## Filament

- [31. Filament — uruchomienie i dostęp do panelu](31-filament-pierwszy-panel.md)

- [32. Dyscypliny w Filamencie — migracja listy](32-dyscypliny-filament.md)
- [33. Opcjonalny opis i grafika dyscypliny](33-opis-i-grafika-dyscypliny.md)
- [39. Przypisywanie ról użytkownikom — mechanizm formularza](39-przypisywanie-rol-uzytkownikom.md)

- [40. Usunięcie legacy-admin i przejście na role](40-usuniecie-legacy-admin.md)
- [45. Pasek narzędzi i nagłówek list Filament — issue #34](45-pasek-narzedzi-list-filament.md)
- [46. Motyw panelu Filament przez Vite — issue #36](46-motyw-panelu-filament-przez-vite.md)
- [47. Ochrona usuwania dyscyplin powiązanych z ligami — issue #38](47-ochrona-usuwania-dyscyplin.md)
- [48. Logowanie do panelu Filament — issue #47](48-logowanie-do-panelu-filament.md)
- [49. Reset hasła użytkownika witryny — issue #49](49-reset-hasla-uzytkownika-witryny.md)
- [50. Użytkownicy: pasek akcji listy i operacja zbiorcza — issue #19](50-uzytkownicy-pasek-akcji-i-operacja-zbiorcza.md)
- [51. Stabilny nagłówek i sterowanie sidebarem panelu — issue #55](51-stabilny-naglowek-i-sidebar-panelu.md)
- [52. Wspólne nagłówki stron tworzenia i edycji — issue #57](52-naglowki-formularzy-panelu.md)
- [53. Pasek akcji formularza tworzenia użytkownika — issue #59](53-pasek-akcji-tworzenia-uzytkownika.md)
- [54. Język panelu zapisany przy użytkowniku — issue #60](54-jezyk-panelu-uzytkownika.md)
- [55. Pomoc w formularzu „Dodaj użytkownika” - issue #61](55-pomoc-formularza-dodawania-uzytkownika.md)
- [56. Pomoc na liście użytkowników — issue #66](56-pomoc-listy-uzytkownikow.md)
- [57. Sortowanie listy użytkowników — issue #69](57-sortowanie-listy-uzytkownikow.md)
- [58. Wspólny pasek akcji formularzy i pomoc kontekstowa — issue #74](58-pasek-akcji-formularzy.md)
- [59. Niemieckie tłumaczenia panelu — issue #78](59-tlumaczenia-de.md)
- [60. Zakres pierwszej wersji — issue #42](60-zakres-pierwszej-wersji.md)
- [61. Katalog kategorii artykułów — issue #85](61-kategorie-artykulow.md)
- [62. Wspólne pole aliasu w formularzach panelu — issue #100](62-wspolne-pole-aliasu.md)
- [63. Artykuły i publikacja — issue #86](63-artykuly-i-publikacja.md)
- [64. Zdjęcia artykułów — issue #103](64-zdjecia-artykulow.md)
- [65. Witryna: strona główna i artykuły — issue #46](65-witryna-artykuly.md)
