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
        'name_ar',
        'name_en',
        'academic_year_id',
        'grade_subject_id',
        'teacher_user_id',
        'classroom_id',
        'max_capacity',
        'gender_restriction',
        'status',
    ];

    protected $casts = [
        'academic_year_id' => 'integer',
        'grade_subject_id' => 'integer',
        'teacher_user_id'  => 'integer',
        'classroom_id'     => 'integer',
        'max_capacity'     => 'integer',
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
        return $this->belongsTo(User::class, 'teacher_user_id');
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
