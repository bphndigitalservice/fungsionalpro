<?php

namespace App\Enums;

use App\Models\RegDepartment;
use App\Models\RegDepartmentEchelon1;
use App\Models\RegProvince;
use App\Models\RegRegency;
use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ClientCluster: string implements HasColor, HasLabel
{
    case Central = 'central';
    case LocalProvince = 'local_province';
    case LocalRegency = 'local_regency';

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Central => Color::Fuchsia,
            self::LocalProvince => Color::Emerald,
            self::LocalRegency => Color::Violet,
        };
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Central => 'Kementerian Lembaga',
            self::LocalProvince => 'Pemda - Provinsi',
            self::LocalRegency => 'Pemda - Kabupaten/Kota',
        };
    }

    /** @return class-string */
    public function agencyModel(): string
    {
        return match ($this) {
            self::Central => RegDepartment::class,
            self::LocalProvince => RegProvince::class,
            self::LocalRegency => RegRegency::class,
        };
    }

    /** @return class-string */
    public function echelonModel(): string
    {
        return match ($this) {
            self::Central => RegDepartmentEchelon1::class,
            self::LocalProvince => RegProvince::class,
            self::LocalRegency => RegRegency::class,
        };
    }

    public static function fromAgencyModel(?string $model): ?self
    {
        return match ($model) {
            RegDepartment::class => self::Central,
            RegProvince::class => self::LocalProvince,
            RegRegency::class => self::LocalRegency,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyAgencyAndEchelonMutation(array $data): array
    {
        $rawType = $data['type'] ?? null;
        $cluster = $rawType instanceof self
            ? $rawType
            : (filled($rawType) ? self::tryFrom((string) $rawType) : null);

        if ($cluster === null) {
            return $data;
        }

        $data['agency_type'] = $cluster->agencyModel();
        $data['echelon_type'] = $cluster->echelonModel();

        if ($cluster === self::Central) {
            $data['echelon_x_text'] = null;
        } else {
            $data['echelon_id'] = null;
        }

        return $data;
    }
}
