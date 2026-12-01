# Multiple SKP2AK Conversion Rows Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let StartFrom2023 Angka Kredit submissions store multiple Konversi SKP→AK nomor+nilai pairs in JSON via a Filament Repeater (**Tambah Konversi AK**), keeping one combined PDF and leaving Akumulasi/PAK unchanged.

**Architecture:** Add `x_skp2ak_conversions` JSON on `client_point_submissions`, cast to `array` on the model, and backfill from legacy `x_skp2ak_number` / `x_skp2ak_point` via a shared support class. Replace the single-pair form + comma disclaimer with a Repeater; normalize/strip empty rows on dehydrate; stop writing the legacy scalar columns (do not drop them).

**Tech Stack:** Laravel 12, Filament v3 Forms (Repeater), PHPUnit 11, RefreshDatabase

## Global Constraints

- Spec: `docs/superpowers/specs/2026-12-01-multi-skp2ak-conversion-rows-design.md`
- First complete pair required when `submission_type` is StartFrom2023 (`after2023`); extra rows optional; no max
- Partial extra row: if either field filled, both required; fully empty rows stripped on save
- One PDF (`x_skp2ak_file`) unchanged; no stored total of nilai
- Do not change Akumulasi SKP or PAK fields
- Do not drop `x_skp2ak_number` / `x_skp2ak_point`
- Conventional commits; PHPUnit (not Pest); commit after each task

---

## File structure

| File | Responsibility |
| --- | --- |
| `app/Support/Skp2akConversions.php` | Normalize rows, build from legacy columns, shared by migration + form |
| `database/migrations/xxxx_add_x_skp2ak_conversions_to_client_point_submissions_table.php` | Add JSON column + backfill |
| `app/Models/ClientPointSubmission.php` | Cast `x_skp2ak_conversions` to `array` |
| `app/Filament/Pages/Client/Point/ClientPointCreate.php` | Repeater UI; normalize in mutate; unset legacy keys |
| `app/Filament/Pages/Client/Point/ClientPointEdit.php` | Same mutate for update (reuses Create form schema) |
| `tests/Unit/Support/Skp2akConversionsTest.php` | Normalize + legacy backfill helpers |
| `tests/Feature/Migrations/BackfillSkp2akConversionsTest.php` | Migration backfill on DB rows |

**Do not modify:** Akumulasi/PAK field builders, `x_skp2ak_file` upload behavior (helper text may stay), verification gates.

---

### Task 1: `Skp2akConversions` support + unit tests

**Files:**
- Create: `app/Support/Skp2akConversions.php`
- Create: `tests/Unit/Support/Skp2akConversionsTest.php`

**Interfaces:**
- Produces: `Skp2akConversions::normalize(?array $rows): array` — returns `list<array{number: string, point: float|int|string|null}>` with empty rows removed; trims `number`; keeps rows that have any non-blank number or non-null/non-blank point
- Produces: `Skp2akConversions::fromLegacy(?string $number, mixed $point): ?array` — `null` if both empty; else list of `{number, point}` where comma-separated numbers become multiple rows and the single historical `$point` is attached to the **first** row only (`point` => `null` on later rows)
- Produces: `Skp2akConversions::hasCompletePair(array $normalized): bool` — true if at least one row has non-blank `number` and non-blank `point`
- Produces: `Skp2akConversions::hasIncompleteRow(array $normalized): bool` — true if any row has only number or only point filled
- Produces: `Skp2akConversions::backfillAll(): void` — updates rows where `x_skp2ak_conversions` is null from legacy columns (used by migration + Feature test)

- [ ] **Step 1: Write failing unit tests**

Create `tests/Unit/Support/Skp2akConversionsTest.php`:

```php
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
            ['number' => 'B-2', 'point' => 2],
        ], $result);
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
```

- [ ] **Step 2: Run tests — expect fail**

Run:

```bash
php artisan test --filter=Skp2akConversionsTest
```

Expected: FAIL (class `App\Support\Skp2akConversions` not found).

- [ ] **Step 3: Implement support class**

Create `app/Support/Skp2akConversions.php`:

```php
<?php

namespace App\Support;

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
                    'x_skp2ak_conversions' => $conversions === null ? null : json_encode($conversions),
                ]);
        }
    }
}
```

Add `use Illuminate\Support\Facades\DB;` at the top of the support class.

- [ ] **Step 4: Run tests — expect pass**

Run:

```bash
php artisan test --filter=Skp2akConversionsTest
```

Expected: PASS (all tests). `backfillAll` is covered in Task 2’s Feature test (needs DB).

- [ ] **Step 5: Commit**

```bash
git add app/Support/Skp2akConversions.php tests/Unit/Support/Skp2akConversionsTest.php
git commit -m "feat(support): add Skp2akConversions normalize and legacy helpers"
```

---

### Task 2: Migration, model cast, backfill feature test

**Files:**
- Create: `database/migrations/2026_12_01_000001_add_x_skp2ak_conversions_to_client_point_submissions_table.php` (use `php artisan make:migration` timestamp if preferred; keep this name intent)
- Modify: `app/Models/ClientPointSubmission.php` — add `'x_skp2ak_conversions' => 'array'` to `$casts`
- Create: `tests/Feature/Migrations/BackfillSkp2akConversionsTest.php`

**Interfaces:**
- Consumes: `Skp2akConversions::backfillAll(): void`, `Skp2akConversions::fromLegacy(...)`
- Produces: nullable JSON column `x_skp2ak_conversions` on `client_point_submissions`; existing rows backfilled via `backfillAll()`; legacy columns untouched

- [ ] **Step 1: Write failing backfill test**

Create `tests/Feature/Migrations/BackfillSkp2akConversionsTest.php`:

```php
<?php

namespace Tests\Feature\Migrations;

use App\Enums\ClientCluster;
use App\Enums\SystemRole;
use App\Models\Client;
use App\Models\CRole;
use App\Models\User;
use App\Support\Skp2akConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackfillSkp2akConversionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate(SystemRole::Client->value, 'web');
    }

    public function test_backfill_writes_json_from_legacy_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('client_point_submissions', 'x_skp2ak_conversions'));

        $clientId = $this->insertMinimalClient();

        $singleId = (string) Str::ulid();
        DB::table('client_point_submissions')->insert($this->baseSubmissionRow($singleId, $clientId, [
            'x_skp2ak_number' => 'PHN.1',
            'x_skp2ak_point' => 2.5,
            'x_skp2ak_conversions' => null,
        ]));

        $multiId = (string) Str::ulid();
        DB::table('client_point_submissions')->insert($this->baseSubmissionRow($multiId, $clientId, [
            'x_skp2ak_number' => 'A, B',
            'x_skp2ak_point' => 1.0,
            'x_skp2ak_conversions' => null,
        ]));

        $emptyId = (string) Str::ulid();
        DB::table('client_point_submissions')->insert($this->baseSubmissionRow($emptyId, $clientId, [
            'x_skp2ak_number' => null,
            'x_skp2ak_point' => null,
            'x_skp2ak_conversions' => null,
        ]));

        Skp2akConversions::backfillAll();

        $single = DB::table('client_point_submissions')->where('id', $singleId)->first();
        $this->assertSame(
            Skp2akConversions::fromLegacy('PHN.1', 2.5),
            json_decode($single->x_skp2ak_conversions, true)
        );

        $multi = DB::table('client_point_submissions')->where('id', $multiId)->first();
        $this->assertSame(
            Skp2akConversions::fromLegacy('A, B', 1.0),
            json_decode($multi->x_skp2ak_conversions, true)
        );

        $empty = DB::table('client_point_submissions')->where('id', $emptyId)->first();
        $this->assertNull($empty->x_skp2ak_conversions);
    }

    private function insertMinimalClient(): string
    {
        $user = User::factory()->create();
        $user->assignRole(SystemRole::Client->value);
        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        $client = Client::create([
            'user_id' => $user->id,
            'c_role_id' => $role->id,
            'nip' => fake()->unique()->numerify('##################'),
            'type' => ClientCluster::Central,
            'agency_type' => 'department',
            'agency_id' => 1,
        ]);

        return (string) $client->id;
    }

    private function baseSubmissionRow(string $id, string $clientId, array $overrides): array
    {
        return array_merge([
            'id' => $id,
            'client_id' => $clientId,
            'submission_type' => 'after2023',
            'pak_number' => 'PAK-1',
            'point' => 0,
            'pak_file' => 'pak.pdf',
            'status' => 'submitted',
            'is_approved' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }
}
```

If insert fails on missing NOT NULL columns from later migrations, add those keys to `baseSubmissionRow` (inspect failed SQL / `Schema::getColumnListing('client_point_submissions')`).

- [ ] **Step 2: Run test — expect fail**

Run:

```bash
php artisan test --filter=BackfillSkp2akConversionsTest
```

Expected: FAIL because `x_skp2ak_conversions` column does not exist yet.

- [ ] **Step 3: Add migration + model cast**

Migration `up()`:

```php
Schema::table('client_point_submissions', function (Blueprint $table) {
    $table->json('x_skp2ak_conversions')->nullable()->after('x_skp2ak_point');
});

\App\Support\Skp2akConversions::backfillAll();
```

Migration `down()`:

```php
Schema::table('client_point_submissions', function (Blueprint $table) {
    $table->dropColumn('x_skp2ak_conversions');
});
```

In `ClientPointSubmission` `$casts`, add:

```php
'x_skp2ak_conversions' => 'array',
```

Under RefreshDatabase the migration already backfills empty tables; the Feature test inserts legacy scalars with `x_skp2ak_conversions` null, then calls `Skp2akConversions::backfillAll()` again to verify the shared path.

- [ ] **Step 4: Run tests — expect pass**

Run:

```bash
php artisan test --filter=BackfillSkp2akConversionsTest
php artisan test --filter=Skp2akConversionsTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Models/ClientPointSubmission.php database/migrations tests/Feature/Migrations/BackfillSkp2akConversionsTest.php
git commit -m "feat(db): add and backfill x_skp2ak_conversions JSON"
```

---

### Task 3: Filament Repeater form + mutate hooks

**Files:**
- Modify: `app/Filament/Pages/Client/Point/ClientPointCreate.php` — `getSKP2AKConversionForm()`, imports, `mutateDataBeforeSubmit()`
- Modify: `app/Filament/Pages/Client/Point/ClientPointEdit.php` — `mutateDataBeforeUpdate()`
- Create: `tests/Feature/Filament/Skp2akConversionsFormTest.php`

**Interfaces:**
- Consumes: `Skp2akConversions::normalize`, `hasCompletePair`, `hasIncompleteRow`
- Produces: Form state key `x_skp2ak_conversions` (array); no longer binds `x_skp2ak_number` / `x_skp2ak_point`; Create/Edit mutate unset those legacy keys and normalize JSON

- [ ] **Step 1: Write failing form/helper integration tests**

Create `tests/Feature/Filament/Skp2akConversionsFormTest.php` focused on **mutate + model persist** and **form schema field name**, not a full PDF upload submit:

```php
<?php

namespace Tests\Feature\Filament;

use App\Enums\PointSubmissionPeriod;
use App\Enums\PointSubmissionStatus;
use App\Filament\Pages\Client\Point\ClientPointCreate;
use App\Models\Client;
use App\Models\ClientPointSubmission;
use App\Models\User;
use App\Support\Skp2akConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Skp2akConversionsFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_schema_includes_conversions_repeater_not_legacy_scalars(): void
    {
        $components = ClientPointCreate::getSKP2AKConversionForm()->getChildComponents();
        $names = collect($components)->map(fn ($c) => $c->getName())->all();

        $this->assertContains('x_skp2ak_conversions', $names);
        $this->assertNotContains('x_skp2ak_number', $names);
        $this->assertNotContains('x_skp2ak_point', $names);
        $this->assertNotContains('disclaimer', $names);
    }

    public function test_model_persists_normalized_conversions_array(): void
    {
        $client = $this->makeClient();

        $normalized = Skp2akConversions::normalize([
            ['number' => 'A-1', 'point' => 1.5],
            ['number' => '', 'point' => null],
            ['number' => 'B-2', 'point' => 2],
        ]);

        $record = ClientPointSubmission::create([
            'client_id' => $client->id,
            'submission_type' => PointSubmissionPeriod::StartFrom2023,
            'pak_number' => 'PAK-1',
            'point' => 10,
            'pak_file' => 'pak.pdf',
            'status' => PointSubmissionStatus::Submitted,
            'x_skp2ak_conversions' => $normalized,
        ]);

        $record->refresh();

        $this->assertSame($normalized, $record->x_skp2ak_conversions);
        $this->assertNull($record->x_skp2ak_number);
        $this->assertNull($record->x_skp2ak_point);
    }

    public function test_start_from_2023_validation_helpers_match_spec(): void
    {
        $this->assertFalse(Skp2akConversions::hasCompletePair(
            Skp2akConversions::normalize([['number' => '', 'point' => null]])
        ));

        $this->assertTrue(Skp2akConversions::hasIncompleteRow(
            Skp2akConversions::normalize([['number' => 'ONLY', 'point' => null]])
        ));

        $ok = Skp2akConversions::normalize([
            ['number' => 'A', 'point' => 1],
            ['number' => 'B', 'point' => 2],
        ]);
        $this->assertTrue(Skp2akConversions::hasCompletePair($ok));
        $this->assertFalse(Skp2akConversions::hasIncompleteRow($ok));
    }

    public function test_normalize_payload_unsets_legacy_keys_for_start_from_2023(): void
    {
        $data = ClientPointCreate::normalizeSkp2akConversionPayload([
            'submission_type' => PointSubmissionPeriod::StartFrom2023->value,
            'x_skp2ak_conversions' => [
                ['number' => 'A', 'point' => 1],
                ['number' => '', 'point' => null],
            ],
            'x_skp2ak_number' => 'should-go',
            'x_skp2ak_point' => 9,
        ]);

        $this->assertSame([['number' => 'A', 'point' => 1]], $data['x_skp2ak_conversions']);
        $this->assertArrayNotHasKey('x_skp2ak_number', $data);
        $this->assertArrayNotHasKey('x_skp2ak_point', $data);
    }

    private function makeClient(): Client
    {
        Role::findOrCreate(SystemRole::Client->value, 'web');
        $user = User::factory()->create();
        $user->assignRole(SystemRole::Client->value);
        $role = CRole::create(['role_name' => 'Analis Hukum', 'active' => true]);

        return Client::create([
            'user_id' => $user->id,
            'c_role_id' => $role->id,
            'nip' => fake()->unique()->numerify('##################'),
            'type' => ClientCluster::Central,
            'agency_type' => 'department',
            'agency_id' => 1,
        ]);
    }
}
```

Add missing imports (`ClientCluster`, `SystemRole`, `CRole`, `Role`). If Fieldset `getChildComponents()` / `getName()` differs in this Filament version, flatten until the repeater name is found — do not skip the assertion.
- [ ] **Step 2: Run tests — expect fail**

Run:

```bash
php artisan test --filter=Skp2akConversionsFormTest
```

Expected: FAIL on schema test (still has legacy fields) and/or cast/column if Task 2 not merged — Task 2 must be done first.

- [ ] **Step 3: Replace conversion form with Repeater**

In `ClientPointCreate.php`:

1. Add imports: `Repeater`, `Skp2akConversions`; remove unused `Placeholder` if no longer referenced.
2. Replace `getSKP2AKConversionForm()` with:

```php
public static function getSKP2AKConversionForm(): Field|Component
{
    return Fieldset::make()
        ->label('Konversi Kinerja (SKP) ke Angka Kredit')
        ->schema([
            Repeater::make('x_skp2ak_conversions')
                ->hiddenLabel()
                ->schema([
                    TextInput::make('number')
                        ->label(__('Nomor Konversi Predikat Kinerja'))
                        ->required(fn (Get $get) => filled($get('point'))),
                    TextInput::make('point')
                        ->label(__('Nilai Angka Kredit Hasil Konversi'))
                        ->numeric()
                        ->required(fn (Get $get) => filled($get('number'))),
                ])
                ->defaultItems(1)
                ->addActionLabel('Tambah Konversi AK')
                ->reorderable(false)
                ->dehydrateStateUsing(fn ($state) => Skp2akConversions::normalize(is_array($state) ? $state : []))
                ->rules([
                    fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                        if (! static::isStartFrom2023($get)) {
                            return;
                        }

                        $normalized = Skp2akConversions::normalize(is_array($value) ? $value : []);

                        if (! Skp2akConversions::hasCompletePair($normalized)) {
                            $fail('Minimal satu nomor dan nilai konversi harus diisi.');

                            return;
                        }

                        if (Skp2akConversions::hasIncompleteRow($normalized)) {
                            $fail('Setiap baris konversi harus mengisi nomor dan nilai.');
                        }
                    },
                ])
                ->required(fn (Get $get) => static::isStartFrom2023($get)),
        ])
        ->hidden(fn (Get $get) => ! static::isStartFrom2023($get));
}
```

3. Add `public static function normalizeSkp2akConversionPayload(array $data): array` on Create:

```php
public static function normalizeSkp2akConversionPayload(array $data): array
{
    $type = $data['submission_type'] ?? null;
    $isStart = $type === PointSubmissionPeriod::StartFrom2023
        || $type === PointSubmissionPeriod::StartFrom2023->value;

    $data['x_skp2ak_conversions'] = $isStart
        ? Skp2akConversions::normalize(is_array($data['x_skp2ak_conversions'] ?? null) ? $data['x_skp2ak_conversions'] : [])
        : null;

    unset($data['x_skp2ak_number'], $data['x_skp2ak_point']);

    return $data;
}
```

4. Update Create `mutateDataBeforeSubmit`:

```php
protected function mutateDataBeforeSubmit(array $data): array
{
    $data = $this->injectCurrentUser($data);
    $data = $this->setInitialSubmissionStatus($data);

    return static::normalizeSkp2akConversionPayload($data);
}
```

5. Update Edit `mutateDataBeforeUpdate` (preserve existing fields):

```php
protected function mutateDataBeforeUpdate(array $data): array
{
    $data['client_id'] = Client::current()->id;
    $data['status'] = PointSubmissionStatus::Submitted;
    $data['revised_at'] = now();

    return ClientPointCreate::normalizeSkp2akConversionPayload($data);
}
```

- [ ] **Step 4: Run tests — expect pass**

Run:

```bash
php artisan test --filter=Skp2akConversionsFormTest
php artisan test --filter=Skp2akConversionsTest
php artisan test --filter=BackfillSkp2akConversionsTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Filament/Pages/Client/Point/ClientPointCreate.php app/Filament/Pages/Client/Point/ClientPointEdit.php tests/Feature/Filament/Skp2akConversionsFormTest.php
git commit -m "feat(filament): repeater for multiple SKP2AK conversion pairs"
```

---

## Self-review (plan vs spec)

| Spec requirement | Task |
| --- | --- |
| JSON `x_skp2ak_conversions` + array cast | Task 2 |
| Backfill from legacy number/point; comma split; point on first row | Task 1 `fromLegacy` + Task 2 migration/backfill |
| Do not drop legacy columns; stop writing them | Task 2 (no drop) + Task 3 unset in mutate |
| Repeater + Tambah Konversi AK; remove comma disclaimer | Task 3 |
| First pair required StartFrom2023; extras optional; partial row invalid; empty stripped | Task 1 helpers + Task 3 rules/dehydrate |
| One PDF unchanged; Akumulasi/PAK out of scope | Task 3 does not touch those builders |
| Tests listed in spec | Tasks 1–3 |

No child table, no stored total, no file-per-row.
