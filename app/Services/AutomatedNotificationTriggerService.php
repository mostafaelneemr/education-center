<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\CommunicationTemplate;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\NotificationSetting;
use App\Models\ParentCommunication;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

/**
 * خدمة إطلاق الإشعارات والمراسلات الآلية (AutomatedNotificationTriggerService)
 *
 * تتولى هذه الخدمة الاستجابة للأحداث التشغيلية والمالية في النظام، والتحقق من تفضيلات المركز
 * وإعدادات التفعيل، ثم توليد وإرسال الإشعار المناسب لولي الأمر بصورة آمنة ومحمية من التكرار.
 *
 * ضمانات الموثوقية:
 * 1. مفاتيح التفرد (Idempotency Keys): توليد مفتاح فريد مبني على نوع الحدث ومعرف السجل لضمان عدم إرسال إشعارين لنفس الواقعة.
 * 2. التحقق من اكتمال العمليات المالية: لا يتم إشعار ولي الأمر بالسداد إلا عندما يكون السند في حالة "مكتمل" (completed).
 * 3. فحص إعدادات النظام وتفضيلات ولي الأمر قبل الإرسال.
 */
class AutomatedNotificationTriggerService
{
    protected $communicationService;

    public function __construct(ParentCommunicationService $communicationService)
    {
        $this->communicationService = $communicationService;
    }

    /**
     * استخراج ولي الأمر الأساسي أو المسؤول المالي للطالب
     *
     * @param Child $child
     * @return Guardian|null
     */
    protected function resolvePrimaryGuardian(Child $child): ?Guardian
    {
        $child->loadMissing('guardians');
        if ($child->guardians->isEmpty()) {
            return null;
        }

        return $child->guardians->firstWhere('pivot.is_financial_sponsor', true)
            ?: ($child->guardians->firstWhere('pivot.is_primary', true) ?: $child->guardians->first());
    }

    // =========================================================================
    // أحداث الحضور والحركة اليومية (Attendance & Student Movement Triggers)
    // =========================================================================

    /**
     * إشعار تسجيل غياب طالب
     */
    public function onStudentAbsent(ChildAttendance $attendance): ?array
    {
        if (!NotificationSetting::getVal('notify_on_absence', true)) {
            return null;
        }

        $child = $attendance->child ?: Child::find($attendance->child_id);
        if (!$child) return null;

        $guardian = $this->resolvePrimaryGuardian($child);
        if (!$guardian) return null;

        $dateStr = $attendance->attendance_date ? $attendance->attendance_date->format('Y-m-d') : ($attendance->date ? $attendance->date->format('Y-m-d') : date('Y-m-d'));
        $idempotencyKey = "absence_{$attendance->id}_{$guardian->id}";

        $placeholders = [
            'student_name'  => $child->full_name,
            'guardian_name' => $guardian->full_name,
            'date'          => $dateStr,
        ];

        // البحث عن قالب مخصص أو استخدام نص افتراضي آمن
        $template = CommunicationTemplate::where('code', 'attendance_absence')->where('is_active', true)->first();

        $data = [
            'child_id'        => $child->id,
            'category'        => 'attendance',
            'idempotency_key' => $idempotencyKey,
            'template_id'     => $template ? $template->id : null,
            'placeholders'    => $placeholders,
            'subject'         => __('إشعار غياب: :name', ['name' => $child->full_name]),
            'message_body'    => __('نود إحاطتكم علماً بغياب الطالب :name بتاريخ :date. نرجو التواصل مع الإدارة عند الحاجة.', [
                'name' => $child->full_name,
                'date' => $dateStr,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * إشعار تأخر الطالب في الحضور
     */
    public function onStudentLate(ChildAttendance $attendance): ?array
    {
        if (!NotificationSetting::getVal('notify_on_late', true)) {
            return null;
        }

        $child = $attendance->child ?: Child::find($attendance->child_id);
        if (!$child) return null;

        $guardian = $this->resolvePrimaryGuardian($child);
        if (!$guardian) return null;

        $timeStr = $attendance->check_in_time ? date('H:i', strtotime($attendance->check_in_time)) : '';
        $idempotencyKey = "late_{$attendance->id}_{$guardian->id}";

        $data = [
            'child_id'        => $child->id,
            'category'        => 'attendance',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('إشعار تأخر حضور: :name', ['name' => $child->full_name]),
            'message_body'    => __('نحيطكم علماً بوصول الطالب :name متأخراً في تمام الساعة :time.', [
                'name' => $child->full_name,
                'time' => $timeStr,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * إشعار تسجيل دخول وحضور الطالب (Check-in)
     */
    public function onStudentCheckIn(ChildAttendance $attendance): ?array
    {
        if (!NotificationSetting::getVal('notify_on_checkin', false)) {
            return null;
        }

        $child = $attendance->child ?: Child::find($attendance->child_id);
        if (!$child) return null;

        $guardian = $this->resolvePrimaryGuardian($child);
        if (!$guardian) return null;

        $timeStr = $attendance->check_in_time ? date('H:i', strtotime($attendance->check_in_time)) : date('H:i');
        $idempotencyKey = "checkin_{$attendance->id}_{$guardian->id}";

        $data = [
            'child_id'        => $child->id,
            'category'        => 'attendance',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('تم تسجيل حضور الطالب: :name', ['name' => $child->full_name]),
            'message_body'    => __('تم تأكيد حضور الطالب :name للمركز التعليمي بسلام في تمام الساعة :time.', [
                'name' => $child->full_name,
                'time' => $timeStr,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * إشعار استلام وخروج الطالب (Check-out / Handover)
     */
    public function onStudentCheckOut(ChildAttendance $attendance, ?string $pickupPersonName = null): ?array
    {
        if (!NotificationSetting::getVal('notify_on_checkout', true)) {
            return null;
        }

        $child = $attendance->child ?: Child::find($attendance->child_id);
        if (!$child) return null;

        $guardian = $this->resolvePrimaryGuardian($child);
        if (!$guardian) return null;

        $timeStr = $attendance->check_out_time ? date('H:i', strtotime($attendance->check_out_time)) : date('H:i');
        $idempotencyKey = "checkout_{$attendance->id}_{$guardian->id}";

        $body = __('تم تسليم الطالب :name ومغادرته للمركز في تمام الساعة :time.', [
            'name' => $child->full_name,
            'time' => $timeStr,
        ]);
        if ($pickupPersonName) {
            $body .= ' ' . __('المستلم:') . ' ' . $pickupPersonName;
        }

        $data = [
            'child_id'        => $child->id,
            'category'        => 'attendance',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('تم تسليم الطالب: :name', ['name' => $child->full_name]),
            'message_body'    => $body,
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    // =========================================================================
    // أحداث الاشتراكات والباقات (Subscriptions Triggers)
    // =========================================================================

    /**
     * إشعار قرب انتهاء الاشتراك الدراسي
     */
    public function onSubscriptionExpiringSoon(ChildSubscription $subscription): ?array
    {
        if (!NotificationSetting::getVal('notify_on_subscription_expiry', true)) {
            return null;
        }

        $child = $subscription->child ?: Child::find($subscription->child_id);
        $guardian = ($child ? $this->resolvePrimaryGuardian($child) : null)
            ?: ($subscription->guardian ?: Guardian::find($subscription->guardian_id));
        if (!$guardian) return null;

        $plan = $subscription->feePlan;
        $endDate = $subscription->end_date ? $subscription->end_date->format('Y-m-d') : '';

        $idempotencyKey = "sub_exp_soon_{$subscription->id}_{$guardian->id}_{$endDate}";

        $data = [
            'child_id'        => $child ? $child->id : null,
            'category'        => 'subscription',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('تذكير: اقتراب انتهاء اشتراك الطالب :name', ['name' => $child->full_name ?? '']),
            'message_body'    => __('نود تذكيركم بأن اشتراك (:plan) للطالب :name سينتهي بتاريخ :date. يرجى التجديد لضمان استمرار الخدمة.', [
                'plan'  => $plan->name_ar ?? '',
                'name'  => $child->full_name ?? '',
                'date'  => $endDate,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * إشعار انخفاض رصيد الباقة المرنة (Low Package Balance)
     */
    public function onPackageLowBalance(ChildSubscription $subscription): ?array
    {
        if (!NotificationSetting::getVal('notify_on_low_balance', true)) {
            return null;
        }

        $child = $subscription->child ?: Child::find($subscription->child_id);
        $guardian = ($child ? $this->resolvePrimaryGuardian($child) : null)
            ?: ($subscription->guardian ?: Guardian::find($subscription->guardian_id));
        if (!$guardian) return null;

        $rem = $subscription->remaining_quantity !== null
            ? number_format($subscription->remaining_quantity, 1)
            : '0.0';

        $idempotencyKey = "pkg_low_{$subscription->id}_{$guardian->id}_{$rem}";

        $data = [
            'child_id'        => $child ? $child->id : null,
            'category'        => 'subscription',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('تنبيه: رصيد باقة منخفض للطالب :name', ['name' => $child->full_name ?? '']),
            'message_body'    => __('نحيطكم علماً بأن الرصيد المتبقي في باقة الطالب :name هو (:units وحدة). نرجو شحن الباقة قريباً.', [
                'name'  => $child->full_name ?? '',
                'units' => $rem,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * اسم بديل متوافق مع استدعاءات إشعار انخفاض رصيد الاشتراك
     */
    public function onSubscriptionLowBalance(ChildSubscription $subscription, $balance = null): ?array
    {
        return $this->onPackageLowBalance($subscription);
    }

    // =========================================================================
    // أحداث الفواتير والمدفوعات (Financial Events Triggers)
    // =========================================================================

    /**
     * إشعار إصدار فاتورة مالية جديدة
     */
    public function onInvoiceIssued(Invoice $invoice): ?array
    {
        if (!NotificationSetting::getVal('notify_on_invoice_issued', true)) {
            return null;
        }

        $guardian = $invoice->guardian ?: Guardian::find($invoice->guardian_id);
        if (!$guardian) return null;

        $child = $invoice->child ?: Child::find($invoice->child_id);
        $dueDate = $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '';
        $idempotencyKey = "invoice_issued_{$invoice->id}_{$guardian->id}";

        $data = [
            'child_id'        => $child ? $child->id : null,
            'category'        => 'invoice',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('فاتورة دراسية جديدة #:number', ['number' => $invoice->invoice_number]),
            'message_body'    => __('تم إصدار فاتورة جديدة برقم (:number) بمبلغ إجمالي (:amount) تستحق السداد بتاريخ :due.', [
                'number' => $invoice->invoice_number,
                'amount' => number_format($invoice->total_amount, 2),
                'due'    => $dueDate,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * إشعار تأكيد استلام دفعة مالية وإصدار سند قبض (Confirmed Payment Only)
     *
     * لا يتم إطلاق هذا الإشعار إلا بعد اكتمال واعتماد السند المالي بنجاح (status = completed).
     */
    public function onPaymentConfirmed(Payment $payment): ?array
    {
        if (!NotificationSetting::getVal('notify_on_payment_confirmed', true)) {
            return null;
        }

        // صمام أمان حاسم: منع إشعار ولي الأمر بالدفعات غير المكتملة أو المرفوضة
        if ($payment->status !== Payment::STATUS_COMPLETED) {
            return null;
        }

        $guardian = $payment->guardian ?: Guardian::find($payment->guardian_id);
        if (!$guardian) return null;

        $idempotencyKey = "payment_confirmed_{$payment->id}_{$guardian->id}";
        $firstInvoice = $payment->allocations()->first()?->invoice;
        $childId = $firstInvoice ? $firstInvoice->child_id : null;

        $data = [
            'child_id'        => $childId,
            'category'        => 'invoice',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('إيصال استلام سداد #:number', ['number' => $payment->payment_number]),
            'message_body'    => __('وصلنا منكم بمزيد الشكر مبلغ (:amount) بسند القبض رقم (:number) بتاريخ :date.', [
                'amount' => number_format($payment->amount, 2),
                'number' => $payment->payment_number,
                'date'   => $payment->payment_date ? $payment->payment_date->format('Y-m-d') : date('Y-m-d'),
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }

    /**
     * إشعار عكس واسترداد دفعة مالية (Payment Reversal)
     */
    public function onPaymentReversed(Payment $payment, string $reason): ?array
    {
        $guardian = $payment->guardian ?: Guardian::find($payment->guardian_id);
        if (!$guardian) return null;

        $idempotencyKey = "payment_reversed_{$payment->id}_{$guardian->id}";
        $firstInvoice = $payment->allocations()->first()?->invoice;
        $childId = $firstInvoice ? $firstInvoice->child_id : null;

        $data = [
            'child_id'        => $childId,
            'category'        => 'invoice',
            'idempotency_key' => $idempotencyKey,
            'subject'         => __('إشعار إلغاء / استرداد سند قبض #:number', ['number' => $payment->payment_number]),
            'message_body'    => __('تم عكس واسترداد سند القبض رقم (:number) بمبلغ (:amount). السبب: :reason.', [
                'number' => $payment->payment_number,
                'amount' => number_format($payment->amount, 2),
                'reason' => $reason,
            ]),
        ];

        return $this->communicationService->sendMessageToGuardian($guardian, $data);
    }
}
