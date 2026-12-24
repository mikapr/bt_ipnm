<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendBookingWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 30, 120];

    public function __construct(public int $appointmentId) {}

    public function handle(): void
    {
        $appointment = Appointment::with('slot.admin', 'client')->findOrFail($this->appointmentId);
        $response = Http::timeout(5)->acceptJson()->post(config('services.booking.webhook_url'), [
            'event' => 'booking.created',
            'booking' => [
                'id' => $appointment->id,
                'starts_at' => $appointment->slot->starts_at->toIso8601String(),
                'ends_at' => $appointment->slot->ends_at->toIso8601String(),
                'business' => $appointment->slot->admin->business_name,
                'client' => [
                    'first_name' => $appointment->client->first_name,
                    'last_name' => $appointment->client->last_name,
                    'phone' => $appointment->client->phone,
                ],
            ],
        ]);

        $response->throw();
        WebhookEvent::where('appointment_id', $appointment->id)->delete();
        Log::info('Booking webhook delivered', ['booking_id' => $appointment->id, 'response' => $response->json()]);
    }
}
