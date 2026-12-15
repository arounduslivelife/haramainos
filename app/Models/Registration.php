<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Registration extends Model
{
    protected $fillable = [
        'registration_no',
        'package_id',
        'pilgrim_id',
        'pilgrim_passport_id',
        'room_type',
        'room_number',
        'seat_number',
        'seat_relation',
        'luggage_number',
        'kemenhaj_id',
        'id_card_checked',
        'easy_passport_batch',
        'passport_letter_seq',
        'mahrom_name',
        'mahrom_relation',
        'needs_wheelchair',
        'referral_source',
        'referral_name',
        'base_price',
        'addon_total',
        'discount_amount',
        'total_price',
        'total_paid',
        'remaining_balance',
        'payment_status',
        'equipment_status',
        'status',
        'registered_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'needs_wheelchair' => 'boolean',
            'id_card_checked' => 'boolean',
            'easy_passport_batch' => 'boolean',
            'base_price' => 'decimal:2',
            'addon_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_price' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class);
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(PilgrimPassport::class, 'pilgrim_passport_id');
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(RegistrationEquipment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }

    public function packageHistories(): HasMany
    {
        return $this->hasMany(RegistrationPackageHistory::class)->latest('changed_at');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(EquipmentHandover::class)->latest('handover_date');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('payment_date');
    }

    /**
     * Status validitas paspor terhadap tanggal keberangkatan paket (minimal 6 bulan).
     * Return: 'missing' | 'valid' | 'expiring_soon' | 'expired' | 'unknown'
     */
    public function passportValidityStatus(): string
    {
        $passport = $this->passport ?? $this->pilgrim?->activePassport;
        if (! $passport) {
            return 'missing';
        }

        return $passport->validityStatusFor($this->package?->departure_date);
    }

    /**
     * Daftar soft-warning perbedaan ejaan nama antara KTP vs Paspor & Dokumen Pendukung.
     *
     * @return array<int, array{source: string, printed_name: string, ktp_name: string}>
     */
    public function nameDiscrepancies(): array
    {
        $ktpName = $this->pilgrim?->full_name;
        if (! $ktpName) {
            return [];
        }

        $warnings = [];
        $passport = $this->passport ?? $this->pilgrim?->activePassport;
        if ($passport && $passport->hasNameMismatch($ktpName)) {
            $warnings[] = [
                'source' => 'Paspor (' . $passport->passport_number . ')',
                'printed_name' => $passport->passport_name,
                'ktp_name' => $ktpName,
            ];
        }

        foreach ($this->equipments as $eq) {
            if ($eq->hasNameMismatch($ktpName)) {
                $warnings[] = [
                    'source' => $eq->equipmentItem?->name ?? 'Dokumen Pendukung',
                    'printed_name' => $eq->printed_name,
                    'ktp_name' => $ktpName,
                ];
            }
        }

        return $warnings;
    }
}

