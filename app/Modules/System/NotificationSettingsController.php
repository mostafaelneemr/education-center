<?php

namespace App\Modules\System;

use App\Models\NotificationSetting;
use Illuminate\Http\Request;

/**
 * متحكم إعدادات وتفضيلات الإشعارات (NotificationSettingsController)
 *
 * مسؤول عن:
 * - إدارة خيارات وتفضيلات الإشعارات التلقائية للمركز التعليمي (حضور، اشتراكات، فواتير).
 * - تمكين الإدارة من تشغيل أو إيقاف أي حدث إشعاري في النظام بنقرة واحدة.
 */
class NotificationSettingsController extends SystemController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        $this->viewData['pageTitle'] = __('إعدادات وتفضيلات الإشعارات');
        $this->viewData['breadcrumb'] = [
            ['text' => __('مركز الاتصال')],
            ['text' => __('الإعدادات'), 'url' => route('system.notification-settings.index')],
        ];

        $defaultSettings = [
            'notify_on_absence'             => ['desc' => __('إشعار ولي الأمر عند تسجيل غياب الطالب'), 'default' => true, 'category' => 'attendance'],
            'notify_on_late'                => ['desc' => __('إشعار ولي الأمر عند وصول الطالب متأخراً'), 'default' => true, 'category' => 'attendance'],
            'notify_on_checkin'             => ['desc' => __('إشعار ولي الأمر بتسجيل الدخول وبدء اليوم'), 'default' => false, 'category' => 'attendance'],
            'notify_on_checkout'            => ['desc' => __('إشعار ولي الأمر بتسليم وانصراف الطالب'), 'default' => true, 'category' => 'attendance'],
            'notify_on_subscription_expiry' => ['desc' => __('تذكير باقتراب انتهاء الاشتراك الدراسي'), 'default' => true, 'category' => 'subscription'],
            'notify_on_low_balance'         => ['desc' => __('تنبيه بانخفاض رصيد الباقة المرنة'), 'default' => true, 'category' => 'subscription'],
            'notify_on_invoice_issued'      => ['desc' => __('إشعار ولي الأمر بصدور فاتورة دراسية جديدة'), 'default' => true, 'category' => 'finance'],
            'notify_on_payment_confirmed'   => ['desc' => __('إرسال إيصال سداد فوري بعد اعتماد سند القبض'), 'default' => true, 'category' => 'finance'],
        ];

        $settings = [];
        foreach ($defaultSettings as $key => $meta) {
            $settings[$key] = [
                'value'       => NotificationSetting::getVal($key, $meta['default']),
                'desc'        => $meta['desc'],
                'category'    => $meta['category'],
            ];
        }

        $this->viewData['settings'] = $settings;
        return $this->view('communication.settings', $this->viewData);
    }

    public function update(Request $request)
    {
        $keys = [
            'notify_on_absence',
            'notify_on_late',
            'notify_on_checkin',
            'notify_on_checkout',
            'notify_on_subscription_expiry',
            'notify_on_low_balance',
            'notify_on_invoice_issued',
            'notify_on_payment_confirmed',
        ];

        foreach ($keys as $key) {
            $val = $request->has($key) ? true : false;
            NotificationSetting::setVal($key, $val);
        }

        flash_msg('success', __('تم تحديث تفضيلات وإعدادات الإشعارات بنجاح.'));
        return redirect()->route('system.notification-settings.index');
    }
}
