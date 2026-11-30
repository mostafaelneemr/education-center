<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildPickupRecord extends GlobalModel
{
    protected $table = 'child_pickup_records';

    protected $fillable = [
        'child_id',
        'attendance_id',
        'pickup_date',
        'pickup_time',
        'pickup_person_type',
        'guardian_id',
        'authorized_pickup_id',
        'person_name',
        'person_national_id',
        'person_phone',
        'dispatched_by_user_id',
        'verification_method',
        'signature_path',
        'notes',
    ];

    protected $casts = [
        'pickup_date' => 'date',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(ChildAttendance::class, 'attendance_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    public function authorizedPickup(): BelongsTo
    {
        return $this->belongsTo(ChildAuthorizedPickup::class, 'authorized_pickup_id');
    }

    public function dispatchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by_user_id', 'id');
    }
}
