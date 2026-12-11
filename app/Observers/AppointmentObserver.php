<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Jobs\SyncZoomMeetingJob;
use App\Jobs\CancelZoomMeetingJob;
use App\Events\AppointmentRescheduled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

class AppointmentObserver
{
    /**
     * Handle the Appointment "created" event.
     * 
     * 🔒 CORRECCIÓN: Se eliminó el código comentado. Si necesitas crear Zoom
     * al crear la cita, hazlo desde el controlador con afterCommit().
     */
    public function created(Appointment $appointment): void
    {
        $this->queueAiBrief($appointment);
        Log::info('AppointmentObserver: Cita creada', [
            'appointment_id' => $appointment->id,
            'service_type' => $appointment->service?->type,
        ]);
    }

    /**
     * Handle the Appointment "updating" event.
     * 
     * 🔒 CORRECCIONES:
     * - Eliminado DB::transaction() redundante (el observer ya está dentro de la transacción)
     * - Jobs despachados con afterCommit() para evitar leer datos no confirmados
     * - Validación de existencia de servicio antes de acceder a ->type
     */
    public function updating(Appointment $appointment): void
    {
        try {
            // FLUJO A: REAGENDAMIENTO DE CITAS VIRTUALES (ZOOM)
            if ($appointment->isDirty(['date', 'start_time']) && $appointment->isVirtual()) {
                $settings = $this->getSettings($appointment);
                
                if ($settings && $settings->virtual_meeting_platform === 'zoom' && $appointment->zoom_meeting_id) {
                    // 🔒 CORRECCIÓN: Usar afterCommit() para que el job se ejecute DESPUÉS del commit
                    dispatch(new SyncZoomMeetingJob($appointment->id))->afterCommit();
                    
                    Log::info('AppointmentObserver: Reagendamiento detectado, Zoom actualizado', [
                        'appointment_id' => $appointment->id,
                    ]);
                }
            }

            // FLUJO B: CANCELACIÓN DE CITAS VIRTUALES
            // status tiene cast a enum: comparar con el string 'cancelled' con === nunca era verdadero y este flujo no se ejecutaba
            if ($appointment->isDirty('status') && $appointment->status === AppointmentStatus::CANCELLED && $appointment->isVirtual()) {
                if ($appointment->zoom_meeting_id) {
                    // 🔒 CORRECCIÓN: afterCommit() para evitar cancelar Zoom si la transacción falla
                    dispatch(new CancelZoomMeetingJob($appointment->zoom_meeting_id, $appointment->id))->afterCommit();
                    
                    // Limpiar columnas de Zoom (se guardarán en el update)
                    $appointment->zoom_meeting_id = null;
                    $appointment->meeting_link = null;
                    $appointment->zoom_start_url = null;
                    $appointment->meeting_link_password = null;
                    
                    Log::info('AppointmentObserver: Cita cancelada, Zoom eliminado', [
                        'appointment_id' => $appointment->id,
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::error('AppointmentObserver: Error en updating', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            // No lanzamos la excepción para no romper el flujo de actualización
        }
    }

    /**
     * Handle the Appointment "updated" event.
     * 
     * 🔒 CORRECCIONES:
     * - Eliminado DB::transaction() redundante
     * - Evento AppointmentRescheduled con afterCommit()
     * - Eliminado saveQuietly() (riesgo de loop infinito)
     * - email_sent se maneja con update() explícito, no saveQuietly()
     */
    public function updated(Appointment $appointment): void
    {
        $this->queueAiBrief($appointment, true);

        // agenda-sms: si una cita confirmada cambia de fecha u hora, sus SMS se reprograman (una sola clase: AppointmentSmsReminders).
        try {
            if ($appointment->wasChanged(['date', 'start_time']) && $appointment->status === AppointmentStatus::CONFIRMED) {
                DB::afterCommit(fn () => app(\App\Services\Appointments\AppointmentSmsReminders::class)->onRescheduled($appointment));
            }
        } catch (Throwable $e) {
            Log::warning('AppointmentObserver: no se pudieron reprogramar los SMS', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
        }
        try {
            // FLUJO: NOTIFICACIÓN DE REAGENDAMIENTO
            if ($appointment->email_sent == false && $appointment->isDirty(['date', 'start_time'])) {
                $originalDate = $appointment->getOriginal('date');
                $originalStartTime = $appointment->getOriginal('start_time');
                
                // 🔒 CORRECCIÓN: Manejo seguro de strings (no Carbon)
                $dateStr = $originalDate instanceof Carbon ? $originalDate->format('Y-m-d') : (string) $originalDate;
                $timeStr = $originalStartTime instanceof Carbon ? $originalStartTime->format('H:i') : substr((string) $originalStartTime, 0, 5);
                
                $previousDateTime = Carbon::parse("{$dateStr} {$timeStr}")->format('d/m/Y H:i');
                
                // 🔒 CORRECCIÓN: afterCommit() para que el email se envíe DESPUÉS del commit
                // event() devuelve un array (no el evento): ->afterCommit() lanzaba un Error. Se difiere con DB::afterCommit.
                DB::afterCommit(fn () => event(new AppointmentRescheduled($appointment, $previousDateTime)));
                
                // 🔒 CORRECCIÓN: Usar update() explícito en lugar de saveQuietly()
                // Esto evita el riesgo de loop infinito si las condiciones cambian
                Appointment::where('id', $appointment->id)->update(['email_sent' => true]);
                
                Log::info('AppointmentObserver: Cita reagendada, notificación enviada', [
                    'appointment_id' => $appointment->id,
                    'previous_datetime' => $previousDateTime,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('AppointmentObserver: Error en updated', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Orientación IA para el médico: cuando la cita queda confirmada se encola un job aparte.
     * Corre en cola y con try/catch: nunca puede afectar la reserva, el pago ni Zoom.
     */
    private function queueAiBrief(Appointment $appointment, bool $fromUpdate = false): void
    {
        try {
            if ($fromUpdate && !$appointment->wasChanged('status')) {
                return;
            }

            $status = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
            if ($status !== 'confirmed') {
                return;
            }

            if (!\App\Services\AppointmentBrief\BriefEligibility::passes($appointment)) {
                return;
            }

            \App\Jobs\GenerateAppointmentAiBrief::dispatch((int) $appointment->id, true)->afterCommit();
        } catch (Throwable $e) {
            Log::warning('AppointmentObserver: no se pudo encolar la orientación IA', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Obtiene la configuración (clínica o doctor) de forma segura.
     */
    private function getSettings(Appointment $appointment)
    {
        return \App\Services\Appointments\BookingSettings::ownerSettings($appointment);
    }
}