<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudyGroup extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'study_groups';

    protected $fillable = [
        'code',
        'branch_id',
        'name_ar',
        'name_en',
        'academic_year_id',
        'grade_level_id',
        'subject_id',
        'grade_subject_id',
        'teacher_user_id',
        'teacher_id',
        'classroom_id',
        'room_id',
        'max_capacity',
        'sessions_per_month',
        'monthly_price',
        'half_month_price',
        'session_price',
        'gender_restriction',
        'status',
        'notes',
    ];

    public const STATUSES = [
        'active'    => 'نشطة',
        'completed' => 'انتهت',
        'cancelled' => 'ملغاة',
    ];

    protected $casts = [
        'academic_year_id' => 'integer',
        'grade_subject_id' => 'integer',
        'teacher_user_id'  => 'integer',
        'classroom_id'     => 'integer',
        'max_capacity'     => 'integer',
        'branch_id'        => 'integer',
        'grade_level_id'   => 'integer',
        'subject_id'       => 'integer',
        'teacher_id'       => 'integer',
        'room_id'          => 'integer',
        'sessions_per_month' => 'integer',
        'monthly_price'    => 'decimal:2',
        'half_month_price' => 'decimal:2',
        'session_price'    => 'decimal:2',
    ];

    public function getFullNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function gradeSubject(): BelongsTo
    {
        return $this->belongsTo(GradeSubject::class, 'grade_subject_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /** الربط القديم بحساب مستخدم (من نظام الحضانة) */
    public function teacherUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function enrollments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GroupEnrollment::class, 'study_group_id');
    }

    public function activeEnrollments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->enrollments()->where('status', 'active');
    }

    public function schedules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GroupSchedule::class, 'study_group_id')->orderBy('day_of_week')->orderBy('start_time');
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GroupSession::class, 'study_group_id')->orderByDesc('session_date')->orderByDesc('id');
    }

    public function getAvailableSeatsAttribute(): int
    {
        return max(0, (int) $this->max_capacity - $this->activeEnrollments()->count());
    }

    /** سعر الطالب حسب طريقة الدفع */
    public function priceFor(string $billingType): ?float
    {
        $price = match ($billingType) {
            'monthly'     => $this->monthly_price,
            'half_month'  => $this->half_month_price,
            'per_session' => $this->session_price,
            default       => null,
        };

        return $price === null ? null : (float) $price;
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'GRP-' . date('y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
