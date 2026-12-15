<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentHandover extends Model
{
    protected $fillable = [
        'handover_no',
        'registration_id',
        'handover_date',
        'handed_by',
        'receiver_name',
        'photo_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'handover_date' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentHandoverItem::class);
    }
}

