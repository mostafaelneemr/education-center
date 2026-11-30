<?php

namespace App\Repositories\Attendance;

use App\Models\ChildAttendance;
use App\Repositories\BaseRepository;

class AttendanceRepository extends BaseRepository
{
    protected $modeler = ChildAttendance::class;

    /**
     * DataTables base query for Attendance History
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->with([
                'child',
                'classroom',
                'enrollment',
                'checkInBy',
                'checkOutBy',
            ]);
    }

    /**
     * Find attendance by ID with full details
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with([
                'child.guardians',
                'classroom.ageGroup',
                'enrollment',
                'checkInBy',
                'checkOutBy',
                'pickupRecord',
            ])
            ->findOrFail($id);
    }

    /**
     * Find attendance record for a specific child and date
     */
    public function findByChildAndDate($childId, $date)
    {
        return $this->modeler->newQuery()
            ->where('child_id', $childId)
            ->whereDate('attendance_date', $date)
            ->first();
    }
}
