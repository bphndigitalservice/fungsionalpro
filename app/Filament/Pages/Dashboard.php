<?php

namespace App\Filament\Pages;

use App\Concerns\Filament\ClientMenuAccess;
use App\Enums\SystemRole;
use App\Filament\Widgets\ClientNextStepsWidget;
use App\Filament\Widgets\ClientsByRoleChart;
use App\Filament\Widgets\PointOverview;
use App\Filament\Widgets\StaffQueueOverviewWidget;
use App\Models\Client;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class Dashboard extends BaseDashboard
{
    protected static string $routePath = '/';

    public function mount(): void
    {
        $user = Auth::user();

        if ($user && ClientMenuAccess::isClientWithoutSuperAdmin($user)) {
            $client = Client::current() ?? Client::where('user_id', $user->id)->first();

            if ($client && ! ClientMenuAccess::clientProfileIsVerified($client)) {
                Notification::make()
                    ->title(__('labels.page.dashboard.verify_identity_required'))
                    ->warning()
                    ->persistent()
                    ->send();
            }
        }
    }

    protected static ?int $navigationSort = -2;

    protected static string $view = 'filament.pages.dashboard';

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ??
            static::$title ??
            __('filament-panels::pages/dashboard.title');
    }

    public static function getNavigationIcon(): string|Htmlable|null
    {
        return static::$navigationIcon
            ?? FilamentIcon::resolve('panels::pages.dashboard.navigation-item')
            ?? (Filament::hasTopNavigation() ? 'heroicon-m-home' : 'heroicon-o-home');
    }

    public static function getRoutePath(): string
    {
        return static::$routePath;
    }

    public function getWidgets(): array
    {
        return [
            ClientNextStepsWidget::class,
            StaffQueueOverviewWidget::class,
            ...$this->clientWidgets(),
            ...$this->adminWidgets(),
        ];
    }

    public function clientWidgets(): array
    {
        $user = auth()->user();

        if ($user?->hasSystemRole(SystemRole::Client)) {
            return [
                PointOverview::class,
            ];
        }

        return [];
    }

    public function adminWidgets(): array
    {
        $user = auth()->user();
        $widgets = [];

        if (
            $user !== null
            && (
                (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
                || $user->hasAnySystemRole(
                    SystemRole::Admin,
                    SystemRole::AdminRegional,
                    SystemRole::AdminPusat,
                    SystemRole::AdminSdmBphn,
                    SystemRole::Verifier,
                    SystemRole::AdminInstansi,
                )
            )
        ) {
            $widgets[] = ClientsByRoleChart::class;
        }

        return $widgets;
    }

    public function getVisibleWidgets(): array
    {
        return $this->filterVisibleWidgets($this->getWidgets());
    }

    public function getColumns(): int|string|array
    {
        return 4;
    }

    public function getTitle(): string|Htmlable
    {
        return static::$title ?? __('filament-panels::pages/dashboard.title');
    }
}
