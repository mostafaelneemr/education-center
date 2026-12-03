<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * طلب التحقق من بيانات سند القبض والدفع (PaymentFormRequest)
 *
 * مسؤول عن التحقق من مدخلات تسجيل سندات القبض وتوزيع الدفعات على الفواتير.
 *
 * قواعد العمل وقرارات التصميم:
 * 1. التحقق من صحة مبلغ السند (amount > 0).
 * 2. التحقق من طريقة الدفع (نقد، تحويل بنكي، شبكة، شيك، أخرى).
 * 3. منع تكرار الرقم المرجعي للحوالة البنكية (reference_number) عند توفره لتفادي السداد المزدوج.
 * 4. التحقق من صحة مصفوفة التخصيصات (Allocations) ومطابقة معرفات الفواتير.
 */
class PaymentFormRequest extends FormRequest
{
    /**
     * تحديد الصلاحية
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * تجاهل صفوف التخصيص الفارغة أو ذات المبلغ 0 حتى يتمكن الموظف من سداد فاتورة واحدة
     * فقط من بين عدة فواتير مستحقة لنفس ولي الأمر.
     */
    protected function prepareForValidation(): void
    {
        if (!is_array($this->allocations)) {
            return;
        }

        $filtered = array_values(array_filter($this->allocations, function ($row) {
            if (!is_array($row)) {
                return false;
            }
            $amount = $row['allocated_amount'] ?? null;
            if ($amount === null || $amount === '') {
                return false;
            }

            return !is_numeric($amount) || (float) $amount !== 0.0;
        }));

        $this->merge([
            'allocations' => empty($filtered) ? null : $filtered,
        ]);
    }

    /**
     * قواعد التحقق
     */
    public function rules(): array
    {
        $paymentId = $this->route('payment') ? $this->route('payment')->id ?? $this->route('payment') : null;

        return [
            'guardian_id'        => 'required|exists:guardians,id',
            'payment_date'       => 'required|date',
            'amount'             => 'required|numeric|min:0.01|max:99999999.99',
            'payment_method'     => 'required|in:cash,bank_transfer,pos_card,cheque,other',
            'reference_number'   => 'nullable|string|max:100|unique:payments,reference_number,' . $paymentId . ',id',
            'bank_name'          => 'nullable|string|max:100',
            'bank_account_last4' => 'nullable|string|max:10',
            'transfer_date'      => 'nullable|date',
            'notes'              => 'nullable|string|max:1000',

            // مصفوفة تخصيص السند على فواتير معينة (اختيارية، ولكن إن وجدت تخضع للتحقق)
            'allocations'                    => 'nullable|array',
            'allocations.*.invoice_id'       => 'required_with:allocations|exists:invoices,id',
            'allocations.*.allocated_amount' => 'required_with:allocations|numeric|min:0.01|max:99999999.99',
            'allocations.*.notes'            => 'nullable|string|max:255',
        ];
    }

    /**
     * رسائل الخطأ بالعربية
     */
    public function messages(): array
    {
        return [
            'guardian_id.required'            => __('يجب اختيار ولي الأمر الذي قام بالسداد.'),
            'guardian_id.exists'              => __('سجل ولي الأمر غير موجود بالنظام.'),
            'payment_date.required'           => __('تاريخ الدفع مطلوب.'),
            'amount.required'                 => __('مبلغ السند مطلوب.'),
            'amount.min'                      => __('يجب أن يكون مبلغ الدفعة أكبر من الصفر.'),
            'payment_method.required'         => __('يرجى تحديد طريقة الدفع.'),
            'payment_method.in'               => __('طريقة الدفع المختارة غير معتمدة.'),
            'reference_number.unique'         => __('الرقم المرجعي أو رقم المعاملة البنكية مسجل مسبقاً لسند آخر لمنع تكرار القيد.'),
            'allocations.*.invoice_id.exists' => __('إحدى الفواتير المراد سدادها غير موجودة بالنظام.'),
            'allocations.*.allocated_amount.min' => __('مبلغ التخصيص لكل فاتورة يجب أن يكون أكبر من الصفر.'),
        ];
    }
}
