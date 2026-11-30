<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من بيانات بطاقة الرسوم أو الخدمات الإضافية (FeePackageAddonFormRequest)
 *
 * مسؤول عن التحقق من مدخلات إعداد الرسوم والخدمات المقررة في المركز.
 */
class FeePackageAddonFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('fee') ? $this->route('fee')->id ?? $this->route('fee') : null;

        return [
            'name_ar'        => 'required|string|max:100',
            'name_en'        => 'required|string|max:100',
            'code'           => 'nullable|string|max:50|unique:fee_package_addons,code,' . $id . ',id',
            'fee_type'       => 'required|in:recurring_monthly,one_time,per_hour,per_use',
            'default_amount' => 'required|numeric|min:0|max:99999999.99',
            'is_taxable'     => 'nullable|boolean',
            'tax_rate'       => 'nullable|numeric|min:0|max:100',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'status'         => 'required|in:active,inactive',
        ];
    }

    public function messages(): array
    {
        return [
            'name_ar.required'        => __('اسم الرسم أو الخدمة بالعربية مطلوب.'),
            'name_en.required'        => __('اسم الرسم أو الخدمة بالإنجليزية مطلوب.'),
            'code.unique'             => __('كود الرسم مستخدم بالفعل لرسم آخر.'),
            'fee_type.required'       => __('نوع الرسم وتكراره مطلوب.'),
            'default_amount.required' => __('المبلغ الافتراضي للرسم مطلوب.'),
            'default_amount.min'      => __('المبلغ الافتراضي لا يمكن أن يكون سالباً.'),
            'status.required'         => __('حالة التفعيل مطلوبة.'),
        ];
    }
}
