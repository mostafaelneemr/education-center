<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * إشعار طاقم العمل والموظفين (StaffAlertNotification)
 *
 * مخصص لإرسال تنبيهات داخلية في لوحة الإدارة للموظفين والمعلمين والمحاسبين
 * (مثل: تسجيل غياب طالب، إصدار فاتورة جديدة، استلام سداد، أو تسجيل حادثة).
 */
class StaffAlertNotification extends Notification
{
    use Queueable;

    protected $title;
    protected $message;
    protected $category;
    protected $actionUrl;
    protected $data;

    public function __construct($title, string $message = '', string $category = 'general', ?string $actionUrl = null, array $data = [])
    {
        if (is_array($title)) {
            $this->title     = $title['title'] ?? '';
            $this->message   = $title['message'] ?? '';
            $this->category  = $title['category'] ?? 'general';
            $this->actionUrl = $title['action_url'] ?? null;
            $this->data      = $title['data'] ?? [];
        } else {
            $this->title     = (string) $title;
            $this->message   = $message;
            $this->category  = $category;
            $this->actionUrl = $actionUrl;
            $this->data      = $data;
        }
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title'      => $this->title,
            'message'    => $this->message,
            'category'   => $this->category,
            'action_url' => $this->actionUrl,
            'extra'      => $this->data,
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
