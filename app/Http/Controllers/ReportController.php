<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'start_date' => ['required', 'date', 'before_or_equal:end_date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        try {
            $path = $this->reportService->generate(
                userId: $validated['user_id'],
                startDate: $validated['start_date'],
                endDate: $validated['end_date'],
            );

            return response()->json([
                'status' => 'completed',
                'path' => $path,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Report generation failed: '.$e->getMessage(),
            ], 500);
        }
    }

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        $exists = Storage::disk('local')->exists($validated['path']);

        return response()->json([
            'status' => $exists ? 'completed' : 'not_found',
            'path' => $validated['path'],
        ]);
    }

    public function download(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        $report = $this->reportService->read($validated['path']);

        if ($report === null) {
            return response()->json([
                'message' => 'Report not found.',
            ], 404);
        }

        return response()->json($report);
    }
}
