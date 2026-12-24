<?php

namespace App\Imports;

use App\Models\MasterJf;
use App\Services\ClientMatchingService;
use App\Support\MasterJfAgencyResolver;
use App\Support\MasterJfEnumMapper;
use App\Support\MasterJfImportRowNormalizer;
use App\Support\MasterJfImportTemplate;
use App\Support\RegGradeResolver;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MasterJfImport implements ToCollection, WithHeadingRow
{
    public function __construct(
        private readonly MasterJfImportTemplate $template = MasterJfImportTemplate::AnalisHukum,
    ) {}

    public function collection(Collection $rows): void
    {
        $prepared = [];

        foreach ($rows as $row) {
            $array = $row instanceof Collection ? $row->toArray() : (array) $row;
            if (empty(array_filter($array))) {
                continue;
            }

            $prepared[] = $this->attributes($array);
        }

        $this->persist($prepared);
    }

    public function model(array $row)
    {
        if (empty(array_filter($row))) {
            return null;
        }

        $values = $this->attributes($row);

        return MasterJf::updateOrCreate(
            ['nip' => $values['nip']],
            Arr::except($values, ['nip']),
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributes(array $row): array
    {
        $row = MasterJfImportRowNormalizer::normalize($this->template, $row);

        if (empty($row['nip'])) {
            throw new Exception(
                'Import gagal: terdapat data tanpa NIP pada baris data. Periksa kembali file. Nama: '.($row['nama'] ?? '-')
            );
        }

        $instansi = $row['instansi'] ?? null;
        $unitKerja = $row['unit_kerja'] ?? $row['unit_kerjakanwil'] ?? null;
        [$type] = ClientMatchingService::determineAgencyInfo($instansi ?? '', $unitKerja ?? '');

        $jabatan = $row['jabatan'] ?? null;
        $expectedRoleId = $this->template->roleId();
        $cRoleId = null;
        if ($jabatan) {
            if (stripos($jabatan, 'Analis Hukum') !== false) {
                if ($expectedRoleId !== 1) {
                    throw new Exception(
                        'Import gagal: baris data Analis Hukum tidak sesuai dengan template '.$this->template->selectLabel().'. Nama: '.($row['nama'] ?? '-')
                    );
                }
                $cRoleId = 1;
            } elseif (stripos($jabatan, 'Penyuluh Hukum') !== false) {
                if ($expectedRoleId !== 2) {
                    throw new Exception(
                        'Import gagal: baris data Penyuluh Hukum tidak sesuai dengan template '.$this->template->selectLabel().'. Nama: '.($row['nama'] ?? '-')
                    );
                }
                $cRoleId = 2;
            }
        }

        $resolved = MasterJfAgencyResolver::resolve($instansi, $unitKerja);

        $values = [
            'nip' => $row['nip'],
            'nama' => $row['nama'] ?? null,
            'reg_grade_id' => RegGradeResolver::resolveId($row['golruang'] ?? null),
            'jabatan' => $jabatan,
            'c_role_id' => $cRoleId,
            'unit_kerja' => $unitKerja,
            'instansi' => $instansi,
            'pengangkatan' => $row['pengangkatan'] ?? null,
            'status' => MasterJfEnumMapper::status($row['status'] ?? null),
            'status_kepegawaian' => MasterJfEnumMapper::statusKepegawaian($row['status_kepegawaian'] ?? null),
            'type' => $type,
            'provinsi' => $row['provinsi'] ?? null,
        ];

        if ($resolved !== null) {
            $values['agency_type'] = $resolved['agency_type'];
            $values['agency_id'] = $resolved['agency_id'];
            $values['type'] = $resolved['type']->value;
            if (array_key_exists('province_id', $resolved)) {
                $values['province_id'] = $resolved['province_id'];
            }
        }

        return $values;
    }

    /** @param list<array<string, mixed>> $prepared */
    private function persist(array $prepared): void
    {
        if ($prepared === []) {
            return;
        }

        $byNip = [];
        foreach ($prepared as $values) {
            $byNip[(string) $values['nip']] = $values;
        }

        $existing = MasterJf::query()
            ->whereIn('nip', array_keys($byNip))
            ->get(['id', 'nip', 'c_role_id', 'agency_type', 'agency_id', 'province_id'])
            ->keyBy(fn (MasterJf $row) => (string) $row->nip);

        $expectedRoleId = $this->template->roleId();
        $payloads = [];
        foreach ($byNip as $nip => $values) {
            $current = $existing->get($nip);
            if ($current !== null && $current->c_role_id !== null && (int) $current->c_role_id !== $expectedRoleId) {
                throw new Exception("Import gagal: NIP {$nip} terdaftar pada jabatan fungsional lain.");
            }
            $payloads[] = [
                'nip' => $values['nip'],
                'nama' => $values['nama'],
                'jabatan' => $values['jabatan'],
                'c_role_id' => $values['c_role_id'],
                'reg_grade_id' => $values['reg_grade_id'],
                'unit_kerja' => $values['unit_kerja'],
                'instansi' => $values['instansi'],
                'pengangkatan' => $values['pengangkatan'],
                'status' => $values['status'],
                'status_kepegawaian' => $values['status_kepegawaian'],
                'type' => $values['type'],
                'provinsi' => $values['provinsi'],
                'agency_type' => $values['agency_type'] ?? $current?->agency_type,
                'agency_id' => $values['agency_id'] ?? $current?->agency_id,
                'province_id' => array_key_exists('province_id', $values)
                    ? $values['province_id']
                    : $current?->province_id,
            ];
        }

        DB::transaction(function () use ($payloads): void {
            foreach (array_chunk($payloads, 200) as $chunk) {
                MasterJf::query()->upsert($chunk, ['nip'], [
                    'nama',
                    'jabatan',
                    'c_role_id',
                    'reg_grade_id',
                    'unit_kerja',
                    'instansi',
                    'pengangkatan',
                    'status',
                    'status_kepegawaian',
                    'type',
                    'provinsi',
                    'agency_type',
                    'agency_id',
                    'province_id',
                ]);
            }
        });
    }
}
