<?php

// Mobile (Expo) API. Auth: Sanctum bearer token. Workspace: X-Tenant header (id or slug).

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MobileController;
use App\Http\Controllers\Web\Project\ChatController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/otp', [AuthController::class, 'requestCode'])->middleware('throttle:5,1');
    Route::post('auth/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('me', [AuthController::class, 'update']);
        Route::post('devices', [AuthController::class, 'registerDevice']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('consent/tracking', [MobileController::class, 'consent']);
        Route::get('notifications', [MobileController::class, 'notifications']);
        Route::post('notifications/read', [MobileController::class, 'readNotifications']);

        Route::middleware('tenant:required')->group(function () {
            Route::get('projects', [MobileController::class, 'projects']);
            Route::get('call-times', [MobileController::class, 'callTimes']);
            Route::post('call-times/{callTime}/confirm', [MobileController::class, 'confirm']);
            Route::post('call-times/{callTime}/problem', [MobileController::class, 'problem']);
            Route::post('call-times/{callTime}/ping', [MobileController::class, 'ping'])->middleware('throttle:60,1');
            Route::get('projects/{project}/conversations', [MobileController::class, 'conversations']);
            Route::get('projects/{project}/conversations/{conversation}/messages', [ChatController::class, 'messages']);
            Route::post('projects/{project}/conversations/{conversation}/messages', [ChatController::class, 'send']);
        });
    });
});
