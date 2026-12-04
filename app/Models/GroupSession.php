<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupSession extends Model
{
    public const STATUSES = [
        'scheduled' => 'مجدولة / مفتوحة',
        'completed' => 'مكتملة ومعتمدة',
        'cancelled' => 'ملغاة',
    ];

    protected $fillable = [
        'study_group_id', 'group_schedule_id', 'branch_id', 'room_id', 'teacher_id',
        'session_date', 'start_time', 'end_time', 'status', 'topic', 'notes', 'created_by_user_id',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function group()
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function schedule()
    {
        return $this->belongsTo(GroupSchedule::class, 'group_schedule_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function attendances()
    {
        return $this->hasMany(SessionAttendance::class, 'group_session_id');
    }

    public function presentAttendances()
    {
        return $this->attendances()->whereIn('status', ['present', 'late']);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getTimeRangeAttribute(): string
    {
        if (!$this->start_time && !$this->end_time) {
            return '—';
        }

        return substr((string) $this->start_time, 0, 5) . ($this->end_time ? ' - ' . substr((string) $this->end_time, 0, 5) : '');
    }
}
