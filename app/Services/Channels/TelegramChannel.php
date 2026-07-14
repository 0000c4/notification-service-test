<?php

namespace App\Services\Channels;

use App\Contracts\NotificationChannelInterface;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class TelegramChannel implements NotificationChannelInterface
{
    public function send(Notification $notification): bool
    {
        // Simulate telegram message sending
        Log::info("Sending telegram notification to user {$notification->user_id}: {$notification->message}");

        // Simulate occasional failure (10% chance)
        if (random_int(1, 10) === 1) {
            return false;
        }

        return true;
    }

    public function name(): string
    {
        return 'telegram';
    }
}
