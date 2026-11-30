<?php

namespace Database\Seeders;

use App\Models\PermissionGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds to register subscription module permissions.
     */
    public function run(): void
    {
        $group = PermissionGroup::first();
        if (!$group) {
            $group = PermissionGroup::create([
                'name'                    => 'Super Admin',
                'is_supervisor'           => 1,
                'default_route'           => 'system.dashboard',
                'new_admin_default_route' => 'system.dashboard',
                'system'                  => 'master',
            ]);
        }

        $routes = [
            'system.subscription-plan.index',
            'system.subscription-plan.show',
            'system.subscription-plan.create',
            'system.subscription-plan.store',
            'system.subscription-plan.edit',
            'system.subscription-plan.update',
            'system.subscription-plan.destroy',

            'system.child-subscription.index',
            'system.child-subscription.show',
            'system.child-subscription.create',
            'system.child-subscription.store',
            'system.child-subscription.edit',
            'system.child-subscription.update',
            'system.child-subscription.reports',
            'system.child-subscription.renew',
            'system.child-subscription.suspend',
            'system.child-subscription.resume',
            'system.child-subscription.cancel',
            'system.child-subscription.deduct-usage',
            'system.child-subscription.reconcile',
            'system.child-subscription.reverse-usage',
            'system.child-subscription.destroy',
        ];

        foreach ($routes as $route) {
            DB::table('permissions')->updateOrInsert(
                [
                    'route_name'          => $route,
                    'permission_group_id' => $group->id,
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
