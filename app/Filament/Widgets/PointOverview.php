<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\ClientPoint;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class PointOverview extends BaseWidget
{
    use HasWidgetShield;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $point = $this->getPoint();

        $formatted = rtrim(rtrim(number_format($point, 2, ',', '.'), '0'), ',');

        return [
            Stat::make('Angka Kredit', $formatted === '' ? '0' : $formatted)
                ->description('Total Angka Kredit')
                ->icon('heroicon-o-check-badge')
                ->color($point > 0 ? 'success' : 'gray'),
        ];
    }

    protected function getPoint(): float
    {
        $client = $this->getClient();
        if (! is_null($client)) {
            $key = sprintf('point_%s', $client->id);

            return Cache::remember($key, 60, function () use ($client) {
                return ClientPoint::getPoint($client->id);
            });
        }

        return 0;
    }

    protected function getClient(): ?Client
    {
        $user = auth()->user();

        if ($user?->isActiveClient()) {
            return $user->client;
        }

        return null;
    }

    protected function getColumns(): int
    {
        return 1;
    }
}
