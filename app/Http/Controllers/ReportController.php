<?php

namespace App\Http\Controllers;

use App\Models\ChargingSession;
use App\Models\Transaction;
use App\Services\ExcelReportExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Ambil rentang waktu filter (WIB dikonversi ke UTC sesuai penyimpanan database).
     *
     * @return array{start: ?Carbon, end: ?Carbon, start_date: ?string, end_date: ?string, max_date: string, date_error: ?string}
     */
    private function resolveDateFilter(Request $request): array
    {
        $todayWib = now()->timezone('Asia/Jakarta')->toDateString();
        $startDate = $request->filled('start_date') ? trim((string) $request->input('start_date')) : null;
        $endDate = $request->filled('end_date') ? trim((string) $request->input('end_date')) : null;
        $dateError = null;

        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = null;
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = null;
        }

        if (($startDate && $startDate > $todayWib) || ($endDate && $endDate > $todayWib)) {
            $formattedToday = Carbon::createFromFormat('Y-m-d', $todayWib, 'Asia/Jakarta')->format('d M Y');
            $dateError = "Tanggal filter tidak boleh melebihi tanggal hari ini ({$formattedToday}).";
            $startDate = null;
            $endDate = null;
        }

        if ($startDate && $endDate && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $startBound = $startDate
            ? Carbon::createFromFormat('Y-m-d', $startDate, 'Asia/Jakarta')->startOfDay()->utc()
            : null;
        $endBound = $endDate
            ? Carbon::createFromFormat('Y-m-d', $endDate, 'Asia/Jakarta')->endOfDay()->utc()
            : null;

        return [
            'start' => $startBound,
            'end' => $endBound,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'max_date' => $todayWib,
            'date_error' => $dateError,
        ];
    }

    private function applyDateRange($query, array $filter, string $column = 'created_at')
    {
        if ($filter['start'] && $filter['end']) {
            $query->whereBetween($column, [$filter['start'], $filter['end']]);
        } elseif ($filter['start']) {
            $query->where($column, '>=', $filter['start']);
        } elseif ($filter['end']) {
            $query->where($column, '<=', $filter['end']);
        }

        return $query;
    }

    private function buildReportData(Request $request): array
    {
        $filter = $this->resolveDateFilter($request);

        $trxQuery = Transaction::with([
            'user',
            'chargingSession.user',
            'chargingSession.charger.location',
        ]);
        $this->applyDateRange($trxQuery, $filter, 'created_at');
        $transactions = $trxQuery->latest()->get();

        $revenueQuery = Transaction::where('type', 'payment')
            ->whereIn('status', ['paid', 'success', 'completed']);
        $this->applyDateRange($revenueQuery, $filter, 'created_at');
        $totalPendapatan = (float) $revenueQuery->sum('amount');

        $holdQuery = Transaction::where('type', 'payment')
            ->where('status', 'pending')
            ->where('invoice_number', 'like', 'HOLD-%');
        $this->applyDateRange($holdQuery, $filter, 'created_at');
        $totalDanaDitahan = (float) (clone $holdQuery)->sum('amount');
        $jumlahDanaDitahan = (int) (clone $holdQuery)->count();

        $sessionQuery = ChargingSession::query();
        $this->applyDateRange($sessionQuery, $filter, 'created_at');
        $totalPengisian = (int) (clone $sessionQuery)->count();
        $totalDayaKwh = (float) ((clone $sessionQuery)->sum('energy_consumed_kwh') ?? 0);

        return [
            'transactions' => $transactions,
            'totalPendapatan' => $totalPendapatan,
            'totalDanaDitahan' => $totalDanaDitahan,
            'jumlahDanaDitahan' => $jumlahDanaDitahan,
            'totalPengisian' => $totalPengisian,
            'totalDayaKwh' => $totalDayaKwh,
            'startDate' => $filter['start_date'],
            'endDate' => $filter['end_date'],
            'maxDate' => $filter['max_date'],
            'dateError' => $filter['date_error'],
        ];
    }

    public function index(Request $request)
    {
        $data = $this->buildReportData($request);

        return view('admin.reports.index', $data);
    }

    public function exportExcel(Request $request, ExcelReportExporter $exporter)
    {
        $data = $this->buildReportData($request);
        if ($data['dateError']) {
            return redirect()->route('admin.reports.index')->with('error', $data['dateError']);
        }

        $filePath = $exporter->generateTransactionsWorkbook(
            $data['transactions'],
            $data['totalPendapatan'],
            $data['totalPengisian'],
            $data['totalDayaKwh'],
            $data['startDate'],
            $data['endDate'],
            $data['totalDanaDitahan']
        );

        $suffix = match (true) {
            $data['startDate'] && $data['endDate'] => "{$data['startDate']}_sd_{$data['endDate']}",
            $data['startDate'] !== null => "mulai_{$data['startDate']}",
            $data['endDate'] !== null => "sampai_{$data['endDate']}",
            default => now()->timezone('Asia/Jakarta')->format('Y-m-d_His'),
        };

        $filename = "laporan-transaksi-spklu-{$suffix}.xlsx";

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportCsv(Request $request)
    {
        $data = $this->buildReportData($request);
        if ($data['dateError']) {
            return redirect()->route('admin.reports.index')->with('error', $data['dateError']);
        }
        $transactions = $data['transactions'];
        $filename = 'laporan-transaksi-spklu-' . now()->timezone('Asia/Jakarta')->format('Y-m-d_His') . '.csv';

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

            fputcsv($file, [
                'No. Invoice',
                'Tipe Transaksi',
                'Nama Pengguna',
                'Lokasi SPKLU',
                'Konsumsi Daya (kWh)',
                'Metode Pembayaran',
                'Dana Ditahan / Keep (Rp)',
                'Nominal (Rp)',
                'Status Transaksi',
                'Tanggal & Waktu (WIB)',
            ], ';');

            foreach ($transactions as $trx) {
                $invoice = $trx->displayInvoiceNumber();
                $userName = $trx->user->nama ?? $trx->chargingSession->user->nama ?? 'Pengguna';
                $lokasi = $trx->chargingSession->charger->location->nama_lokasi ?? ($trx->type === 'topup' ? 'Isi Saldo E-Wallet' : '-');
                $kwh = $trx->chargingSession ? number_format((float) ($trx->chargingSession->energy_consumed_kwh ?? 0), 2) : '0';
                $metode = $trx->type === 'topup' ? ($trx->description ?? 'Midtrans') : ($trx->payment_method ?? '-');
                $keptAmount = $trx->keptAmount();
                $waktu = $trx->created_at ? $trx->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') : '-';

                fputcsv($file, [
                    $invoice,
                    $trx->reportTypeLabel(),
                    $userName,
                    $lokasi,
                    $kwh,
                    strtoupper($metode),
                    $keptAmount !== null ? $keptAmount : '-',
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
        $data = $this->buildReportData($request);
        if ($data['dateError']) {
            return redirect()->route('admin.reports.index')->with('error', $data['dateError']);
        }

        return view('admin.reports.print', $data);
    }
}
