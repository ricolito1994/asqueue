<?php

namespace App\Http\Controllers;

use App\Http\Services\NotifService;
use App\Http\Services\OneQueueService;
use App\Models\QueueSession;
use App\Models\Transaction;
use App\Models\Window;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransactionController extends Controller
{
    public function __construct(
        protected readonly NotifService $notifService,
        protected readonly OneQueueService $oneQueueService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {

            $only = $request->only([
                'company_id',
                'department_id',
                'window_id',
            ]);

            $createdDates = $request->only([
                'from_date',
                'to_date',
            ]);

            $isPriority = $request->input('is_priority') ? $request->boolean('is_priority') : null;

            $isEnrollmentStatus = $request->input('is_enrollment') ? $request->boolean('is_enrollment') : null;

            $transactions = Transaction::query()
                ->filterByIds($only)
                //->when($isEnrollmentStatus ?? null, fn($q) => $q->where('is_enrollment', $isEnrollmentStatus))
                ->window($request->input('window_id'))
                ->isPriority($isPriority)
                ->createdDate($request->input('created_at'))
                ->isDone($request->input('is_done'))
                ->status($request->input('status'), $request->input('is_done'))
                ->dateBetweenCreated($createdDates)
                ->with('concern')
                ->orderByRaw("
                    CASE
                        WHEN process_end_at IS NOT NULL                     THEN 5
                        WHEN status = 'processed'                           THEN 1
                        WHEN status = 'queue' AND skipped_at IS NOT NULL    THEN 2
                        WHEN status = 'queue'                               THEN 3
                        WHEN status = 'skipped'                             THEN 4
                        ELSE 6
                    END
                ")
                ->orderBy('skipped_at', 'asc')
                ->paginate($request->input('per_page', 10));

            return response()->json($transactions, 200);
        } catch (\Exception $e) {
            return response()
                ->json([
                    'success' => false,
                    'message' => 'Something went wrong',
                    'reason' => $e->getMessage(),
                ], 500);
        }
    }

    private function roundRobinWindow(int $departmentId): Window
    {
        $windows = Window::query()
            ->where('department_id', $departmentId)
            ->orderBy('id')
            ->whereHas('concerns', fn ($q) => $q->where('name', 'Enrollment'))
            ->lockForUpdate();

        $ids = (clone $windows)->get()->pluck('id');

        // Which window got the most recent transaction today?
        $lastWindowId = Transaction::query()
            ->whereIn('window_id', $ids)
            ->whereDate('created_at', today())
            ->latest('id')
            ->value('window_id');

        if (! $lastWindowId) {
            return (clone $windows)->first();
        }

        $next = (clone $windows)->where('id', '>', $lastWindowId)->orderBy('id')
            ->first() ?? (clone $windows)->orderBy('id')->first();

        return $next;
    }

    private function newQueueTransaction(
        array $only,
        Request $request,
        bool $isEnrollment,
        ?int $nextStepDepartmentId = null,
    ): Transaction {
        if (! $isEnrollment) {
            $isActiveSession = QueueSession::where('window_id', $only['window_id'])
                ->where('session_type', 'active')
                ->whereDate('date', Carbon::today())
                ->lockForUpdate()
                ->first();

            if (! $isActiveSession) {
                throw new Throwable('Window not active at the moment.');
            }
        } else {

            $departmentId = $nextStepDepartmentId ?? $only['department_id'];
            $only['department_id'] = $departmentId;

            $window = ! empty($only['window_id']) ? Window::findOrFail($only['window_id'])
                : $this->roundRobinWindow($departmentId);

            $exists = Transaction::filterByIds($only)
                ->whereDate('created_at', Carbon::today())
                ->whereIn('status', ['skipped', 'processed', 'queue'])
                ->where('student_enrollment_id', $request->input('student_enrollment_id') ?? null)
                ->where('department_id', $departmentId)
                ->lockForUpdate()
                ->first();
            
            if ($exists) {
                throw new Exception('Already existing transaction underway.');
            }

            $only['window_id'] = $window->id;
            $only['processed_by'] = $window->assigned_to;
            $only['concern_id'] = $window->concerns()
                ->where('name', 'Enrollment')
                ->firstOrFail()?->id;
            $only['is_enrollment'] = $isEnrollment;
            $only['student_enrollment_number'] = $request->input('student_enrollment_number') ?? null;
            $only['student_enrollment_id'] = $request->input('student_enrollment_id') ?? null;
            $only['enrollment_detail'] = $request->input('enrollment_detail') ?? null;
        }

        $latestTransaction = Transaction::filterByIds($only)
            ->whereDate('created_at', Carbon::today())
            ->orderByDesc('queue_number')
            ->lockForUpdate()
            ->first();

        $queueNumber = ($latestTransaction?->queue_number ?? 0) + 1;

        $insertData = [
            'description' => 'Queue log',
            'status' => 'queue',
            'queue_number' => $queueNumber,
            'created_by' => 0,
            'queue_session_id' => 0,
            'pre_process_log' => 'Queued successfully',
        ];

        $request->merge([
            'queue_number' => $queueNumber,
        ]);

        $this->notifService->updateQueueList($request, $only['window_id'], $only['company_id']);

        return Transaction::create(array_merge($insertData, $only));
    }

    public function create(Request $request): JsonResponse
    {
        try {
            $only = $request->only([
                'concern_id',
                'company_id',
                'window_id',
                'department_id',
                'is_priority',
                'processed_by',
            ]);

            $isEnrollment = $request->input('is_enrollment') ?? false;

            $queueTransaction = DB::transaction(fn () => $this->newQueueTransaction($only, $request, $isEnrollment));

            return response()->json($queueTransaction, 200);

        } catch (\Exception $e) {
            return response()
                ->json([
                    'success' => false,
                    'message' => 'Something went wrong',
                    'reason' => $e->getMessage(),
                ], 500);
        }
    }

    public function processQueueNumber(Request $request, int $queueNumber): JsonResponse
    {
        try {
            $payload = $request->only([
                'company_id',
                'department_id',
            ]);

            $isEnrollmentProcess = $request->input('is_enrollment') ?? null;

            $now = Carbon::today();

            $processed = DB::transaction(function () use (
                $isEnrollmentProcess,
                $queueNumber,
                $payload,
                $request,
                $now
            ) {

                $currentQueue = Transaction::query()
                    ->filterByIds($payload)
                    ->whereDate('created_at', $now)
                    ->where('process_end_at', null)
                    ->where('queue_number', $queueNumber)
                    ->window($request->input('window_id'))
                    ->whereIn('status', ['processed', 'skipped'])
                    ->lockForUpdate()
                    ->orderBy('queue_number', 'asc')
                    ->first();

                if ($currentQueue) {

                    $queueNumber = $currentQueue->queue_number;

                    $currentQueue->update([
                        'process_end_at' => $now,
                    ]);

                    $isEnrollment = $currentQueue->is_enrollment;

                    if ($isEnrollment) {
                        $deptId = $payload['department_id'];
                        $nextStepDepartmentId = $this->oneQueueService->getNextStepDepartment(
                            $request,
                            $currentQueue->student_enrollment_id,
                            $deptId
                        );

                        $request->merge([
                            'student_enrollment_number' => $currentQueue->student_enrollment_number,
                            'student_enrollment_id' => $currentQueue->student_enrollment_id,
                            'department_id' => $nextStepDepartmentId['data'],
                            'enrollment_detail' => $currentQueue->enrollment_detail,
                        ]);

                        if (
                            isset($nextStepDepartmentId['data']) && 
                            !empty($nextStepDepartmentId['data'])
                        ) {
                            $this->newQueueTransaction(
                                $payload,
                                $request,
                                $isEnrollment,
                                $nextStepDepartmentId['data']
                            );
                        } else {
                            $this->oneQueueService->doneEnrollment($request, $currentQueue->student_enrollment_id);
                        }
                    }
                }

                $nextQueue = Transaction::query()
                    ->filterByIds($payload)
                    ->whereDate('created_at', $now)
                    /*->when($isEnrollmentProcess ?? null, fn($q, $isEnrollmentProcess) => 
                        $q->where('is_enrollment', $isEnrollmentProcess)
                    )*/
                    ->where('is_enrollment', $isEnrollmentProcess)
                    ->window($request->input('window_id'))
                    ->whereIn('status', ['queue', 'skipped'])
                    ->with(['window', 'concern'])
                    ->lockForUpdate()
                    ->orderBy('is_enrollment', 'asc')
                    ->orderBy('queue_number')
                    ->first();

                if (! $nextQueue) {
                    return "No queue to process";
                }

                $nextQueue->update([
                    'status' => 'processed',
                    'process_start_at' => Carbon::now(),
                ]);

                $request->merge([
                    'queue_number' => $nextQueue->queue_number,
                    'window' => $nextQueue->window?->toArray(),
                    'concern' => $nextQueue->concern?->toArray(),
                    'department_id' => $nextQueue->department_id,
                    'enrollment_detail' => $nextQueue->enrollment_detail ?? null,
                ]);

                $this->notifService->updateQueueListV2(
                    $request, 
                    $nextQueue->window_id, 
                    $nextQueue->company_id
                );

                return $nextQueue->fresh([
                    'window',
                    'concern',
                ]);
            });

            return response()->json($processed, 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
                'reason' => $e->getMessage(),
            ], 500);
        }
    }

    public function skipQueueNumber(Request $request, int $queueNumber): JsonResponse
    {
        try {
            $payload = $request->only([
                'company_id',
                'department_id',
            ]);

            $now = Carbon::today();

            $isEnrollmentProcess = $request->input('is_enrollment') ?? null;

            $next = DB::transaction(function () use (
                $now,
                $request, 
                $payload, 
                $queueNumber,
                $isEnrollmentProcess
            ) {
                $currentTransaction = Transaction::query()
                    ->filterByIds($payload)
                    ->where('queue_number', $queueNumber)
                    ->whereNull('process_end_at')
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $currentTransaction) {
                    abort(404, "No skippable transaction found");
                }

                $skippedStatus = (
                    (! is_null($currentTransaction->skipped_at) && 
                     filter_var($currentTransaction->skipped, FILTER_VALIDATE_BOOLEAN)) 
                    ? 'queue' 
                    : 'skipped'
                );
                
                $currentTransaction->update([
                    'skipped' => filter_var($skippedStatus !== 'queue', FILTER_VALIDATE_BOOLEAN),
                    'status'  => $skippedStatus,
                    'skipped_at' => Carbon::now(),
                ]);


                $next = Transaction::query()
                    ->filterByIds($payload)
                    ->whereDate('created_at', $now)
                    /*->when($isEnrollmentProcess ?? null, fn($q, $isEnrollmentProcess) => 
                        $q->where('is_enrollment', $isEnrollmentProcess)
                    )*/
                    ->where('is_enrollment', $isEnrollmentProcess)
                    ->window($request->input('window_id'))
                    ->whereIn('status', ['queue', 'skipped'])
                    //->where('is_enrollment', $isEnrollmentProcess)
                    ->whereKeyNot($currentTransaction->getKey())
                    // numbers after the current one first, then wrap around to the earlier ones
                    ->orderByRaw('queue_number > ? DESC', [$queueNumber])
                    ->lockForUpdate()
                    ->first();

                if ($next) {
                    $next->update([
                        'status' => 'processed',
                        'process_start_at' => Carbon::now(),
                    ]);

                    $request->merge([
                        'queue_number' => $next->queue_number,
                        'window' => $next->window?->toArray(),
                        'concern' => $next->concern?->toArray(),
                        'enrollment_detail' => $next->enrollment_detail,
                    ]);

                    $this->notifService->updateQueueListV2(
                        $request, 
                        $next->window_id, 
                        $next->company_id
                    );
                } else {
                    abort(404, "No skippable transaction found");
                }
                
                return $next;
            });

            return response()->json($next);

        } catch (Throwable $e) {
            return response()
                ->json([
                    'success' => false,
                    'message' => 'Something went wrong.',
                    'reason' => $e->getMessage(),
                ], 500);
        }
    }

    public function resumeEnrollmentQueue(Request $request): JsonResponse
    {
        try {

        } catch (Throwable $e) {
             return response()
                ->json([
                    'success' => false,
                    'message' => 'Something went wrong.',
                    'reason' => $e->getMessage(),
                ], 500);
        }
    }

    public function recallQueueNumber(Request $request, int $queueNumber): JsonResponse
    {
        try {
            $only = $request->only([
                'company_id',
                'window_id',
                'department_id',
            ]);
            $transaction = Transaction::filterByIds($only)
                ->whereDate('created_at', Carbon::today())
                ->where('queue_number', $queueNumber)
                ->with('window')
                ->first();

            if ($transaction) {
                $request->merge([
                    'window' => $transaction->window?->toArray(),
                    'queue_number' => $queueNumber,
                    'enrollment_detail' => $transaction->enrollment_detail,
                ]);
            }
            $this->notifService->recallQueueNumber($request, $queueNumber);

            return response()
                ->json([
                    'success' => true,
                    'message' => 'Ok.',
                    'reason' => 'Recalled successfully.',
                ], 200);
        } catch (\Exception $e) {
            return response()
                ->json([
                    'success' => false,
                    'message' => 'Something went wrong.',
                    'reason' => $e->getMessage(),
                ], 500);
        }
    }
}
