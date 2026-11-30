<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * منح مجموعة "super admin" (رقم 1) صلاحية كل مسارات لوحة التحكم system.*
 * حتى لا تُنسى صلاحية أي شاشة جديدة عند تثبيت نسخة لعميل جديد.
 */
class SuperAdminPermissionSeeder extends Seeder
{
    public const SUPER_ADMIN_GROUP_ID = 1;

    public function run()
    {
        if (!DB::table('permission_groups')->where('id', self::SUPER_ADMIN_GROUP_ID)->exists()) {
            return;
        }

        $now = now();
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name || !str_starts_with($name, 'system.')) {
                continue;
            }

            DB::table('permissions')->updateOrInsert(
                ['route_name' => $name, 'permission_group_id' => self::SUPER_ADMIN_GROUP_ID],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
