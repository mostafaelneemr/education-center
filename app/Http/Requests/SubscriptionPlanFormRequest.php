<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionPlanFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $plan = $this->route('plan');
        $planId = is_object($plan) ? $plan->id : ($plan ?: $this->segment(3));

        return [
            'name_ar'          => 'required|string|max:100',
            'name_en'          => 'required|string|max:100',
            'code'                 => 'required|string|max:50|unique:fee_plans,code,' . $planId . ',id,deleted_at,NULL',
            'plan_type'            => 'required|in:monthly,day_pack,daily_pack,hour_pack,hourly_pack,full_time,half_day,after_school,unlimited',
            'base_fee'             => 'required|numeric|min:0',
            'registration_fee'     => 'nullable|numeric|min:0',
            'currency'             => 'nullable|string|max:10',
            'included_days'        => 'nullable|integer|min:1',
            'included_hours'       => 'nullable|numeric|min:0.5',
            'validity_days'        => 'nullable|integer|min:1',
            'grace_period_days'    => 'nullable|integer|min:0',
            'age_group_id'         => 'nullable|exists:age_groups,id',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'is_active'            => 'required|in:0,1',
            'description_ar'       => 'nullable|string',
            'description_en'       => 'nullable|string',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $type = $this->input('plan_type');
            if ($type === 'day_pack' && empty($this->input('included_days'))) {
                $validator->errors()->add('included_days', __('Please specify the number of included days for day package.'));
            }
            if ($type === 'hour_pack' && empty($this->input('included_hours'))) {
                $validator->errors()->add('included_hours', __('Please specify the number of included hours for hour package.'));
            }
        });
    }

    public function messages(): array
    {
        return [
            'name_ar.required'   => __('Plan name in Arabic is required.'),
            'name_en.required'   => __('Plan name in English is required.'),
            'code.required'      => __('Plan code is required.'),
            'code.unique'        => __('Plan code is already taken.'),
            'plan_type.required' => __('Please select plan type.'),
            'base_fee.required'  => __('Plan price is required.'),
            'base_fee.min'       => __('Price cannot be negative.'),
        ];
    }
}
