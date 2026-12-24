<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookingCache
{
    public function calendarKey(User $admin, string $month): string
    {
        return "calendar:{$admin->slug}:".$this->version("calendar:{$admin->slug}:version").":{$month}";
    }

    public function appointmentsKey(User $client): string
    {
        return "client:{$client->id}:appointments:".$this->version("client:{$client->id}:version");
    }

    public function forgetCalendar(User $admin): void
    {
        $this->bump("calendar:{$admin->slug}:version");
    }

    public function forgetAppointments(User $client): void
    {
        $this->bump("client:{$client->id}:version");
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        try {
            return Cache::remember($key, $ttl, $callback);
        } catch (Throwable $exception) {
            Log::warning('Redis unavailable, reading from database', ['error' => $exception->getMessage()]);

            return $callback();
        }
    }

    private function version(string $key): int
    {
        try {
            return (int) Cache::get($key, 1);
        } catch (Throwable) {
            return 1;
        }
    }

    private function bump(string $key): void
    {
        try {
            Cache::add($key, 1);
            Cache::increment($key);
        } catch (Throwable $exception) {
            Log::warning('Redis cache invalidation failed', ['key' => $key, 'error' => $exception->getMessage()]);
        }
    }
}
