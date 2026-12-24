<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\PublicBookingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::prefix('auth')->group(function () {
    Route::post('/code', [AuthController::class, 'code'])->middleware('throttle:send-code');
    Route::post('/admin/register', [AuthController::class, 'registerAdmin'])->middleware('throttle:auth');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
});
Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::get('/public/{admin:slug}', [PublicBookingController::class, 'calendar'])->middleware('throttle:60,1');
Route::post('/public/{admin:slug}/bookings', [PublicBookingController::class, 'book'])->middleware('throttle:booking');

Route::middleware('auth:sanctum')->group(function () {
    Route::put('/admin/schedule', [AdminController::class, 'updateSchedule']);
    Route::get('/admin/appointments', [AdminController::class, 'appointments']);
    Route::get('/client/appointments', [ClientController::class, 'appointments']);
    Route::delete('/client/appointments/{appointment}', [ClientController::class, 'cancel']);
});

Route::post('/webhooks/mock', function (Request $request) {
    return response()->json(['received' => true, 'event_id' => (string) Str::uuid(), 'booking_id' => $request->input('booking.id')]);
});
