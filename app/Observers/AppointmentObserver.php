<?php

namespace App\Observers;

use App\Jobs\SendBookingWebhook;
use App\Models\Appointment;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AppointmentObserver
{
    public function created(Appointment $appointment): void
    {
        WebhookEvent::create(['appointment_id' => $appointment->id]);

        DB::afterCommit(function () use ($appointment) {
            try {
                SendBookingWebhook::dispatch($appointment->id);
            } catch (Throwable $exception) {
                Log::warning('Webhook remains in outbox', ['appointment_id' => $appointment->id, 'error' => $exception->getMessage()]);
            }
        });
    }
}
