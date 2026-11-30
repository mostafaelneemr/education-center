<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class AcademicYear extends GlobalModel
{
    protected $table = 'academic_years';

    protected $fillable = [
        'name_ar',
        'name_en',
        'start_date',
        'end_date',
        'is_active',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_active'  => 'boolean',
    ];

    public function getFullNameAttribute(): string
    {
        return app()->getLocale() == 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar);
    }

    /**
     * Scope to strictly active academic years (both is_active = 1 and status = active).
     * Operates directly on the Eloquent Builder instance without $this.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', 'active');
    }

    /**
     * Scope alias for current active academic year.
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', 'active');
    }

    /**
     * Resolve the active academic year for write operations.
     * Guaranteed non-recursive: queries the Builder directly.
     * Returns null if no active year is configured.
     */
    public static function current(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Read-Only UI Display Helper:
     * Suggests an academic year for filter dropdowns when no active year is set.
     * STRICTLY FORBIDDEN FOR WRITE OPERATIONS.
     */
    public static function suggestedForDisplay(): ?self
    {
        return static::current()
            ?? static::query()->where('is_active', true)->first()
            ?? static::query()->orderBy('start_date', 'desc')->first();
    }

    public function classroomStaff(): HasMany
    {
        return $this->hasMany(ClassroomStaff::class, 'academic_year_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'academic_year_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ChildSubscription::class, 'academic_year_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'academic_year_id');
    }

    public function studyGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'academic_year_id');
    }
}
