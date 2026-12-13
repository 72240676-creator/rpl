<?php

namespace App\Http\Middleware;

use App\Models\ChargingSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNoOngoingChargingSession
{
    /**
     * Cegah pengemudi keluar akun atau berpindah keluar dari sesi pengisian yang masih aktif.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->isDriver()) {
            return $next($request);
        }

        $userId = $user->id_user ?? $user->id;

        if ($request->routeIs(
            'charging.session',
            'charging.stop',
            'charging.resume',
            'charging.payment.view',
            'charging.pay',
            'charging.invoice',
            'charging.invoice.pdf',
            'vehicles.discharge',
            'scan.charge.show'
        )) {
            return $next($request);
        }

        $ongoingSession = ChargingSession::where('user_id', $userId)
            ->where('status', 'ongoing')
            ->latest('start_time')
            ->first();

        if ($ongoingSession) {
            $actionMessage = $request->is('logout')
                ? "Anda tidak dapat keluar saat Sesi Charging #{$ongoingSession->user_sequence_number} sedang berlangsung. Hentikan pengisian terlebih dahulu."
                : "Sesi Charging #{$ongoingSession->user_sequence_number} masih berlangsung. Hentikan pengisian terlebih dahulu sebelum berpindah halaman.";

            return redirect()
                ->route('charging.session', $ongoingSession->id)
                ->with('error', $actionMessage);
        }

        if ($request->is('logout')) {
            $pendingSession = ChargingSession::where('user_id', $userId)
                ->where('status', 'completed')
                ->whereDoesntHave('transactions', fn ($query) => $query->where('type', 'payment')->where('status', 'success'))
                ->latest('end_time')
                ->first();

            if ($pendingSession) {
                return redirect()
                    ->route('charging.payment.view', $pendingSession->id)
                    ->with('error', "Selesaikan pembayaran Sesi Charging #{$pendingSession->user_sequence_number} terlebih dahulu sebelum keluar dari akun.");
            }
        }

        return $next($request);
    }
}
