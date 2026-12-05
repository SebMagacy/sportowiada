# 55. Pomoc w widoku „Dodaj użytkownika”

## Cel i stan prac

Osoba tworząca konto ma mieć dostęp do instrukcji z paska akcji nad formularzem. Opis widoku posłuży również jako materiał do pracy inżynierskiej. Na 5 grudnia 2026 r. akcja „Pomoc” jest na etapie planowania. [Zgłoszenie #61](https://github.com/SebMagacy/sportowiada/issues/61) · [Rozdział 53 o pasku akcji](53-pasek-akcji-tworzenia-uzytkownika.md)

## Treść instrukcji

Instrukcja powinna wskazywać wymagane pola i wyjaśniać, że nowy użytkownik otrzymuje odnośnik do ustawienia hasła. Powinna też opisać, co dzieje się po wybraniu każdej akcji.

| Akcja | Wynik |
| --- | --- |
| Zapisz | Tworzy konto i otwiera jego edycję. Opcja wymaga uprawnienia do edycji. |
| Zapisz i zamknij | Tworzy konto i wraca do listy użytkowników. |
| Zapisz i dodaj kolejnego | Tworzy konto i otwiera pusty formularz. |
| Anuluj | Wraca do listy bez tworzenia konta. |

## Decyzja do podjęcia

Trzeba uzgodnić sposób wyświetlenia pomocy. Osoba, która sięga po instrukcję w połowie pracy, powinna móc wrócić do częściowo uzupełnionego formularza.

## Plan weryfikacji

Po wdrożeniu należy wpisać część danych, otworzyć pomoc klawiaturą, przeczytać instrukcję i wrócić do formularza. Wpisane wartości powinny pozostać w polach. Samo otwarcie pomocy nie powinno uruchamiać walidacji ani tworzyć konta. Treść instrukcji należy porównać z aktualnymi polami i działaniem opcji zapisu.
