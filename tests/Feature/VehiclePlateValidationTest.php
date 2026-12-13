<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VehiclePlateValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createDriver(): User
    {
        return User::create([
            'nama' => 'Driver Plat Test',
            'email' => 'plat.driver@test.com',
            'nomor_telepon' => '081234567890',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);
    }

    public function test_store_vehicle_rejects_invalid_plate_formats(): void
    {
        $driver = $this->createDriver();

        $invalidPlates = [
            'ssssssssssssss',
            '123456',
            'ABC 1234 CD',
            'AB 12345 CD',
            'AB 1234 ABCD',
            'AB 0000 CD',
            'AB-1234-CD',
        ];

        foreach ($invalidPlates as $plate) {
            $response = $this->actingAs($driver)
                ->from('/profile')
                ->post('/profile/vehicle', [
                    'merek' => 'Wuling',
                    'model' => 'Air EV',
                    'nomor_polisi' => $plate,
                    'tipe_konektor' => 'Type 2 (AC)',
                    'battery_capacity_kwh' => 26.7,
                ]);

            $response->assertRedirect('/profile');
            $response->assertSessionHasErrors(['nomor_polisi']);
        }

        $this->assertSame(0, Vehicle::count());
    }

    public function test_store_and_update_vehicle_accept_and_normalize_valid_indonesian_plates(): void
    {
        $driver = $this->createDriver();

        $storeResp = $this->actingAs($driver)
            ->from('/profile')
            ->post('/profile/vehicle', [
                'merek' => 'Hyundai',
                'model' => 'Ioniq 5',
                'nomor_polisi' => '  ab   1234  cd  ',
                'tipe_konektor' => 'CCS 2 (DC)',
                'battery_capacity_kwh' => 72.6,
            ]);

        $storeResp->assertRedirect('/profile');
        $storeResp->assertSessionHasNoErrors();

        $vehicle = Vehicle::firstOrFail();
        $this->assertSame('AB 1234 CD', $vehicle->nomor_polisi);

        $badUpdate = $this->actingAs($driver)
            ->from('/profile')
            ->put(route('vehicles.update', $vehicle->id_vehicle), [
                'merek' => 'Hyundai',
                'model' => 'Ioniq 5',
                'nomor_polisi' => 'zzzzzzzz',
                'tipe_konektor' => 'CCS 2 (DC)',
                'battery_capacity_kwh' => 72.6,
            ]);

        $badUpdate->assertRedirect('/profile');
        $badUpdate->assertSessionHasErrors(['nomor_polisi']);

        $goodUpdate = $this->actingAs($driver)
            ->from('/profile')
            ->put(route('vehicles.update', $vehicle->id_vehicle), [
                'merek' => 'Hyundai',
                'model' => 'Ioniq 5',
                'nomor_polisi' => 'b 1 ev',
                'tipe_konektor' => 'CCS 2 (DC)',
                'battery_capacity_kwh' => 72.6,
            ]);

        $goodUpdate->assertRedirect('/profile');
        $goodUpdate->assertSessionHasNoErrors();
        $this->assertSame('B 1 EV', $vehicle->fresh()->nomor_polisi);
    }
}
