<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildSubscriptionFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'child_id'          => 'required|exists:children,id',
            'fee_plan_id'       => 'required|exists:fee_plans,id',
            'enrollment_id'     => 'nullable|exists:enrollments,id',
            'guardian_id'       => 'nullable|exists:guardians,id',
            'academic_year_id'  => 'nullable|exists:academic_years,id',
            'start_date'        => 'required|date',
            'end_date'          => 'nullable|date|after_or_equal:start_date',
            'agreed_price'      => 'nullable|numeric|min:0',
            'discount_type'     => 'nullable|in:none,percentage,fixed',
            'discount_value'    => 'nullable|numeric|min:0',
            'discount_reason'   => 'nullable|string',
            'status'            => 'required|in:pending,active,expired,cancelled,exhausted,paused,suspended',
            'payment_status'    => 'nullable|in:unpaid,partially_paid,paid',
            'notes'             => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'    => __('Please select a child.'),
            'child_id.exists'      => __('Selected child does not exist.'),
            'fee_plan_id.required' => __('Please select a subscription plan or package.'),
            'fee_plan_id.exists'   => __('Selected subscription plan does not exist.'),
            'start_date.required'  => __('Start date is required.'),
            'end_date.after_or_equal' => __('Expiration date must be on or after start date.'),
        ];
    }
}
