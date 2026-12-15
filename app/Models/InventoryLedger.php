<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLedger extends Model
{
    protected $fillable = [
        'ledger_date',
        'equipment_item_id',
        'reference_no',
        'reference_type',
        'reference_id',
        'inventory_in',
        'inventory_out',
        'balance_after',
        'unit_cost',
        'total_cost',
        'avg_hpp_after',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'ledger_date' => 'date',
            'inventory_in' => 'integer',
            'inventory_out' => 'integer',
            'balance_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'avg_hpp_after' => 'decimal:2',
        ];
    }

    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

