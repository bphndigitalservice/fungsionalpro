<?php

namespace Tests\Feature\Filament;

use App\Enums\ClientCluster;
use App\Enums\SystemRole;
use App\Filament\Pages\Client\ClientProfilePage;
use App\Models\Client;
use App\Models\CRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientProfileDraftFileUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        Storage::fake('public');

        $role = Role::findOrCreate(SystemRole::Client->value, 'web');
        $permission = Permission::findOrCreate('page_ClientProfilePage', 'web');
        $role->givePermissionTo($permission);
    }

    protected function createClientUser(array $clientOverrides = []): array
    {
        $user = User::factory()->create();
        $user->assignRole(SystemRole::Client->value);

        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        $client = Client::create([
            'user_id' => $user->id,
            'c_role_id' => $role->id,
            'nip' => fake()->unique()->numerify('##################'),
            'type' => ClientCluster::Central,
            'agency_type' => 'department',
            'agency_id' => 1,
            ...$clientOverrides,
        ]);

        $this->actingAs($user->fresh());

        return [$user->fresh(), $client->fresh()];
    }

    public function test_profile_page_mounts_without_error_when_legacy_draft_contains_nested_empty_arrays_in_file_fields(): void
    {
        [, $client] = $this->createClientUser([
            'is_profile_draft' => true,
            'profile_draft_data' => [
                'identity' => [
                    'back_title' => 'S.H.',
                    'photo' => ['fcf3d94a-7d9c-43d2-b588-68d210592b27' => []],
                ],
                'education' => [
                    'major' => 'Ilmu Hukum',
                    'certificate' => [[]],
                ],
                'detail' => [
                    'sk_cpns_file' => ['dacf20c8-916d-43bd-b31e-67e670fc2f97' => []],
                    'sk_pns_file' => [],
                    'sk_latest_jf_file' => [],
                    'sk_latest_grade_file' => [],
                    'file_employee_card' => [],
                ],
            ],
        ]);

        Livewire::test(ClientProfilePage::class)
            ->assertOk()
            ->assertSet('data.identity.back_title', 'S.H.')
            ->assertSet('data.education.major', 'Ilmu Hukum');

        $this->assertNotNull($client->fresh());
    }

    public function test_saving_draft_persists_temporary_uploaded_files_to_storage_and_reloads_cleanly(): void
    {
        [, $client] = $this->createClientUser();

        $fakePhoto = UploadedFile::fake()->image('pas-foto.jpg');
        $fakeCert = UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf');

        Livewire::test(ClientProfilePage::class)
            ->assertOk()
            ->set('data.identity.back_title', 'S.Kom')
            ->set('data.identity.photo', $fakePhoto)
            ->set('data.education.certificate', $fakeCert)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $client->refresh();

        $savedPhoto = $client->profile_draft_data['identity']['photo'] ?? null;
        $savedCert = $client->profile_draft_data['education']['certificate'] ?? null;

        $this->assertTrue($client->is_profile_draft);
        $this->assertSame('S.Kom', $client->profile_draft_data['identity']['back_title'] ?? null);
        $this->assertIsString($savedPhoto);
        $this->assertNotSame('', $savedPhoto);
        $this->assertTrue(Storage::disk('s3')->exists($savedPhoto));
        $this->assertIsString($savedCert);
        $this->assertNotSame('', $savedCert);
        $this->assertTrue(Storage::disk('s3')->exists($savedCert));

        // Reloading the page after saving draft must succeed and keep the saved files
        Livewire::test(ClientProfilePage::class)
            ->assertOk()
            ->assertSet('data.identity.back_title', 'S.Kom')
            ->assertSet('data.identity.photo', fn ($state) => is_array($state) && in_array($savedPhoto, $state, true))
            ->assertSet('data.education.certificate', fn ($state) => is_array($state) && in_array($savedCert, $state, true));
    }

    public function test_saving_draft_preserves_existing_valid_string_file_paths(): void
    {
        Storage::disk('s3')->put('clients/existing-photo.jpg', 'fake-image-bytes');

        [, $client] = $this->createClientUser([
            'is_profile_draft' => true,
            'profile_draft_data' => [
                'identity' => [
                    'back_title' => 'M.H.',
                    'photo' => ['valid-uuid' => 'clients/existing-photo.jpg'],
                ],
            ],
        ]);

        Livewire::test(ClientProfilePage::class)
            ->assertOk()
            ->assertSet('data.identity.back_title', 'M.H.')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $client->refresh();

        $this->assertSame('clients/existing-photo.jpg', $client->profile_draft_data['identity']['photo'] ?? null);
    }
}
