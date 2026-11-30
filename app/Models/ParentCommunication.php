<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * نموذج مراسلات أولياء الأمور (ParentCommunication Model)
 *
 * يمثل هذا النموذج سجلاً تاريخياً مدققاً (Audit Log) لأي رسالة أو إشعار موجه لولي الأمر،
 * سواء تم إرساله يدوياً بواسطة موظف أو آلياً عند وقوع حدث في النظام (حضور، اشتراك، فاتورة، سداد).
 *
 * القواعد والضمانات:
 * 1. منع تكرار الإرسال البرمجي عبر مفتاح التفرد (Idempotency Key).
 * 2. توثيق الموظف المنشئ، وتاريخ الإرسال، وتاريخ التسليم الفعلي، وقناة الاتصال المستخدمة.
 * 3. حماية بيانات الاتصال والتأكد من شرعية العلاقة بين الطالب وولي أمره.
 */
class ParentCommunication extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'parent_communications';

    // حالات تسليم الرسالة
    public const STATUS_PENDING   = 'pending';
    public const STATUS_QUEUED    = 'queued';
    public const STATUS_SENT      = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED    = 'failed';

    // القنوات المستخدمة
    public const CHANNEL_IN_APP   = 'in_app';
    public const CHANNEL_EMAIL    = 'email';
    public const CHANNEL_SMS      = 'sms';
    public const CHANNEL_WHATSAPP = 'whatsapp';

    protected $fillable = [
        'guardian_id',
        'child_id',
        'sender_user_id',
        'template_id',
        'channel',
        'category',
        'subject',
        'message_body',
        'recipient_contact',
        'status',
        'idempotency_key',
        'error_message',
        'sent_at',
        'delivered_at',
    ];

    protected $casts = [
        'sent_at'      => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /**
     * توليد مفتاح تفرد فريد ومحكم لمنع إرسال نفس الإشعار مرتين عند تكرار المعالجة
     *
     * @param string $event الكود المعبر عن الحدث
     * @param int $entityId معرف الكيان (مثال: attendance_id أو invoice_id)
     * @param int $guardianId معرف ولي الأمر
     * @return string
     */
    public static function generateIdempotencyKey(string $event, int $entityId, int $guardianId): string
    {
        return hash('sha256', "{$event}_{$entityId}_{$guardianId}");
    }

    /**
     * هل تم تأكيد تسليم الرسالة بنجاح
     */
    public function isDelivered(): bool
    {
        return $this->status === self::STATUS_DELIVERED || $this->status === self::STATUS_SENT;
    }

    /**
     * هل فشل تسليم الرسالة
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    // ============================================
    // العلاقات (Eloquent Relations)
    // ============================================

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id', 'id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CommunicationTemplate::class, 'template_id');
    }
}
