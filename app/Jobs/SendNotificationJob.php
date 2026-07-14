<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1; // We handle retries manually in NotificationService

    public int $maxExceptions = 1;

    public function __construct(
        private readonly Notification $notification,
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        $notificationService->send($this->notification);
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $e): void
    {
        $this->notification->refresh();

        if ($this->notification->status !== 'error') {
            $this->notification->update([
                'status' => 'error',
                'error_message' => $e?->getMessage() ?? 'Unknown error during job processing',
            ]);
        }
    }
}
