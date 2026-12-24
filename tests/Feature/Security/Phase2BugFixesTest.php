<?php

namespace Tests\Feature\Security;

use App\Dashboard\VerifierWaitingQueue;
use App\Enums\Acceptance;
use App\Enums\ClientCluster;
use App\Enums\ClientStatus;
use App\Enums\SystemRole;
use App\Enums\UkomApplicationStatus;
use App\Enums\Verified;
use App\Http\Middleware\TrustProxies;
use App\Livewire\ClientActivityTable;
use App\Models\Client;
use App\Models\ClientActivity;
use App\Models\ClientPoint;
use App\Models\CRole;
use App\Models\CRoleLevel;
use App\Models\MasterJf;
use App\Models\RegDepartment;
use App\Models\UkomApplication;
use App\Models\User;
use App\Models\VerifierAccess;
use App\Services\ClientMatchingService;
use App\Services\MasterJfAggregateService;
use App\Services\UkomApplicationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase2BugFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('reg_provinces')) {
            Schema::create('reg_provinces', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('client_activities', 'client_id')) {
            Schema::table('client_activities', function (Blueprint $table): void {
                $table->ulid('client_id')->nullable();
                $table->string('title')->nullable();
                $table->date('start_period')->nullable();
                $table->date('end_period')->nullable();
                $table->text('description')->nullable();
                $table->string('activity_file')->nullable();
            });
        }
    }

    public function test_verifier_waiting_queue_does_not_duplicate_overlapping_scopes(): void
    {
        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $dept = RegDepartment::create(['name' => 'Kementerian Hukum']);
        $verifier = User::factory()->create();
        Role::findOrCreate(SystemRole::Verifier->value, 'web');
        $verifier->assignRole(SystemRole::Verifier->value);

        // Global scope + specific agency scope (overlapping!)
        VerifierAccess::create([
            'user_id' => $verifier->id,
            'c_role_id' => $role->id,
            'entity_type' => null,
            'entity_id' => null,
        ]);
        VerifierAccess::create([
            'user_id' => $verifier->id,
            'c_role_id' => $role->id,
            'entity_type' => RegDepartment::class,
            'entity_id' => $dept->id,
        ]);

        $clientUser = User::factory()->create();
        $client = Client::create([
            'user_id' => $clientUser->id,
            'c_role_id' => $role->id,
            'nip' => '199001012020011010',
            'type' => ClientCluster::Central,
            'agency_type' => RegDepartment::class,
            'agency_id' => $dept->id,
            'is_profile_draft' => false,
        ]);
        $client->forceFill(['is_verified' => Verified::Unverified])->save();

        ClientActivity::create([
            'client_id' => $client->id,
            'title' => 'Test Activity',
        ]);

        $queue = app(VerifierWaitingQueue::class);
        $this->assertSame(1, $queue->identityBase($verifier)->count());
        $this->assertSame(1, $queue->activityBase($verifier)->count());
        $this->assertStringNotContainsString('distinct', strtolower($queue->pointSubmissionBase($verifier)->toSql()));
    }

    public function test_client_matching_service_handles_non_active_status_dirty_attrs_and_empty_instansi(): void
    {
        $role1 = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $role2 = CRole::create(['role_name' => 'Penyuluh Hukum', 'active' => true]);
        CRoleLevel::create(['c_role_id' => $role1->id, 'level' => 'Ahli Pertama']);
        $role2First = CRoleLevel::create(['c_role_id' => $role2->id, 'level' => 'Ahli Pertama']);
        RegDepartment::create(['name' => 'Kementerian Hukum']);

        $master = MasterJf::factory()->create([
            'nip' => '199001012020011020',
            'nama' => 'Budi Santoso, S.H., M.H.',
            'c_role_id' => $role2->id,
            'c_role_level_id' => null,
            'jabatan' => 'Penyuluh Hukum',
            'status' => null,
        ]);

        $service = new ClientMatchingService;
        $found = $service->findMasterByNip('199001012020011020');
        $this->assertNotNull($found);
        $this->assertSame([], $found->getDirty());

        $parts = ClientMatchingService::splitNameAndTitle($found->nama);
        $this->assertSame('Budi Santoso', $parts['name']);
        $this->assertSame('S.H., M.H.', $parts['academic_title']);

        // Default c_role_level_id belongs to role 2, not hardcoded 1
        $client = new Client;
        $service->applyMasterData($client, $found);
        $this->assertSame($role2First->id, $client->c_role_level_id);

        // Non-active status strings must NOT map to ClientStatus::Active
        foreach (['Tidak Aktif', 'Non Aktif', 'Non-Aktif', 'Inactive'] as $label) {
            $fake = new MasterJf;
            $fake->setRawAttributes(['status' => $label, 'c_role_id' => $role2->id, 'jabatan' => 'Penyuluh Hukum']);
            $target = new Client;
            $service->applyMasterData($target, $fake);
            $this->assertNotSame(ClientStatus::Active, $target->status, "Status [{$label}] must not map to Active");
        }

        // Empty instansi should inspect unitKerja instead of matching '' against first department
        [$cluster] = ClientMatchingService::determineAgencyInfo('', 'Pemerintah Daerah Provinsi Bali');
        $this->assertSame('central', $cluster); // unitKerja alone falls through cleanly without matching empty string
    }

    public function test_master_jf_aggregate_service_escapes_like_trims_jenjang_and_scopes_role_level(): void
    {
        $role1 = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $role2 = CRole::create(['role_name' => 'Penyuluh Hukum', 'active' => true]);
        CRoleLevel::create(['c_role_id' => $role1->id, 'level' => 'Ahli Pertama']);
        $level2 = CRoleLevel::create(['c_role_id' => $role2->id, 'level' => 'Ahli Pertama']);

        MasterJf::factory()->create([
            'nama' => 'ALICE',
            'c_role_id' => $role1->id,
            'jabatan' => 'Analis Hukum Ahli Pertama ',
        ]);
        MasterJf::factory()->create([
            'nama' => 'BOB',
            'c_role_id' => $role2->id,
            'jabatan' => 'Penyuluh Hukum Ahli Pertama ',
        ]);

        $service = new MasterJfAggregateService;

        // Case-insensitive search
        $this->assertSame(1, $service->buildFilteredQuery(['search' => 'alice'])->count());

        // Escapes % wildcard (must NOT match ALICE/BOB)
        $this->assertSame(0, $service->buildFilteredQuery(['search' => '%'])->count());

        // Scopes c_role_level_id to level's c_role_id
        $rows = $service->buildFilteredQuery(['c_role_level_id' => $level2->id])->get();
        $this->assertCount(1, $rows);
        $this->assertSame('BOB', $rows->first()->nama);

        // Jenjang filter trims trailing space
        $this->assertSame(2, $service->buildFilteredQuery(['jenjang' => 'ahli pertama'])->count());
    }

    public function test_master_jf_distinct_options_rejects_invalid_column(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        MasterJf::distinctOptions('id; DROP TABLE master_jf; --');
    }

    public function test_client_point_get_point_returns_zero_when_missing(): void
    {
        $this->assertSame(0.0, ClientPoint::getPoint('01JZZZZZZZZZZZZZZZZZZZZZZZ'));
    }

    public function test_trust_proxies_reads_cached_config(): void
    {
        $middleware = new TrustProxies;
        $method = new \ReflectionMethod($middleware, 'proxies');
        $method->setAccessible(true);

        config(['app.trusted_proxy' => null]);
        $this->assertNull($method->invoke($middleware));

        config(['app.trusted_proxy' => '*']);
        $this->assertSame('*', $method->invoke($middleware));

        config(['app.trusted_proxy' => '10.0.0.1, 172.16.0.0/12']);
        $this->assertSame(['10.0.0.1', '172.16.0.0/12'], $method->invoke($middleware));
    }

    public function test_ukom_service_validates_blank_nip_and_atomic_forward(): void
    {
        Notification::fake();

        Role::findOrCreate(SystemRole::Client->value, 'web');
        Role::findOrCreate(SystemRole::SuperAdmin->value, 'web');
        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $dept = RegDepartment::create(['name' => 'Kementerian Hukum']);

        $user = User::factory()->create();
        $user->assignRole(SystemRole::Client->value);
        $client = Client::create([
            'user_id' => $user->id,
            'c_role_id' => $role->id,
            'nip' => null,
            'type' => ClientCluster::Central,
            'agency_type' => RegDepartment::class,
            'agency_id' => $dept->id,
        ]);
        $client->forceFill(['is_verified' => Verified::Verified, 'verified_at' => now()])->save();

        $service = app(UkomApplicationService::class);

        try {
            $service->saveDraft($user->fresh(), ['target_c_role_id' => $role->id], []);
            $this->fail('Expected ValidationException for blank NIP.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nip', $e->errors());
        }

        // Atomic forward cannot run twice
        $client->update(['nip' => '199001012020011030']);
        $app = UkomApplication::factory()->pendingInstansi()->create([
            'user_id' => $user->id,
            'target_c_role_id' => $role->id,
            'agency_type' => RegDepartment::class,
            'agency_id' => $dept->id,
        ]);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(SystemRole::SuperAdmin->value);

        $forwarded = $service->forward($superAdmin, $app);
        $this->assertSame(UkomApplicationStatus::PendingAdmin, $forwarded->status);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $service->forward($superAdmin, $app);
    }

    public function test_client_activity_table_persists_record_and_denies_unauthorized_user(): void
    {
        Role::findOrCreate(SystemRole::SuperAdmin->value, 'web');
        Role::findOrCreate(SystemRole::Client->value, 'web');
        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        $owner = User::factory()->create();
        $owner->assignRole(SystemRole::Client->value);
        $client = Client::create([
            'user_id' => $owner->id,
            'c_role_id' => $role->id,
            'nip' => '199001012020011040',
            'type' => ClientCluster::Central,
            'agency_type' => RegDepartment::class,
            'agency_id' => 1,
        ]);
        $activity = ClientActivity::create(['client_id' => $client->id, 'title' => 'Persisted Activity']);
        $activity->forceFill(['is_verified' => Acceptance::Accept])->save();

        // Owner sees record and it persists after Livewire call
        $this->actingAs($owner->fresh());
        Livewire::test(ClientActivityTable::class, ['record' => $client])
            ->assertCanSeeTableRecords([$activity])
            ->call('$refresh')
            ->assertCanSeeTableRecords([$activity]);

        // Unrelated client user is denied
        $other = User::factory()->create();
        $other->assignRole(SystemRole::Client->value);
        $this->actingAs($other->fresh());
        Livewire::test(ClientActivityTable::class, ['record' => $client])
            ->assertForbidden();
    }

    public function test_markdown_mail_templates_are_not_four_space_indented(): void
    {
        foreach ([
            resource_path('views/mail/client-profile-accepted.blade.php'),
            resource_path('views/mail/client-profile-rejected.blade.php'),
        ] as $path) {
            $contents = file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression('/^    [#A-Z]/m', $contents);
        }
    }
}
