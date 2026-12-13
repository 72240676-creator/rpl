@extends('layouts.app')

@section('content')
<div style="max-w-7xl; width: 100%; padding: 20px;">
    <!-- Header Halaman -->
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 24px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">📊 Laporan Transaksi & Pendapatan SPKLU</h1>
        <p style="font-size: 14px; color: #64748b; margin: 0;">Rekapitulasi transaksi pengisian daya dan pendapatan sistem SPKLU.</p>
    </div>

    <!-- Ringkasan Kartu Statistik -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="font-size: 13px; color: #64748b; font-weight: 500;">Total Pendapatan</span>
            <h3 style="font-size: 22px; font-weight: 700; color: #059669; margin: 8px 0 0 0;">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</h3>
        </div>
        <div style="background: #fffbeb; padding: 20px; border-radius: 16px; border: 1px solid #fde68a;">
            <span style="font-size: 13px; color: #92400e; font-weight: 600;">Dana Sedang Ditahan (Hold)</span>
            <h3 style="font-size: 22px; font-weight: 700; color: #d97706; margin: 8px 0 0 0;">Rp {{ number_format($totalDanaDitahan ?? 0, 0, ',', '.') }}</h3>
            <p style="font-size: 11px; color: #b45309; margin: 4px 0 0 0;">{{ $jumlahDanaDitahan ?? 0 }} sesi menunggu penyelesaian</p>
        </div>
        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="font-size: 13px; color: #64748b; font-weight: 500;">Total Sesi Pengisian</span>
            <h3 style="font-size: 22px; font-weight: 700; color: #1e293b; margin: 8px 0 0 0;">{{ $totalPengisian }} Sesi</h3>
        </div>
        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="font-size: 13px; color: #64748b; font-weight: 500;">Total Daya Terpakai</span>
            <h3 style="font-size: 22px; font-weight: 700; color: #2563eb; margin: 8px 0 0 0;">{{ number_format($totalDayaKwh, 2) }} kWh</h3>
        </div>
    </div>

    <!-- Form Filter Tanggal -->
    @php
        $effectiveMaxDate = $maxDate ?? now()->timezone('Asia/Jakarta')->toDateString();
        $activeDateAlert = $dateError ?? session('error');
    @endphp
    @if (!empty($activeDateAlert))
        <div role="alert" style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 600; margin-bottom: 16px;">
            ⚠️ {{ $activeDateAlert }}
        </div>
    @endif
    <div id="reportDateWarning" role="alert" style="display: none; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 600; margin-bottom: 16px;"></div>
    <div style="background: #ffffff; padding: 16px; border-radius: 14px; border: 1px solid #e2e8f0; margin-bottom: 24px;">
        <form id="reportFilterForm" method="GET" action="{{ route('admin.reports.index') }}" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div>
                <label for="startDateInput" style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Dari Tanggal</label>
                <input id="startDateInput" type="date" name="start_date" max="{{ $effectiveMaxDate }}" value="{{ $startDate ?? request('start_date') }}" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <div>
                <label for="endDateInput" style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Sampai Tanggal</label>
                <input id="endDateInput" type="date" name="end_date" max="{{ $effectiveMaxDate }}" value="{{ $endDate ?? request('end_date') }}" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
            </div>
            <button type="submit" style="background: #059669; color: #ffffff; border: none; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Filter</button>
            <a href="{{ route('admin.reports.index') }}" style="background: #f1f5f9; color: #475569; text-decoration: none; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600;">Reset</a>
            <div style="margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap;">
                <a id="btnExportExcel"
                   data-base-url="{{ route('admin.reports.export.excel') }}"
                   href="{{ route('admin.reports.export.excel', array_filter(['start_date' => $startDate ?? request('start_date'), 'end_date' => $endDate ?? request('end_date')])) }}"
                   style="background: #059669; color: #ffffff; text-decoration: none; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                    📊 Ekspor Excel (.xlsx)
                </a>
                <a id="btnPrintReport"
                   data-base-url="{{ route('admin.reports.print') }}"
                   href="{{ route('admin.reports.print', array_filter(['start_date' => $startDate ?? request('start_date'), 'end_date' => $endDate ?? request('end_date')])) }}"
                   target="_blank"
                   style="background: #475569; color: #ffffff; text-decoration: none; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                    🖨️ Cetak Rekap
                </a>
            </div>
        </form>
        @if (!empty($startDate) || !empty($endDate))
            <div style="margin-top: 10px; font-size: 12px; color: #047857; font-weight: 600;">
                📅 Filter aktif:
                @if (!empty($startDate) && !empty($endDate))
                    {{ $startDate }} s/d {{ $endDate }}
                @elseif (!empty($startDate))
                    Mulai {{ $startDate }}
                @else
                    Sampai {{ $endDate }}
                @endif
                — Ekspor Excel &amp; Cetak Rekap akan mengikuti periode ini.
            </div>
        @endif
    </div>

    <!-- Keterangan Alur Keep & Refund -->
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 12.5px; color: #475569; line-height: 1.5;">
        💡 <strong>Keterangan Alur Dana:</strong> Pada sesi prabayar, saldo pengguna ditahan di awal pada kolom <strong>Dana Ditahan (Keep)</strong>. Setelah sesi selesai dan dibayar, biaya aktual tercatat sebagai <strong>PEMBAYARAN</strong> dan sisa saldo otomatis dikembalikan sebagai <strong>REFUND</strong>.
    </div>

    <!-- Tabel Data Laporan -->
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow-x: auto;">
        <table id="transactionsTable" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-weight: 600;">
                    <th style="padding: 12px 16px;">No. Invoice</th>
                    <th style="padding: 12px 16px;">Tipe</th>
                    <th style="padding: 12px 16px;">Pengguna</th>
                    <th style="padding: 12px 16px;">Lokasi SPKLU</th>
                    <th style="padding: 12px 16px;">Daya (kWh)</th>
                    <th style="padding: 12px 16px;">Metode</th>
                    <th style="padding: 12px 16px;">Dana Ditahan (Keep)</th>
                    <th style="padding: 12px 16px;">Nominal</th>
                    <th style="padding: 12px 16px;">Status</th>
                    <th style="padding: 12px 16px;">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $trx)
                @php
                    $category = $trx->reportCategory();
                    $typeBadgeStyle = match ($category) {
                        'topup' => 'background: #dbeafe; color: #1d4ed8;',
                        'refund' => 'background: #ede9fe; color: #6d28d9;',
                        'reward' => 'background: #fce7f3; color: #be185d;',
                        'hold' => 'background: #fef3c7; color: #b45309;',
                        default => 'background: #d1fae5; color: #047857;',
                    };
                    $keptAmount = $trx->keptAmount();
                @endphp
                <tr style="border-bottom: 1px solid #f1f5f9; color: #334155;">
                    <td style="padding: 12px 16px; font-family: monospace; font-weight: 600; color: #047857;">
                        {{ $trx->displayInvoiceNumber() }}
                    </td>
                    <td style="padding: 12px 16px; white-space: nowrap;">
                        <span style="padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; {{ $typeBadgeStyle }}">
                            {{ $trx->reportTypeLabel() }}
                        </span>
                    </td>
                    <td style="padding: 12px 16px; font-weight: 600;">
                        {{ $trx->user->nama ?? $trx->chargingSession->user->nama ?? 'Pengguna' }}
                    </td>
                    <td style="padding: 12px 16px;">
                        {{ $trx->chargingSession->charger->location->nama_lokasi ?? ($trx->type === 'topup' ? 'Isi saldo' : ($trx->type === 'reward' ? 'Tukar poin' : '-')) }}
                    </td>
                    <td data-order="{{ $trx->chargingSession ? (float) ($trx->chargingSession->energy_consumed_kwh ?? 0) : -1 }}" style="padding: 12px 16px; white-space: nowrap;">
                        {{ $trx->chargingSession ? number_format($trx->chargingSession->energy_consumed_kwh ?? 0, 2) . ' kWh' : '-' }}
                    </td>
                    <td style="padding: 12px 16px; text-transform: uppercase;">
                        {{ in_array($trx->type, ['topup', 'reward'], true) ? ($trx->description ?? 'E-Wallet') : ($trx->payment_method ?? '-') }}
                    </td>
                    <td data-order="{{ $keptAmount ?? -1 }}" style="padding: 12px 16px; font-weight: 600; white-space: nowrap; color: {{ $keptAmount !== null ? '#b45309' : '#94a3b8' }};">
                        {{ $keptAmount !== null ? 'Rp ' . number_format($keptAmount, 0, ',', '.') : '-' }}
                    </td>
                    <td data-order="{{ (float) $trx->amount }}" style="padding: 12px 16px; font-weight: 600; white-space: nowrap;">
                        Rp {{ number_format($trx->amount, 0, ',', '.') }}
                    </td>
                    <td style="padding: 12px 16px;">
                        @php
                            $status = strtolower($trx->status);
                            $badgeStyle = match($status) {
                                'paid', 'success', 'completed' => 'background: #d1fae5; color: #047857;',
                                'pending' => 'background: #fef3c7; color: #b45309;',
                                default => 'background: #fee2e2; color: #b91c1c;'
                            };
                        @endphp
                        <span style="padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; {{ $badgeStyle }}">
                            {{ strtoupper($trx->status) }}
                        </span>
                    </td>
                    <td data-order="{{ $trx->created_at?->timestamp ?? 0 }}" style="padding: 12px 16px; color: #64748b; font-size: 12px;">
                        {{ $trx->created_at ? $trx->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
    (function () {
        const filterForm = document.getElementById('reportFilterForm');
        const startInput = document.getElementById('startDateInput');
        const endInput = document.getElementById('endDateInput');
        const dateWarning = document.getElementById('reportDateWarning');
        const btnExcel = document.getElementById('btnExportExcel');
        const btnPrint = document.getElementById('btnPrintReport');
        const maxDate = '{{ $effectiveMaxDate }}';

        function validateReportDates() {
            const hasFutureStart = Boolean(startInput && startInput.value && startInput.value > maxDate);
            const hasFutureEnd = Boolean(endInput && endInput.value && endInput.value > maxDate);
            const isInvalid = hasFutureStart || hasFutureEnd;

            if (dateWarning) {
                if (isInvalid) {
                    dateWarning.textContent = '⚠️ Tanggal filter tidak boleh melebihi tanggal hari ini.';
                    dateWarning.style.display = 'block';
                } else {
                    dateWarning.textContent = '';
                    dateWarning.style.display = 'none';
                }
            }
            return !isInvalid;
        }

        function syncExportUrls() {
            validateReportDates();
            const params = new URLSearchParams();
            if (startInput && startInput.value && startInput.value <= maxDate) params.set('start_date', startInput.value);
            if (endInput && endInput.value && endInput.value <= maxDate) params.set('end_date', endInput.value);
            const qs = params.toString();

            [btnExcel, btnPrint].forEach(function (btn) {
                if (!btn) return;
                const base = btn.getAttribute('data-base-url');
                btn.setAttribute('href', qs ? base + '?' + qs : base);
            });
        }

        if (filterForm) {
            filterForm.addEventListener('submit', function (event) {
                if (!validateReportDates()) {
                    event.preventDefault();
                }
            });
        }

        if (startInput) startInput.addEventListener('change', syncExportUrls);
        if (endInput) endInput.addEventListener('change', syncExportUrls);
        syncExportUrls();
    })();
</script>
@endsection