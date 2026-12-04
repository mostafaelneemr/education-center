<?php

Route::post('/reset-password','Auth\LoginController@updatePassword')->name('system.reset-password');

Auth::routes(['register' => false, 'reset' => false, 'verify' => false]);

Route::get('/user/change-password', 'UserController@changePassword')->name('system.user.change-password');

Route::post('/user/change-password', 'UserController@changePasswordPost')->name('system.user.change-password-post');

Route::get('/user/profile-update', 'UserController@editProfile')->name('system.user.profile');
Route::get('/user/show-profile', 'UserController@showProfile')->name('system.user.show-profile');

Route::patch('/user/update-profile', 'UserController@updateProfile')->name('system.user.update-profile');


Route::resource('/user', 'UserController', ['as' => 'system']); //

Route::get('/user/get-activity-log/{id}', 'UserController@getUserActivityLog')->name('system.get-user-activity-log'); //
Route::get('/user/get-auth-session/{id}', 'UserController@getAuthSession')->name('system.get-auth-session'); //

Route::get('/ajax', 'AjaxController@index')->name('system.misc.ajax'); //

Route::resource('/permission-group', 'PermissionGroupsController', ['as' => 'system']); //

Route::get('/', 'Dashboard@index')->name('system.dashboard');
Route::get('/user-sessions', 'AuthSessionController@authSessionForUser')->name('system.user.user-sessions');
Route::resource('/auth-sessions', 'AuthSessionController', ['as' => 'system']); //
// Activity LOG
Route::get( '/activity-log/{ID}', 'ActivityController@show' )->name( 'system.activity-log.show' ); //
Route::get( '/activity-log', 'ActivityController@index' )->name( 'system.activity-log.index' ); //

// Children Management
Route::get('/child/search-guardians', 'ChildController@searchGuardians')->name('system.child.search-guardians');
Route::post('/child/{child}/assign-guardian', 'ChildController@assignGuardian')->name('system.child.assign-guardian');
Route::delete('/child/{child}/remove-guardian/{guardian}', 'ChildController@removeGuardian')->name('system.child.remove-guardian');
Route::resource('/child', 'ChildController', ['as' => 'system']);

// Guardians Management
Route::get('/guardian/search-children', 'GuardianController@searchChildren')->name('system.guardian.search-children');
Route::post('/guardian/{guardian}/assign-child', 'GuardianController@assignChild')->name('system.guardian.assign-child');
Route::delete('/guardian/{guardian}/remove-child/{child}', 'GuardianController@removeChild')->name('system.guardian.remove-child');
Route::resource('/guardian', 'GuardianController', ['as' => 'system']);

// Classrooms Management
Route::resource('/classroom', 'ClassroomController', ['as' => 'system']);

// Enrollment Management
Route::post('/enrollment/{enrollment}/transfer', 'EnrollmentController@transfer')->name('system.enrollment.transfer');
Route::post('/enrollment/{enrollment}/cancel', 'EnrollmentController@cancel')->name('system.enrollment.cancel');
Route::resource('/enrollment', 'EnrollmentController', ['as' => 'system']);

// Attendance Management
Route::get('/attendance/daily', 'AttendanceController@daily')->name('system.attendance.daily');
Route::get('/attendance/history', 'AttendanceController@history')->name('system.attendance.history');
Route::get('/attendance/pickup-history', 'AttendanceController@pickupHistory')->name('system.attendance.pickup-history');
Route::get('/attendance/reports', 'AttendanceController@reports')->name('system.attendance.reports');
Route::get('/child/{child}/pickup-contacts', 'AttendanceController@childPickupContacts')->name('system.child.pickup-contacts');
Route::post('/attendance/check-in', 'AttendanceController@checkIn')->name('system.attendance.check-in');
Route::post('/attendance/{attendance}/check-out', 'AttendanceController@checkOut')->name('system.attendance.check-out');
Route::post('/attendance/handover', 'AttendanceController@recordPickup')->name('system.attendance.handover');
Route::post('/attendance/bulk-store', 'AttendanceController@bulkStore')->name('system.attendance.bulk-store');
Route::post('/attendance/mark-absent', 'AttendanceController@markAbsent')->name('system.attendance.mark-absent');
Route::post('/attendance', 'AttendanceController@store')->name('system.attendance.store');
Route::patch('/attendance/{attendance}', 'AttendanceController@update')->name('system.attendance.update');
Route::delete('/attendance/{attendance}', 'AttendanceController@destroy')->name('system.attendance.destroy');
Route::get('/attendance', 'AttendanceController@daily')->name('system.attendance.index');

// Subscriptions & Packages Management
Route::resource('/subscription-plan', 'SubscriptionPlanController', ['as' => 'system']);
Route::get('/child-subscription/reports', 'ChildSubscriptionController@reports')->name('system.child-subscription.reports');
Route::post('/child-subscription/{child_subscription}/deduct-usage', 'ChildSubscriptionController@deductUsage')->name('system.child-subscription.deduct-usage');
Route::post('/child-subscription/{child_subscription}/reverse-usage', 'ChildSubscriptionController@reverseUsage')->name('system.child-subscription.reverse-usage');
Route::post('/child-subscription/{child_subscription}/renew', 'ChildSubscriptionController@renew')->name('system.child-subscription.renew');
Route::post('/child-subscription/{child_subscription}/suspend', 'ChildSubscriptionController@suspend')->name('system.child-subscription.suspend');
Route::post('/child-subscription/{child_subscription}/resume', 'ChildSubscriptionController@resume')->name('system.child-subscription.resume');
Route::post('/child-subscription/{child_subscription}/cancel', 'ChildSubscriptionController@cancel')->name('system.child-subscription.cancel');
Route::post('/child-subscription/{child_subscription}/reconcile', 'ChildSubscriptionController@reconcileUsage')->name('system.child-subscription.reconcile');
Route::resource('/child-subscription', 'ChildSubscriptionController', ['as' => 'system']);

// Financial Module: Invoices, Payments, Fees, and Reports
// إدارة الرسوم والخدمات
Route::resource('/fee', 'FeePackageAddonController', ['as' => 'system']);

// إدارة الفواتير المالية
Route::get('/invoice/student-billing-info', 'InvoiceController@studentBillingInfo')->name('system.invoice.student-billing-info');
Route::get('/invoice/{invoice}/print', 'InvoiceController@print')->name('system.invoice.print');
Route::post('/invoice/{invoice}/cancel', 'InvoiceController@cancel')->name('system.invoice.cancel');
Route::post('/invoice/subscription/{subscription}', 'InvoiceController@createFromSubscription')->name('system.invoice.create-from-subscription');
Route::resource('/invoice', 'InvoiceController', ['as' => 'system']);

// إدارة سندات القبض والدفع
Route::get('/payment/pending-invoices', 'PaymentController@getPendingInvoices')->name('system.payment.pending-invoices');
Route::get('/payment/{payment}/receipt', 'PaymentController@receipt')->name('system.payment.receipt');
Route::post('/payment/{payment}/reverse', 'PaymentController@reverse')->name('system.payment.reverse');
Route::resource('/payment', 'PaymentController', ['as' => 'system']);

// التقارير المالية
Route::get('/finance/reports', 'FinancialReportController@index')->name('system.finance.reports');

// =========================================================================
// نظام الإشعارات والتواصل مع أولياء الأمور (Task 6 - Notifications & Parent Communication)
// =========================================================================

// مركز الإشعارات الداخلي للمستخدمين المسجلين
Route::get('/notifications', 'NotificationCenterController@index')->name('system.notifications.index');
Route::post('/notifications/{id}/read', 'NotificationCenterController@markAsRead')->name('system.notifications.mark-read');
Route::post('/notifications/mark-all-read', 'NotificationCenterController@markAllAsRead')->name('system.notifications.mark-all-read');
Route::get('/notifications/unread-count', 'NotificationCenterController@getUnreadCount')->name('system.notifications.unread-count');

// التواصل مع أولياء الأمور (فردي وجماعي ومعاينة القوالب)
Route::get('/communication', 'ParentCommunicationController@index')->name('system.communication.index');
Route::get('/communication/create', 'ParentCommunicationController@create')->name('system.communication.create');
Route::post('/communication', 'ParentCommunicationController@store')->name('system.communication.store');
Route::post('/communication/bulk', 'ParentCommunicationController@bulk')->name('system.communication.bulk');
Route::post('/communication/preview-template', 'ParentCommunicationController@previewTemplate')->name('system.communication.preview-template');
Route::get('/communication/{communication}', 'ParentCommunicationController@show')->name('system.communication.show');

// إدارة قوالب الرسائل القابلة لإعادة الاستخدام
Route::resource('/communication-template', 'CommunicationTemplateController', ['as' => 'system']);

// إعدادات وتفضيلات قنوات الإشعارات التلقائية
Route::get('/notification-settings', 'NotificationSettingsController@index')->name('system.notification-settings.index');
Route::get('/center-settings', 'CenterSettingsController@index')->name('system.center-settings.index');
Route::post('/center-settings', 'CenterSettingsController@update')->name('system.center-settings.update');
Route::post('/notification-settings', 'NotificationSettingsController@update')->name('system.notification-settings.update');

// =========================================================================
// مركز ولوحات التقارير الموحدة (Task 7 - Dashboards & Reports)
// =========================================================================
Route::get('/reports', 'ReportController@index')->name('system.reports.index');
Route::get('/reports/students', 'ReportController@students')->name('system.reports.students');
Route::get('/reports/attendance', 'ReportController@attendance')->name('system.reports.attendance');
Route::get('/reports/subscriptions', 'ReportController@subscriptions')->name('system.reports.subscriptions');
Route::get('/reports/invoices', 'ReportController@invoices')->name('system.reports.invoices');
Route::get('/reports/payments', 'ReportController@payments')->name('system.reports.payments');
Route::get('/reports/summary', 'ReportController@summary')->name('system.reports.summary');
Route::get('/reports/export/{type}', 'ReportController@export')->name('system.reports.export');


// ===================== السنتر التعليمي =====================
Route::prefix('center')->name('system.center.')->namespace('Center')->group(function () {
    Route::resource('branches', 'BranchController')->except(['show', 'destroy']);
    Route::resource('rooms', 'RoomController')->except(['show', 'destroy']);
    Route::resource('teachers', 'TeacherController')->except(['destroy']);
    Route::post('teachers/{teacher}/agreements', 'TeacherController@storeAgreement')->name('teachers.agreements.store');
    Route::resource('groups', 'GroupController')->except(['destroy']);
    Route::post('groups/{group}/enroll', 'GroupController@enroll')->name('groups.enroll');
    Route::post('enrollments/{enrollment}/withdraw', 'GroupController@withdraw')->name('enrollments.withdraw');
    Route::post('enrollments/{enrollment}/transfer', 'GroupController@transfer')->name('enrollments.transfer');
    Route::resource('students', 'StudentController')->except(['destroy']);

    // جداول المواعيد الأسبوعية وكشف التعارض
    Route::get('schedules', 'ScheduleController@index')->name('schedules.index');
    Route::post('schedules', 'ScheduleController@store')->name('schedules.store');
    Route::delete('schedules/{schedule}', 'ScheduleController@destroy')->name('schedules.destroy');

    // الحصص والحضور بالحصة
    Route::get('sessions', 'SessionController@index')->name('sessions.index');
    Route::post('sessions', 'SessionController@store')->name('sessions.store');
    Route::get('sessions/{session}', 'SessionController@show')->name('sessions.show');
    Route::post('sessions/{session}/attendance', 'SessionController@saveAttendance')->name('sessions.attendance');
    Route::post('sessions/{session}/check-in', 'SessionController@checkIn')->name('sessions.check-in');
    Route::post('sessions/{session}/status', 'SessionController@updateStatus')->name('sessions.status');

    // كشوف حساب وتسويات المدرسين
    Route::get('settlements', 'SettlementController@index')->name('settlements.index');
    Route::get('settlements/create', 'SettlementController@create')->name('settlements.create');
    Route::get('settlements/preview', 'SettlementController@preview')->name('settlements.preview');
    Route::post('settlements', 'SettlementController@store')->name('settlements.store');
    Route::get('settlements/{settlement}', 'SettlementController@show')->name('settlements.show');
    Route::post('settlements/{settlement}/pay', 'SettlementController@markPaid')->name('settlements.pay');
    Route::post('settlements/{settlement}/cancel', 'SettlementController@cancel')->name('settlements.cancel');
    Route::get('settlements/{settlement}/receipt', 'SettlementController@receipt')->name('settlements.receipt');
});
