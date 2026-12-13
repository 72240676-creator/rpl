<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'is_read',
    ];

    // Relasi: Setiap notifikasi dimiliki oleh satu User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kirim notifikasi in-app ke pengguna tertentu secara konsisten.
     */
    public static function sendToUser(int $userId, string $title, string $message): self
    {
        return self::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    /**
     * Kirim notifikasi pembaruan status pengaduan oleh operator atau admin.
     */
    public static function notifyComplaintStatusUpdated(LaporanPengguna $report, string $status, string $actorLabel = 'tim operator'): void
    {
        if (empty($report->id_user)) {
            return;
        }

        $topic = $report->jenis_masalah ?? 'laporan fasilitas';
        $statusLabel = match ($status) {
            'diproses' => "sedang diproses oleh {$actorLabel}",
            'selesai' => "telah selesai ditangani oleh {$actorLabel}",
            default => 'telah diperbarui statusnya',
        };

        self::sendToUser(
            (int) $report->id_user,
            'Laporan Pengaduan ' . ucfirst($status),
            "Laporan Anda mengenai '{$topic}' {$statusLabel}. Terima kasih telah membantu menjaga fasilitas SPKLU kami."
        );
    }
}
