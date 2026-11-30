<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildEmergencyContact extends GlobalModel
{
    protected $table = 'child_emergency_contacts';

    protected $fillable = [
        'child_id',
        'name_ar',
        'name_en',
        'relationship_ar',
        'relationship_en',
        'phone_primary',
        'phone_secondary',
        'priority_order',
        'address',
        'notes',
    ];

    protected $casts = [
        'priority_order' => 'integer',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }
}
