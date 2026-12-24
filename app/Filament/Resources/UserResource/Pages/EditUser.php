<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\SystemRole;
use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var array{nip: mixed, c_role_id: mixed} */
    protected array $clientFormData = [];

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $client = $this->record->client;

        if ($client) {
            $data['nip'] = $client->nip;
            $data['c_role_id'] = $client->c_role_id;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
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

    protected function afterSave(): void
    {
        UserResource::syncClientForUser($this->record, $this->clientFormData);
    }
}
