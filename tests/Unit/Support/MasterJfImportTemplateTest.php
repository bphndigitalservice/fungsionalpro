<?php

namespace Tests\Unit\Support;

use App\Support\MasterJfImportTemplate;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Tests\TestCase;

class MasterJfImportTemplateTest extends TestCase
{
    public function test_ekraf_headings_match_only_analis_hukum(): void
    {
        $headings = HeadingRowFormatter::format([
            'No.', 'Nama', 'NIP', 'Gol/Ruang', 'Jabatan', 'Unit Kerja', 'Instansi', 'Pengangkatan', 'Status',
        ]);

        $this->assertTrue(MasterJfImportTemplate::AnalisHukum->matchesHeadings($headings));
        $this->assertFalse(MasterJfImportTemplate::PenyuluhHukum->matchesHeadings($headings));
    }

    public function test_december_headings_match_only_penyuluh_hukum(): void
    {
        $headings = HeadingRowFormatter::format([
            'No', 'NAMA', 'NIP', 'JABATAN', 'PROVINSI', 'K/L/LPNK/PEMDA', 'PROVINSI UNIT UTAMA',
            'UNIT UTAMA', 'JABATAN CPNS', 'Pangkat/Golongan Ruang', 'STATUS',
        ]);

        $this->assertTrue(MasterJfImportTemplate::PenyuluhHukum->matchesHeadings($headings));
        $this->assertFalse(MasterJfImportTemplate::AnalisHukum->matchesHeadings($headings));
    }
}
