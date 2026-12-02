<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * اتفاق محاسبة المدرس. يمكن أن يكون افتراضياً للمدرس أو خاصاً بمجموعة،
 * ولكل اتفاق فترة سريان؛ الاتفاق الجديد يُنهي السابق في نفس النطاق.
 */
class TeacherAgreement extends GlobalModel
{
    public const TYPES = [
        'per_session' => 'بالحصة',
        'per_student' => 'بالطالب الحاضر',
        'monthly'     => 'شهري ثابت',
        'percentage'  => 'نسبة من تحصيل المجموعة',
    ];

    protected $table = 'teacher_agreements';

    protected $fillable = ['teacher_id', 'study_group_id', 'type', 'rate', 'min_attendance', 'effective_from', 'effective_to', 'notes', 'created_by_user_id'];

    protected $casts = [
        'teacher_id'     => 'integer',
        'study_group_id' => 'integer',
        'rate'           => 'decimal:2',
        'min_attendance' => 'integer',
        'effective_from' => 'date',
        'effective_to'   => 'date',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** وصف مختصر مثل "بالحصة: 300 ج.م" أو "نسبة: 60%" */
    public function getSummaryAttribute(): string
    {
        $rate = rtrim(rtrim(number_format((float) $this->rate, 2), '0'), '.');
        $value = $this->type === 'percentage' ? $rate . '%' : $rate . ' ' . __(center_currency());

        return $this->type_label . ': ' . $value . ($this->min_attendance > 0 ? ' (حد أدنى ' . $this->min_attendance . ' حضور)' : '');
    }

    public function isActiveOn($date = null): bool
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();

        return $this->effective_from->lte($d) && (!$this->effective_to || $this->effective_to->gte($d->copy()->startOfDay()));
    }
}
