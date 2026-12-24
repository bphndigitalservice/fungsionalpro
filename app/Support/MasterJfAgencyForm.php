<?php

namespace App\Support;

use App\Enums\ClientCluster;
use App\Models\RegRegency;

final class MasterJfAgencyForm
{
    /** @param array<string, mixed> $data */
    public static function mutate(array $data): array
    {
        $typeValue = $data['type'] instanceof ClientCluster
            ? $data['type']->value
            : ($data['type'] ?? null);
        $typeValue = $typeValue === '' ? null : $typeValue;

        $agencyId = $data['agency_id'] ?? null;
        if ($agencyId === '') {
            $agencyId = null;
        }

        $cluster = $typeValue !== null ? ClientCluster::tryFrom((string) $typeValue) : null;

        if ($agencyId === null || $cluster === null) {
            $data['agency_type'] = null;
            $data['agency_id'] = null;
            $data['province_id'] = null;

            return $data;
        }

        $data['agency_id'] = $agencyId;
        $data['agency_type'] = $cluster->agencyModel();

        if ($cluster === ClientCluster::LocalProvince) {
            $data['province_id'] = $agencyId;
        } elseif ($cluster === ClientCluster::LocalRegency) {
            $regency = RegRegency::query()->find($agencyId);
            $data['province_id'] = $regency?->province_id;
        } else {
            $data['province_id'] = null;
        }

        return $data;
    }
}
