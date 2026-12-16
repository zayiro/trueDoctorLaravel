<?php

namespace App\Services\DoctorContacts;

use App\Mail\DoctorContactForwardMail;
use App\Models\DoctorContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Única fuente de la verdad de la moderación de los mensajes del perfil público:
 * aprobar = reenviar al correo del médico; descartar = borrar el mensaje.
 * Cada método devuelve [bool $ok, string $texto para mostrar al administrador].
 */
class DoctorContactModerator
{
    public static function pendingCount(): int
    {
        return DoctorContactMessage::where('status', DoctorContactMessage::PENDING)->count();
    }

    /** @return array{0: bool, 1: string} */
    public function approve(DoctorContactMessage $message, User $admin): array
    {
        $message->loadMissing('doctor.user');
        $to = trim((string) ($message->doctor?->user?->email));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return [false, 'El médico no tiene un correo válido registrado, así que no se envió. El mensaje sigue pendiente.'];
        }

        // Se «reclama» el mensaje antes de enviar: si dos personas aprueban a la vez, solo una lo envía.
        $claimed = DoctorContactMessage::whereKey($message->id)->where('status', DoctorContactMessage::PENDING)
            ->update(['status' => DoctorContactMessage::APPROVED, 'approved_by' => $admin->id, 'approved_at' => now()]);
        if ($claimed === 0) {
            return [false, 'Este mensaje ya fue aprobado o descartado por otra persona.'];
        }

        try {
            Mail::to($to)->send(new DoctorContactForwardMail($message->fresh(['doctor.user'])));
        } catch (\Throwable $e) {
            DoctorContactMessage::whereKey($message->id)->update(['status' => DoctorContactMessage::PENDING, 'approved_by' => null, 'approved_at' => null]);
            Log::error("No se pudo reenviar al médico el mensaje del perfil #{$message->id}: " . $e->getMessage());

            return [false, 'No se pudo enviar el correo al médico. El mensaje sigue pendiente; revisa la conexión de correo e inténtalo de nuevo.'];
        }

        DoctorContactMessage::whereKey($message->id)->update(['mailed_at' => now()]);

        return [true, 'Mensaje enviado al correo de ' . ($message->doctor?->user?->name ?? 'el médico') . '.'];
    }

    /** @return array{0: bool, 1: string} */
    public function discard(DoctorContactMessage $message): array
    {
        $deleted = DoctorContactMessage::whereKey($message->id)->where('status', DoctorContactMessage::PENDING)->delete();

        return $deleted > 0
            ? [true, 'Mensaje descartado y eliminado.']
            : [false, 'Este mensaje ya no estaba pendiente.'];
    }
}
