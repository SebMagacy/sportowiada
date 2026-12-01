<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole as ShieldCreateRole;
use Illuminate\Contracts\View\View as BladeView;

class CreateRole extends ShieldCreateRole
{
    protected static string $resource = RoleResource::class;

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
