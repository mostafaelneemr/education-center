<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من صحة الإرسال الجماعي لأولياء الأمور (BulkCommunicationFormRequest)
 */
class BulkCommunicationFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guardian_ids'   => 'required|array|min:1',
            'guardian_ids.*' => 'exists:guardians,id',
            'template_id'    => 'nullable|exists:communication_templates,id',
            'channel'        => 'required|in:in_app,email,sms,whatsapp',
            'category'       => 'nullable|in:general,attendance,subscription,invoice,finance,emergency,urgent,announcement',
            'subject'        => 'required_without:template_id|nullable|string|max:255',
            'message_body'   => 'required_without:template_id|nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'guardian_ids.required' => __('يجب تحديد ولي أمر واحد على الأقل للإرسال.'),
            'guardian_ids.min'      => __('يجب تحديد ولي أمر واحد على الأقل.'),
            'channel.required'      => __('يرجى تحديد قناة الإرسال.'),
        ];
    }
}
