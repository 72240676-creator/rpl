<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PointRedeemTest extends TestCase
{
    use RefreshDatabase;

    private function createDriverWithPoints(int $points, float $saldo = 0): User
    {
        return User::create([
            'nama' => 'Driver Poin Test',
            'email' => 'poin.driver@test.com',
            'nomor_telepon' => '081234567890',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
            'saldo' => $saldo,
            'points' => $points,
        ]);
    }

    public function test_redeem_points_deducts_database_points_adds_saldo_and_updates_page_display(): void
    {
        $driver = $this->createDriverWithPoints(21, 10000);

        $response = $this->actingAs($driver)
            ->from('/points')
            ->post('/points/redeem', ['points' => 5]);

        $response->assertRedirect('/points');
        $response->assertSessionHas('success', 'Berhasil menukarkan 5 Poin menjadi Saldo Rp 5.000!');

        $driver->refresh();
        $this->assertSame(16, (int) $driver->points);
        $this->assertEquals(15000.0, (float) $driver->saldo);

        $this->assertDatabaseHas('transactions', [
            'id_user' => $driver->id_user,
            'type' => 'reward',
            'amount' => 5000,
            'status' => 'success',
        ]);

        $page = $this->actingAs($driver)->get('/points');
        $page->assertOk();
        $page->assertSee('16');
    }

    public function test_redeem_fails_when_points_are_insufficient_without_changing_saldo_or_points(): void
    {
        $driver = $this->createDriverWithPoints(3, 10000);

        $response = $this->actingAs($driver)
            ->from('/points')
            ->post('/points/redeem', ['points' => 5]);

        $response->assertRedirect('/points');
        $response->assertSessionHas('error', 'Poin tidak cukup. Poin Anda: 3, Dibutuhkan: 5');

        $driver->refresh();
        $this->assertSame(3, (int) $driver->points);
        $this->assertEquals(10000.0, (float) $driver->saldo);
    }

    public function test_consecutive_redeems_cannot_overdraw_points(): void
    {
        $driver = $this->createDriverWithPoints(21, 0);

        $first = $this->actingAs($driver)->from('/points')->post('/points/redeem', ['points' => 20]);
        $first->assertSessionHas('success');

        $second = $this->actingAs($driver)->from('/points')->post('/points/redeem', ['points' => 5]);
        $second->assertSessionHas('error', 'Poin tidak cukup. Poin Anda: 1, Dibutuhkan: 5');

        $driver->refresh();
        $this->assertSame(1, (int) $driver->points);
        $this->assertEquals(20000.0, (float) $driver->saldo);
    }
}
