<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildHealthRecord extends GlobalModel
{
    protected $table = 'child_health_records';

    protected $fillable = [
        'child_id',
        'has_allergies',
        'allergies',
        'medical_conditions',
        'chronic_diseases',
        'regular_medications',
        'dietary_requirements',
        'pediatrician_name',
        'pediatrician_phone',
        'preferred_hospital',
        'insurance_carrier',
        'insurance_policy_number',
        'special_care_instructions',
    ];

    protected $casts = [
        'has_allergies' => 'boolean',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }
}
