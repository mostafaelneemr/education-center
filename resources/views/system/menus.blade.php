@php
    $menu['Dashboard'] = [
        'permission' => ['system.dashboard'],
        'url' => route('system.dashboard'),
        'icon' => '<i class="fa fa-tachometer-alt"></i>',
        'text' => __('Dashboard'),
    ];

    // ===================== السنتر التعليمي =====================
    $menu['CenterStudents'] = [
        'permission' => ['system.center.students.index', 'system.guardian.index'],
        'icon' => '<i class="fa fa-user-graduate"></i>',
        'text' => 'الطلاب وأولياء الأمور',
        'sub' => [
            [
                'permission' => ['system.center.students.index'],
                'url' => route('system.center.students.index'),
                'text' => 'الطلاب',
                'icon' => '<i class="fa fa-user-graduate"></i>',
            ],
            [
                'permission' => ['system.guardian.index'],
                'url' => route('system.guardian.index'),
                'text' => 'أولياء الأمور',
                'icon' => '<i class="fa fa-user-friends"></i>',
            ],
        ],
    ];

    $menu['CenterGroups'] = [
        'permission' => [
            'system.center.groups.index',
            'system.center.teachers.index',
            'system.center.schedules.index',
            'system.center.sessions.index',
            'system.center.settlements.index',
        ],
        'icon' => '<i class="fa fa-layer-group"></i>',
        'text' => 'المجموعات والمدرسون',
        'sub' => [
            [
                'permission' => ['system.center.groups.index'],
                'url' => route('system.center.groups.index'),
                'text' => 'المجموعات',
                'icon' => '<i class="fa fa-layer-group"></i>',
            ],
            [
                'permission' => ['system.center.schedules.index'],
                'url' => route('system.center.schedules.index'),
                'text' => 'جدول المواعيد',
                'icon' => '<i class="fa fa-calendar-alt"></i>',
            ],
            [
                'permission' => ['system.center.sessions.index'],
                'url' => route('system.center.sessions.index'),
                'text' => 'الحصص والحضور',
                'icon' => '<i class="fa fa-clipboard-check"></i>',
            ],
            [
                'permission' => ['system.center.teachers.index'],
                'url' => route('system.center.teachers.index'),
                'text' => 'المدرسون',
                'icon' => '<i class="fa fa-chalkboard-teacher"></i>',
            ],
            [
                'permission' => ['system.center.settlements.index'],
                'url' => route('system.center.settlements.index'),
                'text' => 'حسابات المدرسين',
                'icon' => '<i class="fa fa-calculator"></i>',
            ],
        ],
    ];

    $menu['CenterSetup'] = [
        'permission' => ['system.center.branches.index', 'system.center.rooms.index'],
        'icon' => '<i class="fa fa-building"></i>',
        'text' => 'الفروع والقاعات',
        'sub' => [
            [
                'permission' => ['system.center.branches.index'],
                'url' => route('system.center.branches.index'),
                'text' => 'الفروع',
                'icon' => '<i class="fa fa-building"></i>',
            ],
            [
                'permission' => ['system.center.rooms.index'],
                'url' => route('system.center.rooms.index'),
                'text' => 'القاعات',
                'icon' => '<i class="fa fa-door-open"></i>',
            ],
        ],
    ];

    $menu['ChildrenGuardians'] = [
        'permission' => [
            'system.child.index', 'system.child.show', 'system.child.create', 'system.child.edit',
            'system.guardian.index', 'system.guardian.show', 'system.guardian.create', 'system.guardian.edit',
        ],
        'icon' => '<i class="fa fa-child"></i>',
        'text' => __('Children & Guardians'),
        'sub' => [
            [
                'permission' => ['system.child.index', 'system.child.show', 'system.child.create', 'system.child.edit'],
                'url' => route('system.child.index'),
                'text' => __('Children'),
                'icon' => '<i class="fa fa-baby"></i>',
            ],
            [
                'permission' => ['system.guardian.index', 'system.guardian.show', 'system.guardian.create', 'system.guardian.edit'],
                'url' => route('system.guardian.index'),
                'text' => __('Guardians'),
                'icon' => '<i class="fa fa-user-friends"></i>',
            ],
        ],
    ];

    $menu['ClassroomsEnrollments'] = [
        'permission' => [
            'system.classroom.index', 'system.classroom.show', 'system.classroom.create', 'system.classroom.edit',
            'system.enrollment.index', 'system.enrollment.show', 'system.enrollment.create', 'system.enrollment.edit',
        ],
        'icon' => '<i class="fa fa-chalkboard-teacher"></i>',
        'text' => __('Classrooms & Enrollments'),
        'sub' => [
            [
                'permission' => ['system.classroom.index', 'system.classroom.show', 'system.classroom.create', 'system.classroom.edit'],
                'url' => route('system.classroom.index'),
                'text' => __('Classrooms'),
                'icon' => '<i class="fa fa-school"></i>',
            ],
            [
                'permission' => ['system.enrollment.index', 'system.enrollment.show', 'system.enrollment.create', 'system.enrollment.edit'],
                'url' => route('system.enrollment.index'),
                'text' => __('Enrollments'),
                'icon' => '<i class="fa fa-user-graduate"></i>',
            ],
        ],
    ];

    $menu['Attendance'] = [
        'permission' => [
            'system.attendance.daily', 'system.attendance.index', 'system.attendance.history',
            'system.attendance.pickup-history', 'system.attendance.reports',
        ],
        'icon' => '<i class="fa fa-calendar-check"></i>',
        'text' => __('Attendance'),
        'sub' => [
            [
                'permission' => ['system.attendance.daily', 'system.attendance.index'],
                'url' => route('system.attendance.daily'),
                'text' => __('Daily Attendance'),
                'icon' => '<i class="fa fa-clipboard-check"></i>',
            ],
            [
                'permission' => ['system.attendance.history'],
                'url' => route('system.attendance.history'),
                'text' => __('Attendance History'),
                'icon' => '<i class="fa fa-history"></i>',
            ],
            [
                'permission' => ['system.attendance.pickup-history'],
                'url' => route('system.attendance.pickup-history'),
                'text' => __('Pickup & Handover History'),
                'icon' => '<i class="fa fa-handshake"></i>',
            ],
            [
                'permission' => ['system.attendance.reports'],
                'url' => route('system.attendance.reports'),
                'text' => __('Attendance Reports'),
                'icon' => '<i class="fa fa-chart-bar"></i>',
            ],
        ],
    ];

    $menu['SubscriptionsPackages'] = [
        'permission' => [
            'system.subscription-plan.index', 'system.subscription-plan.show', 'system.subscription-plan.create', 'system.subscription-plan.edit',
            'system.child-subscription.index', 'system.child-subscription.show', 'system.child-subscription.create', 'system.child-subscription.edit',
        ],
        'icon' => '<i class="fa fa-cubes"></i>',
        'text' => __('Subscriptions & Packages'),
        'sub' => [
            [
                'permission' => ['system.subscription-plan.index', 'system.subscription-plan.show', 'system.subscription-plan.create', 'system.subscription-plan.edit'],
                'url' => route('system.subscription-plan.index'),
                'text' => __('Subscription Plans'),
                'icon' => '<i class="fa fa-layer-group"></i>',
            ],
            [
                'permission' => ['system.child-subscription.index', 'system.child-subscription.show', 'system.child-subscription.create', 'system.child-subscription.edit'],
                'url' => route('system.child-subscription.index'),
                'text' => __('Child Subscriptions'),
                'icon' => '<i class="fa fa-id-badge"></i>',
            ],
            [
                'permission' => ['system.child-subscription.reports', 'system.child-subscription.index'],
                'url' => route('system.child-subscription.reports'),
                'text' => __('Subscription Reports'),
                'icon' => '<i class="fa fa-chart-pie"></i>',
            ],
        ],
    ];

    $menu['Finance'] = [
        'permission' => [
            'system.invoice.index', 'system.invoice.show', 'system.invoice.create',
            'system.payment.index', 'system.payment.show', 'system.payment.create',
            'system.fee.index', 'system.fee.create', 'system.finance.reports',
        ],
        'icon' => '<i class="fa fa-file-invoice-dollar"></i>',
        'text' => __('Finance & Invoicing'),
        'sub' => [
            [
                'permission' => ['system.invoice.index', 'system.invoice.show', 'system.invoice.create'],
                'url' => route('system.invoice.index'),
                'text' => __('Invoices'),
                'icon' => '<i class="fa fa-receipt"></i>',
            ],
            [
                'permission' => ['system.payment.index', 'system.payment.show', 'system.payment.create'],
                'url' => route('system.payment.index'),
                'text' => __('Payments & Receipts'),
                'icon' => '<i class="fa fa-money-bill-wave"></i>',
            ],
            [
                'permission' => ['system.fee.index', 'system.fee.create'],
                'url' => route('system.fee.index'),
                'text' => __('Fee Definitions'),
                'icon' => '<i class="fa fa-tags"></i>',
            ],
            [
                'permission' => ['system.finance.reports'],
                'url' => route('system.finance.reports'),
                'text' => __('Financial Reports'),
                'icon' => '<i class="fa fa-chart-line"></i>',
            ],
        ],
    ];

    $menu['Communication'] = [
        'permission' => [
            'system.notifications.index',
            'system.communication.index', 'system.communication.create',
            'system.communication-template.index',
            'system.notification-settings.index',
        ],
        'icon' => '<i class="fa fa-paper-plane"></i>',
        'text' => __('Communication & Alerts'),
        'sub' => [
            [
                'permission' => ['system.notifications.index'],
                'url' => route('system.notifications.index'),
                'text' => __('Notification Center'),
                'icon' => '<i class="fa fa-bell"></i>',
            ],
            [
                'permission' => ['system.communication.index'],
                'url' => route('system.communication.index'),
                'text' => __('Parent Communications'),
                'icon' => '<i class="fa fa-comments"></i>',
            ],
            [
                'permission' => ['system.communication.create'],
                'url' => route('system.communication.create'),
                'text' => __('Send Message'),
                'icon' => '<i class="fa fa-paper-plane"></i>',
            ],
            [
                'permission' => ['system.communication-template.index'],
                'url' => route('system.communication-template.index'),
                'text' => __('Message Templates'),
                'icon' => '<i class="fa fa-layer-group"></i>',
            ],
            [
                'permission' => ['system.notification-settings.index'],
                'url' => route('system.notification-settings.index'),
                'text' => __('Notification Settings'),
                'icon' => '<i class="fa fa-sliders-h"></i>',
            ],
        ],
    ];

    $menu['Reports'] = [
        'permission' => [
            'system.reports.index', 'system.reports.students', 'system.reports.attendance',
            'system.reports.subscriptions', 'system.reports.invoices', 'system.reports.payments',
            'system.reports.summary',
        ],
        'icon' => '<i class="fa fa-chart-pie"></i>',
        'text' => __('Reports & Analytics'),
        'sub' => [
            [
                'permission' => ['system.reports.index'],
                'url' => route('system.reports.index'),
                'text' => __('Reports Hub'),
                'icon' => '<i class="fa fa-th-large"></i>',
            ],
            [
                'permission' => ['system.reports.students'],
                'url' => route('system.reports.students'),
                'text' => __('Student & Enrollment Report'),
                'icon' => '<i class="fa fa-user-graduate"></i>',
            ],
            [
                'permission' => ['system.reports.attendance'],
                'url' => route('system.reports.attendance'),
                'text' => __('Attendance Report'),
                'icon' => '<i class="fa fa-calendar-check"></i>',
            ],
            [
                'permission' => ['system.reports.subscriptions'],
                'url' => route('system.reports.subscriptions'),
                'text' => __('Subscription Report'),
                'icon' => '<i class="fa fa-cubes"></i>',
            ],
            [
                'permission' => ['system.reports.invoices'],
                'url' => route('system.reports.invoices'),
                'text' => __('Financial & Invoices Report'),
                'icon' => '<i class="fa fa-file-invoice-dollar"></i>',
            ],
            [
                'permission' => ['system.reports.payments'],
                'url' => route('system.reports.payments'),
                'text' => __('Collection & Payment Report'),
                'icon' => '<i class="fa fa-money-check-alt"></i>',
            ],
            [
                'permission' => ['system.reports.summary'],
                'url' => route('system.reports.summary'),
                'text' => __('Executive Summary Report'),
                'icon' => '<i class="fa fa-briefcase"></i>',
            ],
        ],
    ];

    $menu['User'] = [
        'permission' => ['system.user.index','system.user.show','system.user.create','system.user.edit',
            'system.permission-group.index','system.permission-group.edit','system.permission-group.create',
            'system.departments.index','system.departments.edit','system.departments.create',
        ],
        'icon' => '<i class="fa fa-users"></i>',
        'text' => __('User'),
        'sub' => [
            [
                'permission' => ['system.user.index', 'system.user.show', 'system.user.create','system.user.edit'],
                'url' => route('system.user.index'),
                'text' => __('View'),
                'icon' => '<i class="fa fa-eye"></i>',
            ],
            [
                'permission' => ['system.permission-group.index','system.permission-group.edit',
                                    'system.permission-group.create',
                ],
                'url' => route('system.permission-group.index'),
                'text' => __('Permission Group'),
                'icon' => '<i class="fa fa-lock"></i>',
            ],

        ],
    ];



    $menu['Setting'] = [

        'permission' => ['system.center-settings.index', 'system.activity-log.index','system.activity-log.show','system.auth-sessions.index',
                           'system.country.index',
                           'system.region.index',
                           'system.city.index',
                           'system.zone.index'],
        'icon' => '<i class="fa fa-cog"></i>',
        'text' => __('Setting'),
        'sub' => [
            [
                'permission' => ['system.center-settings.index'],
                'url' => route('system.center-settings.index'),
                'text' => __('إعدادات المنشأة'),
                'icon' => '<i class="fa fa-building"></i>',
            ],
            [
                'permission' => ['system.activity-log.index', 'system.activity-log.show'],
                'url' => route('system.activity-log.index'),
                'text' => __('Activity Log'),
                'icon' => ' <i class="fa fa-solid fa-magnifying-glass"></i>',
            ],

            [
                'permission'=> ['system.auth-sessions.index'],
                'url'=> route('system.auth-sessions.index'),
                'icon'=>'<i class="fa fa-user-tie"></i>',
                'text'=> __('Auth Sessions'),
            ],

        ],
    ];

    // شاشات خاصة بالحضانة لا تُستخدم في السنتر (تبقى مساراتها موجودة لحين إزالتها)
    unset($menu['ChildrenGuardians'], $menu['ClassroomsEnrollments'], $menu['Attendance'], $menu['SubscriptionsPackages']);
@endphp

@foreach ($menu as $onemenu)
    {!! generateMenu($onemenu) !!}
@endforeach
