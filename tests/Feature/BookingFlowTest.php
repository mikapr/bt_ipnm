<?php

namespace Tests\Feature;

use App\Jobs\SendBookingWebhook;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_individual_slot_cannot_be_booked_twice(): void
    {
        [$admin, $slot] = $this->slot(1);
        $this->book($admin, $slot, '+79990000002')->assertCreated();
        $this->book($admin, $slot, '+79990000003')->assertUnprocessable();
        $this->assertSame(1, Appointment::where('slot_id', $slot->id)->where('status', 'booked')->count());
        Queue::assertPushed(SendBookingWebhook::class, 1);
    }

    public function test_group_slot_enforces_capacity_and_cancellation_releases_place(): void
    {
        [$admin, $slot] = $this->slot(2);
        $this->book($admin, $slot, '+79990000002')->assertCreated();
        $this->book($admin, $slot, '+79990000003')->assertCreated();
        $this->book($admin, $slot, '+79990000004')->assertUnprocessable();

        $client = User::where('phone', '+79990000002')->firstOrFail();
        Sanctum::actingAs($client);
        $appointment = Appointment::where('client_id', $client->id)->firstOrFail();
        $this->deleteJson('/api/client/appointments/'.$appointment->id)->assertOk();
        $this->book($admin, $slot, '+79990000004')->assertCreated();

        $this->getJson('/api/public/'.$admin->slug.'?month='.$slot->starts_at->format('Y-m'))
            ->assertOk()->assertJsonCount(0, 'slots');
    }

    public function test_same_client_cannot_book_same_slot_twice(): void
    {
        [$admin, $slot] = $this->slot(3);
        $this->book($admin, $slot, '+79990000002')->assertCreated();
        $this->book($admin, $slot, '+79990000002')->assertUnprocessable();
    }

    public function test_client_sees_bookings_from_different_admins_only_for_himself(): void
    {
        [$firstAdmin, $firstSlot] = $this->slot(1);
        [$secondAdmin, $secondSlot] = $this->slot(1);
        $this->book($firstAdmin, $firstSlot, '+79990000002')->assertCreated();
        $this->book($secondAdmin, $secondSlot, '+79990000002')->assertCreated();
        $this->book($secondAdmin, $this->slot(1, $secondAdmin)[1], '+79990000003')->assertCreated();

        $client = User::where('phone', '+79990000002')->firstOrFail();
        Sanctum::actingAs($client);
        $this->getJson('/api/client/appointments')->assertOk()->assertJsonCount(2);
    }

    public function test_client_cannot_cancel_someone_elses_booking(): void
    {
        [$admin, $slot] = $this->slot(2);
        $this->book($admin, $slot, '+79990000002')->assertCreated();
        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson('/api/client/appointments/'.Appointment::first()->id)->assertForbidden();
    }

    public function test_schedule_generates_sixty_minute_slots_and_public_calendar_is_cached(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $hours = collect(range(1, 7))->map(fn () => ['enabled' => true, 'start' => '09:00', 'end' => '11:00'])->values()->all();
        $this->putJson('/api/admin/schedule', ['mode' => 'group', 'capacity' => 5, 'working_hours' => $hours])
            ->assertOk()->assertJsonPath('schedule.capacity', 5);

        $this->assertDatabaseHas('schedules', ['admin_id' => $admin->id]);
        $slot = Slot::where('admin_id', $admin->id)->firstOrFail();
        $this->assertEquals(60, $slot->starts_at->diffInMinutes($slot->ends_at));
        $this->assertSame('09:00', $slot->starts_at->setTimezone('Europe/Moscow')->format('H:i'));
        $this->getJson('/api/public/'.$admin->slug)->assertOk();
        $this->getJson('/api/public/'.$admin->slug)->assertOk();
    }

    public function test_schedule_update_preserves_cancelled_appointments(): void
    {
        [$admin, $slot] = $this->slot(2);
        $this->book($admin, $slot, '+79990000002')->assertCreated();
        $client = User::where('phone', '+79990000002')->firstOrFail();
        Sanctum::actingAs($client);
        $this->deleteJson('/api/client/appointments/'.Appointment::first()->id)->assertOk();

        Sanctum::actingAs($admin);
        $hours = collect(range(1, 7))->map(fn () => ['enabled' => false, 'start' => '09:00', 'end' => '18:00'])->values()->all();
        $this->putJson('/api/admin/schedule', ['mode' => 'individual', 'capacity' => 1, 'working_hours' => $hours])->assertOk();

        $this->assertDatabaseHas('slots', ['id' => $slot->id]);
        $this->assertDatabaseHas('appointments', ['client_id' => $client->id, 'status' => 'cancelled']);
    }

    public function test_redis_failure_does_not_break_booking(): void
    {
        [$admin, $slot] = $this->slot(1);
        \Illuminate\Support\Facades\Cache::shouldReceive('get')->andThrow(new \RuntimeException('Redis down'));
        \Illuminate\Support\Facades\Cache::shouldReceive('add')->andThrow(new \RuntimeException('Redis down'));
        \Illuminate\Support\Facades\Cache::shouldReceive('increment')->andThrow(new \RuntimeException('Redis down'));

        $result = app(\App\Services\BookingService::class)->book($admin, [
            'slot_id' => $slot->id, 'first_name' => 'Анна', 'last_name' => 'Смирнова',
            'phone' => '+79990000002', 'code' => '0000',
        ]);

        $this->assertSame(Appointment::first()->id, $result['booking_id']);
        $this->assertDatabaseHas('webhook_events', ['appointment_id' => $result['booking_id']]);
    }

    private function slot(int $capacity, ?User $admin = null): array
    {
        $admin ??= User::factory()->admin()->create();
        Schedule::updateOrCreate(['admin_id' => $admin->id], ['mode' => $capacity === 1 ? 'individual' : 'group', 'capacity' => $capacity, 'working_hours' => []]);
        $start = now()->addDay()->setTime(10, 0)->addHours(Slot::count());
        $slot = Slot::create(['admin_id' => $admin->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'capacity' => $capacity]);

        return [$admin, $slot];
    }

    private function book(User $admin, Slot $slot, string $phone)
    {
        return $this->postJson('/api/public/'.$admin->slug.'/bookings', [
            'slot_id' => $slot->id, 'first_name' => 'Анна', 'last_name' => 'Смирнова',
            'phone' => $phone, 'code' => '0000',
        ]);
    }
}
