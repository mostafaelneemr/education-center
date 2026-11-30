<?php

namespace App\Services;

use App\Models\User;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * خدمة مركز الإشعارات للمستخدمين (NotificationCenterService)
 *
 * تتولى هذه الخدمة عرض وإدارة الإشعارات الداخلية للمستخدم المسجل:
 * 1. عزل تام وصارم بين المستخدمين (User Isolation): لا يمكن لمستخدم رؤية أو تعديل إشعارات غيره.
 * 2. إدارة حالات القراءة (Read / Unread) مع تحديد إشعار بعينه أو تحديد الكل كمقروء.
 * 3. تزويد الهيدر بعدد الإشعارات غير المقروءة لتحديث شارة التنبيهات (Badge Counter).
 * 4. دعم الفلترة حسب التصنيف وحالة القراءة.
 */
class NotificationCenterService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * إعداد بيانات شاشة مركز الإشعارات للمستخدم الحالي
     */
    public function loadViewData(): array
    {
        $this->pageTitle(__('مركز الإشعارات'));
        $this->breadcrumb(__('النظام'));
        $this->breadcrumb(__('الإشعارات'), 'system.notifications.index');

        $this->tableColumns([
            __('العنوان'),
            __('الرسالة'),
            __('التصنيف'),
            __('تاريخ الإشعار'),
            __('الحالة'),
            __('الخيارات'),
        ]);

        $this->jsColumns([
            'title'      => 'title',
            'message'    => 'message',
            'category'   => 'category',
            'created_at' => 'created_at',
            'status'     => 'status',
            'action'     => 'action',
        ]);

        return $this->retunData;
    }

    /**
     * تجهيز بيانات إشعارات المستخدم الحالي لجدول الـ DataTables مع العزل الصارم
     */
    public function loadDataTableData(User $user, ?Request $request = null)
    {
        $request = $request ?: request();

        // استعلام إشعارات المستخدم الحالي حصراً لضمان العزل والأمان
        $query = $user->notifications()->select('notifications.*');

        if ($request->filled('status')) {
            if ($request->status === 'unread') {
                $query->whereNull('read_at');
            } elseif ($request->status === 'read') {
                $query->whereNotNull('read_at');
            }
        }

        return Datatables::of($query)
            ->addColumn('title', function ($data) {
                $d = $data->data;
                $title = $d['title'] ?? __('إشعار جديد');
                $bold = is_null($data->read_at) ? 'fw-bolder text-dark' : 'text-muted';
                return '<span class="' . $bold . '">' . e($title) . '</span>';
            })
            ->addColumn('message', function ($data) {
                $d = $data->data;
                return e($d['message'] ?? '');
            })
            ->addColumn('category', function ($data) {
                $d = $data->data;
                $cat = $d['category'] ?? 'general';
                return '<span class="badge badge-light-primary">' . e($cat) . '</span>';
            })
            ->editColumn('created_at', function ($data) {
                return $data->created_at ? $data->created_at->diffForHumans() : '-';
            })
            ->addColumn('status', function ($data) {
                return is_null($data->read_at)
                    ? '<span class="badge badge-warning">' . __('غير مقروء') . '</span>'
                    : '<span class="badge badge-light-success">' . __('مقروء') . '</span>';
            })
            ->addColumn('action', function ($data) {
                $btns = '<div class="btn-group">';
                if (is_null($data->read_at)) {
                    $btns .= '<button type="button" class="btn btn-sm btn-light-success mark-read-btn" data-id="' . $data->id . '" title="' . __('تحديد كمقروء') . '"><i class="fa fa-check"></i></button>';
                }
                $btns .= '</div>';
                return $btns;
            })
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * تعليم إشعار فردي كمقروء مع التحقق الصارم من ملكية الإشعار للمستخدم
     *
     * @param User $user المستخدم الحالي
     * @param string $notificationId معرف الإشعار
     * @return array
     */
    public function markAsRead(User $user, string $notificationId): array
    {
        $notification = $user->notifications()->where('id', $notificationId)->first();

        if (!$notification) {
            return [
                'status'  => false,
                'message' => __('الإشعار غير موجود أو لا تملك صلاحية الوصول إليه.'),
            ];
        }

        $notification->markAsRead();

        return [
            'status'  => true,
            'message' => __('تم تحديد الإشعار كمقروء.'),
        ];
    }

    /**
     * تعليم كافة الإشعارات غير المقروءة للمستخدم كمقروءة دفعة واحدة
     *
     * @param User $user
     * @return array
     */
    public function markAllAsRead(User $user): array
    {
        $user->unreadNotifications->markAsRead();

        return [
            'status'  => true,
            'message' => __('تم تحديد كافة الإشعارات كمقروءة.'),
        ];
    }

    /**
     * جلب عدد الإشعارات غير المقروءة لشارة التنبيهات في واجهة المستخدم
     *
     * @param User $user
     * @return int
     */
    public function getUnreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }
}
