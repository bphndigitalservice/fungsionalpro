<?php

namespace App\Policies;

use App\Models\ClientCompetence;
use App\Models\User;
use App\Policies\Concerns\ChecksClientRecordAccess;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClientCompetencePolicy
{
    use ChecksClientRecordAccess;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_client::competence');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ClientCompetence $clientCompetence): bool
    {
        return $user->can('view_client::competence')
            && $this->canAccessClientRecord($user, $clientCompetence);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_client::competence');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ClientCompetence $clientCompetence): bool
    {
        return $user->can('update_client::competence')
            && $this->canAccessClientRecord($user, $clientCompetence);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ClientCompetence $clientCompetence): bool
    {
        return $user->can('delete_client::competence')
            && $this->canAccessClientRecord($user, $clientCompetence);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_client::competence');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, ClientCompetence $clientCompetence): bool
    {
        return $user->can('force_delete_client::competence')
            && $this->canAccessClientRecord($user, $clientCompetence);
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_client::competence');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, ClientCompetence $clientCompetence): bool
    {
        return $user->can('restore_client::competence')
            && $this->canAccessClientRecord($user, $clientCompetence);
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_client::competence');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ClientCompetence $clientCompetence): bool
    {
        return $user->can('replicate_client::competence');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_client::competence');
    }
}
