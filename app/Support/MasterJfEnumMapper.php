<?php

namespace App\Support;

use App\Enums\ClientCluster;
use App\Enums\ClientStatus;
use App\Enums\JenisKepegawaian;
use Illuminate\Support\Facades\DB;

final class MasterJfEnumMapper
{
    /** @return array<string, string> lowercase label/value → enum value */
    private static function statusMap(): array
    {
        $map = [];
        foreach (ClientStatus::cases() as $case) {
            $map[mb_strtolower($case->value)] = $case->value;
            $map[mb_strtolower($case->getLabel())] = $case->value;
        }

        return $map;
    }

    /** @return array<string, string> lowercase synonym/value → enum value */
    private static function typeMap(): array
    {
        return [
            mb_strtolower(ClientCluster::Central->value) => ClientCluster::Central->value,
            mb_strtolower(ClientCluster::Central->getLabel()) => ClientCluster::Central->value,
            'pusat' => ClientCluster::Central->value,
            mb_strtolower(ClientCluster::LocalProvince->value) => ClientCluster::LocalProvince->value,
            mb_strtolower(ClientCluster::LocalProvince->getLabel()) => ClientCluster::LocalProvince->value,
            'provinsi' => ClientCluster::LocalProvince->value,
            mb_strtolower(ClientCluster::LocalRegency->value) => ClientCluster::LocalRegency->value,
            mb_strtolower(ClientCluster::LocalRegency->getLabel()) => ClientCluster::LocalRegency->value,
            'kab/kota' => ClientCluster::LocalRegency->value,
        ];
    }

    public static function status(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return self::statusMap()[mb_strtolower(trim($raw))] ?? null;
    }

    public static function type(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return self::typeMap()[mb_strtolower(trim($raw))] ?? null;
    }

    public static function statusKepegawaian(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $trimmed = strtoupper(trim($raw));

        return JenisKepegawaian::tryFrom($trimmed)?->value;
    }

    public static function normalizeTable(): void
    {
        DB::table('master_jf')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('master_jf')->where('id', $row->id)->update([
                    'status' => self::status($row->status),
                    'type' => self::type($row->type),
                    'status_kepegawaian' => self::statusKepegawaian($row->status_kepegawaian),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
