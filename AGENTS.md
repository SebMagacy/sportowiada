<laravel-boost-guidelines>
=== .ai/boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` for read-only queries and `database-schema` before writing migrations or models.
- Use `get-absolute-url` before sharing a project URL with the user.
- Use `browser-logs` to read recent browser errors and exceptions.

## Searching Documentation

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits. Reuse results already in context.
- Pass a `packages` array when you know the relevant packages. Use several broad topic queries, without package names: `['rate limiting', 'routing']`.
- Syntax: words = AND, `"quoted phrase"` = exact phrase, separate queries = OR.

## Project Rules

- When planning or editing specific files, use `.ai/rules/index.md`. Read and follow the rules that apply to the paths in scope.
- Search `.ai/rules` by topic only when the index does not resolve a question relevant to the task.
- For a design discussion, consult project rules only when the answer depends on a project convention.

## Artisan

- Run Artisan directly (`php artisan route:list`, `php artisan [command] --help`). Filter routes with `--method`, `--name`, `--path`, `--except-vendor`.
- Read config with `php artisan config:show app.name` or from `config/`.

## Tinker

- Prefer tests and existing Artisan commands over tinker. Do not create models without user approval.
- Use single quotes: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

## Tryby pracy

Sebastian może rozpocząć polecenie nazwą trybu, np. `PLAN #64`.
Bez nazwy trybu dobierz go do polecenia. Tryb obowiązuje do zmiany.

| Tryb | Zakres | Nie rób |
| --- | --- | --- |
| KONSULTACJA | Krótka odpowiedź z rekomendacją. Pliki czytaj tylko w razie konieczności. | Analizy repozytorium, edycji. |
| ASYSTA | Konkretne fragmenty kodu i kroki do wykonania przez Sebastiana. | Edycji plików. |
| ANALIZA | Wskazany kod lub issue. Ustalenia z odwołaniami `plik:linia`. | Edycji, testów. |
| DIAGNOSTYKA | Przyczyna błędu potwierdzona logiem, testem lub kodem. | Poprawek. |
| PLAN | Kroki, pliki i testy do akceptacji, zgodne z `.ai/rules`. | Edycji kodu. |
| IMPLEMENTACJA | Zaakceptowany plan, pint i testy zmienionego zachowania. | Wychodzenia poza plan, commita bez polecenia. |
| REVIEW | `git diff` lub PR. Problemy od najpoważniejszych, bez streszczania kodu. | Poprawek bez polecenia. |

## Ekonomia pracy

- Odpowiadaj zwięźle i technicznie.
- Czytaj tylko pliki związane z zadaniem. Szersze przeszukiwanie repozytorium uzasadnij.
- Nie uruchamiaj subagentów bez zgody Sebastiana.
- Nie powtarzaj analiz zapisanych w issue.
- Uruchamiaj najwęższe testy obejmujące zmianę. Pełny zestaw tylko przed PR lub na prośbę.
- Nie rozszerzaj zakresu zadania. Przy niejasności zadaj jedno krótkie pytanie.

## Baza wiedzy

Wspólna baza faktów o projekcie: `.ai/knowledge/`. Kod jest źródłem prawdy.

- W trybach ANALIZA, DIAGNOSTYKA, PLAN, IMPLEMENTACJA i REVIEW przeczytaj `.ai/knowledge/index.md` i tylko wskazane w nim pliki. W KONSULTACJI i ASYŚCIE sięgaj po nie, gdy odpowiedź zależy od stanu projektu.
- `docs/` czytaj tylko w rozdziale wskazanym przez issue lub bazę wiedzy. `docs/00-kontekst-projektu.md` to archiwum.
- W IMPLEMENTACJI aktualizuj istniejące pliki bazy, gdy zmiana tworzy lub zmienia fakt, razem ze zmianą kodu. W pozostałych trybach i przy tworzeniu nowych plików bazy potrzebna jest zgoda Sebastiana.
- Zapisuj tylko fakty potwierdzone kodem, testem lub decyzją Sebastiana, każdy ze źródłem (plik, `#issue`, rozdział). Planów nie opisuj jako wdrożonych, nie zapisuj przypuszczeń.
- Nie zapisuj tego, co ustali jeden `ls` lub `grep`, konwencji (`.ai/rules`), historii (`docs/`) ani postępu zadań (issue).
- Nieaktualny wpis zastąp, nie dopisuj nowego obok. Zaktualizuj linię `Zweryfikowano`. Limit: `index.md` 1 KB, pozostałe pliki 3 KB.
- Fakty o projekcie zapisuj tutaj, nie w prywatnej pamięci agenta.

## Współpraca Codexa i Claude’a

Sebastian może rozpocząć zadanie z jednym asystentem i kontynuować je
z drugim. Wspólnym miejscem ustaleń dotyczących zadania jest jego issue
na GitHubie. Przy pracy nad kodem wskaż również odpowiednią gałąź lub PR.

### Projektowanie

Gdy Sebastian prosi o opinię, ocenę pomysłu lub propozycję rozwiązania,
pozostań przy projektowaniu. Rozpocznij implementację, gdy o nią poprosi.

W issue zapisuj krótko decyzje zaakceptowane przez Sebastiana, które
wpływają na dalszą pracę. Otwarte propozycje oznacz jako propozycje.
Dzięki temu drugi asystent może przejąć zadanie również wtedy, gdy sesja
zakończy się przed przygotowaniem notatki o przekazaniu.

### Przejmowanie zadania

Gdy Sebastian prosi o kontynuację wskazanego issue:

1. Przeczytaj opis issue, najnowszy komentarz z nagłówkiem „Przekazanie”
   oraz komentarze dodane po nim.
2. Jeśli zadanie obejmuje kod, sprawdź wskazaną gałąź lub PR. Przy pracy
   lokalnej sprawdź także bieżącą gałąź i zmiany przez `git status`.
   Użyj `git fetch`, gdy potrzebujesz aktualnego stanu z GitHuba.
3. Zacznij od następnego kroku wskazanego w notatce, uwzględniając
   późniejsze decyzje Sebastiana. Do starszych komentarzy, dokumentów
   w `docs/adr/` i dodatkowych plików sięgaj w miarę potrzeb.

Jeśli brakuje notatki „Przekazanie”, ustal stan zadania z opisu issue,
ostatnich ustaleń i dostępnych zmian w kodzie. We wspólnej kopii lokalnej
uwzględnij również niezacommitowane zmiany. Jeśli kolejny krok jest jasny,
kontynuuj. Jeśli brakuje decyzji Sebastiana, zapytaj o tę konkretną kwestię.

Bezpośrednia prośba Sebastiana o przejęcie zadania ma pierwszeństwo
przed wcześniejszym komentarzem „biorę”.

### Przekazywanie zadania

Gdy Sebastian pisze „przekaż zadanie”, dodaj w bieżącym issue jeden krótki
komentarz według poniższego wzoru. Przekazanie może nastąpić na etapie
projektowania, implementacji lub diagnozowania błędu.

Podaj faktyczne wyniki dotychczasowych sprawdzeń. Jeśli test się nie
powiódł, wskaż test i objaw. Jeśli ważne sprawdzenie pozostało do wykonania,
zapisz je jako otwarte. Samo przekazanie nie wymaga uruchamiania pełnego
zestawu testów.

Jeśli nie masz dostępu do zapisu w issue, podaj Sebastianowi gotową
notatkę do wklejenia.

```markdown
## Przekazanie

- **Od / do:** [Codex → Claude lub Claude → Codex]
- **Ustalono lub wykonano:** [najważniejsze decyzje i stan pracy]
- **Kod:** [PR lub gałąź, istotne pliki, ewentualne zmiany tylko lokalne]
- **Sprawdzono:** [wykonane sprawdzenia i wyniki]
- **Otwarte kwestie:** [pozostałe decyzje, błędy lub sprawdzenia]
- **Następny krok:** [jedna konkretna czynność]
```

Przy przekazaniu samego projektu lub konsultacji pomiń pola, które
nie mają zastosowania.
