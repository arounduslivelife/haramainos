<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageEquipment extends Model
{
    protected $table = 'package_equipments';

    protected $fillable = [
        'package_id',
        'equipment_item_id',
        'is_default_included',
        'default_qty',
        'target_gender',
    ];

    protected function casts(): array
    {
        return [
            'is_default_included' => 'boolean',
            'default_qty' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }
}

