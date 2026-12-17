<?php

namespace Tests\Feature\Filament;

use App\Enums\SystemRole;
use App\Filament\Resources\MasterJfResource\Pages\ListMasterJfs;
use App\Models\AdminAccess;
use App\Models\CRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterJfImportActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_is_hidden_without_analis_or_penyuluh_access(): void
    {
        $user = $this->adminWithAccesses([9]);

        Livewire::actingAs($user)
            ->test(ListMasterJfs::class)
            ->assertTableActionHidden('import');
    }

    public function test_import_is_visible_for_a_single_jabatan_and_for_super_admin(): void
    {
        $penyuluh = $this->adminWithAccesses([2]);

        Livewire::actingAs($penyuluh)
            ->test(ListMasterJfs::class)
            ->assertTableActionVisible('import');

        Role::findOrCreate(SystemRole::SuperAdmin->value, 'web');
        $super = User::factory()->create();
        $super->assignRole(SystemRole::SuperAdmin->value);

        Livewire::actingAs($super)
            ->test(ListMasterJfs::class)
            ->assertTableActionVisible('import');
    }

    /** @param list<int> $roleIds */
    private function adminWithAccesses(array $roleIds): User
    {
        Role::findOrCreate(SystemRole::Admin->value, 'web');
        $user = User::factory()->create();
        $user->assignRole(SystemRole::Admin->value);

        foreach ($roleIds as $roleId) {
            CRole::unguarded(fn () => CRole::query()->firstOrCreate(
                ['id' => $roleId],
                ['role_name' => 'Role '.$roleId, 'active' => true],
            ));

            AdminAccess::query()->create([
                'user_id' => $user->id,
                'c_role_id' => $roleId,
            ]);
        }

        return $user;
    }
}
