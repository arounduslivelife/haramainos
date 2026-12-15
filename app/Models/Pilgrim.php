<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pilgrim extends Model
{
    protected $fillable = [
        'nik',
        'no_kk',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'province',
        'city',
        'district',
        'village',
        'phone',
        'home_phone',
        'occupation',
        'marital_status',
        'education',
        'nationality',
        'father_name',
        'mother_name',
        'grandfather_name',
        'haji_history',
        'umroh_history',
        'medical_history',
        'vaccine_status',
        'vaccine_doses',
        'vaccine_date',
        'vaccine_expiry_date',
        'vaccine_certificate_no',
        'ktp_photo_path',
        'notes',
        'savings_balance',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'vaccine_date' => 'date',
            'vaccine_expiry_date' => 'date',
            'savings_balance' => 'decimal:2',
        ];
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }

    public function effectiveVaccineStatus(?\Carbon\CarbonInterface $referenceDate = null): string
    {
        $ref = $referenceDate ?? now();
        if ($this->vaccine_expiry_date) {
            return $this->vaccine_expiry_date->lt($ref) ? 'expired' : 'aktif';
        }

        return $this->vaccine_status ?: 'belum';
    }

    public static function normalizeName(?string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtoupper((string) $name)));
    }

    public function passports(): HasMany
    {
        return $this->hasMany(PilgrimPassport::class)->orderByDesc('is_active')->orderByDesc('created_at');
    }

    public function activePassport(): HasOne
    {
        return $this->hasOne(PilgrimPassport::class)->where('is_active', true)->latestOfMany();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class)->latest();
    }

    public function savingLedgers(): HasMany
    {
        return $this->hasMany(PilgrimSavingLedger::class)->latest('id');
    }
}

