<?php

namespace App\Services;

use App\Models\Child;
use App\Models\CommunicationTemplate;
use App\Models\Guardian;
use App\Models\ParentCommunication;
use App\Models\User;
use App\Notifications\ParentEventNotification;
use App\Services\Communication\Contracts\MessagingProviderInterface;
use App\Services\Communication\Providers\NullMessagingProvider;
use Carbon\Carbon;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * خدمة التواصل والمراسلات مع أولياء الأمور (ParentCommunicationService)
 *
 * تتولى هذه الخدمة كافة متطلبات التواصل الفردي والجماعي مع أولياء أمور الطلاب:
 * 1. التحقق الصارم من شرعية العلاقة بين الطالب وولي الأمر لمنع تسريب بيانات الاتصال.
 * 2. دمج وتطبيق قوالب الرسائل الجاهزة والمتغيرات المعتمدة (Placeholders) بأمان.
 * 3. حماية المراسلات من التكرار والازدواجية باستخدام مفاتيح التفرد (Idempotency Keys).
 * 4. احترام تفضيلات أولياء الأمور وقنوات التواصل وخيارات إلغاء الاشتراك (Opt-out).
 * 5. توثيق سجلات التسليم والموظف المنشئ للأثر المحاسبي والإداري (Audit Trail).
 */
class ParentCommunicationService extends BaseService
{
    protected $messagingProvider;

    public function __construct(?MessagingProviderInterface $messagingProvider = null)
    {
        parent::__construct();
        $this->messagingProvider = $messagingProvider ?: new NullMessagingProvider();
    }

    /**
     * إعداد بيانات شاشة سجل مراسلات أولياء الأمور
     */
    public function loadViewData(): array
    {
        $this->pageTitle(__('سجل التواصل مع أولياء الأمور'));
        $this->breadcrumb(__('مركز الاتصال'));
        $this->breadcrumb(__('المراسلات'), 'system.communication.index');

        $this->tableColumns([
            __('ولي الأمر'),
            __('الطالب'),
            __('الموضوع'),
            __('القناة'),
            __('التصنيف'),
            __('الحالة'),
            __('تاريخ الإرسال'),
            __('المرسل'),
            __('الخيارات'),
        ]);

        $this->jsColumns([
            'guardian'    => 'guardian',
            'child'       => 'child',
            'subject'     => 'subject',
            'channel'     => 'channel',
            'category'    => 'category',
            'status'      => 'status',
            'sent_at'     => 'sent_at',
            'sender'      => 'sender',
            'action'      => 'action',
        ]);

        return $this->retunData;
    }

    /**
     * تجهيز بيانات سجل المراسلات لجدول DataTables مع الفلاتر
     */
    public function loadDataTableData(?Request $request = null)
    {
        $request = $request ?: request();

        $query = ParentCommunication::with(['guardian', 'child', 'sender'])
            ->select('parent_communications.*');

        if ($request->filled('guardian_id')) {
            $query->where('guardian_id', $request->guardian_id);
        }
        if ($request->filled('child_id')) {
            $query->where('child_id', $request->child_id);
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('sent_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('sent_at', '<=', $request->to_date);
        }

        return Datatables::eloquent($query)
            ->addColumn('guardian', function ($data) {
                return $data->guardian ? e($data->guardian->full_name) : '-';
            })
            ->addColumn('child', function ($data) {
                return $data->child ? e($data->child->full_name) : '-';
            })
            ->editColumn('subject', function ($data) {
                return '<a href="' . route('system.communication.show', $data->id) . '" class="fw-bold text-primary">'
                    . e($data->subject) . '</a>';
            })
            ->editColumn('channel', function ($data) {
                return $this->renderChannelBadge($data->channel);
            })
            ->editColumn('category', function ($data) {
                return '<span class="badge badge-light-dark">' . e(__($data->category)) . '</span>';
            })
            ->editColumn('status', function ($data) {
                return $this->renderStatusBadge($data->status);
            })
            ->editColumn('sent_at', function ($data) {
                return $data->sent_at ? $data->sent_at->format('Y-m-d H:i') : '-';
            })
            ->addColumn('sender', function ($data) {
                return $data->sender ? e($data->sender->name) : __('النظام التلقائي');
            })
            ->addColumn('action', function ($data) {
                return '<a href="' . route('system.communication.show', $data->id) . '" class="btn btn-sm btn-info" title="' . __('عرض التفاصيل') . '"><i class="fa fa-eye"></i></a>';
            })
            ->escapeColumns([])
            ->make(true);
    }

    protected function renderChannelBadge(string $channel): string
    {
        switch ($channel) {
            case ParentCommunication::CHANNEL_IN_APP:
                return '<span class="badge badge-info">' . __('إشعار داخلي') . '</span>';
            case ParentCommunication::CHANNEL_EMAIL:
                return '<span class="badge badge-primary">' . __('بريد إلكتروني') . '</span>';
            case ParentCommunication::CHANNEL_SMS:
                return '<span class="badge badge-success">' . __('رسالة SMS') . '</span>';
            case ParentCommunication::CHANNEL_WHATSAPP:
                return '<span class="badge badge-success">' . __('واتساب') . '</span>';
            default:
                return '<span class="badge badge-secondary">' . e($channel) . '</span>';
        }
    }

    protected function renderStatusBadge(string $status): string
    {
        switch ($status) {
            case ParentCommunication::STATUS_DELIVERED:
            case ParentCommunication::STATUS_SENT:
                return '<span class="badge badge-success">' . __('تم الإرسال') . '</span>';
            case ParentCommunication::STATUS_QUEUED:
                return '<span class="badge badge-warning">' . __('في قائمة الانتظار') . '</span>';
            case ParentCommunication::STATUS_FAILED:
                return '<span class="badge badge-danger">' . __('فشل الإرسال') . '</span>';
            default:
                return '<span class="badge badge-light">' . e($status) . '</span>';
        }
    }

    /**
     * إرسال رسالة أو إشعار لولي أمر معين مع التحقق الصارم من الصلاحيات والعلاقات
     *
     * @param Guardian $guardian ولي الأمر المستلم
     * @param array $data بيانات الرسالة (الموضوع، النص، القالب، المتغيرات، القناة، مفتاح التفرد)
     * @param int|null $senderUserId الموظف المرسل (أو null للنظام التلقائي)
     * @return array نتيجة الإرسال
     */
    public function sendMessageToGuardian(Guardian $guardian, array $data, ?int $senderUserId = null): array
    {
        // 1. فحص مفتاح التفرد (Idempotency Key) لمنع التكرار التلقائي للحدث نفسه
        if (!empty($data['idempotency_key'])) {
            $existing = ParentCommunication::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return [
                    'status'   => true,
                    'data'     => $existing,
                    'message'  => __('تم إرسال هذا الإشعار مسبقاً لهذا الحدث منعاً للتكرار.'),
                    'existing' => true,
                ];
            }
        }

        // 2. التحقق من علاقة الطالب بولي أمره إن تم تحديد طالب معين
        $childId = $data['child_id'] ?? null;
        $child = null;
        if ($childId) {
            $child = Child::find($childId);
            if ($child) {
                $isRelated = $guardian->children()->where('children.id', $childId)->exists();
                if (!$isRelated) {
                    return [
                        'status'  => false,
                        'message' => __('ولي الأمر المختار غير مرتبط بهذا الطالب.'),
                    ];
                }
            }
        }

        // 3. معالجة القالب أو استخدام النصوص المباشرة
        $subject = $data['subject'] ?? '';
        $body = $data['message_body'] ?? '';
        $templateId = $data['template_id'] ?? null;

        if ($templateId) {
            $template = CommunicationTemplate::find($templateId);
            if ($template && $template->is_active) {
                $rendered = $template->render($data['placeholders'] ?? []);
                $subject = $template->subject ? $rendered['subject'] : $subject;
                $body = $rendered['body'];
            }
        }

        if (empty(trim($body))) {
            return [
                'status'  => false,
                'message' => __('نص الرسالة لا يمكن أن يكون فارغاً.'),
            ];
        }

        // 4. تحديد قناة الإرسال واحترام تفضيلات ولي الأمر
        $channel = $data['channel'] ?? ParentCommunication::CHANNEL_IN_APP;
        if ($channel === ParentCommunication::CHANNEL_EMAIL && $guardian->opt_out_email) {
            $channel = ParentCommunication::CHANNEL_IN_APP; // fallback to in-app
        }

        $recipientContact = $channel === ParentCommunication::CHANNEL_EMAIL
            ? $guardian->email
            : ($guardian->phone_primary ?? $guardian->phone_secondary);

        DB::beginTransaction();
        try {
            $communication = ParentCommunication::create([
                'guardian_id'       => $guardian->id,
                'child_id'          => $childId,
                'sender_user_id'    => $senderUserId ?: (auth('user')->id() ?: null),
                'template_id'       => $templateId,
                'channel'           => $channel,
                'category'          => $data['category'] ?? 'general',
                'subject'           => $subject ?: __('إشعار من المركز التعليمي'),
                'message_body'      => $body,
                'recipient_contact' => $recipientContact,
                'status'            => ParentCommunication::STATUS_SENT,
                'idempotency_key'   => $data['idempotency_key'] ?? null,
                'sent_at'           => now(),
            ]);

            // 5. إطلاق الإشعار عبر قناة الإشعارات (Database Notification / Mail)
            $notificationData = [
                'child_id'    => $childId,
                'child_name'  => $child ? $child->full_name : null,
                'guardian_id' => $guardian->id,
                'comm_id'     => $communication->id,
            ];

            $notification = new ParentEventNotification(
                $communication->subject,
                $communication->message_body,
                $communication->category,
                $notificationData,
                $data['action_url'] ?? null
            );

            $guardian->notify($notification);

            // في حال كان لولي الأمر حساب مستخدم مرتبط في النظام
            if ($guardian->user_id) {
                $user = User::find($guardian->user_id);
                if ($user) {
                    $user->notify($notification);
                }
            }

            DB::commit();

            return [
                'status'  => true,
                'data'    => $communication,
                'message' => __('تم إرسال الرسالة بنجاح لولي الأمر :name.', ['name' => $guardian->full_name]),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('فشل إرسال الرسالة: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * إرسال رسالة جماعية لمجموعة محددة ومصرح بها من أولياء الأمور (Bulk Communication)
     *
     * @param array $data بيانات الإرسال مع مصفوفة guardian_ids
     * @param int|null $senderUserId
     * @return array
     */
    public function sendBulkMessage(array $data, ?int $senderUserId = null): array
    {
        $guardianIds = $data['guardian_ids'] ?? [];
        if (empty($guardianIds) || !is_array($guardianIds)) {
            return [
                'status'  => false,
                'message' => __('يجب تحديد ولي أمر واحد على الأقل للإرسال الجماعي.'),
            ];
        }

        $guardians = Guardian::whereIn('id', $guardianIds)->where('status', 'active')->get();
        if ($guardians->isEmpty()) {
            return [
                'status'  => false,
                'message' => __('لا يوجد أولياء أمور نشطون في القائمة المحددة.'),
            ];
        }

        $sentCount = 0;
        $failedCount = 0;

        foreach ($guardians as $guardian) {
            $singleData = $data;
            // إزالة مفتاح التفرد لتجنب رفض السجلات التالية
            unset($singleData['idempotency_key']);

            $res = $this->sendMessageToGuardian($guardian, $singleData, $senderUserId);
            if ($res['status']) {
                $sentCount++;
            } else {
                $failedCount++;
            }
        }

        return [
            'status'  => true,
            'message' => __('اكتمل الإرسال الجماعي: تم بنجاح (:sent) وفشل (:failed).', [
                'sent'   => $sentCount,
                'failed' => $failedCount,
            ]),
            'sent_count'   => $sentCount,
            'failed_count' => $failedCount,
        ];
    }

    /**
     * معاينة نص القالب مع بيانات تجريبية قبل الإرسال (Live Preview)
     */
    public function previewTemplate(int $templateId, array $sampleData = []): array
    {
        $template = CommunicationTemplate::findOrFail($templateId);
        return $template->render($sampleData);
    }

    /**
     * استرجاع تفاصيل رسالة معينة
     */
    public function findById($id): array
    {
        $comm = ParentCommunication::with(['guardian', 'child', 'sender', 'template'])->findOrFail($id);

        $this->pageTitle(__('تفاصيل المراسلة') . ' #' . $comm->id);
        $this->breadcrumb(__('مركز الاتصال'));
        $this->breadcrumb(__('المراسلات'), 'system.communication.index');
        $this->breadcrumb('#' . $comm->id);

        $this->viewData['result'] = $comm;
        return $this->viewData;
    }

    /**
     * إعداد بيانات شاشة إرسال رسالة جديدة
     */
    public function create(): array
    {
        $this->pageTitle(__('إرسال رسالة لأولياء الأمور'));
        $this->breadcrumb(__('مركز الاتصال'));
        $this->breadcrumb(__('المراسلات'), 'system.communication.index');
        $this->breadcrumb(__('إرسال جديد'));

        $this->viewData['guardians'] = Guardian::where('status', 'active')->orderBy('first_name_ar')->get();
        $this->viewData['children']  = Child::current()->orderBy('first_name_ar')->get();
        $this->viewData['templates'] = CommunicationTemplate::active()->orderBy('name')->get();

        return $this->viewData;
    }
}
