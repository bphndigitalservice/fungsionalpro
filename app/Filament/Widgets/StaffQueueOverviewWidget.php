<?php

namespace App\Filament\Widgets;

use App\Dashboard\DashboardWorkQueue;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StaffQueueOverviewWidget extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        if ($user === null || ! $user->can(static::getPermissionName())) {
            return false;
        }

        return app(DashboardWorkQueue::class)->staffCounts($user) !== [];
    }

    protected function getStats(): array
    {
        $user = Filament::auth()->user();

        if ($user === null) {
            return [];
        }

        return array_map(
            fn ($item) => Stat::make($item->label, (string) $item->count)
                ->color($item->color)
                ->url($item->url),
            app(DashboardWorkQueue::class)->staffCounts($user),
        );
    }
}
