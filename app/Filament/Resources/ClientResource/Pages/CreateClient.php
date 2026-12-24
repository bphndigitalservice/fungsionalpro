<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Enums\ClientCluster;
use App\Filament\Resources\ClientResource;
use App\Models\RegDepartment;
use App\Models\RegDepartmentEchelon1;
use App\Models\RegProvince;
use App\Models\RegRegency;
use Filament\Resources\Pages\CreateRecord;

class CreateClient extends CreateRecord
{
    protected static string $resource = ClientResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = ClientCluster::applyAgencyAndEchelonMutation($data);

        return parent::mutateFormDataBeforeCreate($data);
    }
}
