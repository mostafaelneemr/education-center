<?php

return [

    // ===================== السنتر التعليمي =====================
    [
        'group_title' => __('السنتر التعليمي - الطلاب وأولياء الأمور'),
        'name' => __('طلاب السنتر'),
        'permissions' => [
            'عرض طلاب السنتر'   => ['system.center.students.index', 'system.center.students.show'],
            'إضافة طالب سنتر'   => ['system.center.students.create', 'system.center.students.store'],
            'تعديل بيانات طالب' => ['system.center.students.edit', 'system.center.students.update'],
        ],
    ],

    [
        'name' => __('أولياء الأمور'),
        'permissions' => [
            'عرض أولياء الأمور'  => ['system.guardian.index', 'system.guardian.show', 'system.guardian.search-children'],
            'إضافة ولي أمر'      => ['system.guardian.create', 'system.guardian.store'],
            'تعديل ولي أمر'      => ['system.guardian.edit', 'system.guardian.update', 'system.guardian.assign-child', 'system.guardian.remove-child'],
            'حذف ولي أمر'        => ['system.guardian.destroy'],
        ],
    ],

    [
        'group_title' => __('السنتر التعليمي - المجموعات والمدرسون'),
        'name' => __('المجموعات الدراسية'),
        'permissions' => [
            'عرض المجموعات'              => ['system.center.groups.index', 'system.center.groups.show'],
            'إنشاء مجموعة'               => ['system.center.groups.create', 'system.center.groups.store'],
            'تعديل مجموعة'               => ['system.center.groups.edit', 'system.center.groups.update'],
            'تسجيل ونقل وانسحاب الطلاب' => ['system.center.groups.enroll', 'system.center.enrollments.withdraw', 'system.center.enrollments.transfer'],
        ],
    ],

    [
        'name' => __('المدرسون واتفاقات المحاسبة'),
        'permissions' => [
            'عرض المدرسين'             => ['system.center.teachers.index', 'system.center.teachers.show'],
            'إضافة مدرس'               => ['system.center.teachers.create', 'system.center.teachers.store'],
            'تعديل بيانات مدرس'        => ['system.center.teachers.edit', 'system.center.teachers.update'],
            'إدارة اتفاقات المدرسين'   => ['system.center.teachers.agreements.store'],
        ],
    ],

    [
        'name' => __('جدول المواعيد والحصص والحضور'),
        'permissions' => [
            'عرض جدول المواعيد'       => ['system.center.schedules.index'],
            'إدارة جدول المواعيد'     => ['system.center.schedules.store', 'system.center.schedules.destroy'],
            'عرض الحصص والحضور'       => ['system.center.sessions.index', 'system.center.sessions.show'],
            'فتح حصة وتسجيل الحضور'   => ['system.center.sessions.store', 'system.center.sessions.attendance', 'system.center.sessions.check-in', 'system.center.sessions.status'],
        ],
    ],

    [
        'name' => __('حسابات ومستحقات المدرسين'),
        'permissions' => [
            'عرض كشوف المستحقات'      => ['system.center.settlements.index', 'system.center.settlements.show', 'system.center.settlements.receipt'],
            'إصدار كشف مستحقات'       => ['system.center.settlements.create', 'system.center.settlements.preview', 'system.center.settlements.store'],
            'صرف / إلغاء كشف مستحقات' => ['system.center.settlements.pay', 'system.center.settlements.cancel'],
        ],
    ],

    [
        'group_title' => __('السنتر التعليمي - الفروع والقاعات'),
        'name' => __('الفروع'),
        'permissions' => [
            'عرض الفروع'   => ['system.center.branches.index'],
            'إضافة فرع'    => ['system.center.branches.create', 'system.center.branches.store'],
            'تعديل فرع'    => ['system.center.branches.edit', 'system.center.branches.update'],
        ],
    ],

    [
        'name' => __('القاعات'),
        'permissions' => [
            'عرض القاعات'  => ['system.center.rooms.index'],
            'إضافة قاعة'   => ['system.center.rooms.create', 'system.center.rooms.store'],
            'تعديل قاعة'   => ['system.center.rooms.edit', 'system.center.rooms.update'],
        ],
    ],

    // ===================== المالية والفواتير =====================
    [
        'group_title' => __('المالية والفواتير'),
        'name' => __('الفواتير'),
        'permissions' => [
            'عرض وطباعة الفواتير' => ['system.invoice.index', 'system.invoice.show', 'system.invoice.print'],
            'إصدار فاتورة'        => ['system.invoice.create', 'system.invoice.store', 'system.invoice.student-billing-info', 'system.invoice.create-from-subscription'],
            'إلغاء فاتورة'        => ['system.invoice.cancel'],
        ],
    ],

    [
        'name' => __('سندات القبض والمدفوعات'),
        'permissions' => [
            'عرض وطباعة السندات' => ['system.payment.index', 'system.payment.show', 'system.payment.receipt', 'system.payment.pending-invoices'],
            'تسجيل سند قبض'      => ['system.payment.create', 'system.payment.store'],
            'استرداد / عكس سند'  => ['system.payment.reverse'],
        ],
    ],

    [
        'name' => __('دليل الرسوم والخدمات'),
        'permissions' => [
            'عرض الرسوم'   => ['system.fee.index'],
            'إضافة رسم'    => ['system.fee.create', 'system.fee.store'],
            'تعديل رسم'    => ['system.fee.edit', 'system.fee.update'],
            'حذف رسم'      => ['system.fee.destroy'],
        ],
    ],

    [
        'name' => __('التقارير المالية'),
        'permissions' => [
            'عرض التقارير المالية' => ['system.finance.reports'],
        ],
    ],

    // ===================== التواصل والتنبيهات =====================
    [
        'group_title' => __('التواصل والتنبيهات'),
        'name' => __('مركز الإشعارات'),
        'permissions' => [
            'عرض الإشعارات الداخلية' => [
                'system.notifications.index',
                'system.notifications.mark-read',
                'system.notifications.mark-all-read',
                'system.notifications.unread-count',
            ],
        ],
    ],

    [
        'name' => __('مراسلات أولياء الأمور'),
        'permissions' => [
            'عرض سجل المراسلات' => [
                'system.communication.index',
                'system.communication.show',
            ],
            'إرسال رسائل لأولياء الأمور' => [
                'system.communication.create',
                'system.communication.store',
                'system.communication.bulk',
                'system.communication.preview-template',
            ],
        ],
    ],

    [
        'name' => __('قوالب الرسائل'),
        'permissions' => [
            'إدارة قوالب الرسائل' => [
                'system.communication-template.index',
                'system.communication-template.create',
                'system.communication-template.store',
                'system.communication-template.show',
                'system.communication-template.edit',
                'system.communication-template.update',
                'system.communication-template.destroy',
            ],
        ],
    ],

    [
        'name' => __('إعدادات الإشعارات'),
        'permissions' => [
            'إدارة إعدادات الإشعارات' => [
                'system.notification-settings.index',
                'system.notification-settings.update',
            ],
        ],
    ],

    // ===================== التقارير والتحليلات =====================
    [
        'group_title' => __('التقارير والتحليلات'),
        'name' => __('تقارير النظام'),
        'permissions' => [
            'مركز التقارير والتصدير' => ['system.reports.index', 'system.reports.export'],
            'تقرير الطلاب والتسجيل'  => ['system.reports.students'],
            'تقرير الحضور'           => ['system.reports.attendance'],
            'تقرير الاشتراكات'       => ['system.reports.subscriptions'],
            'تقرير الفواتير'         => ['system.reports.invoices'],
            'تقرير المدفوعات'        => ['system.reports.payments'],
            'تقرير الملخص التنفيذي'  => ['system.reports.summary'],
        ],
    ],

    // ===================== المستخدمون والصلاحيات =====================
    [
        'group_title' => __('المستخدمون والصلاحيات'),
        'name' => __('المستخدمون'),
        'permissions' => [
            'عرض المستخدمين'  => ['system.user.index', 'system.user.show', 'system.get-user-activity-log'],
            'إضافة مستخدم'    => ['system.user.create', 'system.user.store'],
            'تعديل مستخدم'    => ['system.user.edit', 'system.user.update'],
        ],
    ],

    [
        'name' => __('مجموعات الصلاحيات'),
        'permissions' => [
            'عرض مجموعات الصلاحيات'   => ['system.permission-group.index'],
            'إضافة مجموعة صلاحيات'    => ['system.permission-group.create', 'system.permission-group.store'],
            'تعديل مجموعة صلاحيات'    => ['system.permission-group.edit', 'system.permission-group.update'],
        ],
    ],

    // ===================== الإعدادات =====================
    [
        'group_title' => __('الإعدادات'),
        'name' => __('إعدادات المنشأة'),
        'permissions' => [
            'إدارة إعدادات المنشأة' => ['system.center-settings.index', 'system.center-settings.update'],
        ],
    ],

    [
        'name' => __('سجل النشاطات'),
        'permissions' => [
            'عرض سجل النشاطات' => ['system.activity-log.index', 'system.activity-log.show'],
        ],
    ],

    [
        'name' => __('جلسات الدخول'),
        'permissions' => [
            'عرض جلسات الدخول' => ['system.auth-sessions.index', 'system.get-auth-session', 'system.auth-sessions.show'],
            'إنهاء جلسة دخول'  => ['system.auth-sessions.destroy'],
        ],
    ],

];
