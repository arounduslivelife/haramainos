<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'departure_date',
        'return_date',
        'quota',
        'base_price',
        'default_room_type',
        'hotel_makkah',
        'hotel_madinah',
        'tour_leader_name',
        'tour_leader_phone',
        'muthawif_name',
        'muthawif_phone',
        'pic_phone',
        'status',
        'description',
        'banner_path',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'return_date' => 'date',
            'base_price' => 'decimal:2',
        ];
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(PackageEquipment::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(PackageExpense::class);
    }
}

