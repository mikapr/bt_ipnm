<?php

namespace App\Services;

use App\Models\User;

class CalendarService
{
    public function __construct(private BookingCache $cache) {}

    public function get(User $admin, string $month): array
    {
        return $this->cache->remember($this->cache->calendarKey($admin, $month), 3600, function () use ($admin, $month) {
            $start = \Carbon\Carbon::createFromFormat('Y-m', $month, 'Europe/Moscow')->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $slots = $admin->slots()
                ->withCount(['appointments' => fn ($query) => $query->where('status', 'booked')])
                ->whereBetween('starts_at', [$start->copy()->utc(), $end->copy()->utc()])
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->get()
                ->filter(fn ($slot) => $slot->appointments_count < $slot->capacity)
                ->values()
                ->map(fn ($slot) => [
                    'id' => $slot->id,
                    'starts_at' => $slot->starts_at->setTimezone('Europe/Moscow')->toIso8601String(),
                    'ends_at' => $slot->ends_at->setTimezone('Europe/Moscow')->toIso8601String(),
                    'date' => $slot->starts_at->setTimezone('Europe/Moscow')->toDateString(),
                    'available' => $slot->capacity - $slot->appointments_count,
                ])->all();

            return [
                'admin' => [
                    'name' => $admin->first_name.' '.$admin->last_name,
                    'business_name' => $admin->business_name,
                    'mode' => $admin->schedule?->mode,
                    'capacity' => $admin->schedule?->capacity,
                ],
                'slots' => $slots,
            ];
        });
    }
}
