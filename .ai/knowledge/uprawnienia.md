# Uprawnienia

Zweryfikowano: 2026-12-28 @ 1a698be + #86

- Mechanizm: Spatie Permission + Filament Shield (`FilamentShieldPlugin` w `AdminPanelProvider`). Nazwy uprawnień: `Akcja:Model`, np. `ViewAny:Discipline`. (`config/filament-shield.php`, rozdz. 41)
- `super_admin`: `define_via_gate = false`, czyli bez automatycznego obejścia Gate. Ma tylko jawnie przypisane uprawnienia. (`config/filament-shield.php`, rozdz. 41)
- Dostęp do paneli: rola `super_admin` lub `panel_user`. (`User::canAccessPanel()`)
- Nowe konto (rejestracja lub formularz w panelu) dostaje rolę `user`. (`app/Filament/Pages/Register.php`, `Users/Pages/CreateUser.php`)
- Role i uprawnienia konfiguruje się w panelu (zasób Roles). Wyjątek: `EditorRoleSeeder` (uruchamiany przez `--class`) tworzy `panel_user` i `editor` z sześcioma uprawnieniami CRUD dla `Category` i `Article`; nie odbiera uprawnień dodanych ręcznie. Redaktor potrzebuje obu ról. (`database/seeders/EditorRoleSeeder.php`, rozdz. 40, 63; #86)
- Polityki `Article`, `Category`, `Discipline`, `Season`, `Role` i `User` sprawdzają uprawnienia Shield przez `can()`. (`app/Policies/`)
- Wyjątki sprawdzające rolę zamiast uprawnienia: `LeaguePolicy` (wszystkie metody) i `UserPolicy::assignRoles()` zwracają `hasRole('super_admin')`. Uprawnienia lig są odłożone. (rozdz. 39, 42; #25)
- Reguła projektu dla nowego kodu: uprawnienia przez polityki i `can()`, nie przez nazwy ról. (`.ai/rules/praca-z-issue.md`)
- Przypisywanie ról: `AssignUserRolesAction` → `Gate::authorize('assignRoles')` → `syncRoles()`. (rozdz. 39)
- Usunięte i nieprzywracane: `users.is_admin`, Gate `access-admin`, panel legacy-admin. (#26, rozdz. 40)
- Shield generuje polityki do `app/Policies` (`policies.generate = true`, `merge = true`). (`config/filament-shield.php`)
