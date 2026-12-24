<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Kenepa\Banner\Banner;
use Kenepa\Banner\Models\Banner as BannerModel;
use Kenepa\Banner\Services\DatabaseStorageService;
use Kenepa\Banner\ValueObjects\BannerData;

class BannerDatabaseStorage extends DatabaseStorageService
{
    private const CACHE_KEY = 'kenepa::db-banners';

    /**
     * @return Banner[]
     */
    public function getAll(): array
    {
        $rows = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->loadBannerPayloads());

        if (! is_array($rows)) {
            Cache::forget(self::CACHE_KEY);

            $rows = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->loadBannerPayloads());
        }

        return array_map(
            fn (array $data): Banner => Banner::fromData(BannerData::fromArray($data)),
            $rows,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadBannerPayloads(): array
    {
        return BannerModel::query()
            ->get(['data'])
            ->map(fn (BannerModel $banner): array => $banner->data)
            ->values()
            ->all();
    }
}
