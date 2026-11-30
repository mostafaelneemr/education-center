<?php

namespace Database\Seeders;

use App\Models\PermissionGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendancePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds to register attendance module permissions.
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
            'system.attendance.index',
            'system.attendance.daily',
            'system.attendance.history',
            'system.attendance.pickup-history',
            'system.attendance.reports',
            'system.child.pickup-contacts',
            'system.attendance.check-in',
            'system.attendance.check-out',
            'system.attendance.handover',
            'system.attendance.bulk-store',
            'system.attendance.mark-absent',
            'system.attendance.store',
            'system.attendance.update',
            'system.attendance.destroy',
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
