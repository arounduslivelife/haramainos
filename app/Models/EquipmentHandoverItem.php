<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentHandoverItem extends Model
{
    protected $fillable = [
        'equipment_handover_id',
        'registration_equipment_id',
        'equipment_item_id',
        'qty',
        'unit_hpp_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'unit_hpp_snapshot' => 'decimal:2',
        ];
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(EquipmentHandover::class, 'equipment_handover_id');
    }

    public function registrationEquipment(): BelongsTo
    {
        return $this->belongsTo(RegistrationEquipment::class);
    }

    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }
}

