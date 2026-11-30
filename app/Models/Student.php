<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Child
{
    /**
     * Explicitly declare the underlying table name to prevent Laravel
     * from pluralizing the model class to 'students'.
     */
    protected $table = 'children';

    /**
     * Resolve the active academic enrollment for the current operational academic year.
     */
    public function currentEnrollment(): HasOne
    {
        $currentYear = AcademicYear::current();

        return $this->hasOne(Enrollment::class, 'child_id')
            ->ofMany([
                'id' => 'max',
            ], function ($query) use ($currentYear) {
                $query->where('status', 'active');
                if ($currentYear) {
                    $query->where('academic_year_id', $currentYear->id);
                }
            });
    }

    /**
     * Dynamic Accessor for student's current grade level.
     * Single source of truth is the current enrollment record.
     */
    public function getCurrentGradeLevelAttribute(): ?GradeLevel
    {
        return $this->currentEnrollment?->gradeLevel;
    }
}
