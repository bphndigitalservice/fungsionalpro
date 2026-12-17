<?php

namespace App\Support;

final class MasterJfImportRowNormalizer
{
    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalize(MasterJfImportTemplate $template, array $row): array
    {
        if ($template === MasterJfImportTemplate::AnalisHukum) {
            return $row;
        }

        $kepegawaian = trim((string) ($row['status'] ?? ''));

        return [
            'nama' => $row['nama'] ?? null,
            'nip' => $row['nip'] ?? null,
            'jabatan' => $row['jabatan'] ?? null,
            'golruang' => $row['pangkatgolongan_ruang'] ?? null,
            'provinsi' => $row['provinsi'] ?? null,
            'instansi' => $row['kllpnkpemda'] ?? null,
            'unit_kerja' => $row['unit_utama'] ?? null,
            'status_kepegawaian' => $kepegawaian === '' ? null : strtoupper($kepegawaian),
            'status' => 'Aktif',
            'pengangkatan' => null,
        ];
    }
}
