<?php

namespace Tests\Feature\Filament;

use App\Enums\ClientCluster;
use App\Enums\PointSubmissionPeriod;
use App\Enums\PointSubmissionStatus;
use App\Enums\SystemRole;
use App\Filament\Pages\Client\Point\ClientPointCreate;
use App\Models\Client;
use App\Models\ClientPointSubmission;
use App\Models\CRole;
use App\Models\User;
use App\Support\Skp2akConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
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