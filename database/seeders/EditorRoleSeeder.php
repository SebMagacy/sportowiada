<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the Editor role idempotently: panel access through panel_user and content permissions through editor.
 * Never removes permissions an administrator added to the role.
 */
class EditorRoleSeeder extends Seeder
{
    public const ROLE = 'editor';

    /**
     * @var list<string>
     */
    public const SUBJECTS = ['Category', 'Article'];

    /**
     * @var list<string>
     */
    public const ABILITIES = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(config('filament-shield.panel_user.name'), 'web');
        $editor = Role::findOrCreate(self::ROLE, 'web');

        foreach (self::SUBJECTS as $subject) {
            foreach (self::ABILITIES as $ability) {
                $editor->givePermissionTo(Permission::findOrCreate($ability.':'.$subject, 'web'));
            }
        }
    }
}
