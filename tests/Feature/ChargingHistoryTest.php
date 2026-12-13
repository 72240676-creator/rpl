<?php

namespace Tests\Feature;

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChargingHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_shows_charging_usage_expense_and_payment_details(): void
    {
        $user = User::create([
            'nama' => 'Pengemudi',
            'email' => 'driver@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Sudirman',
            'alamat' => 'Jl. Sudirman',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'CH-001',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'status' => 'tersedia',
        ]);
        $vehicle = Vehicle::create([
            'id_user' => $user->id_user,
            'merek' => 'Hyundai',
            'model' => 'Ioniq 5',
            'nomor_polisi' => 'B 1234 EV',
            'tipe_konektor' => 'CCS2',
        ]);
        $session = ChargingSession::create([
            'user_id' => $user->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::parse('2026-10-28 07:00:00'),
            'end_time' => Carbon::parse('2026-10-28 07:30:00'),
            'energy_consumed_kwh' => 1.25,
            'total_cost' => 3125,
            'status' => 'paid',
        ]);
        Transaction::create([
            'session_id' => $session->id,
            'invoice_number' => 'INV-TEST-001',
            'payment_method' => 'e-wallet',
            'amount' => 3125,
            'type' => 'payment',
            'status' => 'success',
            'paid_at' => Carbon::parse('2026-10-28 07:31:00'),
        ]);

        $response = $this->actingAs($user)->get(route('charging.history'));

        $response->assertOk()
            ->assertDontSee('history-clock')
            ->assertDontSee('WIB')
            ->assertSee('SPKLU Sudirman')
            ->assertSee('CH-001')
            ->assertSee('1,250 kWh')
            ->assertSee('Rp 2.500 / kWh')
            ->assertSee('00:30:00')
            ->assertSee('28 October 2026, 14:00')
            ->assertSee('14:00:00')
            ->assertSee('14:30:00')
            ->assertSee('28/10/2026 14:31')
            ->assertSee('Rp 3.125')
            ->assertSee('INV-TEST-001')
            ->assertSee('Lihat invoice');
    }

    public function test_invoice_pdf_downloads_successfully(): void
    {
        $user = User::create([
            'nama' => 'Pengemudi Test',
            'email' => 'driver2@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Sudirman',
            'alamat' => 'Jl. Sudirman',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'CH-001',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'status' => 'tersedia',
        ]);
        $vehicle = Vehicle::create([
            'id_user' => $user->id_user,
            'merek' => 'Hyundai',
            'model' => 'Ioniq 5',
            'nomor_polisi' => 'B 1234 EV',
            'tipe_konektor' => 'CCS2',
            'current_battery_soc' => 80,
        ]);
        $session = ChargingSession::create([
            'user_id' => $user->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::parse('2026-10-28 07:00:00'),
            'end_time' => Carbon::parse('2026-10-28 07:30:00'),
            'energy_consumed_kwh' => 1.25,
            'total_cost' => 3125,
            'status' => 'paid',
            'start_battery_soc' => 50,
            'end_battery_soc' => 80,
        ]);
        Transaction::create([
            'session_id' => $session->id,
            'invoice_number' => 'INV-TEST-002',
            'payment_method' => 'e-wallet',
            'amount' => 3125,
            'type' => 'payment',
            'status' => 'success',
            'paid_at' => Carbon::parse('2026-10-28 07:31:00'),
        ]);

        $response = $this->actingAs($user)->get("/charging/{$session->id}/invoice/pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_pending_session_shows_pay_button_filter_tabs_and_dashboard_reminder(): void
    {
        $user = User::create([
            'nama' => 'Pengemudi Pending',
            'email' => 'driver-pending@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
            'saldo' => 100000,
        ]);
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Tugu',
            'alamat' => 'Jl. Margo Utomo',
            'latitude' => -7.7828,
            'longitude' => 110.3670,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'TUGU-02',
            'connector_type' => 'Type 2',
            'max_power_kw' => 22,
            'price_per_kwh' => 2000,
            'is_online' => true,
            'status' => 'tersedia',
        ]);
        $vehicle = Vehicle::create([
            'id_user' => $user->id_user,
            'merek' => 'Wuling',
            'model' => 'Air EV',
            'nomor_polisi' => 'AB 1234 EV',
            'tipe_konektor' => 'Type 2',
        ]);

        $pendingSession = ChargingSession::create([
            'user_id' => $user->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::parse('2026-11-25 08:30:24'),
            'end_time' => Carbon::parse('2026-11-25 08:30:29'),
            'energy_consumed_kwh' => 0.014,
            'reserved_amount' => 50000,
            'total_cost' => 28,
            'status' => 'completed',
        ]);

        $paidSession = ChargingSession::create([
            'user_id' => $user->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::parse('2026-11-24 08:00:00'),
            'end_time' => Carbon::parse('2026-11-24 08:30:00'),
            'energy_consumed_kwh' => 1.5,
            'reserved_amount' => 50000,
            'total_cost' => 3000,
            'status' => 'paid',
        ]);
        Transaction::create([
            'id_user' => $user->id_user,
            'session_id' => $paidSession->id,
            'invoice_number' => 'INV-PAID-001',
            'payment_method' => 'e-wallet',
            'amount' => 3000,
            'type' => 'payment',
            'status' => 'success',
            'paid_at' => Carbon::parse('2026-11-24 08:31:00'),
        ]);

        // 1. Halaman riwayat filter pending hanya tampilkan sesi pending + tombol bayar + estimasi refund
        $this->actingAs($user)->get(route('charging.history', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Sesi Charging #' . $pendingSession->user_sequence_number)
            ->assertDontSee('Sesi Charging #' . $paidSession->user_sequence_number)
            ->assertSee('Selesaikan Pembayaran')
            ->assertSee(route('charging.payment.view', $pendingSession->id), false)
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 49.972');

        // 2. Halaman riwayat filter paid hanya tampilkan sesi lunas
        $this->actingAs($user)->get(route('charging.history', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('Sesi Charging #' . $paidSession->user_sequence_number)
            ->assertDontSee('Sesi Charging #' . $pendingSession->user_sequence_number);

        // 3. Dashboard pengemudi menampilkan banner pengingat pembayaran tertunda
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('menunggu penyelesaian pembayaran')
            ->assertSee('Selesaikan Sekarang')
            ->assertSee(route('charging.payment.view', $pendingSession->id), false);
    }

    public function test_charging_session_numbers_are_sequential_per_user_account(): void
    {
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Isolasi Urutan',
            'alamat' => 'Jl. Sudirman',
            'latitude' => -7.7828,
            'longitude' => 110.3670,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'SEQ-01',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'is_online' => true,
            'status' => 'tersedia',
        ]);

        $userB = User::create([
            'nama' => 'Pengemudi B',
            'email' => 'driver-b@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
            'saldo' => 200000,
        ]);
        $vehicleB = Vehicle::create([
            'id_user' => $userB->id_user,
            'merek' => 'Hyundai',
            'model' => 'Ioniq 5',
            'nomor_polisi' => 'B 1001 BB',
            'tipe_konektor' => 'CCS 2 (DC)',
        ]);

        $userA = User::create([
            'nama' => 'Pengemudi A',
            'email' => 'driver-a@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
            'saldo' => 200000,
        ]);
        $vehicleA = Vehicle::create([
            'id_user' => $userA->id_user,
            'merek' => 'Wuling',
            'model' => 'Binguo EV',
            'nomor_polisi' => 'AB 2002 AA',
            'tipe_konektor' => 'CCS 2 (DC)',
        ]);

        // Akun B mengisi 3 kali terlebih dahulu -> urutan B: #1, #2, #3
        for ($i = 1; $i <= 3; $i++) {
            $sB = ChargingSession::create([
                'user_id' => $userB->id_user,
                'charger_id' => $charger->id_charger,
                'vehicle_id' => $vehicleB->id_vehicle,
                'start_time' => Carbon::parse("2026-12-09 08:0{$i}:00"),
                'end_time' => Carbon::parse("2026-12-09 08:0{$i}:30"),
                'energy_consumed_kwh' => 1.0,
                'total_cost' => 2500,
                'status' => 'paid',
            ]);
            $this->assertSame($i, $sB->user_session_number);
        }

        // Akun A mengisi pertama kali -> global id = 4, namun nomor urutan akun A HARUS #1
        $sA1 = ChargingSession::create([
            'user_id' => $userA->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicleA->id_vehicle,
            'start_time' => Carbon::parse('2026-12-09 09:00:00'),
            'end_time' => Carbon::parse('2026-12-09 09:05:00'),
            'energy_consumed_kwh' => 1.0,
            'reserved_amount' => 50000,
            'total_cost' => 2500,
            'status' => 'completed',
        ]);
        $this->assertSame(1, $sA1->user_session_number);
        $this->assertGreaterThan(1, $sA1->id);

        // Akun B mengisi ke-4 -> nomor urutan akun B HARUS #4 (tidak terpengaruh sesi akun A)
        $sB4 = ChargingSession::create([
            'user_id' => $userB->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicleB->id_vehicle,
            'start_time' => Carbon::parse('2026-12-09 09:10:00'),
            'end_time' => Carbon::parse('2026-12-09 09:15:00'),
            'energy_consumed_kwh' => 1.0,
            'total_cost' => 2500,
            'status' => 'paid',
        ]);
        $this->assertSame(4, $sB4->user_session_number);

        // Akun A mengisi ke-2 -> nomor urutan akun A HARUS #2
        $sA2 = ChargingSession::create([
            'user_id' => $userA->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicleA->id_vehicle,
            'start_time' => Carbon::parse('2026-12-09 09:20:00'),
            'end_time' => Carbon::parse('2026-12-09 09:25:00'),
            'energy_consumed_kwh' => 2.0,
            'total_cost' => 5000,
            'status' => 'paid',
        ]);
        Transaction::create([
            'id_user' => $userA->id_user,
            'session_id' => $sA2->id,
            'invoice_number' => 'INV-A2-001',
            'payment_method' => 'e-wallet',
            'amount' => 5000,
            'type' => 'payment',
            'status' => 'success',
            'paid_at' => Carbon::parse('2026-12-09 09:26:00'),
        ]);
        $this->assertSame(2, $sA2->user_session_number);

        $this->actingAs($userA)->get(route('charging.history'))
            ->assertOk()
            ->assertSee('Sesi Charging #1')
            ->assertSee('Sesi Charging #2')
            ->assertDontSee('Sesi Charging #' . $sA1->id)
            ->assertDontSee('Sesi Charging #' . $sA2->id);

        $this->actingAs($userA)->get(route('charging.payment.view', $sA1->id))
            ->assertOk()
            ->assertSee('Rincian Sesi Pengisian #1');

        $this->actingAs($userA)->get(route('charging.invoice', $sA2->id))
            ->assertOk()
            ->assertSee('Sesi #2');

        $this->actingAs($userA)->get(route('charging.invoice.pdf', $sA2->id))
            ->assertOk();
    }
}
