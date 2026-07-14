<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    private const REPORTS_DISK = 'local';

    private const REPORTS_DIR = 'reports';

    /**
     * Generate a report for a user within a date range.
     *
     * @return string The path to the generated report file
     */
    public function generate(int $userId, string $startDate, string $endDate): string
    {
        $notifications = Notification::where('user_id', $userId)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->get();

        // Group by channel
        $channelStats = $notifications->groupBy('channel')->map(function ($items, $channel) {
            return [
                'channel' => $channel,
                'total' => $items->count(),
                'sent' => $items->where('status', 'sent')->count(),
                'error' => $items->where('status', 'error')->count(),
                'processing' => $items->where('status', 'processing')->count(),
            ];
        })->values();

        $report = [
            'user_id' => $userId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
            'generated_at' => now()->toDateTimeString(),
            'summary' => [
                'total' => $notifications->count(),
                'total_sent' => $notifications->where('status', 'sent')->count(),
                'total_errors' => $notifications->where('status', 'error')->count(),
                'total_processing' => $notifications->where('status', 'processing')->count(),
            ],
            'by_channel' => $channelStats->toArray(),
        ];

        $filename = "report_user_{$userId}_{$startDate}_{$endDate}_".now()->timestamp.'.json';
        $path = self::REPORTS_DIR.'/'.$filename;

        Storage::disk(self::REPORTS_DISK)->put($path, json_encode($report, JSON_PRETTY_PRINT));

        return $path;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(string $path): ?array
    {
        if (! Storage::disk(self::REPORTS_DISK)->exists($path)) {
            return null;
        }

        $content = Storage::disk(self::REPORTS_DISK)->get($path);

        return json_decode($content, true);
    }
}
