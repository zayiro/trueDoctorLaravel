<?php

namespace App\Mail;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientProfileReminder;
use App\Services\Patients\PatientProfileReminderService;
use App\Services\Patients\PatientProfileScore;
use App\Services\Patients\PatientProfileSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Recordatorio «completa tu perfil de salud». Los datos se calculan al enviar, así el porcentaje es el de ese momento. */
class PatientProfileReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $patientId,
        public string $kind = PatientProfileReminder::KIND_PERIODIC,
        public ?int $appointmentId = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->kind === PatientProfileReminder::KIND_PRE_APPOINTMENT
                ? 'Tu cita se acerca: completa tu perfil de salud para tu médico'
                : 'Completa tu perfil de salud en OpenDoctor',
        );
    }

    public function content(): Content
    {
        $patient = Patient::with('user')->findOrFail($this->patientId);
        $score = PatientProfileScore::for($patient);
        $appointment = $this->appointmentId ? Appointment::with('doctor.user')->find($this->appointmentId) : null;
        $first = trim((string) strtok((string) ($patient->user->name ?? ''), ' '));

        return new Content(
            view: 'emails.patients.profile-reminder',
            with: [
                'name'           => $first !== '' ? ucfirst($first) : 'Hola',
                'score'          => $score,
                'kind'           => $this->kind,
                'appointment'    => $appointment,
                'aiAnnounced'    => PatientProfileSettings::aiReportAnnounced(),
                'unsubscribeUrl' => PatientProfileReminderService::unsubscribeUrl((int) $patient->id),
            ],
        );
    }
}
