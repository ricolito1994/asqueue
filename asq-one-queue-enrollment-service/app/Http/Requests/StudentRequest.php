<?php

namespace App\Http\Requests;

use Closure;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'firstname'  => ['required', 'string', 'max:100'],
            'lastname'   => ['required', 'string', 'max:100'],
            'middlename' => ['nullable', 'string', 'max:100'],

            'college_id' => [
                'bail', 'required', 'integer',
                Rule::exists('colleges', 'id')->whereNull('deleted_at'),
            ],

            'course_id' => [
                'bail', 'required', 'integer',
                Rule::exists('courses', 'id')->whereNull('deleted_at'),
                /** course must belong to the selected college */
                function (string $attribute, mixed $value, Closure $fail) {
                    $collegeId = $this->input('college_id');

                    // let college_id's own rules report a missing/invalid college
                    if (! $collegeId) {
                        return;
                    }

                    $belongs = Course::whereKey($value)
                        ->where('college_id', $collegeId)
                        ->exists();

                    if (! $belongs) {
                        $fail('The selected course is not offered by the selected college.');
                    }
                },
            ],

            'school_year_id' => [
                'bail', 'required', 'integer',
                Rule::exists('school_year', 'id')->whereNull('deleted_at'),
            ],

            'semester_id' => [
                'bail', 'required', 'integer',
                Rule::exists('semester', 'id')->whereNull('deleted_at'), // check your table name
            ],

            'year_level_id' => [
                'bail', 'required', 'integer',
                Rule::exists('year_level', 'id')->whereNull('deleted_at'),
            ],

            'expires_at'      => ['nullable', 'date_format:Y-m-d'],
            'current_step'    => ['nullable', 'integer'],
            'current_step_id' => [
                'nullable', 'integer',
                Rule::exists('enrollment_steps', 'id')->whereNull('deleted_at'),
            ],

            'is_transfer_student'    => ['nullable', 'boolean'],
            'is_enrollment_withrawn' => ['nullable', 'boolean'],
            'withraw_reason'         => ['nullable', 'string', 'max:255'],

            ...StudentEnrollmentNumberRequest::studentNumberRule(),
        ];
    }

    /** Friendlier names in error messages ("The year level field is required.") */
    public function attributes(): array
    {
        return [
            'firstname'      => 'first name',
            'lastname'       => 'last name',
            'middlename'     => 'middle name',
            'college_id'     => 'college',
            'course_id'      => 'course',
            'year_level_id'  => 'year level',
            'school_year_id' => 'school year',
            'semester_id'    => 'semester',
        ];
    }
}