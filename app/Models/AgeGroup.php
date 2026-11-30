<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class AgeGroup extends GlobalModel
{
    protected $table = 'age_groups';

    protected $fillable = [
        'name_ar',
        'name_en',
        'min_age_months',
        'max_age_months',
        'description_ar',
        'description_en',
        'status',
    ];

    protected $casts = [
        'min_age_months' => 'integer',
        'max_age_months' => 'integer',
    ];

    public function getFullNameAttribute(): string
    {
        $name = app()->getLocale() == 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar);
        $unit = app()->getLocale() == 'ar' ? 'شهر' : 'months';
        return "{$name} ({$this->min_age_months} - {$this->max_age_months} {$unit})";
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'age_group_id');
    }
}
