<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $child = $this->route('child');
        $childId = is_object($child) ? $child->id : ($child ?: $this->segment(3));

        $rules = [
            'first_name_ar'                 => 'required|string|max:50',
            'first_name_en'                 => 'required|string|max:50',
            'second_name_ar'                => 'nullable|string|max:50',
            'second_name_en'                => 'nullable|string|max:50',
            'last_name_ar'                  => 'required|string|max:50',
            'last_name_en'                  => 'required|string|max:50',
            'gender'                        => 'required|in:male,female',
            'dob'                           => 'required|date|before_or_equal:today',
            'blood_type'                    => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-,unknown',
            'national_id_or_birth_cert_no' => 'nullable|string|max:50|unique:children,national_id_or_birth_cert_no,' . $childId . ',id,deleted_at,NULL',
            'nationality'                   => 'nullable|string|max:100',
            'status'                        => 'required|in:inquiry,registered,enrolled,suspended,graduated,withdrawn',
            'admission_date'                => 'required|date',
            'student_code'                  => 'nullable|string|max:50|unique:children,student_code,' . $childId . ',id,deleted_at,NULL',
            'school_name'                   => 'nullable|string|max:150',
            'embassy_seating_number'        => 'nullable|string|max:50',
            'photo'                         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'notes'                         => 'nullable|string',

            // Health Record Information
            'has_allergies'                 => 'nullable|in:0,1',
            'allergies'                     => 'nullable|string',
            'medical_conditions'            => 'nullable|string',
            'chronic_diseases'              => 'nullable|string',
            'regular_medications'           => 'nullable|string',
            'dietary_requirements'          => 'nullable|string',
            'special_care_instructions'     => 'nullable|string',
            'pediatrician_name'             => 'nullable|string|max:100',
            'pediatrician_phone'            => 'nullable|string|max:30',
            'preferred_hospital'            => 'nullable|string|max:150',
            'insurance_carrier'             => 'nullable|string|max:100',
            'insurance_policy_number'        => 'nullable|string|max:50',
        ];

        if ($this->isMethod('POST')) {
            $rules['guardian_id']  = 'nullable|exists:guardians,id';
            $rules['relationship'] = 'nullable|required_with:guardian_id|in:father,mother,brother,sister,uncle,aunt,grandparent,legal_guardian,other';
            $rules['is_primary']   = 'nullable|in:0,1';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'first_name_ar.required' => __('The Arabic first name is required.'),
            'first_name_en.required' => __('The English first name is required.'),
            'last_name_ar.required'  => __('The Arabic last name is required.'),
            'last_name_en.required'  => __('The English last name is required.'),
            'gender.required'        => __('The gender field is required.'),
            'dob.required'           => __('The date of birth is required.'),
            'dob.before_or_equal'    => __('Date of birth must be today or in the past.'),
            'admission_date.required'=> __('Admission date is required.'),
            'national_id_or_birth_cert_no.unique' => __('The national ID or birth certificate number is already registered.'),
            'student_code.unique'                 => __('The student code has already been registered.'),
            'photo.image'                         => __('The profile photo must be a valid image file.'),
            'photo.max'              => __('The profile photo may not be greater than 2MB.'),
        ];
    }
}
