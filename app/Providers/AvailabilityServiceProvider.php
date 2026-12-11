<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Availability\AvailabilityCalculator;
use App\Services\Availability\SlotGenerator;
use Illuminate\Support\ServiceProvider;

class AvailabilityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // El calculador recibe sus valores por defecto desde BookingSettings (Administración → Ajustes de agenda).
        $this->app->singleton(AvailabilityCalculator::class, fn () => new AvailabilityCalculator(
            new SlotGenerator(),
            [
                'min_notice_hours' => \App\Services\Appointments\BookingSettings::int('default_min_notice_hours'),
                'max_advance_days' => \App\Services\Appointments\BookingSettings::int('default_max_advance_days'),
                'buffer_minutes' => \App\Services\Appointments\BookingSettings::int('default_buffer_minutes'),
                'fallback_duration' => \App\Services\Appointments\BookingSettings::int('fallback_duration_minutes'),
            ],
        ));
    }
}