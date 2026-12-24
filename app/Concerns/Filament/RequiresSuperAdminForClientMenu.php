<?php

namespace App\Concerns\Filament;

use Illuminate\Database\Eloquent\Model;

trait RequiresSuperAdminForClientMenu
{
    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canAccess(array $parameters = []): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canViewAny(): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canCreate(): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canView(Model $record): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canEdit(Model $record): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canDelete(Model $record): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }

    public static function canDeleteAny(): bool
    {
        return ClientMenuAccess::userMayAccessSuperAdminClientMenuItem();
    }
}
