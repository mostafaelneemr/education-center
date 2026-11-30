<?php

namespace App\Http\Requests;

use App\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;

class ClassroomFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $classroom = $this->route('classroom');
        $classroomId = is_object($classroom) ? $classroom->id : ($classroom ?: $this->segment(3));

        $rules = [
            'name_ar'        => 'required|string|max:100',
            'name_en'        => 'required|string|max:100',
            'room_number'    => 'nullable|string|max:50',
            'capacity'       => ['required', 'integer', 'min:1'],
            'age_group_id'   => 'nullable|exists:age_groups,id',
            'status'         => 'required|in:active,inactive',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
        ];

        // Capacity reduction check on existing classroom
        if ($classroomId) {
            $existingClassroom = Classroom::find($classroomId);
            if ($existingClassroom) {
                $activeCount = $existingClassroom->activeEnrollments()->count();
                $rules['capacity'][] = function ($attribute, $value, $fail) use ($activeCount) {
                    if ($value < $activeCount) {
                        $fail(__('The classroom capacity cannot be reduced below the current number of active enrolled children (:count).', ['count' => $activeCount]));
                    }
                };

                // Prevent deactivating if classroom currently holds active enrollments
                if ($this->input('status') === 'inactive' && $activeCount > 0) {
                    $rules['status'][] = function ($attribute, $value, $fail) use ($activeCount) {
                        $fail(__('Cannot deactivate classroom while it has :count active enrolled children. Please transfer or complete their enrollments first.', ['count' => $activeCount]));
                    };
                }
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name_ar.required'      => __('Classroom Arabic name is required.'),
            'name_en.required'      => __('Classroom English name is required.'),
            'capacity.required'     => __('Classroom capacity is required.'),
            'capacity.min'          => __('Classroom capacity must be at least 1 seat.'),
            'age_group_id.required' => __('Please select an age group for this classroom.'),
            'age_group_id.exists'   => __('The selected age group does not exist.'),
        ];
    }
}
