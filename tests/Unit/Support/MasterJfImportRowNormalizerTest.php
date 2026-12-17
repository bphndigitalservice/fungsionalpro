<?php

namespace Tests\Unit\Support;

use App\Support\MasterJfImportRowNormalizer;
use App\Support\MasterJfImportTemplate;
use Tests\TestCase;

class MasterJfImportRowNormalizerTest extends TestCase
{
    public function test_analis_row_keeps_ekraf_keys(): void
    {
        $row = [
            'nip' => '123',
            'nama' => 'Anita',
            'golruang' => 'III/a',
            'unit_kerja' => 'Sekretariat',
            'instansi' => 'Kementerian Ekonomi Kreatif',
            'pengangkatan' => 'PDJL',
            'status' => 'Aktif',
        ];

        $this->assertSame($row, MasterJfImportRowNormalizer::normalize(MasterJfImportTemplate::AnalisHukum, $row));
    }

    public function test_penyuluh_row_maps_december_columns(): void
    {
        $normalized = MasterJfImportRowNormalizer::normalize(MasterJfImportTemplate::PenyuluhHukum, [
            'nama' => 'AGUSSALIM, S.H.',
            'nip' => '197708272010011002',
            'jabatan' => 'PENYULUH HUKUM AHLI MUDA',
            'provinsi' => 'ACEH',
            'kllpnkpemda' => 'PEMERINTAH DAERAH',
            'provinsi_unit_utama' => 'PEMERINTAH KABUPATEN',
            'unit_utama' => 'SEKRETARIAT DPRK ACEH SELATAN',
            'jabatan_cpns' => 'CPNS',
            'pangkatgolongan_ruang' => 'Penata Tk. I / (III/d)',
            'status' => 'PPPk',
        ]);

        $this->assertSame([
            'nama' => 'AGUSSALIM, S.H.',
            'nip' => '197708272010011002',
            'jabatan' => 'PENYULUH HUKUM AHLI MUDA',
            'golruang' => 'Penata Tk. I / (III/d)',
            'provinsi' => 'ACEH',
            'instansi' => 'PEMERINTAH DAERAH',
            'unit_kerja' => 'SEKRETARIAT DPRK ACEH SELATAN',
            'status_kepegawaian' => 'PPPK',
            'status' => 'Aktif',
            'pengangkatan' => null,
        ], $normalized);
        $this->assertArrayNotHasKey('provinsi_unit_utama', $normalized);
        $this->assertArrayNotHasKey('jabatan_cpns', $normalized);
    }
}
