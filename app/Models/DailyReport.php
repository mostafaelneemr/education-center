<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyReport extends GlobalModel
{
    protected $table = 'daily_reports';

    protected $fillable = [
        'child_id',
        'classroom_id',
        'report_date',
        'recorded_by_user_id',
        'overall_mood',
        'nap_start_time',
        'nap_end_time',
        'nap_quality',
        'potty_diaper_summary',
        'activities_summary_ar',
        'activities_summary_en',
        'learning_notes_ar',
        'learning_notes_en',
        'special_instructions_for_parent',
        'is_published_to_parents',
        'published_at',
    ];

    protected $casts = [
        'report_date'             => 'date',
        'is_published_to_parents' => 'boolean',
        'published_at'            => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id', 'id');
    }

    public function meals(): HasMany
    {
        return $this->hasMany(DailyReportMeal::class, 'daily_report_id');
    }
}
