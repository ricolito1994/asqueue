<?php
namespace App\Http\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class QueueService extends BaseService
{
    protected const ASQ_T_QUEUE_BASE_URL = "http://asq-nginx/queue/transaction";

    public function __construct(
        # Dependency Injection here
    )
    {
        parent::__construct();
    }

    public function transactionCreate(Request $request): mixed
    {
        return $this->asyncRequest([
            [
                'method' => 'POST',
                'url' => self::ASQ_T_QUEUE_BASE_URL . "",
                'headers' => [
                    'Authorization' => "Bearer {$request->bearerToken()}"
                ],
                'options' => Arr::only($request->all(), [
                    'company_id',
                    'department_id',
                    'window_id',
                    'student_enrollment_number',
                    'student_enrollment_id',
                    'is_enrollment',
                    'enrollment_detail',
                ])
            ]
        ]);
    }

   

}