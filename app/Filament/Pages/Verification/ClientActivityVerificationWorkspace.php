<?php

namespace App\Filament\Pages\Verification;

use App\Concerns\Components\HasCustomPageTab;
use App\Dashboard\VerifierWaitingQueue;
use App\Enums\Acceptance;
use App\Filament\Pages\Verification\Actions\ViewClientActivityAction;
use App\Filament\Resources\ClientActivityResource;
use App\Models\User;
use App\Models\VerifierAccess;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Facades\Filament;
use Filament\Infolists\Concerns\InteractsWithInfolists;
use Filament\Infolists\Contracts\HasInfolists;
use Filament\Pages\Page;
use Filament\Resources\Components\Tab;
use Filament\Resources\Concerns\HasTabs;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class ClientActivityVerificationWorkspace extends Page implements HasInfolists, HasTable
{
    use HasCustomPageTab,
        HasPageShield,
        HasTabs,
        InteractsWithInfolists;

    protected static string $view =
        'filament.pages.client-activity-verification-workspace';

    public function mount(): void
    {
        $this->loadDefaultActiveTab();
    }

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Verifikasi');
    }

    public static function getNavigationLabel(): string
    {
        return __('Verifikasi Pelaporan Kegiatan');
    }

    public function getTitle(): string
    {
        return __('Verifikasi Pelaporan Kegiatan');
    }

    public static function canView(): bool
    {
        return Filament::auth()
            ->user()
            ->can(static::getPermissionName());
    }

    public function table(Table $table): Table
    {
        return $table

            ->columns([

                Tables\Columns\TextColumn::make('client.identity.name')
                    ->label('Nama'),

                Tables\Columns\TextColumn::make('title')
                    ->label('Nama Kegiatan')
                    ->wrap()
                    ->searchable(),

                Tables\Columns\TextColumn::make('jenis_kegiatan')
                    ->label('Jenis Kegiatan')
                    ->formatStateUsing(fn ($state) => ClientActivityResource::getJenisKegiatanOptions()[(int) $state] ?? $state)
                    ->visible(fn () => VerifierAccess::query()->where('user_id', auth()->id())->where('c_role_id', 2)->exists())
                    ->searchable(),

                Tables\Columns\TextColumn::make('start_period')
                    ->date()
                    ->label('Tanggal'),

                Tables\Columns\TextColumn::make('is_verified')
                    ->label('Status Verifikasi')
                    ->badge()
                    ->state(function (Model $record) {
                        if ($record->is_verified === null) {
                            return 'Belum Diproses';
                        }

                        return $record->is_verified->getLabel();
                    })
                    ->color(function (Model $record) {
                        if ($record->is_verified === null) {
                            return 'gray';
                        }

                        return $record->is_verified->getColor();
                    })
                    ->icon(function (Model $record) {
                        if ($record->is_verified === null) {
                            return 'heroicon-o-clock';
                        }
                        if ($record->is_verified === Acceptance::Reject) {
                            return 'heroicon-o-x-circle';
                        }

                        return $record->is_verified->getIcon();
                    })
                    ->tooltip(function (Model $record) {
                        if ($record->is_verified === Acceptance::Reject) {
                            return "Alasan Penolakan: {$record->verification_note}";
                        }
                        if ($record->is_verified === Acceptance::Accept) {
                            return 'Kegiatan telah diverifikasi';
                        }

                        return null;
                    }),

            ])

            ->actions([
                ViewClientActivityAction::make(),
            ]);
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        return app(VerifierWaitingQueue::class)->activityBase(auth()->user());
    }

    public function getTabs(): array
    {
        return [

            'all' => Tab::make('All'),

            'new' => Tab::make('New')
                ->badge(fn () => app(VerifierWaitingQueue::class)->newActivity(auth()->user())->count())
                ->modifyQueryUsing(fn (Builder $query) => app(VerifierWaitingQueue::class)->constrainNewActivity($query)),

            'processed' => Tab::make('Processed')

                ->modifyQueryUsing(

                    fn (Builder $query) => $query->whereNotNull(
                        'client_activities.is_verified'
                    )

                ),

        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'new';
    }

    protected function getUser(): User
    {
        return auth()->user();
    }
}
