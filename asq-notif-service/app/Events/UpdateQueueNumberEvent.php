<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class UpdateQueueNumberEvent implements ShouldBroadcast, ShouldQueue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $queue = 'asq-notif-service-high';

    /**
     * Create a new event instance.
     */
    public function __construct(
        protected array $params
    )
    {
    }

    public function middleware(): array 
    {
        return [
            (new WithoutOverlapping(
                "update-queue-num-lock-{$this->params['company_id']}:{$this->params['department_id']}"
            ))
            ->releaseAfter(1)
            ->expireAfter(10)
        ];
    }

    public function broadcastOn(): Channel
    {
        return new Channel("window.update.department.{$this->params['department_id']}.company.{$this->params['company_id']}");
    }

    public function broadcastAs () : string
    {
        return 'window.update-queue-number';
    }

    public function broadcastWith () : array 
    {
        $clientNumber = $this->params['queue_number'];
        $window = $this->params['window']['name'];
        $customer = isset($this->params['enrollment_detail']) ? $this->params['enrollment_detail'] : $clientNumber;
        return [
            'message' => "Customer {$customer} please proceed to {$window}",
            'data' => $this->params
        ];
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('UpdateQueueNumber failed', [
            'params' => $this->params,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
