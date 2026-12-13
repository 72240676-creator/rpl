<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChargingSession extends Model
{
    protected $fillable = [
        'user_session_number',
        'user_id',
        'charger_id',
        'vehicle_id',
        'start_battery_soc',
        'end_battery_soc',
        'start_time',
        'end_time',
        'energy_consumed_kwh',
        'total_cost',
        'reserved_amount',
        'status',
    ];

    protected $casts = [
        'user_session_number' => 'integer',
        'start_time'          => 'datetime',
        'end_time'            => 'datetime',
        'energy_consumed_kwh' => 'decimal:3',
        'total_cost'          => 'decimal:2',
        'reserved_amount'     => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (ChargingSession $session) {
            if (empty($session->user_session_number) && !empty($session->user_id)) {
                $maxNumber = (int) static::where('user_id', $session->user_id)
                    ->max('user_session_number');
                $session->user_session_number = $maxNumber + 1;
            }
        });
    }

    /**
     * Nomor urut sesi pengisian khusus per akun pengguna (#1, #2, #3, ...).
     */
    public function getUserSequenceNumberAttribute(): int
    {
        return (int) ($this->user_session_number ?: $this->id);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function charger()
    {
        return $this->belongsTo(Charger::class, 'charger_id', 'id_charger');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'session_id');
    }
}