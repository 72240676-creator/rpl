<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id_user'; // Definisikan primary key kustom

    protected $fillable = [
        'nama',
        'email',
        'password',
        'nomor_telepon',
        'peran',
        'status_akun',
        'saldo',
        'points',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Relasi ke model Vehicle (Kendaraan milik user)
     */
    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'id_user', 'id_user');
    }

    /**
     * Relasi ke stasiun SPKLU yang ditugaskan ke operator ini.
     */
    public function assignedLocations()
    {
        return $this->hasMany(Location::class, 'operator_id', 'id_user');
    }

    /**
     * Helper pemeriksaan peran (Role check).
     */
    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function isOperator(): bool
    {
        return $this->peran === 'operator';
    }

    public function isDriver(): bool
    {
        return $this->peran === 'pengemudi' || empty($this->peran);
    }

    /**
     * Accessor alias untuk kemudahan & konsistensi penamaan.
     */
    public function getRoleAttribute(): string
    {
        return (string) ($this->peran ?? 'pengemudi');
    }

    public function getBalanceAttribute(): float
    {
        return (float) ($this->saldo ?? 0);
    }

    /**
     * Pola nomor telepon Indonesia yang valid (08 / +628 / 628, 10–15 karakter).
     */
    public const PHONE_REGEX = '/^(?:08|\+?628)[0-9]{8,12}$/';

    /**
     * Normalisasi input nomor telepon dari spasi dan tanda hubung.
     */
    public static function normalizePhoneNumber(?string $phone): string
    {
        return preg_replace('/[\s\-]+/', '', trim((string) $phone)) ?? '';
    }

    /**
     * Aturan dan pesan validasi nomor telepon yang konsisten.
     *
     * @return array{rules: array<int, string>, messages: array<string, string>}
     */
    public static function phoneValidationSpec(): array
    {
        return [
            'rules' => ['required', 'string', 'max:15', 'regex:' . self::PHONE_REGEX],
            'messages' => [
                'nomor_telepon.regex' => 'Nomor telepon tidak valid. Gunakan 10–15 angka diawali 08 atau +628 (contoh: 081234567890).',
            ],
        ];
    }
}