<?php

namespace App\Policies\Concerns;

use App\Enums\SystemRole;
use App\Models\User;
use App\Services\ClientAccessService;
use Illuminate\Database\Eloquent\Model;

trait ChecksClientRecordAccess
{
    protected function canAccessClientRecord(User $user, Model $record): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->hasSystemRole(SystemRole::Client)) {
            return $record->client_id !== null
                && $user->client?->id === $record->client_id;
        }

        if ($record->client !== null) {
            return app(ClientAccessService::class)->canAccess($user, $record->client);
        }

        return false;
    }
}
