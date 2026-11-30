    <?php

return [


    [
        'group_title' => __('Users'),
        'name' => __('User'),
        'permissions' => [
            'view-all-user' => ['system.user.index','system.user.show', 'system.get-user-activity-log'],
            'create-user' => ['system.user.create', 'system.user.store'],
            'update-user' => ['system.user.edit', 'system.user.update']
        ]
    ],


    [
        'group_title' => __('Children & Guardians'),
        'name' => __('Children'),
        'permissions' => [
            'view-all-children' => ['system.child.index', 'system.child.show', 'system.child.search-guardians'],
            'create-child' => ['system.child.create', 'system.child.store'],
            'update-child' => ['system.child.edit', 'system.child.update', 'system.child.assign-guardian', 'system.child.remove-guardian'],
            'delete-child' => ['system.child.destroy'],
            'view-child-medical' => ['system.child.medical'],
        ]
    ],

    [
        'name' => __('Guardians'),
        'permissions' => [
            'view-all-guardians' => ['system.guardian.index', 'system.guardian.show', 'system.guardian.search-children'],
            'create-guardian' => ['system.guardian.create', 'system.guardian.store'],
            'update-guardian' => ['system.guardian.edit', 'system.guardian.update', 'system.guardian.assign-child', 'system.guardian.remove-child'],
            'delete-guardian' => ['system.guardian.destroy'],
        ]
    ],

    [
        'group_title' => __('Classrooms & Enrollments'),
        'name' => __('Classrooms'),
        'permissions' => [
            'view-all-classrooms' => ['system.classroom.index', 'system.classroom.show'],
            'create-classroom' => ['system.classroom.create', 'system.classroom.store'],
            'update-classroom' => ['system.classroom.edit', 'system.classroom.update'],
            'delete-classroom' => ['system.classroom.destroy'],
        ]
    ],

    [
        'name' => __('Enrollments'),
        'permissions' => [
            'view-all-enrollments' => ['system.enrollment.index', 'system.enrollment.show'],
            'create-enrollment' => ['system.enrollment.create', 'system.enrollment.store'],
            'update-enrollment' => ['system.enrollment.edit', 'system.enrollment.update'],
            'transfer-enrollment' => ['system.enrollment.transfer'],
            'cancel-enrollment' => ['system.enrollment.cancel'],
            'delete-enrollment' => ['system.enrollment.destroy'],
        ]
    ],

    [
        'group_title' => __('Attendance Management'),
        'name' => __('Attendance'),
        'permissions' => [
            'view-daily-attendance' => ['system.attendance.daily', 'system.attendance.index'],
            'record-attendance' => ['system.attendance.check-in', 'system.attendance.store', 'system.attendance.mark-absent', 'system.attendance.bulk-store'],
            'record-check-out' => ['system.attendance.check-out'],
            'record-handover' => ['system.attendance.handover', 'system.child.pickup-contacts'],
            'edit-attendance' => ['system.attendance.update'],
            'delete-attendance' => ['system.attendance.destroy'],
            'view-attendance-history' => ['system.attendance.history', 'system.attendance.pickup-history', 'system.attendance.reports'],
        ]
    ],

    [
        'group_title' => __('Subscriptions & Packages'),
        'name' => __('Subscription Plans'),
        'permissions' => [
            'view-all-plans' => ['system.subscription-plan.index', 'system.subscription-plan.show'],
            'create-plan' => ['system.subscription-plan.create', 'system.subscription-plan.store'],
            'update-plan' => ['system.subscription-plan.edit', 'system.subscription-plan.update'],
            'delete-plan' => ['system.subscription-plan.destroy'],
        ]
    ],

    [
        'name' => __('Child Subscriptions'),
        'permissions' => [
            'view-all-child-subscriptions' => ['system.child-subscription.index', 'system.child-subscription.show', 'system.child-subscription.reports'],
            'assign-subscription' => ['system.child-subscription.create', 'system.child-subscription.store'],
            'update-subscription' => ['system.child-subscription.edit', 'system.child-subscription.update'],
            'suspend-subscription' => ['system.child-subscription.suspend', 'system.child-subscription.resume'],
            'renew-subscription' => ['system.child-subscription.renew'],
            'cancel-subscription' => ['system.child-subscription.cancel'],
            'deduct-usage' => ['system.child-subscription.deduct-usage', 'system.child-subscription.reconcile'],
            'reverse-usage' => ['system.child-subscription.reverse-usage'],
            'delete-subscription' => ['system.child-subscription.destroy'],
        ]
    ],

    [
        'group_title' => __('Financial Management'),
        'name' => __('Invoices'),
        'permissions' => [
            'view-all-invoices' => ['system.invoice.index', 'system.invoice.show', 'system.invoice.print'],
            'create-invoice' => ['system.invoice.create', 'system.invoice.store', 'system.invoice.create-from-subscription'],
            'cancel-invoice' => ['system.invoice.cancel'],
        ]
    ],

    [
        'name' => __('Payments'),
        'permissions' => [
            'view-all-payments' => ['system.payment.index', 'system.payment.show', 'system.payment.receipt', 'system.payment.pending-invoices'],
            'record-payment' => ['system.payment.create', 'system.payment.store'],
            'reverse-payment' => ['system.payment.reverse'],
        ]
    ],

    [
        'name' => __('Fee Definitions'),
        'permissions' => [
            'view-all-fees' => ['system.fee.index'],
            'create-fee' => ['system.fee.create', 'system.fee.store'],
            'update-fee' => ['system.fee.edit', 'system.fee.update'],
            'delete-fee' => ['system.fee.destroy'],
        ]
    ],

    [
        'name' => __('Financial Reports'),
        'permissions' => [
            'view-financial-reports' => ['system.finance.reports'],
        ]
    ],

    [
        'group_title' => __('Notifications & Communication'),
        'name' => __('In-App Notifications'),
        'permissions' => [
            'view-notifications' => [
                'system.notifications.index',
                'system.notifications.mark-read',
                'system.notifications.mark-all-read',
                'system.notifications.unread-count',
            ],
        ]
    ],

    [
        'name' => __('Parent Communication'),
        'permissions' => [
            'view-communications' => [
                'system.communication.index',
                'system.communication.show',
            ],
            'send-communication' => [
                'system.communication.create',
                'system.communication.store',
                'system.communication.bulk',
                'system.communication.preview-template',
            ],
        ]
    ],

    [
        'name' => __('Communication Templates'),
        'permissions' => [
            'manage-communication-templates' => [
                'system.communication-template.index',
                'system.communication-template.create',
                'system.communication-template.store',
                'system.communication-template.show',
                'system.communication-template.edit',
                'system.communication-template.update',
                'system.communication-template.destroy',
            ],
        ]
    ],

    [
        'name' => __('Notification Settings'),
        'permissions' => [
            'manage-notification-settings' => [
                'system.notification-settings.index',
                'system.notification-settings.update',
            ],
        ]
    ],

    [
        'name' => __('Permission Group'),
        'permissions' => [
            'view-all-permission-groups' => ['system.permission-group.index'],
            'create-permission-group' => ['system.permission-group.create', 'system.permission-group.store'],
            'update-permission-group' => ['system.permission-group.edit', 'system.permission-group.update']
        ]
    ],

    [
        'group_title' => __('Setting'),
        'name' => __('Activity Log'),
        'permissions' => [
            'view-activity-log'=>['system.activity-log.index','system.activity-log.show'],
            'view-log-viewer'=>[ 'log-viewer.index'],
            'git-version-control'=>[ 'system.git-version-control'],
            'view-shipping-log'=>['system.shipping-log.index','system.shipping-log.show'],

        ]
    ],

    [
        'name' => __('Auth Sessions'),
        'permissions' => [
            'view-auth-session' => ['system.auth-sessions.index', 'system.get-auth-session', 'system.auth-sessions.show'],
            'delete-auth-session' => ['system.auth-sessions.destroy'],
            'view-log-viewer'=>[ 'log-viewer.index'],
        ]
    ],
    [
        'group_title' => __('Reports & Analytics'),
        'name' => __('System Reports'),
        'permissions' => [
            'view-reports-hub' => [
                'system.reports.index',
                'system.reports.export',
            ],
            'view-student-reports' => [
                'system.reports.students',
            ],
            'view-attendance-reports' => [
                'system.reports.attendance',
            ],
            'view-subscription-reports' => [
                'system.reports.subscriptions',
            ],
            'view-invoice-reports' => [
                'system.reports.invoices',
            ],
            'view-payment-reports' => [
                'system.reports.payments',
            ],
            'view-management-summary-report' => [
                'system.reports.summary',
            ],
        ]
    ],

];
