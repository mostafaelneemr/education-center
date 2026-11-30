<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildSubscriptionAddon extends GlobalModel
{
    protected $table = 'child_subscription_addons';

    protected $fillable = [
        'subscription_id',
        'addon_id',
        'quantity',
        'unit_price',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'quantity'   => 'integer',
        'unit_price' => 'decimal:2',
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ChildSubscription::class, 'subscription_id');
    }

    public function addon(): BelongsTo
    {
        return $this->belongsTo(FeePackageAddon::class, 'addon_id');
    }
}
