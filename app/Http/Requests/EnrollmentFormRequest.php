<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Models\Classroom;
use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;

class EnrollmentFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $enrollment = $this->route('enrollment');
        $enrollmentId = is_object($enrollment) ? $enrollment->id : ($enrollment ?: $this->segment(3));

        return [
            'child_id'            => 'required|exists:children,id',
            'classroom_id'        => 'required|exists:classrooms,id',
            'academic_year_id'    => 'nullable|exists:academic_years,id',
            'grade_level_id'      => 'nullable|exists:grade_levels,id',
            'curriculum_track_id' => 'nullable|exists:curriculum_tracks,id',
            'enrollment_date'     => 'required|date',
            'end_date'            => 'nullable|date|after_or_equal:enrollment_date',
            'status'              => 'required|in:pending,active,completed,cancelled,transferred,withdrawn',
            'notes'               => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'         => __('Please select a child to enroll.'),
            'child_id.exists'           => __('The selected child does not exist.'),
            'classroom_id.required'     => __('Please select a classroom.'),
            'classroom_id.exists'       => __('The selected classroom does not exist.'),
            'enrollment_date.required'  => __('Enrollment date is required.'),
            'end_date.after_or_equal'   => __('Expected end date must be on or after enrollment date.'),
        ];
    }
}
