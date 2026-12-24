<?php

namespace App\Support;

enum MasterJfImportTemplate: string
{
    case AnalisHukum = 'analis_hukum';
    case PenyuluhHukum = 'penyuluh_hukum';

    public function label(): string
    {
        return match ($this) {
            self::AnalisHukum => 'Analis Hukum (Kemen Ekraf)',
            self::PenyuluhHukum => 'Penyuluh Hukum (Database PH)',
        };
    }

    public function selectLabel(): string
    {
        return match ($this) {
            self::AnalisHukum => 'Analis Hukum',
            self::PenyuluhHukum => 'Penyuluh Hukum',
        };
    }

    public function helperText(): string
    {
        $file = match ($this) {
            self::AnalisHukum => 'Gunakan template Excel seperti Kemen Ekraf.',
            self::PenyuluhHukum => 'Gunakan template Excel seperti Database PH.',
        };

        return $file.' Format file: .xlsx atau .xls. Maksimal ukuran file 5 MB.';
    }

    public function roleId(): int
    {
        return match ($this) {
            self::AnalisHukum => 1,
            self::PenyuluhHukum => 2,
        };
    }

    /** @return list<string> */
    public function requiredHeadings(): array
    {
        return match ($this) {
            self::AnalisHukum => ['golruang', 'unit_kerja', 'instansi', 'pengangkatan'],
            self::PenyuluhHukum => ['pangkatgolongan_ruang', 'kllpnkpemda', 'unit_utama'],
        };
    }

    /** @param array<int|string, mixed> $headings */
    public function matchesHeadings(array $headings): bool
    {
        return array_diff($this->requiredHeadings(), array_map('strval', $headings)) === [];
    }
}
