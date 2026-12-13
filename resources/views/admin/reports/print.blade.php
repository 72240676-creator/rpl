<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Laporan Transaksi SPKLU - EV Charge</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 15mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .header h1 {
            font-size: 18px;
            margin: 0 0 4px 0;
            color: #059669;
        }
        .header p {
            margin: 0;
            color: #64748b;
            font-size: 11px;
        }
        .stats-grid {
            display: flex;
            gap: 16px;
            margin-bottom: 16px;
        }
        .stat-card {
            border: 1px solid #cbd5e1;
            padding: 10px 14px;
            border-radius: 6px;
            flex: 1;
        }
        .stat-card .label {
            font-size: 10px;
            color: #64748b;
            font-weight: bold;
            text-transform: uppercase;
        }
        .stat-card .val {
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
        }
        .footer {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #64748b;
        }
        .no-print {
            margin-bottom: 16px;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" style="background: #059669; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 12px;">🖨️ Cetak / Simpan ke PDF</button>
        <button onclick="window.close()" style="background: #e2e8f0; color: #334155; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 12px; margin-left: 8px;">Tutup</button>
    </div>

    <div class="header">
        <div>
            <h1>⚡ EV CHARGE - LAPORAN KEUANGAN & OPERASIONAL</h1>
            <p>PT Sumber Jaya Rejeki • Sistem Manajemen Stasiun Pengisian Kendaraan Listrik</p>
        </div>
        <div style="text-align: right;">
            <p><strong>Dicetak pada:</strong> {{ now()->timezone('Asia/Jakarta')->format('d F Y H:i') }} WIB</p>
            <p><strong>Filter Tanggal:</strong>
                @if(!empty($startDate) && !empty($endDate))
                    {{ $startDate }} s/d {{ $endDate }}
                @elseif(!empty($startDate))
                    Mulai {{ $startDate }}
                @elseif(!empty($endDate))
                    Sampai {{ $endDate }}
                @else
                    Semua Periode
                @endif
            </p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">Total Pendapatan Terverifikasi</div>
            <div class="val" style="color: #059669;">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
        </div>
        <div class="stat-card" style="background: #fffbeb; border-color: #fde68a;">
            <div class="label" style="color: #92400e;">Dana Sedang Ditahan (Hold)</div>
            <div class="val" style="color: #d97706;">Rp {{ number_format($totalDanaDitahan ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Sesi Pengisian</div>
            <div class="val">{{ $totalPengisian }} Transaksi</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Konsumsi Energi Listrik</div>
            <div class="val" style="color: #2563eb;">{{ number_format($totalDayaKwh, 2) }} kWh</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No. Invoice</th>
                <th>Tipe</th>
                <th>Pengguna</th>
                <th>Lokasi SPKLU</th>
                <th>Daya (kWh)</th>
                <th>Metode</th>
                <th>Dana Ditahan (Keep)</th>
                <th>Nominal (Rp)</th>
                <th>Status</th>
                <th>Waktu Transaksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $idx => $trx)
            @php $keptAmount = $trx->keptAmount(); @endphp
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td style="font-family: monospace; font-weight: bold;">
                    {{ $trx->displayInvoiceNumber() }}
                </td>
                <td>{{ $trx->reportTypeLabel() }}</td>
                <td>{{ $trx->user->nama ?? $trx->chargingSession->user->nama ?? 'Pengguna' }}</td>
                <td>{{ $trx->chargingSession->charger->location->nama_lokasi ?? ($trx->type === 'topup' ? 'Isi Saldo' : '-') }}</td>
                <td>{{ $trx->chargingSession ? number_format($trx->chargingSession->energy_consumed_kwh ?? 0, 2) . ' kWh' : '-' }}</td>
                <td>{{ strtoupper($trx->type === 'topup' ? ($trx->description ?? 'Midtrans') : ($trx->payment_method ?? '-')) }}</td>
                <td style="font-weight: bold; color: {{ $keptAmount !== null ? '#b45309' : '#64748b' }};">
                    {{ $keptAmount !== null ? 'Rp ' . number_format($keptAmount, 0, ',', '.') : '-' }}
                </td>
                <td style="font-weight: bold;">Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                <td>{{ strtoupper($trx->status) }}</td>
                <td>{{ $trx->created_at ? $trx->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="11" style="text-align: center; padding: 15px;">Tidak ada transaksi pada periode yang dipilih.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div>Dokumen ini sah dihasilkan secara otomatis oleh sistem EV Charge dan dapat digunakan sebagai laporan audit keuangan.</div>
        <div>Halaman 1 dari 1</div>
    </div>

</body>
</html>
