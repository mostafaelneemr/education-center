<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildGuardian extends GlobalModel
{
    protected $table = 'child_guardians';

    protected $fillable = [
        'child_id',
        'guardian_id',
        'relationship',
        'is_primary',
        'is_financial_sponsor',
        'can_pickup',
        'can_access_portal',
    ];

    protected $casts = [
        'is_primary'           => 'boolean',
        'is_financial_sponsor' => 'boolean',
        'can_pickup'           => 'boolean',
        'can_access_portal'    => 'boolean',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }
}
