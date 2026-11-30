<?php

namespace App\Repositories\Enrollment;

use App\Models\Enrollment;
use App\Repositories\BaseRepository;

class EnrollmentRepository extends BaseRepository
{
    protected $modeler = Enrollment::class;

    /**
     * DataTables base query for Enrollments
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->with([
                'child',
                'classroom.ageGroup',
                'academicYear'
            ]);
    }

    /**
     * Find enrollment by ID with full details
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with([
                'child.guardians',
                'classroom.ageGroup',
                'academicYear',
                'createdBy'
            ])
            ->findOrFail($id);
    }
}
