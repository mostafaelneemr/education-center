<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumTrack extends GlobalModel
{
    protected $table = 'curriculum_tracks';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'country_code',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getFullNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar);
    }

    public function gradeSubjects(): HasMany
    {
        return $this->hasMany(GradeSubject::class, 'curriculum_track_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'curriculum_track_id');
    }
}
