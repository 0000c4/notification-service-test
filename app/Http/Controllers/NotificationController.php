<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNotificationRequest;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Services\ChannelManager;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly ChannelManager $channelManager,
    ) {}

    public function store(StoreNotificationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $notification = $this->notificationService->create(
            userId: $validated['user_id'],
            channel: $validated['channel'],
            message: $validated['message'],
        );

        SendNotificationJob::dispatch($notification);

        return response()->json([
            'id' => $notification->id,
            'status' => $notification->status,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $notification = Notification::findOrFail($id);

        return response()->json([
            'id' => $notification->id,
            'user_id' => $notification->user_id,
            'channel' => $notification->channel,
            'message' => $notification->message,
            'status' => $notification->status,
            'error_message' => $notification->error_message,
            'attempts' => $notification->attempts,
            'created_at' => $notification->created_at,
            'updated_at' => $notification->updated_at,
        ]);
    }

    public function history(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'channel' => ['nullable', 'string', 'in:'.implode(',', $this->channelManager->names())],
            'status' => ['nullable', 'string', 'in:processing,sent,error'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Notification::where('user_id', $userId);

        if (! empty($validated['channel'])) {
            $query->where('channel', $validated['channel']);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $perPage = $validated['per_page'] ?? 15;

        $notifications = $query->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($notifications);
    }

    public function statistics(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'channel' => ['nullable', 'string', 'in:'.implode(',', $this->channelManager->names())],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $stats = $this->notificationService->getStatistics(
            userId: $userId,
            channel: $validated['channel'] ?? null,
            startDate: $validated['start_date'] ?? null,
            endDate: $validated['end_date'] ?? null,
        );

        return response()->json($stats);
    }
}
