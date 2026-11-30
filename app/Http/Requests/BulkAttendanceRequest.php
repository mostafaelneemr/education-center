<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attendance_date'              => 'required|date',
            'records'                      => 'required|array|min:1',
            'records.*.child_id'           => 'required|exists:children,id',
            'records.*.status'             => 'required|in:present,late,absent,excused,sick',
            'records.*.check_in_time'      => 'nullable|date_format:H:i,H:i:s',
            'records.*.check_out_time'     => 'nullable|date_format:H:i,H:i:s',
            'records.*.body_temperature'   => 'nullable|numeric|between:34,43',
            'records.*.remarks'            => 'nullable|string',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $records = $this->input('records', []);
            foreach ($records as $index => $rec) {
                $checkIn = $rec['check_in_time'] ?? null;
                $checkOut = $rec['check_out_time'] ?? null;

                if (!empty($checkIn) && !empty($checkOut)) {
                    $inF = strlen($checkIn) === 5 ? $checkIn . ':00' : $checkIn;
                    $outF = strlen($checkOut) === 5 ? $checkOut . ':00' : $checkOut;
                    if (strcmp($outF, $inF) < 0) {
                        $validator->errors()->add("records.{$index}.check_out_time", __('Check-out time cannot be earlier than check-in time for record #:num.', ['num' => $index + 1]));
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'attendance_date.required' => __('Attendance date is required.'),
            'records.required'         => __('At least one student attendance record is required.'),
            'records.min'              => __('At least one student attendance record is required.'),
            'records.*.child_id.required' => __('Child ID is required.'),
            'records.*.status.required'   => __('Status is required for all records.'),
        ];
    }
}
