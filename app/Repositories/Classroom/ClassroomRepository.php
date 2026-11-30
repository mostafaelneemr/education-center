<?php

namespace App\Repositories\Classroom;

use App\Models\Classroom;
use App\Repositories\BaseRepository;

class ClassroomRepository extends BaseRepository
{
    protected $modeler = Classroom::class;

    /**
     * DataTables base query for Classrooms
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->with('ageGroup')
            ->withCount([
                'enrollments as active_enrolled_count' => function ($q) {
                    $q->where('status', 'active');
                }
            ]);
    }

    /**
     * Find a classroom by ID with active children and age group
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with([
                'ageGroup',
                'activeEnrollments.child',
                'enrollments' => function ($q) {
                    $q->with('child')->orderBy('id', 'desc');
                }
            ])
            ->findOrFail($id);
    }
}
