# Domena

Zweryfikowano: 2026-12-28 @ a43593d + #103, #46

## Wdrożone

- `Discipline`: `name`, `alias` (unique), `description`; jedna ikona w kolekcji mediów `icon`; `hasMany(League)`. (`app/Models/Discipline.php`, migracje `disciplines`)
- Dyscypliny powiązanej z ligą nie można usunąć, pojedynczo ani zbiorczo. Zbiorczo: jedna powiązana blokuje całą operację. Logika: `App\Actions\DeleteDisciplines` (transakcja, `lockForUpdate`, `DisciplineHasLeaguesException`). (#38, rozdz. 47)
- `Season`: tylko `name` (unique), tekst dowolny, np. „2026/2027”. (`2026_11_15_192534_create_seasons_table.php`, rozdz. 35)
- `League`: `name`, `description`, `discipline_id` (`restrictOnDelete`); unique `(discipline_id, name)`. Bez właściciela: `owner_id` usunięto. (`2026_11_17_164034_remove_owner_from_leagues_table.php`, #25)
- `User`: `first_name`, `last_name` (kolumnę `name` usunięto), `created_by`, `updated_by`, `is_blocked`, `last_login_at`, `panel_locale`; role przez Spatie. (`app/Models/User.php`, migracje `users`)
- `Category`: drzewo przez `parent_id`; `depth`, `path`, `tree_position` przelicza `RebuildCategoryTree` w transakcji `Category::save()`, tylko przy nowej kategorii lub zmianie `parent_id`/`name`. Alias unikalny w rodzicu: indeks na generowanej `parent_key` (`coalesce(parent_id, 0)`). `path` to `TEXT`. „Bez kategorii” (`is_default`) z migracji: bez rodzica, nieusuwalna (zdarzenie `deleting` i `DeleteCategories`; usuwanie zapytaniem omija zdarzenie). (#85, rozdz. 61)
- `Article`: `category_id` (`restrictOnDelete`; `DeleteCategories` blokuje kategorie z artykułami), alias unikalny globalnie, treść w jednym polu `content` z separatorem `ReadMoreBlock`. Stan publikacji wyliczany ze `status`, `publish_up`, `publish_down` (UTC): w SQL tylko `wherePublicationState()`, dla rekordu `publicationState()`. (`app/Models/Article.php`, #86, rozdz. 63) Zdjęcia: kolekcje `intro_image`, `full_image`, teksty w JSON `images`. Zastępowanie tylko w `fullImage()`, teksty zdjęcia przez `imageText()`. (#103, rozdz. 64) Witryna: `visibleOnSite()`, `latestFirst()`, data z `publishedAt()`. (#46)
- `HasAuthors` (`app/Models/Concerns`): `created_by`/`updated_by` z zalogowanego użytkownika, relacje `creator`/`updater`. Dla nowych encji. (#85)

## Zatwierdzone, niewdrożone

Model docelowy: `Discipline → League → Project ← Season`. Dyscyplina projektu wynika z ligi. (#25, rozdz. 36)

- `Project` (edycja ligi w sezonie) nie istnieje: brak modelu i tabeli. (#25, #43)
- Liga z projektami: blokada usunięcia i zmiany dyscypliny. (#25)
- Uprawnienia do tworzenia lig i ich własność: odłożone. (#25, rozdz. 41)

## Otwarte decyzje

- Model encji, edycje w sezonie, drużyny, składy, historia zasad. (#43)
- Odpowiedzialność organizacji i publikacja. (#44)

Zakres pierwszej wersji (MVP, rozszerzony, docelowy) i kolejność etapów: rozdz. 60 (#42). Plan, nie stan wdrożenia.

Kierunek produktu (koncepcja, nie stan wdrożenia): `docs/44-koncepcja-produktu-sportowiada.md`.
