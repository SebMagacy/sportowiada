<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Pages\Concerns\HasCreateRecordToolbar;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole as ShieldCreateRole;

class CreateRole extends ShieldCreateRole
{
    use HasCreateRecordToolbar;

    protected static string $resource = RoleResource::class;

    protected function getHelpArticle(): ?string
    {
        return 'dodawanie-roli';
    }
}
