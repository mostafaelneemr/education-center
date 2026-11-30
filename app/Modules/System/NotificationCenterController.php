<?php

namespace App\Modules\System;

use App\Services\NotificationCenterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * متحكم مركز الإشعارات للمستخدمين (NotificationCenterController)
 *
 * مسؤول عن:
 * - استعراض الإشعارات الخاصة بالمستخدم المسجل حالياً حصراً.
 * - إتاحة فرز الإشعارات المقروءة وغير المقروءة.
 * - تعليم إشعار بعينه أو كافة الإشعارات كمقروءة.
 * - إرجاع عدد الإشعارات غير المقروءة لتحديث شارة الهيدر (Header Counter).
 */
class NotificationCenterController extends SystemController
{
    protected $notificationCenterService;

    public function __construct(NotificationCenterService $notificationCenterService)
    {
        parent::__construct();
        $this->notificationCenterService = $notificationCenterService;
    }

    /**
     * عرض قائمة إشعارات المستخدم الحالي
     */
    public function index(Request $request)
    {
        $user = Auth::guard('user')->user();

        if ($request->isDataTable) {
            return $this->notificationCenterService->loadDataTableData($user, $request);
        }

        return $this->view('notifications.index', $this->notificationCenterService->loadViewData());
    }

    /**
     * تعليم إشعار محدد كمقروء للمستخدم الحالي
     */
    public function markAsRead(Request $request, $id)
    {
        $user = Auth::guard('user')->user();
        $result = $this->notificationCenterService->markAsRead($user, $id);

        if ($result['status']) {
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }

    /**
     * تعليم كافة إشعارات المستخدم الحالي كمقروءة
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::guard('user')->user();
        $result = $this->notificationCenterService->markAllAsRead($user);

        return $this->success($result['message']);
    }

    /**
     * جلب عدد الإشعارات غير المقروءة لشارة التنبيهات
     */
    public function getUnreadCount(Request $request)
    {
        $user = Auth::guard('user')->user();
        $count = $user ? $this->notificationCenterService->getUnreadCount($user) : 0;

        return response()->json([
            'status'       => true,
            'unread_count' => $count,
        ]);
    }
}
