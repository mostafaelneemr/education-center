<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeLevel extends GlobalModel
{
    protected $table = 'grade_levels';

    protected $fillable = [
        'educational_stage_id',
        'code',
        'name_ar',
        'name_en',
        'year_number',
        'is_active',
    ];

    protected $casts = [
        'educational_stage_id' => 'integer',
        'year_number'          => 'integer',
        'is_active'            => 'boolean',
    ];

    public function getFullNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar);
    }

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class, 'educational_stage_id');
    }

    public function stage(): BelongsTo
    {
        return $this->educationalStage();
    }

    public function gradeSubjects(): HasMany
    {
        return $this->hasMany(GradeSubject::class, 'grade_level_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'grade_level_id');
    }

    /**
     * صفوف السنتر التعليمي (استبعاد صفوف الحضانة ورياض الأطفال stage_nursery)
     */
    public function scopeForCenter($query)
    {
        return $query->whereDoesntHave('educationalStage', function ($q) {
            $q->where('code', 'stage_nursery');
        })->whereNotIn('code', ['gr_nursery_baby', 'gr_kg1', 'gr_kg2']);
    }
}
