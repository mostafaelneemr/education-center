<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassroomStaff extends GlobalModel
{
    protected $table = 'classroom_staff';

    protected $fillable = [
        'classroom_id',
        'user_id',
        'academic_year_id',
        'role',
        'assigned_from',
        'assigned_to',
        'is_active',
    ];

    protected $casts = [
        'assigned_from' => 'date',
        'assigned_to'   => 'date',
        'is_active'     => 'boolean',
    ];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
