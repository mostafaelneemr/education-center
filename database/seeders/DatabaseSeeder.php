<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * تجهيز قاعدة بيانات عميل جديد: البيانات المرجعية + صلاحيات كل الموديولات.
     *
     * php artisan migrate --seed
     */
    public function run()
    {
        $this->call([
            EducationalFoundationSeeder::class,
            ChildrenGuardiansPermissionSeeder::class,
            ClassroomsAndEnrollmentSeeder::class,
            AttendancePermissionSeeder::class,
            SubscriptionPermissionSeeder::class,
            FinancialPermissionSeeder::class,
            NotificationSeeder::class,
            ReportPermissionSeeder::class,
            SuperAdminPermissionSeeder::class,
        ]);
    }
}
