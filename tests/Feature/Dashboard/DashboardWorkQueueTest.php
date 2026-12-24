<?php

namespace Tests\Feature\Dashboard;

use App\Dashboard\DashboardWorkQueue;
use App\Dashboard\VerifierWaitingQueue;
use App\Dashboard\WorkQueueItem;
use App\Enums\Acceptance;
use App\Enums\ClientCluster;
use App\Enums\PointSubmissionPeriod;
use App\Enums\PointSubmissionStatus;
use App\Enums\SystemRole;
use App\Enums\UkomApplicationStatus;
use App\Enums\Verified;
use App\Filament\Pages\Client\ClientProfilePage;
use App\Filament\Pages\Client\Point\ClientPointList;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Ukom\PengajuanUkomPage;
use App\Filament\Pages\Ukom\RiwayatPengajuanUkomPage;
use App\Filament\Pages\Verification\PointSubmissionVerificationWorkspace;
use App\Filament\Resources\ClientActivityResource;
use App\Filament\Resources\ClientEducationResource;
use App\Filament\Widgets\ClientNextStepsWidget;
use App\Filament\Widgets\PointOverview;
use App\Models\AdminAccess;
use App\Models\CalonJf;
use App\Models\Client;
use App\Models\ClientActivity;
use App\Models\ClientEducation;
use App\Models\ClientPoint;
use App\Models\ClientPointSubmission;
use App\Models\CRole;
use App\Models\RegDepartment;
use App\Models\UkomApplication;
use App\Models\User;
use App\Models\VerifierAccess;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardWorkQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (SystemRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        if (! Schema::hasTable('reg_provinces')) {
            Schema::create('reg_provinces', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('client_activities', 'client_id')) {
            Schema::table('client_activities', function (Blueprint $table) {
                $table->ulid('client_id')->nullable();
                $table->string('title')->nullable();
                $table->string('activity_file')->nullable();
            });
        }
    }

    public function test_draft_profile_is_the_only_identity_step_and_includes_the_note(): void
    {
        [$user, $client] = $this->makeClient([
            'is_profile_draft' => true,
            'is_verified' => Verified::Rejected,
        ]);
        $client->note()->update(['verifier_notes' => 'Lengkapi ijazah']);

        $items = $this->queue()->clientSteps($user->fresh());

        $this->assertSame(['profile-draft'], $this->keys($items));
        $draft = $this->find($items, 'profile-draft');
        $this->assertSame('Selesaikan Dan Kirim Profil', $draft->label);
        $this->assertSame('Lengkapi ijazah', $draft->detail);
        $this->assertSame(ClientProfilePage::getUrl(), $draft->url);
        $this->assertSame('warning', $draft->color);
    }

    public function test_rejected_identity_links_to_profile_with_the_note(): void
    {
        [$user, $client] = $this->makeClient(['is_verified' => Verified::Rejected]);
        $client->note()->update(['verifier_notes' => 'Nama tidak sesuai']);

        $item = $this->find($this->queue()->clientSteps($user->fresh()), 'identity-rejected');

        $this->assertSame('Identitas Ditolak', $item->label);
        $this->assertSame('Nama tidak sesuai', $item->detail);
        $this->assertSame(ClientProfilePage::getUrl(), $item->url);
        $this->assertSame('danger', $item->color);
    }

    public function test_unverified_identity_stays_waiting_and_shows_a_note_when_present(): void
    {
        [$user, $client] = $this->makeClient();
        $client->note()->update(['verifier_notes' => 'Menunggu berkas']);

        $item = $this->find($this->queue()->clientSteps($user->fresh()), 'identity-waiting');

        $this->assertSame('Identitas Menunggu Verifikasi', $item->label);
        $this->assertSame('Menunggu berkas', $item->detail);
        $this->assertSame('info', $item->color);
        $this->assertNull($this->optional($this->queue()->clientSteps($user->fresh()), 'identity-rejected'));
    }

    public function test_verified_client_without_education_is_asked_to_add_it(): void
    {
        [$user] = $this->makeClient(['is_verified' => Verified::Verified]);

        $item = $this->find($this->queue()->clientSteps($user->fresh()), 'education-missing');

        $this->assertSame('Pendidikan Terakhir Belum Diisi', $item->label);
        $this->assertSame(ClientEducationResource::getUrl('index'), $item->url);
        $this->assertNull($this->optional($this->queue()->clientSteps($user->fresh()), 'identity-waiting'));
    }

    public function test_unverified_analis_hukum_does_not_see_gated_record_steps(): void
    {
        config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => []]);
        [$user, $client] = $this->makeClient();
        $this->addRevision($client);
        $this->addActivity($client, Acceptance::Reject);

        $keys = $this->keys($this->queue()->clientSteps($user->fresh()));

        $this->assertNotContains('education-missing', $keys);
        $this->assertNotContains('ak-revise', $keys);
        $this->assertNotContains('kegiatan-rejected', $keys);
    }

    public function test_unverified_penyuluh_who_skips_the_gate_sees_matching_record_steps(): void
    {
        [$user, $client, $role] = $this->makeClient(['role_name' => 'Penyuluh Hukum']);
        config(['fungsional-pro.client_menu.skip_verification_c_role_ids' => [$role->id]]);
        $this->addRevision($client);
        $this->addRevision($client);
        $this->addSubmission($client, PointSubmissionStatus::Verified);
        $this->addActivity($client, Acceptance::Reject);

        $items = $this->queue()->clientSteps($user->fresh());

        $this->assertSame(2, $this->find($items, 'ak-revise')->count);
        $this->assertSame(ClientPointList::getUrl(), $this->find($items, 'ak-revise')->url);
        $this->assertSame(1, $this->find($items, 'kegiatan-rejected')->count);
        $this->assertSame(ClientActivityResource::getUrl('index'), $this->find($items, 'kegiatan-rejected')->url);
        $this->assertNotNull($this->find($items, 'education-missing'));
    }

    public function test_verified_submissions_do_not_count_as_revisions(): void
    {
        [$user, $client] = $this->makeClient(['is_verified' => Verified::Verified]);
        $this->addEducation($client);
        $this->addSubmission($client, PointSubmissionStatus::Verified);

        $this->assertNull($this->optional($this->queue()->clientSteps($user->fresh()), 'ak-revise'));
    }

    public function test_ukom_row_follows_the_latest_application(): void
    {
        [$user] = $this->makeClient(['is_verified' => Verified::Verified]);
        $this->addEducation($user->client);

        $rejected = UkomApplication::factory()->rejected()->create([
            'user_id' => $user->id,
            'updated_at' => now()->subDays(2),
        ]);
        $draft = UkomApplication::factory()->create([
            'user_id' => $user->id,
            'status' => UkomApplicationStatus::Draft,
            'updated_at' => now()->subDay(),
        ]);

        $items = $this->queue()->clientSteps($user->fresh());
        $this->assertSame(PengajuanUkomPage::getUrl(), $this->find($items, 'ukom')->url);
        $this->assertSame('Draft', $this->find($items, 'ukom')->detail);
        $this->assertSame('warning', $this->find($items, 'ukom')->color);

        $draft->forceFill([
            'status' => UkomApplicationStatus::Accepted,
            'updated_at' => now(),
        ])->save();

        $this->assertNull($this->optional($this->queue()->clientSteps($user->fresh()), 'ukom'));
        $this->assertTrue($rejected->fresh()->status === UkomApplicationStatus::Rejected);
    }

    public function test_pending_and_rejected_ukom_link_to_history(): void
    {
        [$user] = $this->makeClient(['is_verified' => Verified::Verified]);
        $this->addEducation($user->client);

        $pending = UkomApplication::factory()->pendingInstansi()->create(['user_id' => $user->id]);
        $item = $this->find($this->queue()->clientSteps($user->fresh()), 'ukom');
        $this->assertSame(RiwayatPengajuanUkomPage::getUrl(), $item->url);
        $this->assertSame('Menunggu Verifikasi Instansi', $item->detail);
        $this->assertSame('info', $item->color);

        $pending->forceFill(['status' => UkomApplicationStatus::PendingAdmin])->save();
        $item = $this->find($this->queue()->clientSteps($user->fresh()), 'ukom');
        $this->assertSame('Menunggu Verifikasi Instansi Pembina', $item->detail);

        $pending->forceFill(['status' => UkomApplicationStatus::Rejected])->save();
        $item = $this->find($this->queue()->clientSteps($user->fresh()), 'ukom');
        $this->assertSame('Ditolak', $item->detail);
        $this->assertSame('danger', $item->color);
        $this->assertSame(RiwayatPengajuanUkomPage::getUrl(), $item->url);
    }

    public function test_calon_jf_sees_only_ukom_and_an_empty_list_without_one(): void
    {
        $user = User::factory()->create();
        $user->assignRole(SystemRole::CalonJf->value);
        CalonJf::factory()->create(['user_id' => $user->id]);

        $this->assertSame([], $this->queue()->clientSteps($user->fresh()));

        UkomApplication::factory()->pendingAdmin()->create(['user_id' => $user->id]);

        $items = $this->queue()->clientSteps($user->fresh());
        $this->assertSame(['ukom'], $this->keys($items));
        $this->assertSame(RiwayatPengajuanUkomPage::getUrl(), $items[0]->url);
    }

    public function test_verifier_angka_kredit_count_stays_inside_access_scope(): void
    {
        $departmentA = RegDepartment::create(['name' => 'Instansi A']);
        $departmentB = RegDepartment::create(['name' => 'Instansi B']);
        $jabatan = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        [, $inScope] = $this->makeClient([
            'role' => $jabatan,
            'agency_id' => $departmentA->id,
            'is_verified' => Verified::Verified,
        ]);
        [, $outOfScope] = $this->makeClient([
            'role' => $jabatan,
            'agency_id' => $departmentB->id,
            'is_verified' => Verified::Verified,
        ]);

        $this->addSubmission($inScope, PointSubmissionStatus::Submitted);
        $this->addSubmission($inScope, PointSubmissionStatus::Verified);
        $this->addSubmission($outOfScope, PointSubmissionStatus::Submitted);

        $verifier = User::factory()->create();
        $verifier->assignRole(SystemRole::Verifier->value);
        $this->permit($verifier, 'page_PointSubmissionVerificationWorkspace');
        $this->permit($verifier, 'widget_StaffQueueOverviewWidget');
        VerifierAccess::create([
            'user_id' => $verifier->id,
            'c_role_id' => $jabatan->id,
            'entity_type' => RegDepartment::class,
            'entity_id' => $departmentA->id,
        ]);

        $this->act($verifier);

        $items = $this->queue()->staffCounts($verifier);
        $card = $this->find($items, 'ak-new');

        $this->assertSame('Verifikasi Angka Kredit Menunggu', $card->label);
        $this->assertSame(1, $card->count);
        $this->assertSame('warning', $card->color);
        $this->assertSame(PointSubmissionVerificationWorkspace::getUrl(), $card->url);
        $this->assertSame(
            1,
            app(VerifierWaitingQueue::class)->newPointSubmissions($verifier)->count(),
        );
        $this->assertNull($this->optional($items, 'identity-new'));
        $this->assertNull($this->optional($items, 'kegiatan-new'));
        $this->assertNull($this->optional($items, 'ukom-new'));
    }

    public function test_verifier_with_access_and_no_rows_still_gets_a_zero_card(): void
    {
        $department = RegDepartment::create(['name' => 'Instansi A']);
        $jabatan = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        $verifier = User::factory()->create();
        $verifier->assignRole(SystemRole::Verifier->value);
        $this->permit($verifier, 'page_PointSubmissionVerificationWorkspace');
        VerifierAccess::create([
            'user_id' => $verifier->id,
            'c_role_id' => $jabatan->id,
            'entity_type' => RegDepartment::class,
            'entity_id' => $department->id,
        ]);

        $this->act($verifier);

        $card = $this->find($this->queue()->staffCounts($verifier), 'ak-new');

        $this->assertSame(0, $card->count);
        $this->assertSame('gray', $card->color);
    }

    public function test_user_who_cannot_open_a_page_gets_no_card(): void
    {
        $verifier = User::factory()->create();
        $verifier->assignRole(SystemRole::Verifier->value);
        $this->act($verifier);

        $this->assertSame([], $this->queue()->staffCounts($verifier));
    }

    public function test_ukom_counts_follow_instansi_pembina_and_super_admin_scope(): void
    {
        $department = RegDepartment::create(['name' => 'Instansi A']);
        $other = RegDepartment::create(['name' => 'Instansi B']);
        $jabatan = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        $owned = $this->ukomFor($jabatan, $department, UkomApplicationStatus::PendingInstansi);
        $this->ukomFor($jabatan, $other, UkomApplicationStatus::PendingInstansi);
        $pembinaQueue = $this->ukomFor($jabatan, $department, UkomApplicationStatus::PendingAdmin);
        UkomApplication::factory()->create([
            'target_c_role_id' => $jabatan->id,
            'status' => UkomApplicationStatus::Draft,
            'agency_type' => RegDepartment::class,
            'agency_id' => $department->id,
        ]);

        $instansi = User::factory()->create();
        $instansi->assignRole(SystemRole::AdminInstansi->value);
        AdminAccess::create([
            'user_id' => $instansi->id,
            'c_role_id' => $jabatan->id,
            'entity_type' => RegDepartment::class,
            'entity_id' => $department->id,
        ]);
        $this->act($instansi);
        $instansiCard = $this->find($this->queue()->staffCounts($instansi), 'ukom-new');
        $this->assertSame('Verifikasi UKOM Menunggu', $instansiCard->label);
        $this->assertSame(1, $instansiCard->count);
        $this->assertSame($owned->agency_id, $department->id);

        $pembina = User::factory()->create();
        $pembina->assignRole(SystemRole::Admin->value);
        $this->act($pembina);
        $this->assertSame(1, $this->find($this->queue()->staffCounts($pembina), 'ukom-new')->count);
        $this->assertSame(UkomApplicationStatus::PendingAdmin, $pembinaQueue->status);

        $super = User::factory()->create();
        $super->assignRole(SystemRole::SuperAdmin->value);
        $this->act($super);
        $this->assertSame(3, $this->find($this->queue()->staffCounts($super), 'ukom-new')->count);
    }

    public function test_dashboard_shows_the_checklist_above_angka_kredit_and_drops_the_old_profile_widget(): void
    {
        [$user, $client] = $this->makeClient(['is_profile_draft' => true]);
        ClientPoint::create([
            'client_id' => $client->id,
            'point' => 12,
        ]);
        $this->permit($user, 'widget_ClientNextStepsWidget');
        $this->permit($user, 'widget_PointOverview');
        $this->act($user);

        $dashboard = Livewire::test(Dashboard::class)->assertSuccessful();
        $widgets = array_values($dashboard->instance()->getVisibleWidgets());

        $this->assertSame(ClientNextStepsWidget::class, $widgets[0]);
        $this->assertSame(PointOverview::class, $widgets[1]);
        $this->assertNotContains('App\\Livewire\\ProfileCompletionWidget', $widgets);

        Livewire::test(ClientNextStepsWidget::class)
            ->assertSee('Selesaikan Dan Kirim Profil')
            ->assertDontSee('Data Pribadi');
    }

    private function queue(): DashboardWorkQueue
    {
        return app(DashboardWorkQueue::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Client, 2: CRole}
     */
    private function makeClient(array $overrides = []): array
    {
        $user = User::factory()->create();
        $user->assignRole(SystemRole::Client->value);

        $role = $overrides['role'] ?? CRole::create([
            'role_name' => $overrides['role_name'] ?? 'Analis Hukum',
            'active' => true,
        ]);

        $client = Client::create([
            'user_id' => $user->id,
            'c_role_id' => $role->id,
            'nip' => fake()->unique()->numerify('##################'),
            'type' => ClientCluster::Central,
            'agency_type' => $overrides['agency_type'] ?? RegDepartment::class,
            'agency_id' => $overrides['agency_id'] ?? 1,
            'is_profile_draft' => $overrides['is_profile_draft'] ?? false,
        ]);

        $client->forceFill([
            'is_verified' => $overrides['is_verified'] ?? Verified::Unverified,
        ])->save();

        return [$user->fresh(), $client->fresh(), $role];
    }

    private function addRevision(Client $client): void
    {
        $this->addSubmission($client, PointSubmissionStatus::ShouldRevise);
    }

    private function addSubmission(Client $client, PointSubmissionStatus $status): void
    {
        ClientPointSubmission::create([
            'client_id' => $client->id,
            'submission_type' => PointSubmissionPeriod::StartFrom2023,
            'pak_number' => fake()->unique()->bothify('PAK-####'),
            'point' => 5,
            'pak_file' => 'pak.pdf',
            'status' => $status,
            'is_approved' => $status === PointSubmissionStatus::Verified,
        ]);
    }

    private function addActivity(Client $client, ?Acceptance $status): void
    {
        $activity = ClientActivity::create([
            'client_id' => $client->id,
            'title' => 'Kegiatan',
        ]);

        $activity->forceFill([
            'is_verified' => $status,
        ])->save();
    }

    private function addEducation(Client $client): void
    {
        ClientEducation::create([
            'client_id' => $client->id,
            'university_name' => 'Universitas Indonesia',
            'program_name' => 'Hukum',
            'gpa' => 3.5,
            'certificate' => 'ijazah.pdf',
        ]);
    }

    private function ukomFor(CRole $role, RegDepartment $department, UkomApplicationStatus $status): UkomApplication
    {
        return UkomApplication::factory()->create([
            'target_c_role_id' => $role->id,
            'status' => $status,
            'agency_type' => RegDepartment::class,
            'agency_id' => $department->id,
        ]);
    }

    private function permit(User $user, string $permission): void
    {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }

    private function act(User $user): void
    {
        $this->actingAs($user);
        Filament::auth()->login($user);
    }

    /**
     * @param  list<WorkQueueItem>  $items
     * @return list<string>
     */
    private function keys(array $items): array
    {
        return array_map(fn (WorkQueueItem $item) => $item->key, $items);
    }

    /**
     * @param  list<WorkQueueItem>  $items
     */
    private function find(array $items, string $key): WorkQueueItem
    {
        $item = $this->optional($items, $key);
        $this->assertNotNull($item, "Missing queue item [{$key}].");

        return $item;
    }

    /**
     * @param  list<WorkQueueItem>  $items
     */
    private function optional(array $items, string $key): ?WorkQueueItem
    {
        foreach ($items as $item) {
            if ($item->key === $key) {
                return $item;
            }
        }

        return null;
    }
}
