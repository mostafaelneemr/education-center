<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'announcements';

    protected $fillable = [
        'title_ar',
        'title_en',
        'content_ar',
        'content_en',
        'type',
        'target_audience',
        'classroom_id',
        'academic_year_id',
        'publish_date',
        'expire_date',
        'is_pinned',
        'status',
        'attachment_path',
        'created_by_user_id',
    ];

    protected $casts = [
        'publish_date' => 'datetime',
        'expire_date'  => 'datetime',
        'is_pinned'    => 'boolean',
    ];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }
}
