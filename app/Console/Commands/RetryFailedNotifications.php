<?php

namespace App\Console\Commands;

use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use Illuminate\Console\Command;

class RetryFailedNotifications extends Command
{
    protected $signature = 'notifications:retry';

    protected $description = 'Retry notifications that are stuck in processing status';

    public function handle(): int
    {
        // Find notifications that are still in "processing" but haven't been attempted recently
        // (stuck for more than 5 minutes with at least 1 attempt, or never attempted and older than 5 minutes)
        $notifications = Notification::where('status', 'processing')
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->where('attempts', '>', 0)
                        ->where('last_attempt_at', '<', now()->subMinutes(5));
                })->orWhere(function ($q) {
                    $q->where('attempts', 0)
                        ->where('created_at', '<', now()->subMinutes(5));
                });
            })
            ->get();

        $count = 0;

        foreach ($notifications as $notification) {
            SendNotificationJob::dispatch($notification);
            $count++;
        }

        $this->info("Dispatched {$count} notifications for retry.");

        return self::SUCCESS;
    }
}
