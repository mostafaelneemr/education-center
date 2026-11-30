<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\PermissionGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChildrenGuardiansPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds to register module permissions.
     */
    public function run(): void
    {
        // 1. Ensure a Super Admin group exists
        $group = PermissionGroup::first();
        if (!$group) {
            $group = PermissionGroup::create([
                'name'                   => 'Super Admin',
                'is_supervisor'          => 1,
                'default_route'          => 'system.dashboard',
                'new_admin_default_route'=> 'system.dashboard',
                'system'                 => 'master',
            ]);
        }

        // 2. Define all Task 2 permissions
        $routes = [
            'system.child.index',
            'system.child.show',
            'system.child.create',
            'system.child.store',
            'system.child.edit',
            'system.child.update',
            'system.child.destroy',
            'system.child.medical',
            'system.child.search-guardians',
            'system.child.assign-guardian',
            'system.child.remove-guardian',

            'system.guardian.index',
            'system.guardian.show',
            'system.guardian.create',
            'system.guardian.store',
            'system.guardian.edit',
            'system.guardian.update',
            'system.guardian.destroy',
            'system.guardian.search-children',
            'system.guardian.assign-child',
            'system.guardian.remove-child',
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
