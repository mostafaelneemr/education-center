<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChildAuthorizedPickup extends GlobalModel
{
    protected $table = 'child_authorized_pickups';

    protected $fillable = [
        'child_id',
        'name_ar',
        'name_en',
        'relationship_ar',
        'relationship_en',
        'national_id_or_iqama',
        'phone',
        'photo_path',
        'security_pin_code',
        'is_active',
        'valid_from',
        'valid_to',
        'notes',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'valid_from' => 'date',
        'valid_to'   => 'date',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function pickupRecords(): HasMany
    {
        return $this->hasMany(ChildPickupRecord::class, 'authorized_pickup_id');
    }
}
