<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * غارس صلاحيات مركز ولوحات التقارير (ReportPermissionSeeder)
 *
 * يقوم هذا الغارس بتسجيل وتعيين كافة مسارات وصلاحيات تقارير النظام الستة لمجموعة المشرفين:
 * - مركز التقارير الموحد: system.reports.index
 * - تقرير الطلاب والتسجيل: system.reports.students
 * - تقرير الحضور والغياب: system.reports.attendance
 * - تقرير الاشتراكات والباقات: system.reports.subscriptions
 * - تقرير الفواتير والذمم: system.reports.invoices
 * - تقرير سندات القبض والتحصيلات: system.reports.payments
 * - تقرير الملخص التنفيذي للإدارة: system.reports.summary
 * - عمليات التصدير الآمنة: system.reports.export
 */
class ReportPermissionSeeder extends Seeder
{
    public function run()
    {
        $supervisorGroupId = DB::table('permission_groups')->where('is_supervisor', 1)->value('id') ?: 1;

        $routes = [
            'system.reports.index',
            'system.reports.students',
            'system.reports.attendance',
            'system.reports.subscriptions',
            'system.reports.invoices',
            'system.reports.payments',
            'system.reports.summary',
            'system.reports.export',
        ];

        foreach ($routes as $route) {
            DB::table('permissions')->updateOrInsert(
                [
                    'route_name'          => $route,
                    'permission_group_id' => $supervisorGroupId,
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
