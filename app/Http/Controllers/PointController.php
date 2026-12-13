<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;

class PointController extends Controller
{
    /**
     * Tampilkan halaman penukaran poin
     */
    public function index()
    {
        /** @var User|null $user */
        $user = Auth::id() ? (User::find(Auth::id()) ?? Auth::user()) : Auth::user();
        return view('points.index', compact('user'));
    }

    /**
     * Proses penukaran poin menjadi saldo
     */
    public function redeem(Request $request)
    {
        // 1. Validasi Input
        $request->validate([
            'points' => 'required|integer|min:1',
        ], [
            'points.required' => 'Jumlah poin harus ditentukan.',
            'points.min' => 'Penukaran minimal 1 poin.',
        ]);

        $pointsToRedeem = (int) $request->points;
        $userId = Auth::id();

        if (!$userId) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        // 2. Deteksi otomatis nama kolom poin di database ('poin' atau 'points')
        $pointColumn = Schema::hasColumn('users', 'poin') ? 'poin' : 'points';

        // 3. Hitung saldo baru (1 Poin = Rp 1.000)
        $saldoAdded = $pointsToRedeem * 1000;

        // 4. Potong poin, tambah saldo, dan catat transaksi finansial secara atomik dengan row lock
        try {
            $updatedUser = DB::transaction(function () use ($userId, $pointColumn, $pointsToRedeem, $saldoAdded) {
                $lockedUser = User::whereKey($userId)->lockForUpdate()->first();

                if (!$lockedUser) {
                    throw ValidationException::withMessages([
                        'points' => 'Pengguna tidak ditemukan.',
                    ]);
                }

                $currentPoints = (int) ($lockedUser->{$pointColumn} ?? 0);

                if ($currentPoints < $pointsToRedeem) {
                    throw ValidationException::withMessages([
                        'points' => "Poin tidak cukup. Poin Anda: {$currentPoints}, Dibutuhkan: {$pointsToRedeem}",
                    ]);
                }

                $lockedUser->{$pointColumn} = $currentPoints - $pointsToRedeem;
                $lockedUser->saldo = (float) ($lockedUser->saldo ?? 0) + $saldoAdded;
                $lockedUser->save();

                Transaction::create([
                    'id_user' => $lockedUser->id_user ?? $lockedUser->id,
                    'session_id' => null,
                    'invoice_number' => 'REWARD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'payment_method' => 'e-wallet',
                    'amount' => $saldoAdded,
                    'type' => 'reward',
                    'description' => "Penukaran {$pointsToRedeem} Poin Reward menjadi saldo dompet.",
                    'status' => 'success',
                    'paid_at' => now(),
                ]);

                Notification::sendToUser(
                    (int) ($lockedUser->id_user ?? $lockedUser->id),
                    'Penukaran Poin Berhasil',
                    "Anda menukarkan {$pointsToRedeem} poin menjadi saldo e-wallet Rp " . number_format($saldoAdded, 0, ',', '.') . '.'
                );

                return $lockedUser;
            });
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Penukaran poin gagal.';
            return redirect()->back()->with('error', $firstError);
        }

        Auth::setUser($updatedUser->fresh() ?? $updatedUser);

        return redirect()->back()->with('success', "Berhasil menukarkan {$pointsToRedeem} Poin menjadi Saldo Rp " . number_format($saldoAdded, 0, ',', '.') . "!");
    }
}