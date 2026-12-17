<?php

namespace Tests\Unit\Support;

use App\Enums\SystemRole;
use App\Models\AdminAccess;
use App\Models\CRole;
use App\Models\User;
use App\Support\MasterJfImportTemplate;
use App\Support\MasterJfImportTemplateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterJfImportTemplateResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_analis_access_resolves_without_a_choice(): void
    {
        $user = $this->userWithAccesses([1]);

        $this->assertSame(
            [MasterJfImportTemplate::AnalisHukum],
            MasterJfImportTemplateResolver::forUser($user),
        );
        $this->assertSame(
            MasterJfImportTemplate::AnalisHukum,
            MasterJfImportTemplateResolver::resolve($user, null),
        );
    }

    public function test_single_penyuluh_access_resolves_without_a_choice(): void
    {
        $user = $this->userWithAccesses([2]);

        $this->assertSame(
            [MasterJfImportTemplate::PenyuluhHukum],
            MasterJfImportTemplateResolver::forUser($user),
        );
        $this->assertSame(
            MasterJfImportTemplate::PenyuluhHukum,
            MasterJfImportTemplateResolver::resolve($user, MasterJfImportTemplate::AnalisHukum->value),
        );
    }

    public function test_both_jabatan_require_a_choice(): void
    {
        $user = $this->userWithAccesses([1, 2]);

        $this->assertNull(MasterJfImportTemplateResolver::resolve($user, null));
        $this->assertSame(
            MasterJfImportTemplate::PenyuluhHukum,
            MasterJfImportTemplateResolver::resolve($user, MasterJfImportTemplate::PenyuluhHukum->value),
        );
    }

    public function test_super_admin_requires_a_choice_even_with_one_access(): void
    {
        Role::findOrCreate(SystemRole::SuperAdmin->value, 'web');
        $user = $this->userWithAccesses([1]);
        $user->assignRole(SystemRole::SuperAdmin->value);

        $this->assertNull(MasterJfImportTemplateResolver::resolve($user, null));
        $this->assertSame(
            MasterJfImportTemplate::AnalisHukum,
            MasterJfImportTemplateResolver::resolve($user, MasterJfImportTemplate::AnalisHukum->value),
        );
    }

    public function test_user_with_neither_jabatan_has_no_template(): void
    {
        $user = $this->userWithAccesses([9]);

        $this->assertSame([], MasterJfImportTemplateResolver::forUser($user));
        $this->assertNull(MasterJfImportTemplateResolver::resolve($user, MasterJfImportTemplate::AnalisHukum->value));
    }

    /** @param list<int> $roleIds */
    private function userWithAccesses(array $roleIds): User
    {
        $user = User::factory()->create();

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
