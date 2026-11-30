<?php

namespace App\Services\Communication\Contracts;

/**
 * واجهة مزودي خدمات الرسائل الخارجية (MessagingProviderInterface)
 *
 * تحدد العقد البرمجي الموحد لأي مزود رسائل نصية قصيرة (SMS) أو رسائل واتساب (WhatsApp).
 * تضمن هذه الواجهة الفصل التام بين منطق النظام ومزودي الخدمات الخارجيين،
 * وتمكّن من استبدال أو تفعيل أي مزود بسهولة دون المساس بقواعد العمل.
 */
interface MessagingProviderInterface
{
    /**
     * إرسال رسالة خارجية
     *
     * @param string $recipient رقم هاتف المستلم الدولي
     * @param string $message نص الرسالة
     * @param array $options خيارات إضافية (معرف المرسل، وسائط، إلخ)
     * @return array مصفوفة النتيجة ['success' => bool, 'provider_id' => string|null, 'error' => string|null]
     */
    public function sendMessage(string $recipient, string $message, array $options = []): array;

    /**
     * التحقق مما إذا كان المزود مفعل ومضبوط ببيانات اعتماد صحيحة
     *
     * @return bool
     */
    public function isConfigured(): bool;

    /**
     * اسم المزود التعريفي
     *
     * @return string
     */
    public function getName(): string;
}
