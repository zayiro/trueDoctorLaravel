<?php

namespace App\Services\Video\Contracts;

use App\Models\Appointment;
use Illuminate\Http\Request;

/**
 * Lo único que VideoRoomService necesita saber de un proveedor de videollamada (Zoom Video SDK, otro mañana…).
 * Un proveedor NO conoce citas, pagos ni correos: solo crea/cierra salas, entrega la entrada de cada persona y lee sus avisos.
 *
 * Forma de una sala:  ['room_id' => string, 'password' => string, 'url_patient' => string, 'url_partner' => string]
 * Forma de $request:  ['appointment_id' => int, 'reference' => string, 'topic' => string, 'start' => ISO-8601, 'duration' => int]
 */
interface VideoProvider
{
    /** Identificador estable que se guarda en video_provider_settings.provider. */
    public function key(): string;

    /** ¿Este id de sala (el guardado en la cita) lo gestiona este proveedor? */
    public function owns(string $roomId): bool;

    /** ¿Está listo para crear salas y mostrarlas (credenciales y pantalla instaladas)? */
    public function ready(): bool;

    /** Crea una sala. null si el proveedor no la pudo crear; puede lanzar excepción. */
    public function createRoom(array $request): ?array;

    /**
     * Ajusta la sala a un nuevo horario. Devuelve ['action' => 'updated'|'recreated', 'room_id' => …] (+ datos de la sala si se recreó), o null si falló.
     */
    public function updateRoom(string $roomId, array $request): ?array;

    /** Cierra la sala en vivo. false si ya no estaba en curso o no se pudo. */
    public function endRoom(string $roomId): bool;

    /** Elimina la sala. Debe ser idempotente: una sala que ya no existe cuenta como eliminada (true). */
    public function deleteRoom(string $roomId): bool;

    /** ¿Cuando el doctor termina la consulta desde la sala la cita debe completarse ya? (false si el proveedor lo avisa por webhook). */
    public function completesWhenHostEnds(): bool;

    /** Datos que la página de la sala necesita para que ESTA persona entre (se mezclan en la vista appointments.room). */
    public function entry(Appointment $appointment, $user, bool $isHost): array;

    /** Id de la cita a partir del id de sala, o null si no se puede deducir. */
    public function appointmentIdFromRoom(string $roomId): ?int;

    /**
     * Lee un aviso (webhook) del proveedor: verifica la firma y lo traduce.
     *
     * @return array{status:int, body:array, event:?array{type:string, room_id:?string}}  type: 'started' | 'ended'
     */
    public function webhook(Request $request): array;
}
