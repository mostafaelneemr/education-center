<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $attendance = $this->route('attendance');
        $attendanceId = is_object($attendance) ? $attendance->id : ($attendance ?: $this->segment(3));

        $rules = [
            'child_id'            => 'required|exists:children,id',
            'classroom_id'        => 'nullable|exists:classrooms,id',
            'attendance_date'     => 'required|date',
            'status'              => 'required|in:present,late,absent,excused,sick',
            'check_in_time'       => 'nullable|date_format:H:i,H:i:s',
            'check_out_time'      => 'nullable|date_format:H:i,H:i:s',
            'body_temperature'    => 'nullable|numeric|between:34,43',
            'health_observations' => 'nullable|string',
            'remarks'             => 'nullable|string',
            'notes'               => 'nullable|string',
        ];

        return $rules;
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $status = $this->input('status');
            $checkIn = $this->input('check_in_time');
            $checkOut = $this->input('check_out_time');

            // If check-in and check-out are both provided, check-out must not be earlier than check-in
            if (!empty($checkIn) && !empty($checkOut)) {
                $checkInFormatted = strlen($checkIn) === 5 ? $checkIn . ':00' : $checkIn;
                $checkOutFormatted = strlen($checkOut) === 5 ? $checkOut . ':00' : $checkOut;

                if (strcmp($checkOutFormatted, $checkInFormatted) < 0) {
                    $validator->errors()->add('check_out_time', __('Check-out time cannot be earlier than check-in time.'));
                }
            }

            // Check-out requires check-in
            if (!empty($checkOut) && empty($checkIn)) {
                $validator->errors()->add('check_out_time', __('Cannot record check-out time without a check-in time.'));
            }

            // Absent / Excused should not normally have check-in time unless corrected
            if (in_array($status, ['absent', 'excused']) && !empty($checkIn) && empty($this->route('attendance'))) {
                // If creating, absent/excused doesn't have check-in
                $validator->errors()->add('status', __('A child marked as Absent or Excused cannot have a check-in time.'));
            }
        });
    }

    public function messages(): array
    {
        return [
            'child_id.required'         => __('Please select a child.'),
            'child_id.exists'           => __('The selected child does not exist.'),
            'attendance_date.required'  => __('Attendance date is required.'),
            'status.required'           => __('Attendance status is required.'),
            'body_temperature.between'  => __('Body temperature must be between 34°C and 43°C.'),
            'check_in_time.date_format' => __('Invalid check-in time format. Use HH:MM.'),
            'check_out_time.date_format'=> __('Invalid check-out time format. Use HH:MM.'),
        ];
    }
}
