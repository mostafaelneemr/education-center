<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من بيانات الفاتورة المالية (InvoiceFormRequest)
 *
 * مسؤول عن التحقق الصارم من مدخلات إنشاء وتحديث الفواتير المالية.
 *
 * قواعد العمل وقرارات التصميم:
 * 1. لا يتم استقبال أو الوثوق بأي إجماليات مالية (Subtotal, Tax, Total, Balance) من جهة العميل (المتصفح).
 *    يتم التحقق فقط من الكميات وأسعار الوحدات والخصومات على مستوى كل بند، وتُحسب الإجماليات بالكامل على الخادم.
 * 2. يجب أن تحتوي الفاتورة على بند تفصيلي واحد على الأقل.
 * 3. تاريخ الاستحقاق (due_date) يجب ألا يكون سابقاً لتاريخ الإصدار (issue_date).
 * 4. التحقق من وجود الطفل وولي الأمر في قاعدة البيانات.
 */
class InvoiceFormRequest extends FormRequest
{
    /**
     * تحديد ما إذا كان المستخدم مصرحاً له بإجراء هذا الطلب
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * قواعد التحقق من صحة المدخلات
     */
    public function rules(): array
    {
        return [
            // البيانات الأساسية للفاتورة
            'child_id'          => 'required|exists:children,id',
            'guardian_id'       => 'required|exists:guardians,id',
            'subscription_id'   => 'nullable|exists:child_subscriptions,id',
            'issue_date'        => 'required|date',
            'due_date'          => 'required|date|after_or_equal:issue_date',
            'period_start_date' => 'nullable|date',
            'period_end_date'   => 'nullable|date|after_or_equal:period_start_date',
            'notes'             => 'nullable|string|max:1000',

            // التحقق من قائمة بنود الفاتورة
            'items'                     => 'required|array|min:1',
            'items.*.item_type'         => 'required|in:plan_fee,addon_fee,registration_fee,late_fee,material_fee,other',
            'items.*.description_ar'    => 'required|string|max:255',
            'items.*.description_en'    => 'nullable|string|max:255',
            'items.*.quantity'          => 'required|numeric|min:0.01|max:999999',
            'items.*.unit_price'        => 'required|numeric|min:0|max:99999999.99',
            'items.*.discount_amount'   => 'nullable|numeric|min:0|max:99999999.99',
            'items.*.tax_rate'          => 'nullable|numeric|min:0|max:100',
            'items.*.fee_plan_id'       => 'nullable|exists:fee_plans,id',
            'items.*.addon_id'          => 'nullable|exists:fee_package_addons,id',
        ];
    }

    /**
     * رسائل الخطأ المخصصة باللغة العربية
     */
    public function messages(): array
    {
        return [
            'child_id.required'              => __('يجب اختيار الطالب / الطفل المستفيد.'),
            'child_id.exists'                => __('سجل الطفل المختار غير موجود بالنظام.'),
            'guardian_id.required'           => __('يجب تحديد ولي الأمر المسؤول عن السداد.'),
            'guardian_id.exists'             => __('سجل ولي الأمر المختار غير موجود.'),
            'issue_date.required'            => __('تاريخ إصدار الفاتورة مطلوب.'),
            'due_date.required'              => __('تاريخ استحقاق الفاتورة مطلوب.'),
            'due_date.after_or_equal'        => __('تاريخ الاستحقاق لا يمكن أن يكون قبل تاريخ الإصدار.'),
            'items.required'                 => __('يجب إضافة بند واحد على الأقل للفاتورة.'),
            'items.min'                      => __('يجب أن تحتوي الفاتورة على بند واحد على الأقل.'),
            'items.*.description_ar.required'=> __('وصف البند بالعربية مطلوب لجميع السطور.'),
            'items.*.quantity.required'      => __('الكمية مطلوبة لكل بند.'),
            'items.*.quantity.min'           => __('يجب أن تكون الكمية أكبر من الصفر.'),
            'items.*.unit_price.required'    => __('سعر الوحدة مطلوب لكل بند.'),
            'items.*.unit_price.min'         => __('سعر الوحدة لا يمكن أن يكون سالباً.'),
        ];
    }
}
