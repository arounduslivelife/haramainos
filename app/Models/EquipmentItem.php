<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentItem extends Model
{
    protected $fillable = [
        'code',
        'name',
        'item_type',
        'target_gender',
        'stock_qty',
        'avg_hpp',
        'selling_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock_qty' => 'integer',
            'avg_hpp' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function inventoryLedgers(): HasMany
    {
        return $this->hasMany(InventoryLedger::class);
    }

    public function isStocked(): bool
    {
        return $this->item_type === 'stocked';
    }

    public function isDocument(): bool
    {
        return $this->item_type === 'document';
    }

    public function isUpgradable(): bool
    {
        return $this->item_type === 'non_stocked';
    }
}

