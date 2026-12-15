<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationEquipment extends Model
{
    protected $table = 'registration_equipments';

    protected $fillable = [
        'registration_id',
        'equipment_item_id',
        'ownership',
        'qty_required',
        'qty_handed_over',
        'unit_hpp',
        'extra_price',
        'is_submitted',
        'file_path',
        'submitted_at',
        'verified_by',
        'notes',
        'printed_name',
    ];

    protected function casts(): array
    {
        return [
            'qty_required' => 'integer',
            'qty_handed_over' => 'integer',
            'unit_hpp' => 'decimal:2',
            'extra_price' => 'decimal:2',
            'is_submitted' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function hasNameMismatch(?string $ktpName): bool
    {
        if (empty($this->printed_name) || empty($ktpName)) {
            return false;
        }

        return Pilgrim::normalizeName($this->printed_name) !== Pilgrim::normalizeName($ktpName);
    }
}

