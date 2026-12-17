<?php

namespace App\Support;

use App\Models\User;

final class MasterJfImportTemplateResolver
{
    /** @return list<MasterJfImportTemplate> */
    public static function forUser(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                MasterJfImportTemplate::AnalisHukum,
                MasterJfImportTemplate::PenyuluhHukum,
            ];
        }

        $roleIds = $user->adminAccesses()
            ->pluck('c_role_id')
            ->map(fn ($id) => (int) $id)
            ->unique();

        $templates = [];

        if ($roleIds->contains(1)) {
            $templates[] = MasterJfImportTemplate::AnalisHukum;
        }

        if ($roleIds->contains(2)) {
            $templates[] = MasterJfImportTemplate::PenyuluhHukum;
        }

        return $templates;
    }

    public static function resolve(User $user, ?string $choice): ?MasterJfImportTemplate
    {
        $available = self::forUser($user);

        if ($available === []) {
            return null;
        }

        if (! $user->isSuperAdmin() && count($available) === 1) {
            return $available[0];
        }

        $selected = MasterJfImportTemplate::tryFrom((string) $choice);

        if ($selected === null) {
            return null;
        }

        return in_array($selected, $available, true) ? $selected : null;
    }
}
