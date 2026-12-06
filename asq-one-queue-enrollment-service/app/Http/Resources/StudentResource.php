<?php

namespace App\Http\Resources;

use App\Models\EnrollmentStep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'middlename' => $this->middlename,
            'is_done_enrollment' => $this->is_done_enrollment,
            'enrollment_done_date' => $this->enrollment_done_date,
            'is_transfer_student' => $this->is_transfer_student,
            'student_enrollment_number' => $this->student_enrollment_number,
            'enrollment_detail' => $this->enrollment_detail ?: null,
            'course' => $this->whenLoaded('course', fn() => [
                'course' => $this->course->course,
                'code'  => $this->course->course_code,
            ]),
            'college' => $this->whenLoaded('college', fn() => [
                'college' => $this->college->college_name,
                'code'  => $this->college->college_code,
            ]),
            'school_year' => $this->whenLoaded('schoolYear', fn() => $this->schoolYear->school_year_from),
            'semester' => $this->whenLoaded('semester', fn() => $this->semester->semester),
            'year_level' => $this->whenLoaded('yearLevel', fn() => $this->yearLevel->year_level),
            'active_step' => $this->whenLoaded('activeStep', fn() => [
                'id' => $this->activeStep->id,
                'step' => $this->activeStep->step,
                'description' => $this->activeStep->description,
                'long_description'  => $this->activeStep->long_description,
                'department_id'  => $this->activeStep->department_id,
            ]),
            'enrollment_steps' => $this->enrollmentSteps(),
        ];
    }

    public function enrollmentSteps(): array
    {
        return (
            collect(
                EnrollmentStep::query()
                    ->select(['id', 'step', 'description', 'long_description', 'department_id'])
                    ->where('year_level_id', $this->year_level_id)
                    ->where('course_id', $this->course_id)
                    ->where('college_id', $this->college_id)
                    ->orderBy('step')
                    ->get()
            )->map(fn ($step) => [
                'id' => $step->id,
                'step' => $step->step,
                'description' => $step->description,
                'long_description' => $step->long_description,
                'department_id' => $step->department_id,
            ])
            ->values()
            ->all()
        );
    }
}
