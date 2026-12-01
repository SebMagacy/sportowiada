<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;
use Illuminate\Contracts\View\View as BladeView;

class EditRole extends ShieldEditRole
{
    protected static string $resource = RoleResource::class;

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
