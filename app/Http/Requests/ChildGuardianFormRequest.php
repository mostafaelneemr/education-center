<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildGuardianFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'child_id'             => 'required|exists:children,id',
            'guardian_id'          => 'required|exists:guardians,id',
            'relationship'         => 'required|in:father,mother,brother,sister,uncle,aunt,grandparent,legal_guardian,other',
            'is_primary'           => 'nullable|in:0,1',
            'is_financial_sponsor' => 'nullable|in:0,1',
            'can_pickup'           => 'nullable|in:0,1',
            'can_access_portal'    => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'     => __('Please select a child.'),
            'child_id.exists'       => __('The selected child does not exist.'),
            'guardian_id.required'  => __('Please select a guardian.'),
            'guardian_id.exists'    => __('The selected guardian does not exist.'),
            'relationship.required' => __('Please select the relationship.'),
            'relationship.in'       => __('Invalid relationship type.'),
        ];
    }
}
