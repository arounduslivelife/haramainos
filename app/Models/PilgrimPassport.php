<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilgrimPassport extends Model
{
    protected $fillable = [
        'pilgrim_id',
        'passport_number',
        'passport_name',
        'issuing_office',
        'issue_date',
        'expiry_date',
        'is_active',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Cek apakah masa berlaku paspor memenuhi syarat minimal 6 bulan dari tanggal keberangkatan.
     * Return: 'valid' | 'expiring_soon' (< 6 bln) | 'expired' | 'unknown'
     */
    public function validityStatusFor(?\Carbon\CarbonInterface $departureDate = null): string
    {
        if (! $this->expiry_date) {
            return 'unknown';
        }

        $ref = $departureDate ?? now();
        if ($this->expiry_date->lte($ref)) {
            return 'expired';
        }

        $minValidUntil = $ref->copy()->addMonths(6);
        if ($this->expiry_date->lt($minValidUntil)) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    public function hasNameMismatch(?string $ktpName): bool
    {
        if (empty($this->passport_name) || empty($ktpName)) {
            return false;
        }

        return Pilgrim::normalizeName($this->passport_name) !== Pilgrim::normalizeName($ktpName);
    }

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class);
    }
}

