<?php

namespace App\Filament\Pages\Client\Point;

use App\Concerns\Components\EnsureClientHasCompleteProfile;
use App\Concerns\Filament\GatesAngkaKreditAccess;
use App\Enums\PointSubmissionPeriod;
use App\Enums\PointSubmissionStatus;
use App\Exceptions\ExceedMaxPointSubmission;
use App\Filament\Pages\Client\ClientProfilePage;
use App\Models\Client;
use App\Models\ClientPointSubmission;
use App\Support\Skp2akConversions;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists\Components\Actions;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Concerns\InteractsWithInfolists;
use Filament\Infolists\Contracts\HasInfolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\CanUseDatabaseTransactions;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Facades\FilamentView;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Js;
use Illuminate\Validation\ValidationException;

use function Filament\Support\is_app_url;

/**
 * @property Form $form
 */
class ClientPointCreate extends Page implements HasForms, HasInfolists
{
    use CanUseDatabaseTransactions;
    use EnsureClientHasCompleteProfile;
    use GatesAngkaKreditAccess, HasPageShield {
        GatesAngkaKreditAccess::canAccess insteadof HasPageShield;
        GatesAngkaKreditAccess::shouldRegisterNavigation insteadof HasPageShield;
        GatesAngkaKreditAccess::beforeShieldRedirects insteadof HasPageShield;
        GatesAngkaKreditAccess::getShieldRedirectPath insteadof HasPageShield;
    }
    use HasUnsavedDataChangesAlert, InteractsWithFormActions, InteractsWithForms, InteractsWithInfolists;

    protected static string $view = 'filament.pages.client-client-point-create';

    protected ClientPointSubmission $record;

    public ?array $data = [];

    public string $previousUrl;

    public function mount(): void
    {
        static::canView();

        $this->fillForm();
        $this->previousUrl = url()->previous();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                static::getYearField(),
                static::getSubmissionTypeField(),
                static::getSKP2AKConversionForm(),
                static::getSKPAccumulation(),
                static::getFinalAKForm(),

                static::getSKPFileUploadField(),

                static::getPerformancePredicateField(),

                static::getSKP2AkFileUploadField(),
                static::getAccumulatedAKFileUploadField(),
                static::getFinalPAKUploadField(),
            ]);
    }

    protected function fillForm(): void
    {
        $this->form->fill();
    }

    protected function getForms(): array
    {
        return [
            'form' => $this->form($this->makeForm()
                ->operation('submit')
                ->model(ClientPointSubmission::class)
                ->statePath($this->getFormStatePath())
            ),
        ];
    }

    public function getFormActions(): array
    {
        return [
            $this->submitPointAction(),
            $this->cancelFormAction(),
        ];
    }

    protected function submitPointAction(): Action
    {
        return Action::make('submit')
            ->label(__('Submit'))
            ->action(fn () => $this->submit())
            ->keyBindings(['mod+s']);
    }

    protected function cancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label(__('cancel'))
            ->alpineClickHandler('document.referrer ? window.history.back() : (window.location.href = '.Js::from($this->previousUrl).')')
            ->color('gray');
    }

    protected function mutateDataBeforeSubmit(array $data): array
    {
        $data = $this->injectCurrentUser($data);
        $data = $this->setInitialSubmissionStatus($data);

        return static::normalizeSkp2akConversionPayload($data);
    }

    public static function normalizeSkp2akConversionPayload(array $data): array
    {
        $type = $data['submission_type'] ?? null;
        $isStart = $type === PointSubmissionPeriod::StartFrom2023
            || $type === PointSubmissionPeriod::StartFrom2023->value;

        $data['x_skp2ak_conversions'] = $isStart
            ? Skp2akConversions::normalize(is_array($data['x_skp2ak_conversions'] ?? null) ? $data['x_skp2ak_conversions'] : [])
            : null;

        unset($data['x_skp2ak_number'], $data['x_skp2ak_point']);

        return $data;
    }

    protected function injectCurrentUser(array $data): array
    {
        $data['client_id'] = Client::current()->id;

        return $data;
    }

    protected function setInitialSubmissionStatus(array $data): array
    {
        $data['status'] = PointSubmissionStatus::Submitted;

        return $data;
    }

    public function submit(): void
    {
        try {
            $this->beginDatabaseTransaction();
            $data = $this->form->getState();
            $data = $this->mutateDataBeforeSubmit($data);
            $this->record = $this->handleRecordCreation($data);

            $this->commitDatabaseTransaction();
        } catch (ValidationException $exception) {
            $this->rollBackDatabaseTransaction();

            throw $exception;
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction() ?
                $this->rollBackDatabaseTransaction() :
                $this->commitDatabaseTransaction();

            Log::error($exception->getMessage(), ['user_id' => auth()->id()]);

            $this->getErrorNotification('error', $exception->getMessage())->send();

            return;
        } catch (\Throwable $exception) {
            $this->rollBackDatabaseTransaction();

            Log::error($exception->getMessage(), ['user_id' => auth()->id()]);

            if ($exception instanceof ExceedMaxPointSubmission) {
                $this->getErrorNotification('error', $exception->getMessage())->send();
            } else {
                $this->getErrorNotification('error', 'Something went wrong 😢')->send();
            }

            return;
        }

        $this->getSubmittedNotification()?->send();

        $redirectUrl = $this->getRedirectUrl();

        $this->redirect($redirectUrl, navigate: FilamentView::hasSpaMode() && is_app_url($redirectUrl));
    }

    public function handleRecordCreation($data): ClientPointSubmission
    {
        $record = new ClientPointSubmission($data);
        $record->save();

        return $record;
    }

    protected function getSubmittedNotification(): ?Notification
    {
        $title = $this->getSubmittedNotificationTitle();

        if (blank($title)) {
            return null;
        }

        return Notification::make()
            ->success()
            ->title($title);
    }

    protected function getSubmittedNotificationTitle(): string
    {
        return $this->getSubmittedNotificationMessage() ?? __('Pelaporan Angka Kredit Terkirim');
    }

    protected function getSubmittedNotificationMessage(): ?string
    {
        return null;
    }

    protected function getFormStatePath(): ?string
    {
        return 'data';
    }

    protected function getRedirectUrl(): string
    {
        return ClientPointList::getRoutePath();
    }

    public function getBreadcrumbs(): array
    {
        return [
            '#' => 'Angka Kredit',
            self::getRoutePath() => 'Pelaporan',
        ];
    }

    public static function getSKP2AKConversionForm(): Field|Component
    {
        return Fieldset::make()
            ->label('Konversi Kinerja (SKP) ke Angka Kredit')
            ->schema([
                Repeater::make('x_skp2ak_conversions')
                    ->hiddenLabel()
                    ->schema([
                        TextInput::make('number')
                            ->label(__('Nomor Konversi Predikat Kinerja'))
                            ->required(fn (Get $get) => filled($get('point'))),
                        TextInput::make('point')
                            ->label(__('Nilai Angka Kredit Hasil Konversi'))
                            ->numeric()
                            ->required(fn (Get $get) => filled($get('number'))),
                    ])
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Konversi AK')
                    ->deletable(fn (Repeater $component): bool => count($component->getState() ?? []) > 1)
                    ->reorderable(false)
                    ->dehydrateStateUsing(fn ($state) => Skp2akConversions::normalize(is_array($state) ? $state : []))
                    ->rules([
                        fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                            if (! static::isStartFrom2023($get)) {
                                return;
                            }

                            $normalized = Skp2akConversions::normalize(is_array($value) ? $value : []);

                            if (! Skp2akConversions::hasCompletePair($normalized)) {
                                $fail('Minimal satu nomor dan nilai konversi harus diisi.');

                                return;
                            }

                            if (Skp2akConversions::hasIncompleteRow($normalized)) {
                                $fail('Setiap baris konversi harus mengisi nomor dan nilai.');
                            }
                        },
                    ])
                    ->required(fn (Get $get) => static::isStartFrom2023($get)),
            ])
            ->hidden(fn (Get $get) => ! static::isStartFrom2023($get));
    }

    public static function getSKPAccumulation(): Field|Component
    {
        return Fieldset::make()
            ->label('Akumulasi SKP')
            ->schema([
                TextInput::make('x_accumulated_number')
                    ->label(__('Nomor Akumulasi Angka Kredit'))
                    ->required(fn (Get $get) => static::isStartFrom2023($get)),
                TextInput::make('x_accumulated_point')
                    ->label(__('Jumlah Angka Kredit Yang Diperoleh '))
                    ->numeric()
                    ->required(fn (Get $get) => static::isStartFrom2023($get)),
            ])->hidden(fn (Get $get) => ! static::isStartFrom2023($get));
    }

    public static function getFinalAKForm(): Field|Component
    {
        return Fieldset::make()
            ->label('PAK')
            ->schema([
                TextInput::make('pak_number')
                    ->label(__('Nomor Penetapan Angka Kredit'))
                    ->required(),
                TextInput::make('point')
                    ->label(__('Jumlah Angka Kredit Kumulatif'))
                    ->numeric()
                    ->required(),
            ]);
    }

    public static function getYearField(): Field|Component
    {
        return DatePicker::make('date_of_pak')
            ->native(false)
            ->live()
            ->label(__('Tanggal Penetapan PAK'))
            ->afterStateUpdated(function (Set $set, Get $get) {
                if (static::isStartFrom2023($get)) {
                    $set('submission_type', PointSubmissionPeriod::StartFrom2023);
                } else {
                    $set('submission_type', PointSubmissionPeriod::Before2023);
                }
            })
            ->required();
    }

    public static function getSubmissionTypeField(): Field|Component
    {
        return Hidden::make('submission_type')
            ->required();
    }

    public static function getFinalPAKUploadField(): FileUpload|Component
    {
        return FileUpload::make('pak_file')
            ->disk('s3')
            ->label(__('labels.form.client.fields.pak_file'))
            ->downloadable()
            ->openable()
            ->previewable()
            ->directory(config('fungsional-pro.s3.directory.pak_files'))
            ->visibility(config('fungsional-pro.s3.visibility'))
            ->maxSize(config('fungsional-pro.max_upload_file_size'))
            ->acceptedFileTypes(config('fungsional-pro.accepted_document_type'))
            ->required()
            ->helperText('Format file: PDF | Ukuran maksimal: 750 KB');
    }

    public static function getSKPFileUploadField(): FileUpload|Component
    {
        return FileUpload::make('skp_file')
            ->disk('s3')
            ->label('File SKP dan Penilaian SKP')
            ->downloadable()
            ->openable()
            ->previewable()
            ->maxSize(config('fungsional-pro.max_upload_file_size'))
            ->acceptedFileTypes(config('fungsional-pro.accepted_document_type'))
            ->directory(config('fungsional-pro.s3.directory.pak_files'))
            ->visibility(config('fungsional-pro.s3.visibility'))
            ->helperText('Format file: PDF | Ukuran maksimal: 750 KB')
            ->hidden(fn (Get $get) => ! static::isStartFrom2023($get))
            ->required(fn (Get $get) => static::isStartFrom2023($get));
    }

    public static function getPerformancePredicateField(): ToggleButtons|Component
    {
        return ToggleButtons::make('performance_predicate')
            ->label('Predikat Kinerja')
            ->options([
                'SANGAT_BAIK' => 'Sangat Baik',
                'BAIK' => 'Baik',
                'BUTUH_PERBAIKAN' => 'Butuh Perbaikan',
                'KURANG' => 'Kurang',
                'SANGAT_KURANG' => 'Sangat Kurang',
            ])
            ->colors([
                'SANGAT_BAIK' => 'success',
                'BAIK' => 'info',
                'BUTUH_PERBAIKAN' => 'warning',
                'KURANG' => 'danger',
                'SANGAT_KURANG' => 'danger',
            ])
            ->inline()
            ->hidden(fn (Get $get) => ! static::isStartFrom2023($get))
            ->required(fn (Get $get) => static::isStartFrom2023($get));
    }

    public static function getSKP2AkFileUploadField(): Group|Component
    {
        return Group::make([
            FileUpload::make('x_skp2ak_file')
                ->disk('s3')
                ->label(__('labels.form.client.fields.x_skp2ak_file'))
                ->downloadable()
                ->openable()
                ->previewable()
                ->maxSize(config('fungsional-pro.max_upload_file_size'))
                ->acceptedFileTypes(config('fungsional-pro.accepted_document_type'))
                ->directory(config('fungsional-pro.s3.directory.pak_files'))
                ->visibility(config('fungsional-pro.s3.visibility'))
                ->helperText('Jika konversi SKP lebih dari satu, unggah dalam satu file PDF gabungan sesuai nomor yang dicantumkan | Format file: PDF | Ukuran maksimal: 750 KB')
                ->required(fn (Get $get) => static::isStartFrom2023($get)),
        ])->hidden(fn (Get $get) => ! static::isStartFrom2023($get));
    }

    public static function getAccumulatedAKFileUploadField(): FileUpload|Component
    {
        return FileUpload::make('x_accumulated_file')
            ->disk('s3')
            ->label(__('labels.form.client.fields.x_accumulated_file'))
            ->downloadable()
            ->openable()
            ->previewable()
            ->maxSize(config('fungsional-pro.max_upload_file_size'))
            ->acceptedFileTypes(config('fungsional-pro.accepted_document_type'))
            ->directory(config('fungsional-pro.s3.directory.pak_files'))
            ->visibility(config('fungsional-pro.s3.visibility'))
            ->helperText('Format file: PDF | Ukuran maksimal: 750 KB')
            ->hidden(fn (Get $get) => ! static::isStartFrom2023($get))
            ->required(fn (Get $get) => static::isStartFrom2023($get));
    }

    protected function getErrorNotification(string $title, string $message): Notification
    {
        return Notification::make()
            ->danger()
            ->title($title)
            ->body($message);
    }

    private static function isStartFrom2023(Get $get): bool
    {
        $dateOfPak = Carbon::make($get('date_of_pak'));

        if (is_null($dateOfPak)) {
            return false;
        }

        return $dateOfPak->year >= 2023;
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            TextEntry::make('Perhatian')
                ->state('Data anda belum lengkap.'),
            Actions::make([
                Actions\Action::make('complete_profile')
                    ->url(fn (): string => ClientProfilePage::getUrl()),
            ])->fullWidth(),
        ]);
    }

    public static function canView(): bool
    {
        return Filament::auth()->user()->can(static::getPermissionName());
    }

    public static function getNavigationGroup(): ?string
    {
        return __('labels.nav.client_point');
    }

    public static function getNavigationLabel(): string
    {
        return __('labels.page.client_point_create.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('labels.page.client_point_create.title');
    }

    public static function getRoutePath(): string
    {
        return '/c/points/create';
    }
}
