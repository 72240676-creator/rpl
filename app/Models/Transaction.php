<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_user',
        'user_id',
        'session_id',
        'invoice_number',
        'payment_method',
        'amount',
        'type',
        'description',
        'status',
        'paid_at',
        'payment_url',
        'provider_transaction_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function chargingSession()
    {
        return $this->belongsTo(
            ChargingSession::class,
            'session_id',
            'id'
        );
    }

    public function displayInvoiceNumber(): string
    {
        if ($this->type === 'topup') {
            return 'TOPUP-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
        }

        return $this->invoice_number ?: '#TRX-' . $this->id;
    }

    public function isHoldTransaction(): bool
    {
        return $this->type === 'payment'
            && str_starts_with((string) $this->invoice_number, 'HOLD-')
            && strtolower((string) $this->status) === 'pending';
    }

    public function reportCategory(): string
    {
        if ($this->type === 'topup') {
            return 'topup';
        }

        if ($this->type === 'refund') {
            return 'refund';
        }

        if ($this->type === 'reward') {
            return 'reward';
        }

        if ($this->isHoldTransaction()) {
            return 'hold';
        }

        return 'payment';
    }

    public function reportTypeLabel(): string
    {
        return match ($this->reportCategory()) {
            'topup' => 'TOP UP',
            'refund' => 'REFUND',
            'reward' => 'TUKAR POIN',
            'hold' => 'DANA DITAHAN',
            default => 'PEMBAYARAN',
        };
    }

    public function keptAmount(): ?float
    {
        if (in_array($this->type, ['topup', 'reward'], true)) {
            return null;
        }

        $reserved = (float) ($this->chargingSession?->reserved_amount ?? 0);
        if ($reserved > 0) {
            return $reserved;
        }

        if ($this->isHoldTransaction() && (float) $this->amount > 0) {
            return (float) $this->amount;
        }

        return null;
    }
}