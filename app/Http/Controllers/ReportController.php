<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\ChargingSession;
use App\Services\ExcelReportExporter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private function buildQuery(Request $request)
    {
        $query = Transaction::with([
            'user',
            'chargingSession.user',
            'chargingSession.charger.location'
        ]);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $transactions = $this->buildQuery($request)->latest()->get();

        $totalPendapatan = Transaction::where('type', 'payment')
            ->whereIn('status', ['paid', 'success', 'completed'])
            ->sum('amount');
        $totalPengisian  = ChargingSession::count();
        $totalDayaKwh    = ChargingSession::sum('energy_consumed_kwh') ?? 0;

        return view('admin.reports.index', compact(
            'transactions',
            'totalPendapatan',
            'totalPengisian',
            'totalDayaKwh'
        ));
    }

    public function exportExcel(Request $request, ExcelReportExporter $exporter): BinaryFileResponse
    {
        $transactions = $this->buildQuery($request)->latest()->get();

        $totalPendapatan = (float) Transaction::where('type', 'payment')
            ->whereIn('status', ['paid', 'success', 'completed'])
            ->sum('amount');
        $totalPengisian  = (int) ChargingSession::count();
        $totalDayaKwh    = (float) (ChargingSession::sum('energy_consumed_kwh') ?? 0);

        $filePath = $exporter->generateTransactionsWorkbook(
            $transactions,
            $totalPendapatan,
            $totalPengisian,
            $totalDayaKwh,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $filename = 'laporan-transaksi-spklu-' . now()->timezone('Asia/Jakarta')->format('Y-m-d_His') . '.xlsx';

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $transactions = $this->buildQuery($request)->latest()->get();
        $filename = 'laporan-transaksi-spklu-' . now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($transactions) {
            $file = fopen('php://output', 'w');
            // Instruksi pemisah kolom titik koma agar Excel regional Indonesia otomatis memecah kolom
            fwrite($file, "sep=;\r\n");

            // CSV Headers
            fputcsv($file, [
                'No. Invoice',
                'Tipe Transaksi',
                'Nama Pengguna',
                'Lokasi SPKLU',
                'Konsumsi Daya (kWh)',
                'Metode Pembayaran',
                'Nominal (Rp)',
                'Status Transaksi',
                'Tanggal & Waktu (WIB)',
            ], ';');

            foreach ($transactions as $trx) {
                $invoice = $trx->type === 'topup'
                    ? 'TOPUP-' . str_pad((string) $trx->id, 6, '0', STR_PAD_LEFT)
                    : ($trx->invoice_number ?? '#TRX-' . $trx->id);

                $userName = $trx->user->nama ?? $trx->chargingSession->user->nama ?? 'Pengguna';
                $lokasi = $trx->chargingSession->charger->location->nama_lokasi ?? ($trx->type === 'topup' ? 'Isi Saldo E-Wallet' : '-');
                $kwh = $trx->chargingSession ? number_format((float) ($trx->chargingSession->energy_consumed_kwh ?? 0), 2) : '0';
                $metode = $trx->type === 'topup' ? ($trx->description ?? 'Midtrans') : ($trx->payment_method ?? '-');
                $waktu = $trx->created_at ? $trx->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') : '-';

                fputcsv($file, [
                    $invoice,
                    strtoupper($trx->type),
                    $userName,
                    $lokasi,
                    $kwh,
                    strtoupper($metode),
                    $trx->amount,
                    strtoupper($trx->status),
                    $waktu,
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function printReport(Request $request)
    {
        $transactions = $this->buildQuery($request)->latest()->get();

        $totalPendapatan = Transaction::where('type', 'payment')
            ->whereIn('status', ['paid', 'success', 'completed'])
            ->sum('amount');
        $totalPengisian  = ChargingSession::count();
        $totalDayaKwh    = ChargingSession::sum('energy_consumed_kwh') ?? 0;

        return view('admin.reports.print', compact(
            'transactions',
            'totalPendapatan',
            'totalPengisian',
            'totalDayaKwh'
        ));
    }
}
