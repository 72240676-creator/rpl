<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Location;
use App\Models\Charger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class LocationMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_access_interactive_map_and_locations_list(): void
    {
        $user = User::create([
            'nama' => 'Pengemudi Test',
            'email' => 'driver-map@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $location = Location::create([
            'nama_lokasi' => 'SPKLU Test Station',
            'alamat' => 'Jl. Pengujian No. 123, Sleman',
            'latitude' => -7.771234,
            'longitude' => 110.378910,
            'jam_operasional' => '24 Jam',
            'fasilitas' => 'Kafe, Toilet, Rest Area',
            'status' => 'aktif',
        ]);

        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'TEST-CHG-01',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'is_online' => true,
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($user)->get(route('locations.index'));

        $response->assertStatus(200);
        $response->assertSee('SPKLU Test Station');
        $response->assertSee('CCS2');
        $response->assertSee('50 kW');
        $response->assertSee('Peta Jaringan SPKLU Interaktif');
        $response->assertSee('Urutkan dari yang terdekat');
        $response->assertSee('id="gpsStatus" role="status" aria-live="polite"', false);
        $response->assertSee('data-lat="-7.771234"', false);
        $response->assertSee('data-lng="110.37891"', false);
    }

    public function test_user_can_filter_locations_by_connector_type_and_availability(): void
    {
        $user = User::create([
            'nama' => 'Pengemudi Filter',
            'email' => 'driver-filter@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $locCcs = Location::create([
            'nama_lokasi' => 'SPKLU CCS Station',
            'alamat' => 'Jl. CCS No. 1',
            'latitude' => -7.7711,
            'longitude' => 110.3781,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        Charger::create([
            'id_location' => $locCcs->id_location,
            'device_number' => 'CCS-CHG-01',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'is_online' => true,
            'status' => 'tersedia',
        ]);

        $locType2 = Location::create([
            'nama_lokasi' => 'SPKLU Type 2 Only',
            'alamat' => 'Jl. Type2 No. 2',
            'latitude' => -7.7722,
            'longitude' => 110.3792,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        Charger::create([
            'id_location' => $locType2->id_location,
            'device_number' => 'TYPE2-CHG-01',
            'connector_type' => 'Type 2',
            'max_power_kw' => 22,
            'price_per_kwh' => 2000,
            'is_online' => true,
            'status' => 'digunakan',
        ]);

        // Filter connector CCS2
        $response = $this->actingAs($user)->get(route('locations.index', ['connector_type' => 'CCS2']));
        $response->assertOk()
            ->assertSee('SPKLU CCS Station')
            ->assertDontSee('SPKLU Type 2 Only');

        // Filter availability only
        $resAvail = $this->actingAs($user)->get(route('locations.index', ['available_only' => 1]));
        $resAvail->assertOk()
            ->assertSee('SPKLU CCS Station')
            ->assertDontSee('SPKLU Type 2 Only');
    }
}
