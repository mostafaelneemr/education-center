<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * غارس صلاحيات الموديل المالي (FinancialPermissionSeeder)
 *
 * يقوم بتسجيل صلاحيات الفواتير والمدفوعات ودليل الرسوم والتقارير المالية لمجموعة المشرفين.
 */
class FinancialPermissionSeeder extends Seeder
{
    public function run()
    {
        $supervisorGroupId = DB::table('permission_groups')->where('is_supervisor', 1)->value('id') ?: 1;

        $routes = [
            'system.invoice.index',
            'system.invoice.show',
            'system.invoice.create',
            'system.invoice.store',
            'system.invoice.print',
            'system.invoice.cancel',
            'system.invoice.create-from-subscription',
            'system.payment.index',
            'system.payment.show',
            'system.payment.create',
            'system.payment.store',
            'system.payment.receipt',
            'system.payment.reverse',
            'system.payment.pending-invoices',
            'system.fee.index',
            'system.fee.create',
            'system.fee.store',
            'system.fee.edit',
            'system.fee.update',
            'system.fee.destroy',
            'system.finance.reports',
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
