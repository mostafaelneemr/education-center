<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardianFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $guardian = $this->route('guardian');
        $guardianId = is_object($guardian) ? $guardian->id : ($guardian ?: $this->segment(3));

        return [
            'first_name_ar'         => 'required|string|max:50',
            'first_name_en'         => 'nullable|string|max:50',
            'last_name_ar'          => 'required|string|max:50',
            'last_name_en'          => 'nullable|string|max:50',
            'phone_primary'         => 'required|string|max:30',
            'phone_secondary'       => 'nullable|string|max:30',
            'email'                 => 'nullable|email|max:100',
            'national_id_or_iqama'  => 'nullable|string|max:30|unique:guardians,national_id_or_iqama,' . $guardianId . ',id,deleted_at,NULL',
            'occupation_ar'         => 'nullable|string|max:100',
            'occupation_en'         => 'nullable|string|max:100',
            'workplace_ar'          => 'nullable|string|max:150',
            'workplace_en'          => 'nullable|string|max:150',
            'address_ar'            => 'nullable|string|max:255',
            'address_en'            => 'nullable|string|max:255',
            'preferred_language'    => 'required|in:ar,en',
            'status'                => 'required|in:active,inactive',
            'notes'                 => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'first_name_ar.required'        => __('The Arabic first name is required.'),
            'first_name_en.required'        => __('The English first name is required.'),
            'last_name_ar.required'         => __('The Arabic last name is required.'),
            'last_name_en.required'         => __('The English last name is required.'),
            'phone_primary.required'        => __('The primary phone number is required.'),
            'national_id_or_iqama.unique'   => __('The National ID or Iqama number has already been taken.'),
            'email.email'                   => __('Please enter a valid email address.'),
        ];
    }
}
