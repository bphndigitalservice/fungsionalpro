<?php

namespace App\Filament\Resources;

// 1. Import your newly created exporter class
use App\Enums\Acceptance;
use App\Enums\SystemRole;
use App\Filament\Exports\ActivityReportExporter;
use App\Filament\Resources\ActivityReportResource\Pages;
use App\Models\ClientActivity;
use App\Models\Client;
use App\Models\RegProvince;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
// 2. Import the required export actions
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Hugomyb\FilamentMediaAction\Tables\Actions\MediaAction;

class ActivityReportResource extends Resource
{
    protected static ?string $model = ClientActivity::class;
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Pelaporan Kegiatan';
    protected static ?string $modelLabel = 'Pelaporan Kegiatan';

    public static function getNavigationGroup(): string
    {
        return __('labels.nav.client_management');
    }

    // Keep form schemas exactly as they are...

    public static function getJenisKegiatanOptions(): array
    {
        return [
            1 => 'Ceramah Langsung',
            2 => 'Ceramah Daring/Online',
            3 => 'Konsultasi Langsung',
            4 => 'Konsultasi Daring/Online',
            5 => 'Penyuluhan Hukum Keliling',
            6 => 'Podcast/Dialog Interaktif',
            7 => 'Pameran',
            8 => 'Film Penyuluhan Hukum',
            9 => 'Talkshow Radio/TV',
            10 => 'MedSos/Media Digital Lainnya',
        ];
    }
    public static function form(Form $form): Form
    {
        return $form->schema(static::getFormSchema());
    }

    public static function getFormSchema(): array
    {
        return ClientActivityResource::getFormSchema();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client.identity.name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('client.nip')
                    ->label('NIP')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Nama Kegiatan')
                    ->wrap()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('jenis_kegiatan')
                    ->label('Jenis Kegiatan')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state) => $state !== null ? (static::getJenisKegiatanOptions()[(int) $state] ?? '-') : '-'),

                TextColumn::make('regProvince.name')
                    ->label('Provinsi')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('start_period')
                    ->label('Tanggal Mulai')
                    ->date()
                    ->sortable(),

                TextColumn::make('end_period')
                    ->label('Tanggal Selesai')
                    ->date()
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('jam')
                    ->label('Jam')
                    ->getStateUsing(fn ($record) => ($record->start_time && $record->end_time)
                        ? $record->start_time.' - '.$record->end_time
                        : null)
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('activity_details.lokasi')
                    ->label('Lokasi')
                    ->toggleable()
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('activity_details.jumlah_peserta')
                    ->label('Peserta')
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('activity_details.penerima')
                    ->label('Penerima')
                    ->toggleable()
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('activity_details.materi')
                    ->label('Materi')
                    ->wrap()
                    ->limit(100)
                    ->tooltip(fn ($record) => $record->activity_details['materi'] ?? null)
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('description')
                    ->label('Deskripsi Kegiatan')
                    ->wrap()
                    ->limit(100)
                    ->tooltip(fn ($record) => $record->description),

                TextColumn::make('is_verified')
                    ->label('Status Verifikasi')
                    ->getStateUsing(function ($record) {
                        if (! $record) {
                            return '-';
                        }

                        return match ($record->is_verified) {
                            Acceptance::Accept => 'Terverifikasi',
                            Acceptance::Reject => 'Ditolak',
                            default => 'Sedang Diverifikasi',
                        };
                    })
                    ->badge()
                    ->color(function ($record) {
                        if (! $record) {
                            return 'gray';
                        }

                        return match ($record->is_verified) {
                            Acceptance::Accept => 'success',
                            Acceptance::Reject => 'danger',
                            default => 'gray',
                        };
                    })
                    ->tooltip(function ($record) {
                        return match ($record?->is_verified) {
                            Acceptance::Reject => "Alasan Penolakan: {$record->verification_note}",
                            Acceptance::Accept => 'Kegiatan telah diverifikasi',
                            null => 'Menunggu verifikasi',
                        };
                    }),
            ])
            ->filters([
                SelectFilter::make('jenis_kegiatan')
                    ->label('Jenis Kegiatan')
                    ->options(static::getJenisKegiatanOptions()),

                Filter::make('tahun_kegiatan')
                    ->form([
                        Select::make('tahun')
                            ->label('Tahun')
                            ->options(
                                collect(range(date('Y'), 2020))
                                    ->mapWithKeys(fn ($year) => [$year => $year])
                                    ->toArray()
                            ),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['tahun'],
                            fn (Builder $query, $year): Builder => $query->whereBetween(
                                'start_period',
                                ["{$year}-01-01", "{$year}-12-31"]
                            )
                        );
                    })
            ])
            ->headerActions([
                ExportAction::make('export_all')
                    ->label('Ekspor Pelaporan Kegiatan')
                    ->exporter(ActivityReportExporter::class)
                    ->color('success')
                    ->button()
                    ->icon('heroicon-m-arrow-down-tray'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat Detail')->modalHeading('Detail Kegiatan'),
                MediaAction::make()
                    ->media(fn (Model $record) => Storage::disk('s3')->temporaryUrl($record->activity_file, now()->addMinutes(10)))
                    ->visible(fn (Model $record) => filled($record->activity_file))
                    ->label('Lampiran Laporan Kegiatan'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(ActivityReportExporter::class)
                        ->label('Ekspor Baris Terpilih'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityReports::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        if (! $user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return parent::getEloquentQuery();
        }

        $scopedClientIds = app(\App\Services\ClientAccessService::class)
            ->scopedQuery($user)
            ->select('clients.id');

        return parent::getEloquentQuery()
            ->whereIn('client_id', $scopedClientIds);
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = Auth::user();
        return $user && ($user->hasAnySystemRole(SystemRole::Admin, SystemRole::SuperAdmin, SystemRole::AdminInstansi));
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        return $user && ($user->hasAnySystemRole(SystemRole::Admin, SystemRole::SuperAdmin, SystemRole::AdminInstansi));
    }
}
