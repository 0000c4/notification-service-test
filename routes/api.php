<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Notifications
Route::post('/notifications', [NotificationController::class, 'store']);
Route::get('/notifications/{id}', [NotificationController::class, 'show']);
Route::get('/users/{userId}/notifications/history', [NotificationController::class, 'history']);
Route::get('/users/{userId}/notifications/statistics', [NotificationController::class, 'statistics']);

// Reports
Route::post('/reports/generate', [ReportController::class, 'generate']);
Route::get('/reports/status', [ReportController::class, 'status']);
Route::get('/reports/download', [ReportController::class, 'download']);
