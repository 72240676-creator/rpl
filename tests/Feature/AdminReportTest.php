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

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_report_uses_datatables_for_search_sorting_and_pagination(): void
    {
        $admin = User::create([
            'nama' => 'Admin EV',
            'email' => 'admin-pagination@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        foreach (range(1, 11) as $number) {
            Transaction::create([
                'id_user' => $admin->id_user,
                'invoice_number' => 'TOPUP-PAGE-' . $number,
                'payment_method' => 'e-wallet',
                'amount' => 10000,
                'type' => 'topup',
                'description' => 'Penambahan saldo dompet.',
                'status' => 'pending',
            ]);
        }

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('id="transactionsTable"', false)
            ->assertSee('TOPUP-000011')
            ->assertDontSee('<svg', false)
            ->assertViewHas('transactions', fn ($transactions) => $transactions->count() === 11);
    }

    public function test_admin_can_export_csv_and_print_report(): void
    {
        $admin = User::create([
            'nama' => 'Admin Export',
            'email' => 'admin-export@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        Transaction::create([
            'id_user' => $admin->id_user,
            'invoice_number' => 'TOPUP-EXP-01',
            'payment_method' => 'e-wallet',
            'amount' => 50000,
            'type' => 'topup',
            'description' => 'Penambahan saldo dompet.',
            'status' => 'paid',
        ]);

        // Test Export Excel (.xlsx)
        $resExcel = $this->actingAs($admin)->get(route('admin.reports.export.excel'));
        $resExcel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $resExcel->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', $resExcel->headers->get('Content-Disposition'));

        $xlsxFile = $resExcel->getFile()->getPathname();
        $rawBytes = file_get_contents($xlsxFile);
        $this->assertTrue(str_starts_with($rawBytes, "PK\x03\x04"), 'XLSX file must start with ZIP magic bytes PK\\x03\\x04');
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($xlsxFile) === true);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $xmlContent = $zip->getFromIndex($i);
            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadXML($xmlContent), 'Invalid XML entry: ' . $zip->getNameIndex($i));
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertIsString($sheetXml);
        $this->assertStringContainsString('LAPORAN TRANSAKSI', $sheetXml);
        $this->assertStringContainsString('TOPUP-000001', $sheetXml);
        $this->assertStringContainsString('autoFilter', $sheetXml);
        $this->assertStringContainsString('SUM(', $sheetXml);

        // Test Export CSV
        $resCsv = $this->actingAs($admin)->get(route('admin.reports.export.csv'));
        $resCsv->assertOk();
        $this->assertStringContainsString('text/csv', $resCsv->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', $resCsv->headers->get('Content-Disposition'));

        // Test Print View
        $resPrint = $this->actingAs($admin)->get(route('admin.reports.print'));
        $resPrint->assertOk()
            ->assertSee('LAPORAN KEUANGAN', false)
            ->assertSee('TOPUP-000001');
    }

    public function test_excel_export_filters_rows_and_summary_by_date_range(): void
    {
        $admin = User::create([
            'nama' => 'Admin Filter Tanggal',
            'email' => 'admin-date-filter@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        // Transaksi Oktober (di luar rentang November)
        $octTrx = Transaction::create([
            'id_user' => $admin->id_user,
            'invoice_number' => 'INV-OCT-999',
            'payment_method' => 'e-wallet',
            'amount' => 15000,
            'type' => 'payment',
            'status' => 'success',
        ]);
        $octTrx->forceFill(['created_at' => Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta')->utc()])->save();

        // Transaksi November (di dalam rentang)
        $novTrx = Transaction::create([
            'id_user' => $admin->id_user,
            'invoice_number' => 'INV-NOV-777',
            'payment_method' => 'e-wallet',
            'amount' => 42000,
            'type' => 'payment',
            'status' => 'success',
        ]);
        $novTrx->forceFill(['created_at' => Carbon::create(2026, 11, 20, 14, 0, 0, 'Asia/Jakarta')->utc()])->save();

        $res = $this->actingAs($admin)->get(route('admin.reports.export.excel', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));

        $res->assertOk();
        $this->assertStringContainsString('2026-11-01_sd_2026-11-30.xlsx', $res->headers->get('Content-Disposition'));

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($res->getFile()->getPathname()) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertStringContainsString('Periode: 2026-11-01 s/d 2026-11-30', $sheetXml);
        $this->assertStringContainsString('INV-NOV-777', $sheetXml);
        $this->assertStringNotContainsString('INV-OCT-999', $sheetXml);
        $this->assertStringContainsString('<v>42000</v>', $sheetXml);
    }

    public function test_admin_can_view_transaction_and_revenue_reports(): void
    {
        $admin = User::create([
            'nama' => 'Admin EV',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $user = User::create([
            'nama' => 'Pengemudi Setia',
            'email' => 'driver-report@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $vehicle = Vehicle::create([
            'id_user' => $user->id_user,
            'merek' => 'Wuling',
            'model' => 'Air EV',
            'nomor_polisi' => 'AB 1234 CD',
            'tipe_konektor' => 'CCS2',
        ]);

        $location = Location::create([
            'nama_lokasi' => 'SPKLU Tugu Utama',
            'alamat' => 'Jl. Mangkubumi No. 1',
            'latitude' => -7.78,
            'longitude' => 110.36,
            'status' => 'aktif',
        ]);

        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'CHG-TUGU-01',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'status' => 'tersedia',
        ]);

        $session = ChargingSession::create([
            'user_id' => $user->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::now()->subMinutes(30),
            'end_time' => Carbon::now(),
            'energy_consumed_kwh' => 15.5,
            'total_cost' => 38750,
            'status' => 'paid',
        ]);

        Transaction::create([
            'session_id' => $session->id,
            'invoice_number' => 'INV-REPORT-001',
            'payment_method' => 'e-wallet',
            'amount' => 38750,
            'type' => 'payment',
            'status' => 'success',
            'paid_at' => Carbon::now(),
        ]);

        $topUp = Transaction::create([
            'id_user' => $user->id_user,
            'invoice_number' => 'TOPUP-054d8578-df26-4b21-9b6b-69be54ea83f1',
            'payment_method' => 'e-wallet',
            'amount' => 100000,
            'type' => 'topup',
            'description' => 'Penambahan saldo dompet.',
            'status' => 'success',
            'paid_at' => Carbon::now(),
        ]);
        Transaction::whereKey($topUp->id)->update([
            'created_at' => Carbon::parse('2026-11-12 18:33:00', 'UTC'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index'));

        $response->assertOk();
        $response->assertViewHas('totalPendapatan', 38750);
        $response->assertSee('Laporan Transaksi & Pendapatan SPKLU', false);
        $response->assertSee('INV-REPORT-001');
        $response->assertSee('TOPUP-' . str_pad((string) $topUp->id, 6, '0', STR_PAD_LEFT));
        $response->assertDontSee('TOPUP-054d8578-df26-4b21-9b6b-69be54ea83f1');
        $response->assertSee('Pengemudi Setia');
        $response->assertSee('SPKLU Tugu Utama');
        $response->assertSee('Isi saldo');
        $response->assertSee('Penambahan saldo dompet.');
        $response->assertSee('13 Nov 2026 01:33 WIB');
        $response->assertSee('15.50 kWh');
        $response->assertSee('38.750');
    }

    public function test_admin_report_and_excel_show_kept_amount_type_and_active_hold_summary(): void
    {
        $admin = User::create([
            'nama' => 'Admin Audit',
            'email' => 'admin-hold-audit@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $driver = User::create([
            'nama' => 'Pengemudi Prepaid',
            'email' => 'driver-hold-audit@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $vehicle = Vehicle::create([
            'id_user' => $driver->id_user,
            'merek' => 'BYD',
            'model' => 'Seal',
            'nomor_polisi' => 'AB 2026 EV',
            'tipe_konektor' => 'CCS2',
        ]);

        $location = Location::create([
            'nama_lokasi' => 'SPKLU UGM Audit',
            'alamat' => 'Bulaksumur',
            'latitude' => -7.77,
            'longitude' => 110.37,
            'status' => 'aktif',
        ]);

        $charger = Charger::create([
            'id_location' => $location->id_location,
            'device_number' => 'UGM-01',
            'connector_type' => 'CCS2',
            'max_power_kw' => 50,
            'price_per_kwh' => 2500,
            'status' => 'tersedia',
        ]);

        // Sesi 1: sudah dibayar (keep 50.000, bayar 173, refund 49.827)
        $paidSession = ChargingSession::create([
            'user_id' => $driver->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::now()->subMinutes(10),
            'end_time' => Carbon::now()->subMinutes(5),
            'energy_consumed_kwh' => 0.069,
            'reserved_amount' => 50000,
            'total_cost' => 173,
            'status' => 'paid',
        ]);

        Transaction::create([
            'id_user' => $driver->id_user,
            'session_id' => $paidSession->id,
            'invoice_number' => 'INV-' . $paidSession->id . '-20261202',
            'payment_method' => 'e-wallet',
            'amount' => 173,
            'type' => 'payment',
            'status' => 'success',
            'paid_at' => Carbon::now()->subMinutes(4),
        ]);

        Transaction::create([
            'id_user' => $driver->id_user,
            'session_id' => $paidSession->id,
            'invoice_number' => 'REFUND-' . $paidSession->id,
            'payment_method' => 'e-wallet',
            'amount' => 49827,
            'type' => 'refund',
            'status' => 'success',
            'paid_at' => Carbon::now()->subMinutes(4),
        ]);

        // Sesi 2: masih berlangsung / belum selesai bayar (HOLD-X, 75.000 pending)
        $holdSession = ChargingSession::create([
            'user_id' => $driver->id_user,
            'charger_id' => $charger->id_charger,
            'vehicle_id' => $vehicle->id_vehicle,
            'start_time' => Carbon::now()->subMinutes(2),
            'energy_consumed_kwh' => 0,
            'reserved_amount' => 75000,
            'total_cost' => 0,
            'status' => 'ongoing',
        ]);

        Transaction::create([
            'id_user' => $driver->id_user,
            'session_id' => $holdSession->id,
            'invoice_number' => 'HOLD-' . $holdSession->id,
            'payment_method' => 'e-wallet',
            'amount' => 75000,
            'type' => 'payment',
            'description' => 'Reservasi dana untuk sesi pengisian.',
            'status' => 'pending',
        ]);

        // 1. Cek tampilan web
        $response = $this->actingAs($admin)->get(route('admin.reports.index'));
        $response->assertOk()
            ->assertViewHas('totalPendapatan', 173.0)
            ->assertViewHas('totalDanaDitahan', 75000.0)
            ->assertViewHas('jumlahDanaDitahan', 1)
            ->assertSee('Dana Sedang Ditahan (Hold)')
            ->assertSee('Rp 75.000')
            ->assertSee('1 sesi menunggu penyelesaian')
            ->assertSee('Dana Ditahan (Keep)')
            ->assertSee('DANA DITAHAN')
            ->assertSee('PEMBAYARAN')
            ->assertSee('REFUND')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 173')
            ->assertSee('Rp 49.827');

        // 2. Cek Ekspor Excel
        $resExcel = $this->actingAs($admin)->get(route('admin.reports.export.excel'));
        $resExcel->assertOk();

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($resExcel->getFile()->getPathname()) === true);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadXML($zip->getFromIndex($i)), 'Invalid XML: ' . $zip->getNameIndex($i));
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertStringContainsString('Dana Ditahan (Hold)', $sheetXml);
        $this->assertStringContainsString('Dana Ditahan / Keep (Rp)', $sheetXml);
        $this->assertStringContainsString('DANA DITAHAN', $sheetXml);
        $this->assertStringContainsString('<v>50000</v>', $sheetXml);
        $this->assertStringContainsString('<v>75000</v>', $sheetXml);

        // 3. Cek Cetak Rekap
        $this->actingAs($admin)->get(route('admin.reports.print'))
            ->assertOk()
            ->assertSee('Dana Sedang Ditahan (Hold)')
            ->assertSee('Dana Ditahan (Keep)')
            ->assertSee('Rp 50.000');
    }
}
