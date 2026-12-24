<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookAppointmentRequest;
use App\Http\Requests\ShowCalendarRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\CalendarResource;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CalendarService;
use Illuminate\Http\JsonResponse;

class PublicBookingController extends Controller
{
    public function calendar(User $admin, ShowCalendarRequest $request, CalendarService $service): CalendarResource
    {
        abort_unless($admin->role === 'admin', 404);

        return new CalendarResource($service->get($admin, $request->validated('month') ?? now()->format('Y-m')));
    }

    public function book(User $admin, BookAppointmentRequest $request, BookingService $service): JsonResponse
    {
        abort_unless($admin->role === 'admin', 404);
        $booking = new BookingResource($service->book($admin, $request->validated()));

        return $booking->response()->setStatusCode(201);
    }
}
