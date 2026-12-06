<?php

namespace App\Http\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class OneQueueService extends BaseService
{
    public const ONE_QUEUE_SERVICE_URL = 'http://asq-nginx/onequeue';

    public function __construct(
        // Dependency Injection here
    ) {
        parent::__construct();
    }

    public function getNextStepDepartment(
        Request $request,
        int $studentId,
        int $currentDepartmentId,
    ): mixed {
        return $this->asyncRequest([
            [
                'method' => 'GET',
                'url' => self::ONE_QUEUE_SERVICE_URL."/student/{$studentId}/next-step",
                'headers' => [
                    'Authorization' => "Bearer {$request->bearerToken()}",
                ],
                'options' => [
                    'current_department_id' => $currentDepartmentId,
                ],
            ],
        ]);
    }

    public function getEnrollmentStudent(Request $request): mixed
    {
        return $this->asyncRequest([
            [
                'method' => 'GET',
                'url' => self::ONE_QUEUE_SERVICE_URL.'/student',
                'headers' => [
                    'Authorization' => "Bearer {$request->bearerToken()}",
                ],
                'options' => Arr::only($request->all(), [
                    'company_id',
                    'department_id',
                    'window_id',
                    'is_enrollment',
                ]),
            ],
        ]);
    }

    public function doneEnrollment(Request $request, int $studentId): mixed
    {
        return $this->asyncRequest([
            [
                'method' => 'PATCH',
                'url' => self::ONE_QUEUE_SERVICE_URL . "/student/done-enrollment/{$studentId}",
                'headers' => [
                    'Authorization' => "Bearer {$request->bearerToken()}",
                    'Accept'        => 'application/json',
                ],
                'options' => $request->all()
            ]
        ]);
    }
}
