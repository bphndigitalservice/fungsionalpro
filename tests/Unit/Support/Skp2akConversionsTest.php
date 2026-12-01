<?php

namespace Tests\Unit\Support;

use App\Support\Skp2akConversions;
use PHPUnit\Framework\TestCase;

class Skp2akConversionsTest extends TestCase
{
    public function test_normalize_strips_empty_rows_and_trims_numbers(): void
    {
        $result = Skp2akConversions::normalize([
            ['number' => '  A-1  ', 'point' => 1.5],
            ['number' => '', 'point' => null],
            ['number' => 'B-2', 'point' => 2],
            ['number' => '  ', 'point' => ''],
        ]);

        $this->assertSame([
            ['number' => 'A-1', 'point' => 1.5],
            ['number' => 'B-2', 'point' => 2.0],
        ], $result);
    }

    public function test_normalize_coerces_numeric_string_point_to_float(): void
    {
        $result = Skp2akConversions::normalize([
            ['number' => 'A', 'point' => '1.5'],
        ]);

        $this->assertCount(1, $result);
        $this->assertSame(1.5, $result[0]['point']);
        $this->assertIsFloat($result[0]['point']);
    }

    public function test_from_legacy_single_pair(): void
    {
        $this->assertSame(
            [['number' => 'PHN.1', 'point' => 3.0]],
            Skp2akConversions::fromLegacy('PHN.1', 3.0)
        );
    }

    public function test_from_legacy_comma_separated_numbers_puts_point_on_first_row_only(): void
    {
        $this->assertSame(
            [
                ['number' => 'A', 'point' => 1.25],
                ['number' => 'B', 'point' => null],
                ['number' => 'C', 'point' => null],
            ],
            Skp2akConversions::fromLegacy('A, B, C', 1.25)
        );
    }

    public function test_from_legacy_empty_returns_null(): void
    {
        $this->assertNull(Skp2akConversions::fromLegacy(null, null));
        $this->assertNull(Skp2akConversions::fromLegacy('', null));
        $this->assertNull(Skp2akConversions::fromLegacy(null, ''));
    }

    public function test_has_complete_pair_and_incomplete_row(): void
    {
        $this->assertTrue(Skp2akConversions::hasCompletePair([
            ['number' => 'A', 'point' => 1],
        ]));
        $this->assertFalse(Skp2akConversions::hasCompletePair([]));
        $this->assertTrue(Skp2akConversions::hasIncompleteRow([
            ['number' => 'A', 'point' => null],
        ]));
        $this->assertFalse(Skp2akConversions::hasIncompleteRow([
            ['number' => 'A', 'point' => 1],
            ['number' => 'B', 'point' => 2],
        ]));
    }
}