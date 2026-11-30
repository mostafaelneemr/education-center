<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubscriptionUsageLedger extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'subscription_usage_ledgers';

    protected $fillable = [
        'subscription_id',
        'attendance_id',
        'usage_quantity',
        'unit',
        'transaction_date',
        'description',
        'is_reversal',
        'reversal_of_id',
        'reversal_reason',
        'created_by_user_id',
    ];

    protected $casts = [
        'usage_quantity'   => 'decimal:2',
        'transaction_date' => 'date',
        'is_reversal'      => 'boolean',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ChildSubscription::class, 'subscription_id');
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(ChildAttendance::class, 'attendance_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }
}
