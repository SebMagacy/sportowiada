# Uprawnienia

Zweryfikowano: 2026-12-17 @ 0552445 + #85

- Mechanizm: Spatie Permission + Filament Shield (`FilamentShieldPlugin` w `AdminPanelProvider`). Nazwy uprawnień: `Akcja:Model`, np. `ViewAny:Discipline`. (`config/filament-shield.php`, rozdz. 41)
- `super_admin`: `define_via_gate = false`, czyli bez automatycznego obejścia Gate. Ma tylko jawnie przypisane uprawnienia. (`config/filament-shield.php`, rozdz. 41)
- Dostęp do paneli: rola `super_admin` lub `panel_user`. (`User::canAccessPanel()`)
- Nowe konto (rejestracja lub formularz w panelu) dostaje rolę `user`. (`app/Filament/Pages/Register.php`, `Users/Pages/CreateUser.php`)
- Role i uprawnienia nie są tworzone przez seedery. Istnieją w lokalnej bazie i są konfigurowane w panelu (zasób Roles). (`database/seeders/`, rozdz. 40)
- Polityki `Category`, `Discipline`, `Season`, `Role` i `User` sprawdzają uprawnienia Shield przez `can()`. (`app/Policies/`)
- Wyjątki sprawdzające rolę zamiast uprawnienia: `LeaguePolicy` (wszystkie metody) i `UserPolicy::assignRoles()` zwracają `hasRole('super_admin')`. Uprawnienia lig są odłożone. (rozdz. 39, 42; #25)
- Reguła projektu dla nowego kodu: uprawnienia przez polityki i `can()`, nie przez nazwy ról. (`.ai/rules/praca-z-issue.md`)
- Przypisywanie ról: `AssignUserRolesAction` → `Gate::authorize('assignRoles')` → `syncRoles()`. (rozdz. 39)
- Usunięte i nieprzywracane: `users.is_admin`, Gate `access-admin`, panel legacy-admin. (#26, rozdz. 40)
- Shield generuje polityki do `app/Policies` (`policies.generate = true`, `merge = true`). (`config/filament-shield.php`)
