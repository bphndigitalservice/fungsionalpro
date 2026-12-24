<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithMasterJfPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MasterJfNumbersByJenjangOverview extends StatsOverviewWidget
{
    use InteractsWithMasterJfPageTable;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Master JF berdasarkan Jenjang';

    protected function getStats(): array
    {
        $row = (clone $this->getPageTableQuery())
            ->toBase()
            ->reorder()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN LOWER(TRIM(jabatan)) LIKE '%ahli pertama' THEN 1 ELSE 0 END), 0) as ahli_pertama,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(jabatan)) LIKE '%ahli muda' THEN 1 ELSE 0 END), 0) as ahli_muda,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(jabatan)) LIKE '%ahli madya' THEN 1 ELSE 0 END), 0) as ahli_madya,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(jabatan)) LIKE '%ahli utama' THEN 1 ELSE 0 END), 0) as ahli_utama
            ")
            ->first();

        return [
            Stat::make('Ahli Pertama', number_format((int) ($row->ahli_pertama ?? 0)))
                ->icon('heroicon-o-academic-cap'),
            Stat::make('Ahli Muda', number_format((int) ($row->ahli_muda ?? 0)))
                ->icon('heroicon-o-academic-cap'),
            Stat::make('Ahli Madya', number_format((int) ($row->ahli_madya ?? 0)))
                ->icon('heroicon-o-academic-cap'),
            Stat::make('Ahli Utama', number_format((int) ($row->ahli_utama ?? 0)))
                ->icon('heroicon-o-academic-cap'),
        ];
    }
}
