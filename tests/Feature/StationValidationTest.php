<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StationValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createOperator(): User
    {
        return User::create([
            'nama' => 'Operator Uji',
            'email' => 'operator.station@test.com',
            'nomor_telepon' => '081234567891',
            'password' => Hash::make('password123'),
            'peran' => 'operator',
            'status_akun' => 'aktif',
        ]);
    }

    public function test_operator_station_store_rejects_out_of_range_coordinates_without_server_error(): void
    {
        $operator = $this->createOperator();

        $response = $this->actingAs($operator)
            ->from('/operator/stations')
            ->post('/operator/stations', [
                'nama_lokasi' => 'SPKLU Koordinat Salah',
                'alamat' => 'Jl. Malioboro, Yogyakarta',
                'latitude' => '-7.7828',
                'longitude' => '1103671',
                'jam_operasional' => '24 Jam',
                'status' => 'aktif',
                'form_mode' => 'create',
            ]);

        $response->assertRedirect('/operator/stations');
        $response->assertSessionHasErrors(['longitude']);
        $this->assertDatabaseMissing('locations', [
            'nama_lokasi' => 'SPKLU Koordinat Salah',
        ]);
    }

    public function test_operator_station_store_rejects_out_of_range_latitude_and_negative_longitude(): void
    {
        $operator = $this->createOperator();

        $response = $this->actingAs($operator)
            ->from('/operator/stations')
            ->post('/operator/stations', [
                'nama_lokasi' => 'SPKLU Koordinat Ekstrem',
                'alamat' => 'Jl. Sudirman',
                'latitude' => '95.5',
                'longitude' => '-181.2',
                'jam_operasional' => '24 Jam',
                'status' => 'aktif',
            ]);

        $response->assertRedirect('/operator/stations');
        $response->assertSessionHasErrors(['latitude', 'longitude']);
        $this->assertDatabaseMissing('locations', [
            'nama_lokasi' => 'SPKLU Koordinat Ekstrem',
        ]);
    }

    public function test_operator_station_store_and_update_succeed_with_valid_coordinates(): void
    {
        $operator = $this->createOperator();

        $storeResponse = $this->actingAs($operator)
            ->from('/operator/stations')
            ->post('/operator/stations', [
                'nama_lokasi' => 'SPKLU Valid Jogja',
                'alamat' => 'Jl. Kaliurang KM 5',
                'latitude' => '-7.7681234',
                'longitude' => '110.3765432',
                'jam_operasional' => '24 Jam',
                'fasilitas' => 'Toilet, Mushola',
                'status' => 'aktif',
            ]);

        $storeResponse->assertRedirect('/operator/stations');
        $storeResponse->assertSessionHasNoErrors();
        $storeResponse->assertSessionHas('success', 'Stasiun SPKLU berhasil ditambahkan!');

        $station = Location::where('nama_lokasi', 'SPKLU Valid Jogja')->firstOrFail();

        $badUpdate = $this->actingAs($operator)
            ->from('/operator/stations')
            ->put("/operator/stations/{$station->id_location}", [
                'nama_lokasi' => 'SPKLU Valid Jogja',
                'alamat' => 'Jl. Kaliurang KM 5',
                'latitude' => '-7.7681234',
                'longitude' => '9999',
                'jam_operasional' => '24 Jam',
                'status' => 'aktif',
            ]);

        $badUpdate->assertRedirect('/operator/stations');
        $badUpdate->assertSessionHasErrors(['longitude']);
    }

    public function test_operator_locations_route_and_charger_validate_numeric_bounds(): void
    {
        $operator = $this->createOperator();

        $locResp = $this->actingAs($operator)
            ->from('/operator/locations')
            ->post('/operator/locations', [
                'nama_lokasi' => 'SPKLU Lokasi Overflow',
                'alamat' => 'Jl. Gejayan',
                'latitude' => '-7.78',
                'longitude' => '250.5',
                'jam_operasional' => '24 Jam',
                'status' => 'aktif',
            ]);

        $locResp->assertRedirect('/operator/locations');
        $locResp->assertSessionHasErrors(['longitude']);

        $station = Location::create([
            'nama_lokasi' => 'SPKLU Charger Test',
            'alamat' => 'Jl. Solo',
            'latitude' => -7.7828,
            'longitude' => 110.3671,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);

        $chargerResp = $this->actingAs($operator)
            ->from('/operator/stations')
            ->post("/operator/stations/{$station->id_location}/chargers", [
                'device_number' => 'CHG-TEST-99',
                'connector_type' => 'CCS2',
                'max_power_kw' => '5000000',
                'price_per_kwh' => '2500',
                'is_online' => '1',
                'status' => 'tersedia',
            ]);

        $chargerResp->assertRedirect('/operator/stations');
        $chargerResp->assertSessionHasErrors(['max_power_kw']);
    }
}
