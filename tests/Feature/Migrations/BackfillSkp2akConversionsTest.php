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