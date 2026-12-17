<?php

namespace Tests\Feature;

use App\Enums\ClientCluster;
use App\Enums\ClientStatus;
use App\Enums\JenisKepegawaian;
use App\Exceptions\MasterJfImportTemplateMismatch;
use App\Imports\MasterJfImport;
use App\Models\CRole;
use App\Models\MasterJf;
use App\Models\RegGrade;
use App\Support\MasterJfImportTemplate;
use App\Support\MasterJfWorkbookImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\EnsuresMasterJfApiSchema;
use Tests\Concerns\EnsuresWilayahApiSchema;
use Tests\TestCase;

class MasterJfDecemberImportTest extends TestCase
{
    use EnsuresMasterJfApiSchema;
    use EnsuresWilayahApiSchema;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureWilayahApiSchema();
        $this->ensureMasterJfApiSchema();

        CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);
        CRole::create(['role_name' => 'Penyuluh Hukum', 'active' => true]);
    }

    public function test_december_row_stores_mapped_fields_and_ignores_provinsi_unit_utama(): void
    {
        RegGrade::create(['grade_name' => 'Penata Tk. I', 'grade_code' => 'III/d']);

        (new MasterJfImport(MasterJfImportTemplate::PenyuluhHukum))->model([
            'nama' => 'AGUSSALIM, S.H.',
            'nip' => '197708272010011002',
            'jabatan' => 'PENYULUH HUKUM AHLI MUDA',
            'provinsi' => 'ACEH',
            'kllpnkpemda' => 'PEMERINTAH DAERAH',
            'provinsi_unit_utama' => 'PEMERINTAH KABUPATEN',
            'unit_utama' => 'SEKRETARIAT DPRK ACEH SELATAN',
            'jabatan_cpns' => 'CPNS',
            'pangkatgolongan_ruang' => 'Penata Tk. I / (III/d)',
            'status' => 'PNS',
        ]);

        $row = MasterJf::query()->where('nip', '197708272010011002')->first();

        $this->assertNotNull($row);
        $this->assertSame('PEMERINTAH DAERAH', $row->instansi);
        $this->assertSame('SEKRETARIAT DPRK ACEH SELATAN', $row->unit_kerja);
        $this->assertSame('ACEH', $row->provinsi);
        $this->assertSame(ClientStatus::Active, $row->status);
        $this->assertSame(JenisKepegawaian::PNS, $row->status_kepegawaian);
        $this->assertNull($row->pengangkatan);
        $this->assertSame(ClientCluster::Central, $row->type);
        $this->assertNotNull($row->reg_grade_id);
        $this->assertSame(2, $row->c_role_id);
    }

    public function test_december_import_clears_existing_pengangkatan(): void
    {
        MasterJf::factory()->create([
            'nip' => '198310032011012006',
            'pengangkatan' => 'Inpassing',
            'nama' => 'Before',
        ]);

        (new MasterJfImport(MasterJfImportTemplate::PenyuluhHukum))->model([
            'nama' => 'Aklima, S. H. I',
            'nip' => '198310032011012006',
            'jabatan' => 'PENYULUH HUKUM AHLI PERTAMA',
            'kllpnkpemda' => 'KEMENTERIAN AGAMA',
            'unit_utama' => 'Kanwil Kementerian Agama Provinsi Aceh',
            'provinsi_unit_utama' => 'KANWIL KEMETERIAN AGAMA',
            'pangkatgolongan_ruang' => 'IX',
            'status' => 'PPPk',
        ]);

        $row = MasterJf::query()->where('nip', '198310032011012006')->first();

        $this->assertSame('Aklima, S. H. I', $row->nama);
        $this->assertNull($row->pengangkatan);
        $this->assertSame(JenisKepegawaian::PPPK, $row->status_kepegawaian);
        $this->assertNull($row->reg_grade_id);
        $this->assertSame('Kanwil Kementerian Agama Provinsi Aceh', $row->unit_kerja);
    }

    public function test_workbook_imports_only_the_first_sheet(): void
    {
        $path = $this->workbook([
            'PH_947_Desember_2026' => [
                ['NAMA', 'NIP', 'JABATAN', 'PROVINSI', 'K/L/LPNK/PEMDA', 'PROVINSI UNIT UTAMA', 'UNIT UTAMA', 'Pangkat/Golongan Ruang', 'STATUS'],
                ['AGUSSALIM, S.H.', '197708272010011002', 'PENYULUH HUKUM AHLI MUDA', 'ACEH', 'KEMENTERIAN HUKUM', 'KANTOR WILAYAH', 'Divisi Hukum', 'III/d', 'PNS'],
            ],
            'Sheet1' => [
                ['NAMA', 'NIP'],
                ['SHOULD NOT IMPORT', '999999999999999999'],
            ],
        ]);

        try {
            MasterJfWorkbookImporter::import($path, MasterJfImportTemplate::PenyuluhHukum);
        } finally {
            @unlink($path);
        }

        $this->assertNotNull(MasterJf::query()->where('nip', '197708272010011002')->first());
        $this->assertNull(MasterJf::query()->where('nip', '999999999999999999')->first());
    }

    public function test_workbook_import_does_not_query_once_per_row(): void
    {
        $dataRows = [];
        for ($i = 1; $i <= 25; $i++) {
            $dataRows[] = [
                'Nama '.$i,
                str_pad((string) (1000 + $i), 18, '0', STR_PAD_LEFT),
                'PENYULUH HUKUM AHLI MUDA',
                'ACEH',
                'KEMENTERIAN HUKUM',
                'KANTOR WILAYAH',
                'Divisi Hukum',
                'III/d',
                'PNS',
            ];
        }

        $path = $this->workbook([
            'PH' => [
                ['NAMA', 'NIP', 'JABATAN', 'PROVINSI', 'K/L/LPNK/PEMDA', 'PROVINSI UNIT UTAMA', 'UNIT UTAMA', 'Pangkat/Golongan Ruang', 'STATUS'],
                ...$dataRows,
            ],
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            MasterJfWorkbookImporter::import($path, MasterJfImportTemplate::PenyuluhHukum);
        } finally {
            @unlink($path);
        }

        $this->assertLessThan(15, count(DB::getQueryLog()));
        $this->assertSame(25, MasterJf::query()->count());
    }

    public function test_wrong_template_imports_nothing(): void
    {
        $path = $this->workbook([
            'Kemen Ekraf' => [
                ['Nama', 'NIP', 'Gol/Ruang', 'Jabatan', 'Unit Kerja', 'Instansi', 'Pengangkatan', 'Status'],
                ['Anita', '198404022018022001', 'III/c', 'Analis Hukum Ahli Muda', 'Sekretariat', 'Kementerian Ekonomi Kreatif', 'PDJL', 'Aktif'],
            ],
        ]);

        try {
            MasterJfWorkbookImporter::import($path, MasterJfImportTemplate::PenyuluhHukum);
            $this->fail('Expected a template mismatch.');
        } catch (MasterJfImportTemplateMismatch $e) {
            $this->assertSame('File tidak sesuai template Penyuluh Hukum (Database PH).', $e->getMessage());
        } finally {
            @unlink($path);
        }

        $this->assertNull(MasterJf::query()->where('nip', '198404022018022001')->first());
    }

    /** @param array<string, list<list<string|null>>> $sheets */
    private function workbook(array $sheets): string
    {
        $spreadsheet = new Spreadsheet;
        $first = true;

        foreach ($sheets as $title => $rows) {
            $sheet = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $first = false;
            $sheet->setTitle($title);

            foreach ($rows as $rowIndex => $row) {
                foreach ($row as $columnIndex => $value) {
                    $sheet->setCellValueExplicit(
                        Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 1),
                        (string) $value,
                        DataType::TYPE_STRING,
                    );
                }
            }
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jf-'.uniqid('', true).'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
