<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Pages\Concerns\HasEditRecordToolbar;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;

class EditRole extends ShieldEditRole
{
    use HasEditRecordToolbar;

    protected static string $resource = RoleResource::class;

    protected function getHelpArticle(): ?string
    {
        return 'edycja-roli';
    }
}
