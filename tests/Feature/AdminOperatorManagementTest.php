<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOperatorManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_operators_page_and_see_operators_and_locations(): void
    {
        $admin = User::create([
            'nama' => 'Admin Utama',
            'email' => 'admin-op-test@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $operator = User::create([
            'nama' => 'Budi Operator',
            'email' => 'budi-operator@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'operator',
            'status_akun' => 'aktif',
            'nomor_telepon' => '081234567899',
        ]);

        $location = Location::create([
            'nama_lokasi' => 'SPKLU Tugu Malioboro',
            'alamat' => 'Jl. Malioboro No. 1, Yogyakarta',
            'latitude' => -7.7828,
            'longitude' => 110.3670,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
            'operator_id' => $operator->id_user,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.operators.index'));

        $response->assertOk()
            ->assertSee('Budi Operator')
            ->assertSee('budi-operator@example.com')
            ->assertSee('SPKLU Tugu Malioboro')
            ->assertSee('id="toggleAddPassword"', false)
            ->assertSee('id="toggleResetPassword"', false)
            ->assertSee('Terenkripsi');
    }

    public function test_admin_can_create_new_operator_and_assign_location(): void
    {
        $admin = User::create([
            'nama' => 'Admin Utama',
            'email' => 'admin-create-op@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $location = Location::create([
            'nama_lokasi' => 'SPKLU Sleman City',
            'alamat' => 'Jl. Magelang KM 9',
            'latitude' => -7.7123,
            'longitude' => 110.3541,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.operators.store'), [
            'nama' => 'Siti Operator',
            'email' => 'siti-op@example.com',
            'nomor_telepon' => '08987654321',
            'password' => 'secret1234',
            'assigned_locations' => [$location->id_location],
        ]);

        $response->assertRedirect(route('admin.operators.index'));
        $response->assertSessionHas('created_credentials', function ($cred) {
            return $cred['email'] === 'siti-op@example.com'
                && $cred['password'] === 'secret1234'
                && $cred['action'] === 'dibuat';
        });
        $this->assertDatabaseHas('users', [
            'email' => 'siti-op@example.com',
            'peran' => 'operator',
        ]);

        $createdOp = User::where('email', 'siti-op@example.com')->first();
        $this->assertTrue(Hash::check('secret1234', $createdOp->password));
        $this->assertEquals($createdOp->id_user, $location->fresh()->operator_id);
    }

    public function test_admin_can_reset_operator_password_and_receives_one_time_credentials(): void
    {
        $admin = User::create([
            'nama' => 'Admin Utama',
            'email' => 'admin-reset-op@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $operator = User::create([
            'nama' => 'Operator Reset',
            'email' => 'op-reset@example.com',
            'password' => Hash::make('oldpass123'),
            'peran' => 'operator',
            'status_akun' => 'aktif',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.operators.reset-password', $operator->id_user),
            ['new_password' => 'NewPass2026!']
        );

        $response->assertRedirect(route('admin.operators.index'));
        $response->assertSessionHas('created_credentials', function ($cred) {
            return $cred['email'] === 'op-reset@example.com'
                && $cred['password'] === 'NewPass2026!'
                && $cred['action'] === 'direset';
        });
        $this->assertTrue(Hash::check('NewPass2026!', $operator->fresh()->password));
    }

    public function test_non_admin_cannot_access_operator_management(): void
    {
        $driver = User::create([
            'nama' => 'Pengemudi Biasa',
            'email' => 'driver-op-test@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $response = $this->actingAs($driver)->get(route('admin.operators.index'));
        $response->assertRedirect('/');
    }
}
