<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    public function __construct(private BookingCache $cache) {}

    public function update(User $admin, array $data): Schedule
    {
        $schedule = DB::transaction(function () use ($admin, $data) {
            $schedule = Schedule::updateOrCreate(
                ['admin_id' => $admin->id],
                [
                    'mode' => $data['mode'],
                    'capacity' => $data['mode'] === 'individual' ? 1 : $data['capacity'],
                    'working_hours' => $data['working_hours'],
                ],
            );

            $admin->slots()
                ->where('starts_at', '>=', now())
                ->whereDoesntHave('appointments')
                ->delete();

            $rows = [];
            $startDate = Carbon::now('Europe/Moscow')->startOfDay();
            $endDate = $startDate->copy()->addWeeks(8);

            for ($date = $startDate->copy(); $date->lessThan($endDate); $date->addDay()) {
                $day = $data['working_hours'][$date->dayOfWeekIso - 1] ?? null;
                if (! $day || ! ($day['enabled'] ?? false)) {
                    continue;
                }

                $start = Carbon::parse($day['start']);
                $end = Carbon::parse($day['end']);
                while ($start->copy()->addHour()->lessThanOrEqualTo($end)) {
                    $startsAt = $date->copy()->setTimeFrom($start);
                    if ($startsAt->isFuture()) {
                        $rows[] = [
                            'admin_id' => $admin->id,
                            'starts_at' => $startsAt->copy()->utc(),
                            'ends_at' => $startsAt->copy()->addHour()->utc(),
                            'capacity' => $schedule->capacity,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    $start->addMinutes(30);
                }
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                $admin->slots()->insertOrIgnore($chunk);
            }

            return $schedule->fresh();
        });

        $this->cache->forgetCalendar($admin);

        return $schedule;
    }
}
