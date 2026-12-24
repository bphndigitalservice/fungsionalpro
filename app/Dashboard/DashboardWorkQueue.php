<?php

namespace App\Dashboard;

use App\Concerns\Filament\ClientMenuAccess;
use App\Enums\Acceptance;
use App\Enums\PointSubmissionStatus;
use App\Enums\SystemRole;
use App\Enums\UkomApplicationStatus;
use App\Enums\Verified;
use App\Filament\Pages\Client\ClientProfilePage;
use App\Filament\Pages\Client\Point\ClientPointList;
use App\Filament\Pages\Ukom\PengajuanUkomPage;
use App\Filament\Pages\Ukom\RiwayatPengajuanUkomPage;
use App\Filament\Pages\Verification\ClientActivityVerificationWorkspace;
use App\Filament\Pages\Verification\ClientIdentityVerificationWorkspace;
use App\Filament\Pages\Verification\PointSubmissionVerificationWorkspace;
use App\Filament\Resources\ClientActivityResource;
use App\Filament\Resources\ClientEducationResource;
use App\Filament\Resources\UkomApplicationResource;
use App\Models\Client;
use App\Models\ClientActivity;
use App\Models\ClientPointSubmission;
use App\Models\UkomApplication;
use App\Models\User;
use App\Services\UkomApplicationAccess;
use BezhanSalleh\FilamentShield\Support\Utils;

final class DashboardWorkQueue
{
    public function __construct(
        private VerifierWaitingQueue $verifierQueue,
        private UkomApplicationAccess $ukomAccess,
    ) {}

    /**
     * @return list<WorkQueueItem>
     */
    public function clientSteps(User $user): array
    {
        $items = [];
        $client = $user->client()->with('note')->first();

        if ($client instanceof Client) {
            $items = [
                ...$items,
                ...$this->identitySteps($client),
                ...$this->recordSteps($user, $client),
            ];
        }

        $ukom = $this->ukomStep($user);

        if ($ukom instanceof WorkQueueItem) {
            $items[] = $ukom;
        }

        return $items;
    }

    /** @var array<int|string, list<WorkQueueItem>> */
    private array $staffCountsCache = [];

    /**
     * @return list<WorkQueueItem>
     */
    public function staffCounts(User $user): array
    {
        if (array_key_exists($user->id, $this->staffCountsCache)) {
            return $this->staffCountsCache[$user->id];
        }

        $items = [];

        if ($this->userCanOpenPage($user, ClientIdentityVerificationWorkspace::class)) {
            $items[] = $this->staffCard(
                'identity-new',
                'Verifikasi Identitas Menunggu',
                $this->verifierQueue->newIdentity($user)->count(),
                ClientIdentityVerificationWorkspace::getUrl(),
            );
        }

        if ($this->userCanOpenPage($user, ClientActivityVerificationWorkspace::class)) {
            $items[] = $this->staffCard(
                'kegiatan-new',
                'Verifikasi Kegiatan Menunggu',
                $this->verifierQueue->newActivity($user)->count(),
                ClientActivityVerificationWorkspace::getUrl(),
            );
        }

        if ($this->userCanOpenPage($user, PointSubmissionVerificationWorkspace::class)) {
            $items[] = $this->staffCard(
                'ak-new',
                'Verifikasi Angka Kredit Menunggu',
                $this->verifierQueue->newPointSubmissions($user)->count(),
                PointSubmissionVerificationWorkspace::getUrl(),
            );
        }

        if ($user->hasAnySystemRole(SystemRole::Admin, SystemRole::AdminInstansi, SystemRole::SuperAdmin)) {
            $count = $this->ukomAccess
                ->applyNewTabFilter($this->ukomAccess->scopedQuery($user), $user)
                ->count();

            $items[] = $this->staffCard(
                'ukom-new',
                'Verifikasi UKOM Menunggu',
                $count,
                UkomApplicationResource::getUrl('index'),
            );
        }

        return $this->staffCountsCache[$user->id] = $items;
    }

    /**
     * @return list<WorkQueueItem>
     */
    private function identitySteps(Client $client): array
    {
        $note = filled($client->note?->verifier_notes) ? $client->note->verifier_notes : null;

        if ($client->is_profile_draft) {
            return [$this->step(
                'profile-draft',
                'Selesaikan Dan Kirim Profil',
                $note,
                ClientProfilePage::getUrl(),
                'warning',
            )];
        }

        if ($client->is_verified === Verified::Rejected) {
            return [$this->step(
                'identity-rejected',
                'Identitas Ditolak',
                $note,
                ClientProfilePage::getUrl(),
                'danger',
            )];
        }

        if ($client->is_verified === Verified::Unverified) {
            return [$this->step(
                'identity-waiting',
                'Identitas Menunggu Verifikasi',
                $note,
                ClientProfilePage::getUrl(),
                'info',
            )];
        }

        return [];
    }

    /**
     * @return list<WorkQueueItem>
     */
    private function recordSteps(User $user, Client $client): array
    {
        if (! ClientMenuAccess::clientMayAccessVerifiedClientMenuItem($user, $client)) {
            return [];
        }

        $items = [];

        if (! $client->hasLatestEducation()) {
            $items[] = $this->step(
                'education-missing',
                'Pendidikan Terakhir Belum Diisi',
                null,
                ClientEducationResource::getUrl('index'),
                'warning',
            );
        }

        $revisions = ClientPointSubmission::query()
            ->where('client_id', $client->id)
            ->where('status', PointSubmissionStatus::ShouldRevise)
            ->count();

        if ($revisions > 0) {
            $items[] = $this->step(
                'ak-revise',
                'Angka Kredit Perlu Perbaikan',
                null,
                ClientPointList::getUrl(),
                'warning',
                $revisions,
            );
        }

        $rejectedActivities = ClientActivity::query()
            ->where('client_id', $client->id)
            ->where('is_verified', Acceptance::Reject)
            ->count();

        if ($rejectedActivities > 0) {
            $items[] = $this->step(
                'kegiatan-rejected',
                'Kegiatan Ditolak',
                null,
                ClientActivityResource::getUrl('index'),
                'danger',
                $rejectedActivities,
            );
        }

        return $items;
    }

    private function ukomStep(User $user): ?WorkQueueItem
    {
        $latest = UkomApplication::query()
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->latest('id')
            ->first();

        if ($latest === null || ! in_array($latest->status, [
            UkomApplicationStatus::Draft,
            UkomApplicationStatus::PendingInstansi,
            UkomApplicationStatus::PendingAdmin,
            UkomApplicationStatus::Rejected,
        ], true)) {
            return null;
        }

        $isDraft = $latest->status === UkomApplicationStatus::Draft;

        return $this->step(
            'ukom',
            'Pengajuan Ukom',
            match ($latest->status) {
                UkomApplicationStatus::Draft => 'Draft',
                UkomApplicationStatus::PendingInstansi => 'Menunggu Verifikasi Instansi',
                UkomApplicationStatus::PendingAdmin => 'Menunggu Verifikasi Instansi Pembina',
                UkomApplicationStatus::Rejected => 'Ditolak',
                default => $latest->status->getLabel(),
            },
            $isDraft ? PengajuanUkomPage::getUrl() : RiwayatPengajuanUkomPage::getUrl(),
            match ($latest->status) {
                UkomApplicationStatus::Draft => 'warning',
                UkomApplicationStatus::Rejected => 'danger',
                default => 'info',
            },
        );
    }

    private function step(
        string $key,
        string $label,
        ?string $detail,
        string $url,
        string $color,
        ?int $count = null,
    ): WorkQueueItem {
        return new WorkQueueItem($key, $label, $detail, $count, $url, $color);
    }

    private function userCanOpenPage(User $user, string $pageClass): bool
    {
        $permission = Utils::getPagePermissionPrefix().'_'.class_basename($pageClass);

        return $user->can($permission);
    }

    private function staffCard(string $key, string $label, int $count, string $url): WorkQueueItem
    {
        return new WorkQueueItem(
            $key,
            $label,
            null,
            $count,
            $url,
            $count > 0 ? 'warning' : 'gray',
        );
    }
}
