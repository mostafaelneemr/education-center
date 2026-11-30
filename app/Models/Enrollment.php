<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'enrollments';

    protected $fillable = [
        'enrollment_code',
        'child_id',
        'classroom_id',
        'academic_year_id',
        'grade_level_id',
        'curriculum_track_id',
        'enrollment_date',
        'end_date',
        'status',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'end_date'        => 'date',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public static function generateUniqueCode(): string
    {
        $year = date('Y');
        $prefix = "ENR-{$year}-";
        $last = self::withTrashed()
            ->where('enrollment_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $num = 1;
        if ($last && preg_match('/(\d+)$/', $last->enrollment_code, $matches)) {
            $num = intval($matches[1]) + 1;
        }

        return $prefix . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    public function curriculumTrack(): BelongsTo
    {
        return $this->belongsTo(CurriculumTrack::class, 'curriculum_track_id');
    }

    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ChildAttendance::class, 'enrollment_id');
    }
}
