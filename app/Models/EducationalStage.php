<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationalStage extends GlobalModel
{
    protected $table = 'educational_stages';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'order_index',
        'is_active',
    ];

    protected $casts = [
        'order_index' => 'integer',
        'is_active'   => 'boolean',
    ];

    public function getFullNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar);
    }

    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class, 'educational_stage_id')->orderBy('year_number');
    }
}
