<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends GlobalModel
{
    protected $table = 'incidents';

    protected $fillable = [
        'child_id',
        'classroom_id',
        'incident_date',
        'incident_time',
        'location_ar',
        'location_en',
        'incident_type',
        'severity',
        'description_ar',
        'description_en',
        'first_aid_administered_ar',
        'first_aid_administered_en',
        'first_aid_provider_user_id',
        'parent_notified',
        'parent_notified_at',
        'parent_notification_method',
        'parent_feedback',
        'witness_user_id',
        'reported_by_user_id',
        'supervisor_reviewed_by_user_id',
        'supervisor_action_notes',
        'status',
    ];

    protected $casts = [
        'incident_date'      => 'date',
        'parent_notified'    => 'boolean',
        'parent_notified_at' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function firstAidProvider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'first_aid_provider_user_id', 'id');
    }

    public function witness(): BelongsTo
    {
        return $this->belongsTo(User::class, 'witness_user_id', 'id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id', 'id');
    }

    public function supervisorReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_reviewed_by_user_id', 'id');
    }
}
