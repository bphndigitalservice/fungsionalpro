<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\SystemRole;
use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** @var array{nip: mixed, c_role_id: mixed} */
    protected array $clientFormData = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $roleIds = $this->data['roles'] ?? [];
        if (
            ! auth()->user()?->isSuperAdmin()
            && Role::query()->where('name', SystemRole::SuperAdmin->value)->whereIn('id', (array) $roleIds)->exists()
        ) {
            throw ValidationException::withMessages([
                'data.roles' => 'You are not allowed to assign the super_admin role.',
            ]);
        }

        $this->clientFormData = [
            'nip' => $data['nip'] ?? null,
            'c_role_id' => $data['c_role_id'] ?? null,
        ];

        unset($data['nip'], $data['c_role_id']);

        return $data;
    }

    protected function afterCreate(): void
    {
        UserResource::syncClientForUser($this->record, $this->clientFormData);
    }
}
