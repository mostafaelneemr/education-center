<?php

namespace App\Notifications;

use App\Models\Guardian;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * إشعار أولياء الأمور (ParentEventNotification)
 *
 * مسؤول عن تسليم الإشعارات لأولياء الأمور عبر القنوات المتاحة (قاعدة البيانات والبريد الإلكتروني):
 * - يدعم القوالب الثنائية (عربي / إنجليزي).
 * - يتأكد من صحة وجود البريد الإلكتروني وعدم تفعيل خيار إلغاء الاشتراك (Opt-out) قبل الإرسال.
 * - يخزن بيانات منظمة في جدول الإشعارات لاسترجاعها والبحث فيها.
 */
class ParentEventNotification extends Notification
{
    use Queueable;

    protected $title;
    protected $message;
    protected $category;
    protected $data;
    protected $actionUrl;

    /**
     * إنشاء كائن إشعار جديد
     *
     * @param string $title عنوان الإشعار
     * @param string $message نص الإشعار
     * @param string $category التصنيف: attendance, subscription, finance, general
     * @param array $data بيانات إضافية (معرف الطالب، رقم الفاتورة، إلخ)
     * @param string|null $actionUrl رابط توجيه اختياري
     */
    public function __construct(string $title, string $message, string $category = 'general', array $data = [], ?string $actionUrl = null)
    {
        $this->title     = $title;
        $this->message   = $message;
        $this->category  = $category;
        $this->data      = $data;
        $this->actionUrl = $actionUrl;
    }

    /**
     * تحديد قنوات التسليم المناسبة للمستلم
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable): array
    {
        $channels = ['database'];

        // في حال كان المستلم ولي أمر ولديه بريد صحيح ولم يلغِ الاشتراك بالبريد
        if ($notifiable instanceof Guardian && $notifiable->canReceiveEmail()) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * تجهيز رسالة البريد الإلكتروني
     *
     * @param mixed $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title)
            ->greeting(__('مرحباً :name،', ['name' => $notifiable->full_name ?? '']))
            ->line($this->message);

        if (!empty($this->data['child_name'])) {
            $mail->line(__('الطالب المعني: :child', ['child' => $this->data['child_name']]));
        }

        if ($this->actionUrl) {
            $mail->action(__('عرض التفاصيل في النظام'), $this->actionUrl);
        }

        $mail->salutation(__('مع تحيات إدارة المركز التعليمي'));

        return $mail;
    }

    /**
     * تجهيز بيانات التخزين في قاعدة البيانات (In-App Notification)
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable): array
    {
        return [
            'title'       => $this->title,
            'message'     => $this->message,
            'category'    => $this->category,
            'action_url'  => $this->actionUrl,
            'child_id'    => $this->data['child_id'] ?? null,
            'child_name'  => $this->data['child_name'] ?? null,
            'guardian_id' => $this->data['guardian_id'] ?? ($notifiable instanceof Guardian ? $notifiable->id : null),
            'extra'       => $this->data,
            'created_at'  => now()->toDateTimeString(),
        ];
    }
}
