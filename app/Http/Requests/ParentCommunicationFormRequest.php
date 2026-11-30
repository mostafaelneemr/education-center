<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من صحة مراسلة ولي الأمر (ParentCommunicationFormRequest)
 *
 * مسؤول عن التحقق من مدخلات إرسال رسالة أو إشعار لولي الأمر:
 * - التحقق من صحة معرف ولي الأمر والطالب.
 * - إلزام وجود الموضوع ونص الرسالة في حال عدم اختيار قالب جاهز.
 * - التحقق من صحة القناة والتصنيف.
 */
class ParentCommunicationFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guardian_id'   => 'required|exists:guardians,id',
            'child_id'      => 'nullable|exists:children,id',
            'template_id'   => 'nullable|exists:communication_templates,id',
            'channel'       => 'required|in:in_app,email,sms,whatsapp',
            'category'      => 'nullable|in:general,attendance,subscription,invoice,finance,emergency,urgent,announcement',
            'subject'       => 'required_without:template_id|nullable|string|max:255',
            'message_body'  => 'required_without:template_id|nullable|string',
            'placeholders'  => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'guardian_id.required'             => __('يجب اختيار ولي الأمر المستلم.'),
            'guardian_id.exists'               => __('سجل ولي الأمر المختار غير موجود.'),
            'child_id.exists'                  => __('سجل الطالب المختار غير موجود.'),
            'template_id.exists'               => __('القالب المختار غير متاح بالنظام.'),
            'channel.required'                 => __('يرجى تحديد قناة الإرسال.'),
            'subject.required_without'         => __('موضوع الرسالة مطلوب عند عدم اختيار قالب.'),
            'message_body.required_without'    => __('نص الرسالة مطلوب عند عدم اختيار قالب.'),
        ];
    }
}
