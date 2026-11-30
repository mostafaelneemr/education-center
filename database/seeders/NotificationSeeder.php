<?php

namespace Database\Seeders;

use App\Models\CommunicationTemplate;
use App\Models\NotificationSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * غارس بيانات نظام الإشعارات والتواصل (NotificationSeeder)
 *
 * يقوم بتهيئة:
 * 1. الإعدادات والتفضيلات الافتراضية للإشعارات التلقائية (حضور، اشتراكات، فواتير).
 * 2. قوالب الرسائل القياسية ثنائية اللغة (عربي / إنجليزي) مع المتغيرات المعتمدة.
 * 3. صلاحيات مركز الإشعارات والمراسلات لمجموعة المشرفين (Supervisors).
 */
class NotificationSeeder extends Seeder
{
    public function run()
    {
        // 1. غرس الإعدادات الافتراضية
        $defaultSettings = [
            'notify_on_absence'             => ['desc' => 'إشعار ولي الأمر عند تسجيل غياب الطالب', 'val' => '1', 'cat' => 'attendance'],
            'notify_on_late'                => ['desc' => 'إشعار ولي الأمر عند وصول الطالب متأخراً', 'val' => '1', 'cat' => 'attendance'],
            'notify_on_checkin'             => ['desc' => 'إشعار ولي الأمر بتسجيل الدخول وبدء اليوم', 'val' => '0', 'cat' => 'attendance'],
            'notify_on_checkout'            => ['desc' => 'إشعار ولي الأمر بتسليم وانصراف الطالب', 'val' => '1', 'cat' => 'attendance'],
            'notify_on_subscription_expiry' => ['desc' => 'تذكير باقتراب انتهاء الاشتراك الدراسي', 'val' => '1', 'cat' => 'subscription'],
            'notify_on_low_balance'         => ['desc' => 'تنبيه بانخفاض رصيد الباقة المرنة', 'val' => '1', 'cat' => 'subscription'],
            'notify_on_invoice_issued'      => ['desc' => 'إشعار ولي الأمر بصدور فاتورة دراسية جديدة', 'val' => '1', 'cat' => 'finance'],
            'notify_on_payment_confirmed'   => ['desc' => 'إرسال إيصال سداد فوري بعد اعتماد سند القبض', 'val' => '1', 'cat' => 'finance'],
        ];

        foreach ($defaultSettings as $key => $meta) {
            NotificationSetting::updateOrCreate(
                ['setting_key' => $key],
                [
                    'setting_value'  => $meta['val'],
                    'description_ar' => $meta['desc'],
                    'category'       => $meta['cat'],
                ]
            );
        }

        // 2. غرس قوالب الرسائل النموذجية
        $templates = [
            [
                'code'        => 'attendance_absence',
                'name'        => 'إشعار غياب طالب',
                'category'    => 'attendance',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'تنبيه غياب: الطالب {student_name}',
                'body'        => 'عزيزي ولي الأمر {guardian_name}، نود إحاطتكم علماً بغياب الطالب {student_name} عن الحضور اليوم بتاريخ {date}. نرجو التواصل مع الإدارة لإبداء سبب الغياب أو الاطمئنان على سلامته.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'attendance_late',
                'name'        => 'إشعار تأخر طالب عن الحضور',
                'category'    => 'attendance',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'تنبيه تأخر: الطالب {student_name}',
                'body'        => 'مرحباً {guardian_name}، تم تسجيل وصول الطالب {student_name} متأخراً اليوم {date} في تمام الساعة {time}.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'attendance_checkin',
                'name'        => 'إشعار وصول وبدء اليوم الدراسي',
                'category'    => 'attendance',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'وصول آمن: {student_name}',
                'body'        => 'مرحباً {guardian_name}، وصل الطالب {student_name} بأمان إلى المركز في تمام الساعة {time}، ونتمنى له يوماً دراسياً موفقاً.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'attendance_checkout',
                'name'        => 'إشعار تسليم وانصراف الطالب',
                'category'    => 'attendance',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'تسليم وانصراف الطالب {student_name}',
                'body'        => 'عزيزي {guardian_name}، تم تسليم الطالب {student_name} وتسجيل انصرافه اليوم {date} في تمام الساعة {time}. نشكركم على حسن تعاونكم.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'subscription_expiring_soon',
                'name'        => 'تذكير باقتراب انتهاء الاشتراك',
                'category'    => 'subscription',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'تذكير بقرب انتهاء اشتراك {student_name}',
                'body'        => 'عزيزي {guardian_name}، نود تذكيركم باقتراب موعد انتهاء باقة ({plan_name}) للطالب {student_name} بتاريخ {expiry_date}. يرجى مراجعة إدارة المركز للتجديد وضمان استمرار الخدمة.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'subscription_low_balance',
                'name'        => 'تنبيه انخفاض رصيد الباقة',
                'category'    => 'subscription',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'تنبيه انخفاض رصيد الباقة للطالب {student_name}',
                'body'        => 'عزيزي {guardian_name}، لقد شارف رصيد باقة ({plan_name}) للطالب {student_name} على الانتهاء. الرصيد المتبقي حالياً: {remaining_balance}. نوصي بشحن أو تجديد الباقة في أقرب وقت.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'invoice_issued',
                'name'        => 'إشعار صدور فاتورة دراسية جديدة',
                'category'    => 'invoice',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'صدور فاتورة دراسية رقم {invoice_number}',
                'body'        => 'مرحباً {guardian_name}، تم إصدار الفاتورة رقم {invoice_number} للطالب {student_name} بقيمة إجمالية {total_amount} ج.م والمستحق سداده {balance_due} ج.م. يمكنكم مراجعة وسداد الفاتورة عبر إدارة الحسابات.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'payment_confirmed',
                'name'        => 'إيصال استلام وسداد مالي معتمد',
                'category'    => 'invoice',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'إيصال سداد مالي رقم {payment_number}',
                'body'        => 'عزيزي {guardian_name}، نشكركم على سداد المبلغ {paid_amount} ج.م بموجب سند القبض رقم {payment_number} للطالب {student_name}. تم تحديث حالة الحساب بنجاح.',
                'is_active'   => 1,
            ],
            [
                'code'        => 'payment_reversed',
                'name'        => 'إشعار إلغاء أو استرداد سند قبض',
                'category'    => 'invoice',
                'channel'     => 'in_app',
                'language'    => 'ar',
                'subject'     => 'إلغاء سند قبض رقم {payment_number}',
                'body'        => 'مرحباً {guardian_name}، نود إحاطتكم بأنه تم إلغاء/عكس سند القبض رقم {payment_number} بقيمة {paid_amount} ج.م للطالب {student_name}. يرجى مراجعة إدارة الحسابات لأي استفسار.',
                'is_active'   => 1,
            ],
        ];

        foreach ($templates as $t) {
            CommunicationTemplate::updateOrCreate(
                ['code' => $t['code']],
                $t
            );
        }

        // 3. غرس الصلاحيات
        $supervisorGroupId = DB::table('permission_groups')->where('is_supervisor', 1)->value('id') ?: 1;

        $routes = [
            'system.notifications.index',
            'system.notifications.mark-read',
            'system.notifications.mark-all-read',
            'system.notifications.unread-count',
            'system.communication.index',
            'system.communication.show',
            'system.communication.create',
            'system.communication.store',
            'system.communication.bulk',
            'system.communication.preview-template',
            'system.communication-template.index',
            'system.communication-template.create',
            'system.communication-template.store',
            'system.communication-template.show',
            'system.communication-template.edit',
            'system.communication-template.update',
            'system.communication-template.destroy',
            'system.notification-settings.index',
            'system.notification-settings.update',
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
