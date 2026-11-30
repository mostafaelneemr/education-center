<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'child_id'             => 'required|exists:children,id',
            'attendance_id'        => 'nullable|exists:child_attendances,id',
            'pickup_date'          => 'required|date',
            'pickup_time'          => 'required|date_format:H:i,H:i:s',
            'pickup_person_type'   => 'required|in:guardian,authorized_pickup,emergency_contact,other',
            'guardian_id'          => 'nullable|required_if:pickup_person_type,guardian|exists:guardians,id',
            'authorized_pickup_id' => 'nullable|required_if:pickup_person_type,authorized_pickup|exists:child_authorized_pickups,id',
            'person_name'          => 'nullable|required_if:pickup_person_type,other|string|max:100',
            'person_national_id'   => 'nullable|string|max:30',
            'person_phone'         => 'nullable|string|max:30',
            'verification_method'  => 'required|in:pin_code,id_card,photo_match,staff_recognition',
            'pin_code'             => 'nullable|string',
            'notes'                => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'             => __('Please select a student.'),
            'pickup_date.required'          => __('Pickup date is required.'),
            'pickup_time.required'          => __('Pickup time is required.'),
            'pickup_person_type.required'   => __('Collector type is required.'),
            'guardian_id.required_if'       => __('Please select the guardian collecting the child.'),
            'authorized_pickup_id.required_if' => __('Please select the authorized pickup contact.'),
            'person_name.required_if'       => __('Please specify the collector name.'),
            'verification_method.required'  => __('Verification method is required.'),
        ];
    }
}
