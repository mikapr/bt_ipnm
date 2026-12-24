<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateScheduleRequest;
use App\Http\Resources\AdminAppointmentResource;
use App\Http\Resources\ScheduleResource;
use App\Services\BookingService;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminController extends Controller
{
    public function updateSchedule(UpdateScheduleRequest $request, ScheduleService $service): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $schedule = $service->update($request->user(), $request->validated());

        return response()->json([
            'schedule' => new ScheduleResource($schedule),
            'public_url' => url('/b/'.$request->user()->slug),
        ]);
    }

    public function appointments(Request $request, BookingService $service): AnonymousResourceCollection
    {
        abort_unless($request->user()->role === 'admin', 403);

        return AdminAppointmentResource::collection($service->forAdmin($request->user()));
    }
}
