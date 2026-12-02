<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تسجيل طالب في مجموعة. الطالب الواحد يمكن أن يكون في أكثر من مجموعة.
 */
class GroupEnrollment extends GlobalModel
{
    public const BILLING_TYPES = [
        'monthly'     => 'شهر',
        'half_month'  => 'نصف شهر',
        'per_session' => 'بالحصة',
    ];

    public const STATUSES = [
        'active'      => 'مسجل',
        'withdrawn'   => 'انسحب',
        'transferred' => 'انتقل لمجموعة أخرى',
        'completed'   => 'أنهى',
    ];

    protected $table = 'group_enrollments';

    protected $fillable = ['study_group_id', 'child_id', 'billing_type', 'start_date', 'end_date', 'status', 'end_reason', 'notes', 'created_by_user_id'];

    protected $casts = [
        'study_group_id' => 'integer',
        'child_id'       => 'integer',
        'start_date'     => 'date',
        'end_date'       => 'date',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
