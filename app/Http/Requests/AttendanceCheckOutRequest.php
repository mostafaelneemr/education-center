<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceCheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_out_time' => 'required|date_format:H:i,H:i:s',
            'remarks'        => 'nullable|string',
            'notes'          => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'check_out_time.required'    => __('Check-out time is required.'),
            'check_out_time.date_format' => __('Invalid check-out time format. Use HH:MM.'),
        ];
    }
}
