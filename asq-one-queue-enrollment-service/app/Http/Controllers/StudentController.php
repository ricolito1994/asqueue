<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentEnrollmentNumberRequest;
use App\Http\Requests\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Http\Services\QueueService;
use App\Models\EnrollmentStep;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class StudentController extends Controller
{
    public function __construct(
        protected readonly QueueService $queueService
    )
    {
    }

    public function index(StudentRequest $request): AnonymousResourceCollection|JsonResponse
    {
        try {
            $students = Student::filter($request->validated())->paginate(10);

            return StudentResource::collection($students);
        } catch (Throwable $e) {
            return $this->processException($e);
        }
    }

    public function nextStep(Student $student, Request $request): JsonResponse|Response
    {
        try {
            $nextStep = DB::transaction(function() use ($request, $student) {
                $currentDepartmentId = $request->input('current_department_id');
                $courseId = $student->course_id;
                $collegeId = $student->college_id;
                $yearLevelId = $student->year_level_id;
                
                $flow = EnrollmentStep::query()
                    ->where('course_id', $courseId)
                    ->where('college_id', $collegeId)
                    ->where('year_level_id', $yearLevelId)
                    ->lockForUpdate();
                
                $currentStep = (clone $flow)->where('department_id', $currentDepartmentId)
                    ->first();
                
                $nextStep = (clone $flow)->where('step', '>', $currentStep->step)
                    ->first();

                if (! $nextStep) {
                    return;
                }
                
                $student->currentStep($nextStep->step, $nextStep->id)->save();
                
                return $nextStep;
            });

            return response()->json($nextStep?->department_id);
        } catch (Throwable $e) {
            return $this->processException($e);
        }
    }

    /**
     * Returns the existing student (200) or creates a new one (201).
     */
    public function create(StudentRequest $request): JsonResponse|Response
    {
        try {
            $student = $this->findOrCreateStudent($request->validated());

            $activeStep = $student->activeStep;

            $this->queueService->transactionCreate($request->merge([
                'company_id'                => $student->course->company_id,
                'department_id'             => $activeStep->department_id,
                'window_id'                 => $activeStep->specific_window_id ?? null,
                'student_enrollment_number' => $student->student_enrollment_number,
                'student_enrollment_id'     => $student->id,
                'enrollment_detail'         => $student->enrollment_detail,
                'is_enrollment'             => true,
            ]));

            return (new StudentResource($student))
                ->response()
                ->setStatusCode($student->wasRecentlyCreated ? 201 : 200);
        } catch (ValidationException $e) {
            throw $e; // let Laravel return a normal 422
        } catch (Throwable $e) {
            return $this->processException($e);
        }
    }

    /**
     * Kept so existing routes don't break. Same behavior as create().
     */
    public function createConfirm(StudentRequest $request): StudentResource|JsonResponse
    {
        return new StudentResource($this->create($request));
    }

    public function findStudent(StudentRequest $request): StudentResource|JsonResponse
    {
        try {
            $identity = Arr::only(
                $this->normalizeIdentity($request->validated()),
                Student::COMPOSITE_ATTRIBUTE
            );

            return new StudentResource($this->queryStudent($identity));
        } catch (Throwable $e) {
            return $this->processException($e);
        }
    }

    public function findByEnrollmentNumber(StudentEnrollmentNumberRequest $request): StudentResource|JsonResponse
    {
        try {
            $condition = [
                'student_enrollment_number' => $request->validated('student_enrollment_number'),
            ];

            return new StudentResource($this->queryStudent($condition));
        } catch (Throwable $e) {
            return $this->processException($e);
        }
    }

    public function continueEnrollment(
        Request $request, 
        Student $student, 
        EnrollmentStep $step
    ): JsonResponse|Response
    {
        try {
            $student->currentStep($step->step, $step->id)->save();

            $this->queueService->transactionCreate($request->merge([
                'company_id'                => $student->course->company_id,
                'department_id'             => $step->department_id,
                'window_id'                 => $step->specific_window_id ?? null,
                'student_enrollment_number' => $student->student_enrollment_number,
                'student_enrollment_id'     => $student->id,
                'enrollment_detail'         => $student->enrollment_detail,
                'is_enrollment'             => true,
            ]));

            return response()->json([
                'message' => "Continued successfully on step {$step->step}. Please proceed now."
            ]);

        } catch (Throwable $e) {
            return $this->processException($e);
        }
    }

    public function doneEnrollment(Student $student): JsonResponse|Response
    {
        try {
            $lastStep = EnrollmentStep::query()
                ->where('college_id', $student->college_id)
                ->where('year_level_id', $student->year_level_id)
                ->where('school_year_id', $student->school_year_id)
                #->where('semester_id', $student->semester_id)
                ->max('step');
            $student->doneEnrollment($lastStep);
            return response()->json("Success!");
        } catch (Exception $e) {
            return $this->processException($e);
        }
    }

    private function queryStudent(array $condition): Student
    {
        return Student::query()
            ->with(['course', 'college', 'yearLevel', 'schoolYear', 'semester', 'activeStep'])
            ->where($condition)
            ->firstOrFail();
    }

    private function findOrCreateStudent(array $data): Student
    {
        $data = $this->normalizeIdentity($data);

        try {
            return $this->findOrCreateInTransaction($data);
        } catch (UniqueConstraintViolationException) {
            // Another request created the same student at the same moment.
            // Try once more; this time we'll find it.
            return $this->findOrCreateInTransaction($data);
        }
    }

    private function findOrCreateInTransaction(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            $identity = Arr::only($data, Student::COMPOSITE_ATTRIBUTE);

            $student = Student::withTrashed()
                ->where($identity)
                ->lockForUpdate()
                ->first();
                
            if ($student) {
                abort (409, "Student already exists do you still want to add this student?");
            }

            if ($student?->trashed()) {
                $student->restore();
            }

            $student ??= $this->makeNewStudent($data);

            if (! $student->student_enrollment_number) {
                $student->assignEnrollmentNumber()->save();
            }

            return $student->load(['course', 'college', 'yearLevel', 'schoolYear', 'semester']);
        }, 3);
    }

    private function makeNewStudent(array $data): Student
    {
        $student = new Student($data);

        $isTransferee = $student->is_transfer_student
            && $student->yearLevel?->year_level > 1;

        $step = EnrollmentStep::query()
            ->select('id', 'step')
            ->where('college_id', $student->college_id)
            ->where('course_id', $student->course_id)
            ->when(
                $isTransferee,
                fn ($q) => $q->where('is_also_for_transfer_students', true),
                fn ($q) => $q->where('year_level_id', $student->year_level_id),
            )
            ->orderBy('step')
            ->first();

        if (! $step) {
            throw ValidationException::withMessages([
                'course_id' => 'No enrollment step is configured for this course.',
            ]);
        }

        $expiry = $student->semester->enrollment_end_at;

        $student->expires_at = $expiry;

        $student->currentStep($step->step, $step->id)->save();

        return $student;
    }

    private function normalizeIdentity(array $data): array
    {
        foreach (['lastname', 'firstname', 'middlename'] as $field) {
            $data[$field] = trim((string) ($data[$field] ?? ''));
        }

        $data['is_transfer_student'] = filter_var(
            $data['is_transfer_student'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        $missing = array_diff(Student::COMPOSITE_ATTRIBUTE, array_keys($data));

        if ($missing) {
            throw new InvalidArgumentException('Missing fields: ' . implode(', ', $missing));
        }

        return $data;
    }
}