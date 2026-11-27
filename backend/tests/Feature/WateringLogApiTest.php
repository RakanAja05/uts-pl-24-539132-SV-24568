<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WateringLogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac1_dapat_mencatat_dan_melihat_riwayat_penyiraman_valid(): void
    {
        $user = User::factory()->create();
        $plant = Plant::factory()->create(['watering_interval_days' => 7]);
        Sanctum::actingAs($user);

        $wateredOn = Carbon::today()->subDays(5)->toDateString();
        $expectedNextDate = Carbon::parse($wateredOn)->addDays(7)->toDateString();

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => $wateredOn,
            'amount_ml' => 250,
            'notes' => 'Siram pagi hari',
        ])
            ->assertStatus(201)
            ->assertJsonFragment([
                'plant_id' => $plant->id,
                'user_id' => $user->id,
                'watered_on' => $wateredOn,
                'amount_ml' => 250,
                'notes' => 'Siram pagi hari',
                'next_watering_date' => $expectedNextDate,
            ]);

        $this->assertDatabaseHas('watering_logs', [
            'plant_id' => $plant->id,
            'user_id' => $user->id,
            'watered_on' => $wateredOn,
            'amount_ml' => 250,
        ]);

        $this->getJson("/api/plants/{$plant->id}/waterings")
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.watered_on', $wateredOn)
            ->assertJsonPath('0.next_watering_date', $expectedNextDate);
    }

    public function test_ac2_aturan_bisnis_penyiraman_sebelum_jeda_separuh_interval_ditolak_422(): void
    {
        $user = User::factory()->create();
        $plant = Plant::factory()->create(['watering_interval_days' => 7]);
        Sanctum::actingAs($user);

        // Interval 7 hari -> ceil(7 / 2) = 4 hari jeda minimal anti-overwatering
        $firstDate = Carbon::today()->subDays(5)->toDateString();
        $tooSoonDate = Carbon::today()->subDays(3)->toDateString();
        $validNextDate = Carbon::today()->subDays(1)->toDateString();

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => $firstDate,
            'amount_ml' => 300,
        ])->assertStatus(201);

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => $tooSoonDate,
            'amount_ml' => 200,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['watered_on']);

        $this->assertDatabaseCount('watering_logs', 1);

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => $validNextDate,
            'amount_ml' => 250,
        ])->assertStatus(201);

        $this->assertDatabaseCount('watering_logs', 2);
    }

    public function test_ac3_tanggal_masa_depan_dan_volume_air_tidak_valid_ditolak_422(): void
    {
        $user = User::factory()->create();
        $plant = Plant::factory()->create(['watering_interval_days' => 4]);
        Sanctum::actingAs($user);

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => Carbon::tomorrow()->toDateString(),
            'amount_ml' => 200,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['watered_on']);

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => Carbon::today()->toDateString(),
            'amount_ml' => 25,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount_ml']);

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => Carbon::today()->toDateString(),
            'amount_ml' => 5500,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount_ml']);

        $this->assertDatabaseCount('watering_logs', 0);
    }

    public function test_ac4_request_tanpa_token_ditolak_401_dan_tanaman_tidak_ada_ditolak_404(): void
    {
        $plant = Plant::factory()->create();

        $this->postJson("/api/plants/{$plant->id}/waterings", [
            'watered_on' => Carbon::today()->toDateString(),
            'amount_ml' => 200,
        ])->assertStatus(401);

        $this->getJson("/api/plants/{$plant->id}/waterings")
            ->assertStatus(401);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/plants/999999/waterings')->assertStatus(404);
        $this->postJson('/api/plants/999999/waterings', [
            'watered_on' => Carbon::today()->toDateString(),
            'amount_ml' => 200,
        ])->assertStatus(404);
    }
}
