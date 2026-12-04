<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionAttendance extends Model
{
    public const STATUSES = [
        'present' => 'حاضر',
        'late'    => 'متأخر',
        'absent'  => 'غائب',
        'excused' => 'غائب بعذر',
    ];

    protected $fillable = [
        'group_session_id', 'child_id', 'group_enrollment_id',
        'status', 'checked_in_at', 'notes', 'marked_by_user_id',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
    ];

    public function session()
    {
        return $this->belongsTo(GroupSession::class, 'group_session_id');
    }

    public function student()
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function enrollment()
    {
        return $this->belongsTo(GroupEnrollment::class, 'group_enrollment_id');
    }

    public function markedBy()
    {
        return $this->belongsTo(User::class, 'marked_by_user_id');
    }
}
