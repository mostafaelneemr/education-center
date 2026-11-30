<?php

namespace App\Repositories\SubscriptionPlan;

use App\Models\FeePlan;
use App\Repositories\BaseRepository;

class SubscriptionPlanRepository extends BaseRepository
{
    protected $modeler = FeePlan::class;

    /**
     * DataTables base query for Subscription Plans
     */
    public function getDataTableQuery()
    {
        return $this->modeler->newQuery()
            ->withCount(['subscriptions' => function ($q) {
                $q->where('status', 'active');
            }]);
    }

    /**
     * Find plan by ID with details
     */
    public function findWithDetails($id)
    {
        return $this->modeler->newQuery()
            ->with(['subscriptions.child'])
            ->findOrFail($id);
    }
}
