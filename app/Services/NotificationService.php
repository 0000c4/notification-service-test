<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly ChannelManager $channelManager,
    ) {}

    public function create(int $userId, string $channel, string $message): Notification
    {
        if (mb_strlen($message) > 500) {
            throw new \InvalidArgumentException('Message must not exceed 500 characters.');
        }

        return Notification::create([
            'user_id' => $userId,
            'channel' => $channel,
            'message' => $message,
            'status' => 'processing',
        ]);
    }

    public function send(Notification $notification): void
    {
        $channel = $this->channelManager->get($notification->channel);

        DB::transaction(function () use ($notification, $channel) {
            $notification->attempts++;
            $notification->last_attempt_at = now();

            try {
                $success = $channel->send($notification);

                if ($success) {
                    $notification->status = 'sent';
                } else {
                    throw new \RuntimeException('Delivery failed');
                }
            } catch (\Throwable $e) {
                Log::warning("Notification #{$notification->id} failed (attempt {$notification->attempts}): {$e->getMessage()}");

                if ($notification->attempts >= self::MAX_ATTEMPTS) {
                    $notification->status = 'error';
                    $notification->error_message = mb_substr($e->getMessage(), 0, 500);
                }
                // else keep status as 'processing' for retry
            }

            $notification->save();
        });
    }

    /**
     * @return array{total: int, sent: int, error: int, processing: int}
     */
    public function getStatistics(int $userId, ?string $channel = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = Notification::where('user_id', $userId);

        if ($channel !== null) {
            $query->where('channel', $channel);
        }

        if ($startDate !== null) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate !== null) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $notifications = $query->get(['status', 'channel']);

        $total = $notifications->count();
        $sent = $notifications->where('status', 'sent')->count();
        $error = $notifications->where('status', 'error')->count();
        $processing = $notifications->where('status', 'processing')->count();

        return [
            'total' => $total,
            'sent' => $sent,
            'error' => $error,
            'processing' => $processing,
        ];
    }
}
