<?php

namespace Tests\Feature;

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\LaporanPengguna;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TestingFeedbackFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'pengemudi', array $overrides = []): User
    {
        return User::create(array_merge([
            'nama' => ucfirst($role) . ' Test',
            'email' => $role . '-' . uniqid() . '@example.com',
            'nomor_telepon' => '081234567890',
            'password' => Hash::make('password123'),
            'peran' => $role,
            'status_akun' => 'aktif',
            'saldo' => 100000,
            'points' => 20,
        ], $overrides));
    }

    public function test_forgot_password_preserves_login_email_and_query_parameter(): void
    {
        $user = $this->createUser('pengemudi', ['email' => 'carryover@example.com']);

        $loginFail = $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong_password',
        ]);

        $loginFail->assertRedirect(route('login'));
        $loginFail->assertSessionHasInput('email', $user->email);

        $this->get(route('password.request', ['email' => $user->email]))
            ->assertOk()
            ->assertSee('value="' . $user->email . '"', false);
    }

    public function test_driver_cannot_logout_or_navigate_away_while_charging_is_ongoing_or_unpaid(): void
    {
        $driver = $this->createUser('pengemudi', ['saldo' => 100000]);
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Kunci Sesi',
            'alamat' => 'Jl. Malioboro',
            'latitude' => -7.79,
            'longitude' => 110.36,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'LOCK-01',
            'connector_type' => 'CCS 2 (DC)',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'status' => 'sedang_mengisi',
            'is_online' => true,
        ]);
        $vehicle = Vehicle::create([
            'id_user' => $driver->id_user,
            'merek' => 'Hyundai',
            'model' => 'Ioniq 5',
            'nomor_polisi' => 'AB 1234 CD',
            'tipe_konektor' => 'CCS 2 (DC)',
            'battery_capacity_kwh' => 72.6,
        ]);

        $session = ChargingSession::create([
            'user_id' => $driver->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => now()->subMinutes(5),
            'reserved_amount' => 50000,
            'energy_consumed_kwh' => 0,
            'total_cost' => 0,
            'status' => 'ongoing',
        ]);
        Transaction::create([
            'id_user' => $driver->id_user,
            'session_id' => $session->id,
            'invoice_number' => 'HOLD-' . $session->id,
            'payment_method' => 'e-wallet',
            'amount' => 50000,
            'type' => 'payment',
            'status' => 'pending',
        ]);

        // 1. Saat ongoing, coba keluar & pindah halaman harus ditolak ke sesi charging
        $this->actingAs($driver)->post('/logout')
            ->assertRedirect(route('charging.session', $session->id))
            ->assertSessionHas('error');
        $this->assertAuthenticatedAs($driver);

        $this->actingAs($driver)->get(route('dashboard'))
            ->assertRedirect(route('charging.session', $session->id))
            ->assertSessionHas('error');

        $this->actingAs($driver)->get(route('scan.charge'))
            ->assertRedirect(route('charging.session', $session->id))
            ->assertSessionHas('error');

        // 2. Stop sesi -> belum dibayar: logout tetap ditolak ke halaman review pembayaran
        $this->actingAs($driver)->post(route('charging.stop', $session->id), [
            'energy_consumed_kwh' => 4,
            'total_cost' => 10000,
        ])->assertRedirect(route('charging.payment.view', $session->id));

        $this->actingAs($driver)->post('/logout')
            ->assertRedirect(route('charging.payment.view', $session->id))
            ->assertSessionHas('error');
        $this->assertAuthenticatedAs($driver);

        // 3. Setelah dibayar -> logout diizinkan
        $this->actingAs($driver)->post(route('charging.pay', $session->id))
            ->assertRedirect(route('charging.invoice', $session->id));

        $this->actingAs($driver)->post('/logout')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_can_update_forwarded_report_status_and_notify_driver(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $driver = $this->createUser('pengemudi');
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Eskalasi',
            'alamat' => 'Jl. Kaliurang',
            'latitude' => -7.75,
            'longitude' => 110.38,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);

        $forwardedReport = LaporanPengguna::create([
            'id_user' => $driver->id_user,
            'id_location' => $location->id_location,
            'jenis_masalah' => 'Konektor Rusak Berat',
            'deskripsi' => 'Pin konektor patah dan butuh penggantian.',
            'status' => 'menunggu',
            'diteruskan_ke_admin' => true,
            'operator_id' => $operator->id_user,
        ]);

        $unforwardedReport = LaporanPengguna::create([
            'id_user' => $driver->id_user,
            'id_location' => $location->id_location,
            'jenis_masalah' => 'Laporan Lokal Operator',
            'deskripsi' => 'Belum diteruskan.',
            'status' => 'menunggu',
            'diteruskan_ke_admin' => false,
        ]);

        // Laporan yang belum diteruskan ke admin tidak bisa dimodifikasi via endpoint admin
        $this->actingAs($admin)
            ->put(route('admin.reports.users.status.update', $unforwardedReport->id_laporan), ['status' => 'selesai'])
            ->assertNotFound();

        // Dashboard admin menampilkan aksi status dan perhatian = 1
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="admin-attention-chargers" style="display:block;color:#ea580c;">1<', false)
            ->assertSee(route('admin.reports.users.status.update', $forwardedReport->id_laporan), false)
            ->assertSee('Tandai selesai');

        $this->actingAs($admin)
            ->put(route('admin.reports.users.status.update', $forwardedReport->id_laporan), [
                'status' => 'selesai',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame('selesai', $forwardedReport->fresh()->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->id_user,
            'title' => 'Laporan Pengaduan Selesai',
        ]);

        // Attention total kembali ke 0
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="admin-attention-chargers" style="display:block;color:#ea580c;">0<', false);
    }

    public function test_profile_phone_validation_and_plate_ui_without_long_static_helper(): void
    {
        $driver = $this->createUser('pengemudi');

        $view = $this->actingAs($driver)->get('/profile');
        $view->assertOk()
            ->assertDontSee('Aturan penulisan:')
            ->assertDontSee('Format: 1–2 huruf, spasi, 1–4 angka, opsional spasi')
            ->assertSee('id="add_plate_warning"', false)
            ->assertSee('id="edit_plate_warning"', false);

        // Telepon tidak valid ditolak
        $this->actingAs($driver)
            ->from('/profile')
            ->put(route('profile.update'), [
                'nama' => 'Driver Updated',
                'nomor_telepon' => 'abc123',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('nomor_telepon');

        // Telepon dengan strip dinormalisasi dan diterima
        $this->actingAs($driver)
            ->from('/profile')
            ->put(route('profile.update'), [
                'nama' => 'Driver Updated',
                'nomor_telepon' => '0812-3456-7890',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertSame('081234567890', $driver->fresh()->nomor_telepon);
    }

    public function test_admin_reports_rejects_future_dates_on_view_and_exports(): void
    {
        $admin = $this->createUser('admin');
        $today = now('Asia/Jakarta')->toDateString();
        $futureDate = Carbon::parse($today, 'Asia/Jakarta')->addDays(5)->toDateString();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['end_date' => $futureDate]))
            ->assertOk()
            ->assertSee('max="' . $today . '"', false)
            ->assertSee('Tanggal filter tidak boleh melebihi tanggal hari ini')
            ->assertDontSee('Filter aktif:');

        foreach (['admin.reports.export.excel', 'admin.reports.export.csv', 'admin.reports.print'] as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName, ['start_date' => $futureDate]))
                ->assertRedirect(route('admin.reports.index'))
                ->assertSessionHas('error');
        }
    }

    public function test_financial_and_complaint_events_notify_users_and_appear_in_mutasi_keuangan(): void
    {
        $operator = $this->createUser('operator');
        $driver = $this->createUser('pengemudi', [
            'saldo' => 100000,
            'points' => 10,
        ]);
        $location = Location::create([
            'nama_lokasi' => 'SPKLU Lengkap',
            'alamat' => 'Jl. Sudirman',
            'latitude' => -7.78,
            'longitude' => 110.37,
            'jam_operasional' => '24 Jam',
            'status' => 'aktif',
        ]);
        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'FIN-01',
            'connector_type' => 'CCS 2 (DC)',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'status' => 'tersedia',
            'is_online' => true,
        ]);
        $vehicle = Vehicle::create([
            'id_user' => $driver->id_user,
            'merek' => 'Wuling',
            'model' => 'BinguoEV',
            'nomor_polisi' => 'AB 8888 XY',
            'tipe_konektor' => 'CCS 2 (DC)',
            'battery_capacity_kwh' => 37.9,
        ]);

        // Dashboard menampilkan kapasitas baterai & jumlah kendaraan terdaftar
        $this->actingAs($driver)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('(1 terdaftar)')
            ->assertSee('37,9 kWh');

        // 1. Top up
        $this->actingAs($driver)->post(route('topup.store'), [
            'nominal' => 50000,
            'topup_reference' => '11111111-2222-4333-8444-555555555555',
        ])->assertRedirect(route('topup.index'));

        // 2. Redeem point
        $this->actingAs($driver)->post(route('points.redeem'), [
            'points' => 5,
        ])->assertRedirect();

        // 3. Submit complaint
        $this->actingAs($driver)->post(route('laporan-pengguna.store'), [
            'id_location' => $location->id_location,
            'id_charger' => $charger->id_charger,
            'jenis_masalah' => 'Layar charger redup',
            'deskripsi' => 'Layar agak sulit dibaca di siang hari.',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->id_user,
            'title' => 'Top-Up Saldo Berhasil',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->id_user,
            'title' => 'Penukaran Poin Berhasil',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->id_user,
            'title' => 'Laporan Pengaduan Terkirim',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $operator->id_user,
            'title' => 'Laporan Pengaduan Baru',
        ]);

        // 4. Prepaid session start -> stop -> pay
        $this->actingAs($driver)->post(route('charging.start'), [
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'reserved_amount' => 50000,
        ]);
        $session = ChargingSession::where('user_id', $driver->id_user)->firstOrFail();

        $this->actingAs($driver)->post(route('charging.stop', $session->id), [
            'energy_consumed_kwh' => 2,
            'total_cost' => 5000,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->id_user,
            'title' => 'Sesi Charging Selesai - Menunggu Pembayaran',
        ]);

        $this->actingAs($driver)->post(route('charging.pay', $session->id));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $driver->id_user,
            'title' => 'Pembayaran Charging Berhasil',
        ]);

        // 5. Mutasi keuangan di /riwayat menampilkan seluruh transaksi tanpa kata WIB
        $this->actingAs($driver)->get(route('charging.history', ['status' => 'transaksi']))
            ->assertOk()
            ->assertSee('Mutasi Keuangan')
            ->assertSee('TOP UP')
            ->assertSee('TUKAR POIN')
            ->assertSee('REFUND')
            ->assertSee('PEMBAYARAN')
            ->assertDontSee('WIB');

        // 6. Halaman notifikasi memiliki penomoran per akun
        $this->actingAs($driver)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('#1')
            ->assertSee('#5');
    }
}
