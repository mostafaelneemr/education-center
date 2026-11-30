<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeSubject extends GlobalModel
{
    protected $table = 'grade_subjects';

    protected $fillable = [
        'grade_level_id',
        'curriculum_track_id',
        'subject_id',
        'full_marks',
        'pass_marks',
    ];

    protected $casts = [
        'grade_level_id'      => 'integer',
        'curriculum_track_id' => 'integer',
        'subject_id'          => 'integer',
        'full_marks'          => 'decimal:2',
        'pass_marks'          => 'decimal:2',
    ];

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    public function curriculumTrack(): BelongsTo
    {
        return $this->belongsTo(CurriculumTrack::class, 'curriculum_track_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function studyGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'grade_subject_id');
    }

    public function getFullNameAttribute(): string
    {
        $subjectName = $this->subject ? $this->subject->full_name : '';
        $gradeName = $this->gradeLevel ? $this->gradeLevel->full_name : '';
        $trackName = $this->curriculumTrack ? $this->curriculumTrack->full_name : '';

        return "{$subjectName} - {$gradeName} ({$trackName})";
    }
}
