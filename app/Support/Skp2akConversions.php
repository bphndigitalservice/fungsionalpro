<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Skp2akConversions
{
    /**
     * @param  array<int, array<string, mixed>>|null  $rows
     * @return list<array{number: string, point: mixed}>
     */
    public static function normalize(?array $rows): array
    {
        $out = [];

        foreach ($rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $number = trim((string) ($row['number'] ?? ''));
            $point = $row['point'] ?? null;
            if ($point === '') {
                $point = null;
            } elseif (is_string($point) && trim($point) === '') {
                $point = null;
            } elseif (is_numeric($point)) {
                $point = (float) $point;
            }

            if ($number === '' && $point === null) {
                continue;
            }

            $out[] = [
                'number' => $number,
                'point' => $point,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{number: string, point: mixed}>|null
     */
    public static function fromLegacy(?string $number, mixed $point): ?array
    {
        $raw = trim((string) ($number ?? ''));
        $pointEmpty = $point === null || $point === '';

        if ($raw === '' && $pointEmpty) {
            return null;
        }

        $numbers = $raw === ''
            ? ['']
            : array_values(array_filter(array_map('trim', explode(',', $raw)), fn (string $n) => $n !== ''));

        if ($numbers === []) {
            $numbers = [''];
        }

        $rows = [];
        foreach ($numbers as $index => $n) {
            $rows[] = [
                'number' => $n,
                'point' => $index === 0 ? ($pointEmpty ? null : $point) : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array{number: string, point: mixed}>  $normalized
     */
    public static function hasCompletePair(array $normalized): bool
    {
        foreach ($normalized as $row) {
            if ($row['number'] !== '' && $row['point'] !== null && $row['point'] !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{number: string, point: mixed}>  $normalized
     */
    public static function hasIncompleteRow(array $normalized): bool
    {
        foreach ($normalized as $row) {
            $hasNumber = $row['number'] !== '';
            $hasPoint = $row['point'] !== null && $row['point'] !== '';
            if ($hasNumber xor $hasPoint) {
                return true;
            }
        }

        return false;
    }

    public static function backfillAll(): void
    {
        foreach (DB::table('client_point_submissions')->orderBy('id')->cursor() as $row) {
            if ($row->x_skp2ak_conversions !== null) {
                continue;
            }

            $conversions = self::fromLegacy($row->x_skp2ak_number, $row->x_skp2ak_point);

            DB::table('client_point_submissions')
                ->where('id', $row->id)
                ->update([
                    'x_skp2ak_conversions' => $conversions === null ? null : json_encode($conversions, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                ]);
        }
    }
}