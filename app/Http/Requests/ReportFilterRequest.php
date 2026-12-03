<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من فلاتر التقارير ولوحات التحكم (ReportFilterRequest)
 *
 * يقوم هذا الطلب بالتحقق الصارم من مدخلات الفلترة والتاريخ لمنع:
 * 1. إدخال نطاق زمني غير منطقي (تاريخ النهاية يسبق تاريخ البداية).
 * 2. إدخال تواريخ بصيغ غير صالحة.
 * 3. هجمات الحقن أو تجاوز الحدود في المعرفات.
 */
class ReportFilterRequest extends FormRequest
{
    /**
     * تحديد ما إذا كان المستخدم مصرحاً له بتقديم هذا الطلب
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * قواعد التحقق من صحة بيانات فلاتر التقارير
     */
    public function rules(): array
    {
        return [
            'date'             => 'nullable|date',
            'date_from'        => 'nullable|date',
            'date_to'          => 'nullable|date|after_or_equal:date_from',
            'from_date'        => 'nullable|date',
            'to_date'          => 'nullable|date|after_or_equal:from_date',
            'classroom_id'     => 'nullable|integer',
            'study_group_id'   => 'nullable|integer',
            'academic_year_id' => 'nullable|integer',
            'grade_level_id'   => 'nullable|integer',
            'fee_plan_id'      => 'nullable|integer',
            'child_id'         => 'nullable|integer',
            'guardian_id'      => 'nullable|integer',
            'status'           => 'nullable|string|max:50',
            'payment_method'   => 'nullable|string|max:50',
            'search'           => 'nullable|string|max:100',
            'expiring_days'    => 'nullable|integer|min:1|max:365',
            'format'           => 'nullable|string|in:csv,excel,pdf',
        ];
    }

    /**
     * رسائل الخطأ المترجمة باللغة العربية
     */
    public function messages(): array
    {
        return [
            'date.date'                  => __('تاريخ غير صالح.'),
            'date_from.date'             => __('تاريخ البداية غير صالح.'),
            'date_to.date'               => __('تاريخ النهاية غير صالح.'),
            'date_to.after_or_equal'     => __('تاريخ النهاية يجب أن يكون مساوياً أو لاحقاً لتاريخ البداية.'),
            'to_date.after_or_equal'     => __('تاريخ النهاية يجب أن يكون مساوياً أو لاحقاً لتاريخ البداية.'),
            'classroom_id.integer'       => __('معرف الفصل الدراسي غير صحيح.'),
            'academic_year_id.integer'   => __('معرف العام الأكاديمي غير صحيح.'),
            'grade_level_id.integer'     => __('معرف المرحلة الدراسية غير صحيح.'),
            'fee_plan_id.integer'        => __('معرف خطة الاشتراك غير صحيح.'),
            'child_id.integer'           => __('معرف الطفل غير صحيح.'),
            'guardian_id.integer'        => __('معرف ولي الأمر غير صحيح.'),
            'format.in'                  => __('صيغة التصدير غير مدعومة.'),
        ];
    }
}
