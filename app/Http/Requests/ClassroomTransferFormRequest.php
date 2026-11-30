<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClassroomTransferFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_classroom_id' => 'required|exists:classrooms,id',
            'transfer_date'    => 'required|date',
            'notes'            => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'new_classroom_id.required' => __('Please select the destination classroom for transfer.'),
            'new_classroom_id.exists'   => __('The destination classroom does not exist.'),
            'transfer_date.required'    => __('Transfer date is required.'),
        ];
    }
}
