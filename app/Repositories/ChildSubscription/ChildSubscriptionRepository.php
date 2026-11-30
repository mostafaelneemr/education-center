<?php

namespace App\Repositories\ChildSubscription;

use App\Models\ChildSubscription;
use App\Repositories\BaseRepository;

class ChildSubscriptionRepository extends BaseRepository
{
    protected $modeler = ChildSubscription::class;

    /**
     * DataTables base query for Child Subscriptions
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->with([
                'child',
                'feePlan',
                'enrollment.classroom',
                'guardian',
                'academicYear',
            ]);
    }

    /**
     * Find subscription with full audit details and usage ledger
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with([
                'child.guardians',
                'feePlan',
                'enrollment.classroom',
                'guardian',
                'academicYear',
                'usageLedgers.attendance',
                'usageLedgers.createdBy',
                'createdBy',
            ])
            ->findOrFail($id);
    }
}
