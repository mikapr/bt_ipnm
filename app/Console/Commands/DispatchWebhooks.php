<?php

namespace App\Console\Commands;

use App\Jobs\SendBookingWebhook;
use App\Models\WebhookEvent;
use Illuminate\Console\Command;

class DispatchWebhooks extends Command
{
    protected $signature = 'webhooks:dispatch';

    protected $description = 'Dispatch pending booking webhooks from the database outbox';

    public function handle(): void
    {
        WebhookEvent::query()->oldest()->limit(100)->pluck('appointment_id')
            ->each(fn (int $appointmentId) => SendBookingWebhook::dispatch($appointmentId));
    }
}
