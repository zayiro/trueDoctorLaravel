<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Una regla de la agenda impide el cambio. El mensaje ya está listo para mostrarse al usuario.
 * Si el motivo son citas agendadas, trae la lista para que la pantalla las muestre.
 */
final class ScheduleBlockException extends RuntimeException
{
    /** @param Collection<int, \App\Models\Appointment>|null $appointments */
    public function __construct(string $message, private readonly ?Collection $appointments = null)
    {
        parent::__construct($message);
    }

    public function hasAppointments(): bool
    {
        return $this->appointments !== null && $this->appointments->isNotEmpty();
    }

    /**
     * Lista simple (se guarda en la sesión sin serializar modelos) para <x-schedule-conflicts />.
     *
     * @return array<int, array{patient:string, date:string, time:string}>
     */
    public function summary(): array
    {
        if (!$this->hasAppointments()) {
            return [];
        }

        return $this->appointments
            ->map(fn ($appointment) => [
                'patient' => (string) ($appointment->patient?->user?->name ?? 'Paciente'),
                'date' => \Carbon\Carbon::parse($appointment->date)->format('d/m/Y'),
                'time' => \Carbon\Carbon::parse((string) $appointment->start_time)->format('g:i A'),
            ])
            ->values()
            ->all();
    }
}
