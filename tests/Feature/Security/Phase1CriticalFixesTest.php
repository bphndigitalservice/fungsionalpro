<?php

namespace Tests\Feature\Security;

use App\Enums\Acceptance;
use App\Enums\ClientCluster;
use App\Enums\PointSubmissionPeriod;
use App\Enums\PointSubmissionStatus;
use App\Enums\SystemRole;
use App\Enums\Verified;
use App\Filament\Exports\ActivityReportExporter;
use App\Filament\Exports\ClientActivityExporter;
use App\Filament\Pages\Authx\Register;
use App\Filament\Pages\Client\ClientProfilePage;
use App\Filament\Pages\Client\Point\ClientPointEdit;
use App\Filament\Resources\AdminAccessResource;
use App\Filament\Resources\VerifierAccessResource;
use App\Imports\MasterJfImport;
use App\Models\AdminAccess;
use App\Models\Client;
use App\Models\ClientPoint;
use App\Models\ClientPointSubmission;
use App\Models\CRole;
use App\Models\MasterJf;
use App\Models\RegDepartment;
use App\Models\User;
use App\Policies\MasterJfPolicy;
use App\Policies\UserPolicy;
use App\Support\MasterJfImportTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tapp\FilamentInvite\Notifications\SetPassword;
use Tests\TestCase;

class Phase1CriticalFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeClientForUser(User $user, ?CRole $role = null, ?string $nip = null, bool $withPhoto = false): Client
    {
        $role ??= CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $dept = RegDepartment::firstOrCreate(['name' => 'Kementerian Hukum']);

        $client = Client::create([
            'user_id' => $user->id,
            'c_role_id' => $role->id,
            'nip' => $nip ?? fake()->unique()->numerify('##################'),
            'type' => ClientCluster::Central,
            'agency_type' => RegDepartment::class,
            'agency_id' => $dept->id,
        ]);

        $client->forceFill([
            'is_verified' => Verified::Verified,
            'verified_at' => now(),
        ])->save();

        if ($withPhoto) {
            $client->identity()->update(['photo' => 'clients/photo.jpg']);
        }

        return $client->fresh();
    }

    public function test_master_jf_policy_denies_non_client_roles_and_client_create(): void
    {
        $roleAnalis = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $rolePenyuluh = CRole::create(['role_name' => 'Penyuluh Hukum', 'active' => true]);
        $dept = RegDepartment::create(['name' => 'Kementerian Hukum']);

        foreach ([SystemRole::Client, SystemRole::Verifier, SystemRole::CalonJf, SystemRole::Admin, SystemRole::SuperAdmin] as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        $master = MasterJf::factory()->create([
            'c_role_id' => $roleAnalis->id,
            'agency_type' => RegDepartment::class,
            'agency_id' => $dept->id,
        ]);

        $policy = new MasterJfPolicy;

        $verifier = User::factory()->create();
        $verifier->assignRole(SystemRole::Verifier->value);
        $this->assertFalse($policy->update($verifier, $master));
        $this->assertFalse($policy->delete($verifier, $master));

        $calon = User::factory()->create();
        $calon->assignRole(SystemRole::CalonJf->value);
        $this->assertFalse($policy->update($calon, $master));

        $unlinked = User::factory()->create();
        $this->assertFalse($policy->update($unlinked, $master));

        $clientUser = User::factory()->create();
        $clientUser->assignRole(SystemRole::Client->value);
        $this->assertFalse($policy->create($clientUser));
        $this->assertFalse($policy->update($clientUser, $master));

        // Admin scoped only to Penyuluh cannot update Analis record
        $penyuluhAdmin = User::factory()->create();
        $penyuluhAdmin->assignRole(SystemRole::Admin->value);
        AdminAccess::create(['user_id' => $penyuluhAdmin->id, 'c_role_id' => $rolePenyuluh->id]);
        $this->assertFalse($policy->update($penyuluhAdmin, $master));

        // Admin scoped to Analis can update Analis record
        $analisAdmin = User::factory()->create();
        $analisAdmin->assignRole(SystemRole::Admin->value);
        AdminAccess::create(['user_id' => $analisAdmin->id, 'c_role_id' => $roleAnalis->id]);
        $this->assertTrue($policy->update($analisAdmin, $master));

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(SystemRole::SuperAdmin->value);
        $superAdmin->givePermissionTo(Permission::findOrCreate('update_user', 'web'));
        $this->assertTrue($policy->update($superAdmin, $master));
    }

    public function test_master_jf_import_refuses_cross_role_overwrite(): void
    {
        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        MasterJf::factory()->create([
            'nip' => '199001012020011001',
            'c_role_id' => $role->id,
        ]);

        $import = new MasterJfImport(MasterJfImportTemplate::PenyuluhHukum);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('terdaftar pada jabatan fungsional lain');

        $import->collection(new Collection([
            [
                'nip' => '199001012020011001',
                'nama' => 'Should Fail',
                'pangkatgolongan_ruang' => 'III/a',
                'jabatan' => 'Penyuluh Hukum Ahli Pertama',
                'kllpnkpemda' => 'Kementerian Hukum',
                'unit_utama' => 'BPHN',
            ],
        ]));
    }

    public function test_user_relations_and_invite_notifications_do_not_crash(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        // Uses user_id, not verifier_access_id
        $this->assertSame(0, $user->ukomApplications()->count());
        $this->assertSame(0, $user->verifierAccesses()->count());

        $url = $user->getResetPasswordUrl('test-token');
        $this->assertStringContainsString('test-token', $url);

        $user->sendPasswordSetNotification('test-token');
        Notification::assertSentTo($user, SetPassword::class);
    }

    public function test_client_point_edit_blocks_verified_and_non_client_users(): void
    {
        $clientRole = Role::findOrCreate(SystemRole::Client->value, 'web');
        $editPerm = Permission::findOrCreate('page_ClientPointEdit', 'web');
        $clientRole->givePermissionTo($editPerm);

        $owner = User::factory()->create();
        $owner->assignRole(SystemRole::Client->value);
        $client = $this->makeClientForUser($owner, withPhoto: true);

        $verified = ClientPointSubmission::create([
            'client_id' => $client->id,
            'submission_type' => PointSubmissionPeriod::StartFrom2023,
            'pak_number' => 'PAK-VERIFIED',
            'point' => 10,
            'pak_file' => 'pak.pdf',
            'status' => PointSubmissionStatus::Verified,
            'is_approved' => Acceptance::Accept,
        ]);

        // Owner cannot edit already-Verified submission
        $this->actingAs($owner->fresh());
        Livewire::test(ClientPointEdit::class, ['pointSubmission' => $verified])
            ->assertForbidden();

        // Non-client user with client === null cannot edit someone else's ShouldRevise submission
        $shouldRevise = ClientPointSubmission::create([
            'client_id' => $client->id,
            'submission_type' => PointSubmissionPeriod::StartFrom2023,
            'pak_number' => 'PAK-REVISE',
            'point' => 5,
            'pak_file' => 'pak.pdf',
            'status' => PointSubmissionStatus::ShouldRevise,
            'is_approved' => Acceptance::Reject,
        ]);

        $verifierRole = Role::findOrCreate(SystemRole::Verifier->value, 'web');
        $verifierRole->givePermissionTo($editPerm);
        $verifier = User::factory()->create();
        $verifier->assignRole(SystemRole::Verifier->value);

        $this->actingAs($verifier->fresh());
        Livewire::test(ClientPointEdit::class, ['pointSubmission' => $shouldRevise])
            ->assertForbidden();
    }

    public function test_client_point_submission_accept_is_idempotent(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $client = $this->makeClientForUser($user);

        $submission = ClientPointSubmission::create([
            'client_id' => $client->id,
            'submission_type' => PointSubmissionPeriod::StartFrom2023,
            'pak_number' => 'PAK-IDEMPOTENT',
            'point' => 12.5,
            'pak_file' => 'pak.pdf',
            'status' => PointSubmissionStatus::Submitted,
        ]);

        $this->assertTrue($submission->accept('OK'));
        $this->assertFalse($submission->accept('Duplicate'));
        $this->assertFalse($submission->reject('Late reject'));

        $this->assertSame(12.5, (float) ClientPoint::where('client_id', $client->id)->value('point'));
    }

    public function test_exporters_render_rejected_enum_as_ditolak(): void
    {
        foreach ([ActivityReportExporter::class, ClientActivityExporter::class] as $exporter) {
            $column = collect($exporter::getColumns())
                ->first(fn ($col) => $col->getName() === 'is_verified');

            $this->assertNotNull($column);

            $this->assertSame('Terverifikasi', $column->formatState(Acceptance::Accept));
            $this->assertSame('Ditolak', $column->formatState(Acceptance::Reject));
            $this->assertSame('Sedang Diverifikasi', $column->formatState(null));
        }
    }

    public function test_client_profile_page_mounts_when_identity_is_null(): void
    {
        $role = Role::findOrCreate(SystemRole::Client->value, 'web');
        $role->givePermissionTo(Permission::findOrCreate('page_ClientProfilePage', 'web'));

        $user = User::factory()->create();
        $user->assignRole(SystemRole::Client->value);
        $client = $this->makeClientForUser($user);
        $client->identity()->delete();

        $this->actingAs($user->fresh());

        Livewire::test(ClientProfilePage::class)->assertOk();
    }

    public function test_register_nip_lookup_does_not_leak_existing_user_email(): void
    {
        $user = User::factory()->create(['email' => 'secret@example.com']);
        $this->makeClientForUser($user, nip: '198501012010011099');

        $component = Livewire::test(Register::class)
            ->set('data.nip', '198501012010011099')
            ->callFormComponentAction('nip', 'Cari');

        $this->assertTrue((bool) $component->get('data.client_found'));
        $this->assertNull($component->get('data.email'));
    }

    public function test_user_policy_and_access_resources_protect_super_admin(): void
    {
        Role::findOrCreate(SystemRole::SuperAdmin->value, 'web');
        $adminRole = Role::findOrCreate(SystemRole::Admin->value, 'web');

        foreach (['update_user', 'delete_user', 'force_delete_user', 'restore_user', 'view_admin::access', 'delete_any_admin::access', 'view_verifier::access', 'delete_any_verifier::access'] as $perm) {
            $adminRole->givePermissionTo(Permission::findOrCreate($perm, 'web'));
        }

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(SystemRole::SuperAdmin->value);
        $superAdmin->givePermissionTo(Permission::findOrCreate('update_user', 'web'));

        $admin = User::factory()->create();
        $admin->assignRole(SystemRole::Admin->value);

        $policy = new UserPolicy;
        $this->assertFalse($policy->update($admin, $superAdmin));
        $this->assertFalse($policy->delete($admin, $superAdmin));
        $this->assertFalse($policy->forceDelete($admin, $superAdmin));
        $this->assertFalse($policy->restore($admin, $superAdmin));
        $this->assertTrue($policy->update($superAdmin, $superAdmin));

        $this->actingAs($admin);
        $this->assertFalse(AdminAccessResource::canView(new \App\Models\AdminAccess));
        $this->assertFalse(AdminAccessResource::canDeleteAny());
        $this->assertFalse(VerifierAccessResource::canView(new \App\Models\VerifierAccess));
        $this->assertFalse(VerifierAccessResource::canDeleteAny());
    }

    public function test_api_routes_throttle_before_verify_api_key(): void
    {
        $route = Route::getRoutes()->getByAction('App\Http\Controllers\Api\V1\MasterJfController@index');
        $this->assertNotNull($route);

        $middleware = array_values($route->gatherMiddleware());
        $throttleIndex = array_search('throttle:60,1', $middleware, true);
        $apiKeyIndex = array_search('verify.api.key', $middleware, true);

        $this->assertNotFalse($throttleIndex);
        $this->assertNotFalse($apiKeyIndex);
        $this->assertLessThan($apiKeyIndex, $throttleIndex);
    }
}
