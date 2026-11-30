<?php

namespace App\Repositories\Child;

use App\Models\Child;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

class ChildRepository extends BaseRepository
{
    protected $modeler = Child::class;

    /**
     * DataTables base query for Children
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->with(['guardians' => function ($q) {
                $q->select('guardians.id', 'guardians.first_name_ar', 'guardians.first_name_en', 'guardians.last_name_ar', 'guardians.last_name_en', 'guardians.phone_primary');
            }]);
    }

    /**
     * Find a child by ID with all related profiles
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with([
                'guardians',
                'childGuardians.guardian',
                'healthRecord',
                'emergencyContacts',
                'createdBy'
            ])
            ->findOrFail($id);
    }
}
