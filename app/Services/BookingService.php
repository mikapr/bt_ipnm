<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BookingService
{
    public function __construct(private BookingCache $cache) {}

    public function book(User $admin, array $data): array
    {
        $client = $this->findOrCreateClient($data);
        abort_if($client->role !== 'client', 422, 'Этот номер зарегистрирован как администратор.');

        [$appointment] = $this->transaction(function () use ($admin, $data, $client) {
            $slot = Slot::where('admin_id', $admin->id)->whereKey($data['slot_id'])->lockForUpdate()->first();
            if (! $slot || $slot->starts_at->isPast()) {
                throw ValidationException::withMessages(['slot_id' => 'Этот слот недоступен.']);
            }

            $duplicate = Appointment::where('slot_id', $slot->id)
                ->where('client_id', $client->id)
                ->where('status', 'booked')
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['slot_id' => 'Вы уже записаны на это время.']);
            }

            $booked = Appointment::where('slot_id', $slot->id)->where('status', 'booked')->count();
            if ($booked >= $slot->capacity) {
                throw ValidationException::withMessages(['slot_id' => 'Свободных мест больше нет.']);
            }

            $appointment = Appointment::create(['slot_id' => $slot->id, 'client_id' => $client->id]);

            return [$appointment];
        });

        $this->cache->forgetCalendar($admin);
        $this->cache->forgetAppointments($client);

        return [
            'booking_id' => $appointment->id,
            'token' => $client->createToken('web', ['*'], now()->addDays(7))->plainTextToken,
            'message' => 'Вы успешно записаны!',
        ];
    }

    public function cancel(User $client, Appointment $appointment): void
    {
        abort_unless($appointment->client_id === $client->id, 403);
        abort_unless($appointment->status === 'booked', 422, 'Запись уже отменена.');

        $this->transaction(function () use ($appointment) {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'booked', 422, 'Запись уже отменена.');
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        });

        $appointment->refresh()->load('slot.admin');
        $this->cache->forgetCalendar($appointment->slot->admin);
        $this->cache->forgetAppointments($client);
    }

    public function forClient(User $client): array
    {
        return $this->cache->remember($this->cache->appointmentsKey($client), 3600, function () use ($client) {
            return $client->appointments()
                ->with('slot.admin')
                ->orderByDesc('created_at')
                ->limit(100)
                ->get()
                ->map(fn (Appointment $appointment) => $this->formatClientAppointment($appointment))
                ->values()
                ->all();
        });
    }

    public function forAdmin(User $admin): array
    {
        return Appointment::with('client', 'slot')
            ->whereHas('slot', fn ($query) => $query->where('admin_id', $admin->id))
            ->latest('created_at')
            ->limit(100)
            ->get()
            ->map(fn (Appointment $appointment) => [
                'id' => $appointment->id,
                'status' => $appointment->status,
                'client' => $appointment->client->only('first_name', 'last_name', 'phone'),
                'starts_at' => $appointment->slot->starts_at->setTimezone('Europe/Moscow')->toIso8601String(),
            ])
            ->all();
    }

    private function findOrCreateClient(array $data): User
    {
        try {
            return User::firstOrCreate(
                ['phone' => $data['phone']],
                ['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'role' => 'client'],
            );
        } catch (UniqueConstraintViolationException) {
            return User::where('phone', $data['phone'])->firstOrFail();
        }
    }

    private function transaction(callable $callback): mixed
    {
        try {
            return DB::transaction(function () use ($callback) {
                if (DB::getDriverName() === 'pgsql') {
                    DB::statement("SET LOCAL lock_timeout = '3s'");
                    DB::statement("SET LOCAL statement_timeout = '10s'");
                }

                return $callback();
            });
        } catch (QueryException $exception) {
            if (in_array($exception->getCode(), ['55P03', '57014'], true)) {
                throw new HttpException(503, 'Сервис временно занят. Повторите запрос.', $exception);
            }

            throw $exception;
        }
    }

    private function formatClientAppointment(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'status' => $appointment->status,
            'starts_at' => $appointment->slot->starts_at->setTimezone('Europe/Moscow')->toIso8601String(),
            'ends_at' => $appointment->slot->ends_at->setTimezone('Europe/Moscow')->toIso8601String(),
            'business_name' => $appointment->slot->admin->business_name,
            'admin_name' => $appointment->slot->admin->first_name.' '.$appointment->slot->admin->last_name,
        ];
    }
}
