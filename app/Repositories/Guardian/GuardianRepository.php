<?php

namespace App\Repositories\Guardian;

use App\Models\Guardian;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

class GuardianRepository extends BaseRepository
{
    protected $modeler = Guardian::class;

    /**
     * DataTables base query for Guardians
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->withCount('children');
    }

    /**
     * Find a guardian by ID with all related children
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with([
                'children' => function ($q) {
                    $q->withPivot('id', 'relationship', 'is_primary', 'is_financial_sponsor', 'can_pickup', 'can_access_portal');
                },
                'childGuardians.child',
                'user'
            ])
            ->findOrFail($id);
    }
}
