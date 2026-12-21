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
        'health_declaration',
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
            'health_declaration' => 'array',
        ];
    }

    /**
     * Daftar 8 pertanyaan standar Surat Pernyataan Kesehatan Jamaah.
     *
     * @return array<string, array{label: string, explain_on: string}>
     */
    public static function healthQuestions(): array
    {
        return [
            'q1' => [
                'label' => 'Apakah saat ini Bapak / Ibu dalam keadaan sehat Jasmani dan Rohani ?',
                'explain_on' => 'Tidak',
            ],
            'q2' => [
                'label' => 'Apakah Bapak / Ibu pernah atau sedang memiliki penyakit kronis seperti Diabetes, Darah Tinggi, Penyakit Jantung, Stroke, Cancer, dll ?',
                'explain_on' => 'Ya',
            ],
            'q3' => [
                'label' => 'Apakah Bapak / Ibu memiliki alergi terhadap obat-obatan, makanan, atau lainnya ?',
                'explain_on' => 'Ya',
            ],
            'q4' => [
                'label' => 'Apakah Bapak / Ibu memiliki obat khusus untuk penyakit ?',
                'explain_on' => 'Ya',
            ],
            'q5' => [
                'label' => 'Apakah Bapak / Ibu pernah atau sedang menderita kelainan pada sistem syaraf, kerangka, dan otot seperti Nyeri Sendi, Rematik, Vertigo, Epilepsi, dll ?',
                'explain_on' => 'Ya',
            ],
            'q6' => [
                'label' => 'Apakah Bapak / Ibu pernah atau sedang menderita kelainan pada panca indra seperti Rabun, Tuna Rungu, dll ?',
                'explain_on' => 'Ya',
            ],
            'q7' => [
                'label' => 'Apakah Bapak / Ibu sudah Vaksin Meningitis dan Polio ?',
                'explain_on' => 'Ya',
            ],
            'q8' => [
                'label' => 'Apakah Bapak / Ibu membutuhkan penanganan khusus seperti sering pingsan, memerlukan wheelchair (kursi roda), dll ?',
                'explain_on' => 'Ya',
            ],
        ];
    }

    /**
     * Mengembalikan 8 jawaban Pernyataan Kesehatan (gabungan data tersimpan + nilai bawaan cerdas dari data jemaah).
     *
     * @return array<string, array{answer: string, note: string}>
     */
    public function resolvedHealthDeclaration(): array
    {
        $saved = is_array($this->health_declaration) ? $this->health_declaration : [];
        $p = $this->pilgrim;

        $medicalHistory = trim((string) ($p?->medical_history ?? ''));
        $hasMeningitis = ($p?->effectiveVaccineStatus($this->package?->departure_date) === 'aktif')
            || $this->equipments->contains(fn ($e) => $e->equipmentItem?->code === 'DOC-VAKSIN' && $e->is_submitted);
        $hasPolio = $this->equipments->contains(fn ($e) => $e->equipmentItem?->code === 'DOC-POLIO' && $e->is_submitted);

        $vaccineNote = '';
        if ($hasMeningitis && $hasPolio) {
            $vaccineNote = 'Sudah Vaksin Meningitis & Polio';
        } elseif ($hasMeningitis) {
            $vaccineNote = 'Sudah Vaksin Meningitis';
        } elseif ($hasPolio) {
            $vaccineNote = 'Sudah Vaksin Polio';
        }

        $defaults = [
            'q1' => ['answer' => 'ya', 'note' => ''],
            'q2' => ['answer' => $medicalHistory !== '' ? 'ya' : 'tidak', 'note' => $medicalHistory],
            'q3' => ['answer' => 'tidak', 'note' => ''],
            'q4' => ['answer' => 'tidak', 'note' => ''],
            'q5' => ['answer' => 'tidak', 'note' => ''],
            'q6' => ['answer' => 'tidak', 'note' => ''],
            'q7' => ['answer' => ($hasMeningitis || $hasPolio) ? 'ya' : 'tidak', 'note' => $vaccineNote],
            'q8' => ['answer' => $this->needs_wheelchair ? 'ya' : 'tidak', 'note' => $this->needs_wheelchair ? 'Memerlukan kursi roda (wheelchair)' : ''],
        ];

        $result = [];
        foreach (array_keys(self::healthQuestions()) as $key) {
            $row = $saved[$key] ?? null;
            $ans = is_array($row) && in_array($row['answer'] ?? null, ['ya', 'tidak'], true)
                ? $row['answer']
                : $defaults[$key]['answer'];
            $note = is_array($row) && array_key_exists('note', $row)
                ? trim((string) $row['note'])
                : $defaults[$key]['note'];

            $result[$key] = ['answer' => $ans, 'note' => $note];
        }

        return $result;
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

