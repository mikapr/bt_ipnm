<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientAppointmentResource;
use App\Http\Resources\MessageResource;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function appointments(Request $request, BookingService $service): AnonymousResourceCollection
    {
        return ClientAppointmentResource::collection($service->forClient($request->user()));
    }

    public function cancel(Request $request, Appointment $appointment, BookingService $service): MessageResource
    {
        $service->cancel($request->user(), $appointment);

        return new MessageResource('Запись отменена. Место снова доступно.');
    }
}
