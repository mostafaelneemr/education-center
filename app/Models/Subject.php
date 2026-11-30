<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends GlobalModel
{
    protected $table = 'subjects';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'department',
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
        return $this->hasMany(GradeSubject::class, 'subject_id');
    }
}
