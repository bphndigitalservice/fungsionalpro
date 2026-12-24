<?php

namespace App\Policies;

use App\Enums\SystemRole;
use App\Models\MasterJf;
use App\Models\User;

class MasterJfPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnySystemRole(SystemRole::Admin, SystemRole::SuperAdmin, SystemRole::Verifier, SystemRole::AdminRegional, SystemRole::AdminPusat, SystemRole::AdminInstansi);
    }

    public function view(User $user, MasterJf $masterJf): bool
    {
        if ($user->hasAnySystemRole(SystemRole::SuperAdmin, SystemRole::Verifier, SystemRole::AdminRegional, SystemRole::AdminPusat)) {
            return true;
        }

        if ($user->hasAnySystemRole(SystemRole::Admin, SystemRole::AdminInstansi)) {
            return $this->userCanManageMasterJf($user, $masterJf);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnySystemRole(SystemRole::Admin, SystemRole::SuperAdmin, SystemRole::AdminInstansi);
    }

    public function update(User $user, MasterJf $masterJf): bool
    {
        return $this->userCanManageMasterJf($user, $masterJf);
    }

    public function delete(User $user, MasterJf $masterJf): bool
    {
        return $this->userCanManageMasterJf($user, $masterJf);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasAnySystemRole(SystemRole::Admin, SystemRole::SuperAdmin);
    }

    private function userCanManageMasterJf(User $user, MasterJf $masterJf): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->hasAnySystemRole(SystemRole::Admin, SystemRole::AdminInstansi)) {
            return false;
        }

        return $user->adminAccesses()
            ->where('c_role_id', $masterJf->c_role_id)
            ->where(function ($scope) use ($masterJf): void {
                $scope->whereNull('entity_id')
                    ->orWhere(function ($entity) use ($masterJf): void {
                        $entity->where('entity_type', $masterJf->agency_type)
                            ->where('entity_id', $masterJf->agency_id);
                    });
            })
            ->exists();
    }
}
