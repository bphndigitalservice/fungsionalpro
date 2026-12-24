<?php

namespace App\Services;

use App\Enums\ClientCluster;
use App\Enums\ClientStatus;
use App\Models\Client;
use App\Models\CRole;
use App\Models\CRoleLevel;
use App\Models\MasterJf;
use App\Models\RegDepartment;
use App\Models\RegProvince;
use App\Models\RegRegency;
use App\Support\RegGradeResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ClientMatchingService
{
    /** @return array{name: ?string, academic_title: ?string} */
    public static function splitNameAndTitle(?string $fullName): array
    {
        if (blank($fullName)) {
            return ['name' => null, 'academic_title' => null];
        }

        if (str_contains($fullName, ',')) {
            $parts = explode(',', $fullName, 2);

            return [
                'name' => trim($parts[0]),
                'academic_title' => trim($parts[1]),
            ];
        }

        return ['name' => trim($fullName), 'academic_title' => null];
    }

    public function findMasterByNip(string $nip): ?MasterJf
    {
        return MasterJf::where('nip', $nip)->first();
    }

    public function applyMasterData(Client $client, MasterJf $master): void
    {
        $rawJabatan = $master->jabatan ?? '';

        $roles = once(fn () => CRole::query()->get());

        $roleId = $master->c_role_id;

        if (! $roleId && $master->c_role_level_id) {
            $roleId = CRoleLevel::query()->whereKey($master->c_role_level_id)->value('c_role_id');
        }

        if (! $roleId) {
            $role = $roles->first(function ($cRole) use ($rawJabatan) {
                return stripos($rawJabatan, $cRole->role_name) !== false;
            });
            $roleId = $role?->id;
        }

        if ($roleId) {
            $client->c_role_id = $roleId;

            $levelId = null;
            if ($master->c_role_level_id) {
                $level = CRoleLevel::query()->whereKey($master->c_role_level_id)->first();
                if ($level && (int) $level->c_role_id === (int) $roleId) {
                    $levelId = $level->id;
                }
            }

            if (! $levelId) {
                $levels = CRoleLevel::where('c_role_id', $roleId)->orderBy('id')->get();
                $level = $levels->first(function ($cLevel) use ($rawJabatan) {
                    return stripos($rawJabatan, $cLevel->level) !== false;
                });
                $levelId = $level?->id ?? $levels->first()?->id;
            }

            $client->c_role_level_id = $levelId;
        }

        if ($master->reg_grade_id) {
            $client->reg_grade_id = $master->reg_grade_id;
        } else {
            $resolved = RegGradeResolver::resolveId($master->gol_ruang);
            if ($resolved) {
                $client->reg_grade_id = $resolved;
            }
        }

        if ($master->agency_type && $master->agency_id) {
            $client->agency_type = $master->agency_type;
            $client->agency_id = $master->agency_id;
            $client->type = $master->type instanceof ClientCluster
                ? $master->type
                : ClientCluster::tryFrom((string) $master->type);
        } else {
            $rawInstansi = $master->instansi ?? '';
            $rawUnitKerja = $master->unit_kerja ?? '';

            [$agencyType, $agencyModel] = self::determineAgencyInfo($rawInstansi, $rawUnitKerja);

            $client->type = $agencyType;
            $client->agency_type = $agencyModel;

            $agency = self::findAgency($agencyModel, $rawInstansi, $rawUnitKerja);
            if ($agency) {
                $client->agency_id = $agency->id;
            }
        }

        $rawAttrStatus = $master->getAttributes()['status'] ?? null;
        if ($rawAttrStatus instanceof ClientStatus) {
            $client->status = $rawAttrStatus;
        } elseif ($rawAttrStatus !== null && ClientStatus::tryFrom((string) $rawAttrStatus) !== null) {
            $client->status = ClientStatus::from((string) $rawAttrStatus);
        } else {
            $rawStatus = strtolower((string) ($rawAttrStatus ?? ''));
            $client->status = match (true) {
                str_contains($rawStatus, 'tidak aktif')
                    || str_contains($rawStatus, 'non aktif')
                    || str_contains($rawStatus, 'non-aktif')
                    || str_contains($rawStatus, 'inactive') => null,

                str_contains($rawStatus, 'undur') || str_contains($rawStatus, 'resign') => ClientStatus::NonActive_Resign,

                str_contains($rawStatus, 'sementara') || str_contains($rawStatus, 'suspend') || str_contains($rawStatus, 'skors') => ClientStatus::NonActive_Suspended,

                str_contains($rawStatus, 'ctln') => ClientStatus::NonActive_CTLN,

                str_contains($rawStatus, 'belajar') || str_contains($rawStatus, 'study') => ClientStatus::NonActive_StudyLeave,

                str_contains($rawStatus, 'luar jabatan') || str_contains($rawStatus, 'external') => ClientStatus::NonActive_ExternalAssignment,

                str_contains($rawStatus, 'tidak memenuhi') || str_contains($rawStatus, 'requirement') => ClientStatus::NonActive_DoesntMeetRoleRequirement,

                str_contains($rawStatus, 'aktif') || str_contains($rawStatus, 'active') => ClientStatus::Active,

                default => null,
            };
        }

        if (! empty($master->pengangkatan)) {
            $rawPengangkatan = strtolower($master->pengangkatan);

            $client->assignation_type = match (true) {
                str_contains($rawPengangkatan, 'cpns') || str_contains($rawPengangkatan, 'pppk') || str_contains($rawPengangkatan, 'pertama') => 'cpns',
                str_contains($rawPengangkatan, 'inpassing') => 'inpassing',
                str_contains($rawPengangkatan, 'pdjl') => 'pdjl',
                str_contains($rawPengangkatan, 'penyetaraan') => 'penyetaraan',
                str_contains($rawPengangkatan, 'promosi') => 'promosi',
                default => null,
            };
        } else {
            $client->assignation_type = null;
        }
    }

    public static function findAgency(string $modelClass, string $instansi, string $unitKerja): ?Model
    {
        $cleanUnitKerja = self::cleanAgencyName($unitKerja);
        $cleanInstansi = self::cleanAgencyName($instansi);
        $agencies = self::agencies($modelClass);

        $unitNeedle = strtolower($cleanUnitKerja);
        $instansiNeedle = strtolower($cleanInstansi);

        $agency = $unitNeedle !== ''
            ? $agencies->first(fn (Model $agency) => strtolower((string) $agency->name) === $unitNeedle)
            : null;
        if (! $agency && $instansiNeedle !== '') {
            $agency = $agencies->first(fn (Model $agency) => strtolower((string) $agency->name) === $instansiNeedle);
        }
        if (! $agency && $unitNeedle !== '') {
            $agency = $agencies->first(fn (Model $agency) => str_contains(strtolower((string) $agency->name), $unitNeedle));
        }
        if (! $agency && $instansiNeedle !== '') {
            $agency = $agencies->first(fn (Model $agency) => str_contains(strtolower((string) $agency->name), $instansiNeedle));
        }

        return $agency;
    }

    /** @return Collection<int, Model> */
    private static function agencies(string $modelClass): Collection
    {
        return once(function () use ($modelClass) {
            $columns = ['id', 'name'];
            if ($modelClass === RegRegency::class) {
                $columns[] = 'province_id';
            }

            return $modelClass::query()->orderBy('id')->get($columns);
        });
    }

    public static function determineAgencyInfo(string $instansi, string $unitKerja): array
    {
        $rawInstansi = strtolower($instansi);
        $rawUnitKerja = strtolower($unitKerja);

        // 0. "Kantor Wilayah" check
        if (str_contains($rawInstansi, 'kantor wilayah') || str_contains($rawInstansi, 'kanwil') ||
            str_contains($rawUnitKerja, 'kantor wilayah') || str_contains($rawUnitKerja, 'kanwil')) {
            return ['central', RegDepartment::class];
        }

        // 5. "Pemerintah Daerah" check
        if (str_contains($rawInstansi, 'pemerintah daerah')) {
            if (str_contains($rawUnitKerja, 'kabupaten') || str_contains($rawUnitKerja, 'kota')) {
                return ['local_regency', RegRegency::class];
            }
            if (str_contains($rawUnitKerja, 'provinsi')) {
                return ['local_province', RegProvince::class];
            }
        }

        // 1. Kota, Kabupaten check
        if (str_contains($rawInstansi, 'kabupaten') || str_contains($rawInstansi, 'kota') || str_contains($rawInstansi, 'kab.')) {
            return ['local_regency', RegRegency::class];
        }

        // 2. Provinsi check
        if (str_contains($rawInstansi, 'provinsi') || str_contains($rawInstansi, 'prov.')) {
            return ['local_province', RegProvince::class];
        }

        // 3. RegProvince check
        if (! str_contains($rawInstansi, 'kementerian') && ! str_contains($rawInstansi, 'badan')) {
            $provinces = once(fn () => RegProvince::query()->get(['id', 'name']));
            $province = $provinces->first(fn ($p) => str_contains($rawInstansi, strtolower($p->name)));
            if ($province) {
                return ['local_province', RegProvince::class];
            }
        }

        // 4. RegDepartment check
        $needle = trim(strtolower($instansi));
        if ($needle !== '') {
            $matchesDepartment = self::agencies(RegDepartment::class)->contains(
                fn (RegDepartment $department) => str_contains(strtolower((string) $department->name), $needle)
            );
            if ($matchesDepartment) {
                return ['central', RegDepartment::class];
            }
        }

        // Default
        return ['central', RegDepartment::class];
    }

    public static function cleanAgencyName(string $name): string
    {
        // Case insensitive regex to remove common prefixes only at the beginning
        $name = preg_replace('/^pemerintah\s+daerah\s+/i', '', $name);
        $name = preg_replace('/^pemerintah\s+/i', '', $name);
        $name = preg_replace('/^pemda\s+/i', '', $name);

        // Remove "provinsi", "prov.", "kabupaten", "kab.", "kota", "kot."
        // Using \.?\s* to handle optional dots and spaces
        return trim(preg_replace('/^(provinsi|prov\.|kabupaten|kab\.|kota|kot\.)\.?\s*/i', '', $name));
    }

    public function getGenderFromNip(string $nip): ?string
    {
        if (strlen($nip) < 15) {
            return null;
        }

        $genderDigit = $nip[14];

        return match ($genderDigit) {
            '1' => 'male',
            '2' => 'female',
            default => null,
        };
    }
}
