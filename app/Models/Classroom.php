<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Classroom extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'classrooms';

    protected $fillable = [
        'age_group_id',
        'facility_type',
        'name_ar',
        'name_en',
        'room_number',
        'capacity',
        'status',
        'description_ar',
        'description_en',
    ];

    protected $casts = [
        'capacity' => 'integer',
    ];

    public function getFullNameArAttribute(): string
    {
        return $this->name_ar;
    }

    public function getFullNameEnAttribute(): string
    {
        return $this->name_en;
    }

    public function getFullNameAttribute(): string
    {
        if (app()->getLocale() == 'ar') {
            return $this->name_ar ?: $this->name_en;
        }
        return $this->name_en ?: $this->name_ar;
    }

    public function getCurrentEnrolledCountAttribute(): int
    {
        return $this->enrollments()->where('status', 'active')->count();
    }

    public function getAvailableSeatsAttribute(): int
    {
        return max(0, $this->capacity - $this->current_enrolled_count);
    }

    public function getCapacityUtilizationAttribute(): float
    {
        if ($this->capacity <= 0) {
            return 0.0;
        }
        return min(100.0, round(($this->current_enrolled_count / $this->capacity) * 100, 1));
    }

    public function canAccommodate(int $seats = 1): bool
    {
        return $this->status === 'active' && $this->available_seats >= $seats;
    }

    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'classroom_id')->where('status', 'active');
    }

    public function ageGroup(): BelongsTo
    {
        return $this->belongsTo(AgeGroup::class, 'age_group_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(ClassroomStaff::class, 'classroom_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'classroom_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ChildAttendance::class, 'classroom_id');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'classroom_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'classroom_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'classroom_id');
    }

    public function studyGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'classroom_id');
    }
}
