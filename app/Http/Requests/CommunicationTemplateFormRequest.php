<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من بيانات قالب الرسائل (CommunicationTemplateFormRequest)
 */
class CommunicationTemplateFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('template') ? $this->route('template')->id ?? $this->route('template') : null;

        return [
            'name'      => 'required|string|max:100',
            'code'      => 'required|string|max:50|unique:communication_templates,code,' . $id . ',id',
            'category'  => 'required|in:general,attendance,subscription,finance,urgent',
            'channel'   => 'required|in:all,in_app,email,sms,whatsapp',
            'language'  => 'required|in:ar,en',
            'subject'   => 'nullable|string|max:255',
            'body'      => 'required|string',
            'is_active' => 'required|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => __('اسم القالب مطلوب.'),
            'code.required'     => __('كود القالب الفريد مطلوب.'),
            'code.unique'       => __('كود القالب مستخدم بالفعل لقالب آخر.'),
            'category.required' => __('تصنيف القالب مطلوب.'),
            'channel.required'  => __('قناة القالب مطلوبة.'),
            'body.required'     => __('نص القالب مطلوب.'),
        ];
    }
}
