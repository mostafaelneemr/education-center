<?php

namespace App\Services\Communication\Providers;

use App\Services\Communication\Contracts\MessagingProviderInterface;
use Illuminate\Support\Facades\Log;

/**
 * المزود الصامت الافتراضي (NullMessagingProvider)
 *
 * يُستخدم عند عدم تهيئة مزود SMS أو WhatsApp خارجي حقيقي ببيانات اعتماد فعلية.
 * يمنع ادعاء التسليم الوهمي؛ حيث يوثق في السجلات أن المزود معطل ويرجع استجابة تفيد بعدم الإرسال
 * ما لم يتم إعداد بيانات اعتماد المزود في ملف البيئة .env.
 */
class NullMessagingProvider implements MessagingProviderInterface
{
    public function sendMessage(string $recipient, string $message, array $options = []): array
    {
        Log::info('[NullMessagingProvider] Message not dispatched (provider is unconfigured).', [
            'recipient' => $recipient,
            'length'    => mb_strlen($message),
        ]);

        return [
            'success'     => false,
            'status'      => 'unconfigured',
            'provider_id' => null,
            'error'       => __('لا توجد بوابة رسائل نصية أو واتساب مهيأة حالياً ببيانات اعتماد نشطة.'),
        ];
    }

    public function send(string $recipient, string $message, array $options = []): array
    {
        return $this->sendMessage($recipient, $message, $options);
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function getName(): string
    {
        return 'null_provider';
    }
}
