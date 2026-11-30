<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\PermissionGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassroomsAndEnrollmentSeeder extends Seeder
{
    /**
     * Run the database seeds to register module permissions, academic years, and age groups.
     */
    public function run(): void
    {
        // 1. Ensure Super Admin permission group exists and has Task 3 permissions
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
            // Classrooms
            'system.classroom.index',
            'system.classroom.show',
            'system.classroom.create',
            'system.classroom.store',
            'system.classroom.edit',
            'system.classroom.update',
            'system.classroom.destroy',

            // Enrollments
            'system.enrollment.index',
            'system.enrollment.show',
            'system.enrollment.create',
            'system.enrollment.store',
            'system.enrollment.edit',
            'system.enrollment.update',
            'system.enrollment.transfer',
            'system.enrollment.cancel',
            'system.enrollment.destroy',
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

        // 2. Ensure default Academic Year exists
        if (AcademicYear::count() === 0) {
            AcademicYear::create([
                'name_ar'    => 'العام الدراسي 2026-2027',
                'name_en'    => 'Academic Year 2026-2027',
                'start_date' => '2026-09-01',
                'end_date'   => '2027-06-30',
                'is_active'  => true,
                'status'     => 'active',
            ]);
        }

        // 3. Ensure default Age Groups exist
        if (AgeGroup::count() === 0) {
            $ageGroups = [
                [
                    'name_ar'        => 'فئة الرضع (0 - 1 سنة)',
                    'name_en'        => 'Infants (0 - 1 Year)',
                    'min_age_months' => 0,
                    'max_age_months' => 12,
                    'description_ar' => 'برنامج الرعاية الخاصة بالأطفال الرضع من الولادة حتى سنة واحدة.',
                    'description_en' => 'Specialized infant care program from birth to 12 months.',
                    'status'         => 'active',
                ],
                [
                    'name_ar'        => 'فئة الدارجين (1 - 2 سنة)',
                    'name_en'        => 'Toddlers (1 - 2 Years)',
                    'min_age_months' => 12,
                    'max_age_months' => 24,
                    'description_ar' => 'برنامج تنمية المهارات الحركية والاستكشاف للأطفال من عمر سنة حتى سنتين.',
                    'description_en' => 'Exploration and motor skills development program for children aged 1-2.',
                    'status'         => 'active',
                ],
                [
                    'name_ar'        => 'فئة ما قبل الروضة (2 - 4 سنوات)',
                    'name_en'        => 'Preschool (2 - 4 Years)',
                    'min_age_months' => 24,
                    'max_age_months' => 48,
                    'description_ar' => 'أنشطة تعليمية مبكرة وبناء التفاعل الاجتماعي والمهارات اللغوية.',
                    'description_en' => 'Early learning, language skills, and social interaction activities.',
                    'status'         => 'active',
                ],
                [
                    'name_ar'        => 'فئة الروضة (4 - 6 سنوات)',
                    'name_en'        => 'Kindergarten (4 - 6 Years)',
                    'min_age_months' => 48,
                    'max_age_months' => 72,
                    'description_ar' => 'التهيئة الشاملة للمدرسة الابتدائية وبناء الثقة والمعرفة الأساسية.',
                    'description_en' => 'Comprehensive school readiness, basic concepts, and confidence building.',
                    'status'         => 'active',
                ],
            ];

            foreach ($ageGroups as $groupData) {
                AgeGroup::create($groupData);
            }
        }
    }
}
