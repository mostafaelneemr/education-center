<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReportMeal extends GlobalModel
{
    protected $table = 'daily_report_meals';

    protected $fillable = [
        'daily_report_id',
        'meal_type',
        'meal_time',
        'food_offered_ar',
        'food_offered_en',
        'intake_portion',
        'notes',
    ];

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }
}
