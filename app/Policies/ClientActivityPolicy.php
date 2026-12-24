<?php

namespace App\Policies;

use App\Models\ClientActivity;
use App\Models\User;
use App\Policies\Concerns\ChecksClientRecordAccess;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClientActivityPolicy
{
    use ChecksClientRecordAccess;
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_client::activity');
    }

    public function view(User $user, ClientActivity $clientActivity): bool
    {
        return $user->can('view_client::activity')
            && $this->canAccessClientRecord($user, $clientActivity);
    }

    public function create(User $user): bool
    {
        return $user->can('create_client::activity');
    }

    public function update(User $user, ClientActivity $clientActivity): bool
    {
        return $user->can('update_client::activity')
            && $this->canAccessClientRecord($user, $clientActivity);
    }

    public function delete(User $user, ClientActivity $clientActivity): bool
    {
        return $user->can('delete_client::activity')
            && $this->canAccessClientRecord($user, $clientActivity);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_client::activity');
    }

    public function forceDelete(User $user, ClientActivity $clientActivity): bool
    {
        return $user->can('force_delete_client::activity')
            && $this->canAccessClientRecord($user, $clientActivity);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_client::activity');
    }

    public function restore(User $user, ClientActivity $clientActivity): bool
    {
        return $user->can('restore_client::activity')
            && $this->canAccessClientRecord($user, $clientActivity);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_client::activity');
    }

    public function replicate(User $user, ClientActivity $clientActivity): bool
    {
        return $user->can('replicate_client::activity');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_client::activity');
    }
}