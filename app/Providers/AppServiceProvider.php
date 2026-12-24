<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Observers\AppointmentObserver;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        JsonResource::withoutWrapping();
        RateLimiter::for('send-code', fn ($request) => Limit::perMinute(5)->by($request->input('phone').'|'.$request->ip()));
        RateLimiter::for('auth', fn ($request) => Limit::perMinute(10)->by($request->input('phone').'|'.$request->ip()));
        RateLimiter::for('booking', fn ($request) => Limit::perMinute(20)->by($request->input('phone').'|'.$request->ip()));
        Appointment::observe(AppointmentObserver::class);
    }
}
