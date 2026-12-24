<?php

namespace Tests\Feature;

use App\Jobs\SendBookingWebhook;
use App\Models\Appointment;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_sends_booking_to_mock_webhook(): void
    {
        Http::fake(['*' => Http::response(['received' => true])]);
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $slot = Slot::create(['admin_id' => $admin->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'capacity' => 1]);
        $appointment = Appointment::create(['slot_id' => $slot->id, 'client_id' => $client->id]);

        (new SendBookingWebhook($appointment->id))->handle();

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/webhooks/mock')
            && $request['event'] === 'booking.created'
            && $request['booking']['id'] === $appointment->id
            && $request['booking']['client']['phone'] === $client->phone);
        $this->assertDatabaseMissing('webhook_events', ['appointment_id' => $appointment->id]);
    }
}
