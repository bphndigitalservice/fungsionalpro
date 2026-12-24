<?php

namespace App\Policies;

use App\Models\ClientDossier;
use App\Models\User;
use App\Policies\Concerns\ChecksClientRecordAccess;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClientDossierPolicy
{
    use ChecksClientRecordAccess;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_client::dossier');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ClientDossier $clientDossier): bool
    {
        return $user->can('view_client::dossier')
            && $this->canAccessClientRecord($user, $clientDossier);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_client::dossier');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ClientDossier $clientDossier): bool
    {
        return $user->can('update_client::dossier')
            && $this->canAccessClientRecord($user, $clientDossier);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ClientDossier $clientDossier): bool
    {
        return $user->can('delete_client::dossier')
            && $this->canAccessClientRecord($user, $clientDossier);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_client::dossier');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, ClientDossier $clientDossier): bool
    {
        return $user->can('force_delete_client::dossier')
            && $this->canAccessClientRecord($user, $clientDossier);
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_client::dossier');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, ClientDossier $clientDossier): bool
    {
        return $user->can('restore_client::dossier')
            && $this->canAccessClientRecord($user, $clientDossier);
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_client::dossier');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ClientDossier $clientDossier): bool
    {
        return $user->can('replicate_client::dossier');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_client::dossier');
    }
}
