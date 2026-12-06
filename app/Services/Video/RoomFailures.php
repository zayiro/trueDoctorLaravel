<?php

namespace App\Services\Video;

use Illuminate\Support\Facades\DB;

/**
 * Única puerta a la tabla de contingencia zoom_creation_failures (salas que no se pudieron crear, ajustar o eliminar).
 */
class RoomFailures
{
    private const TABLE = 'zoom_creation_failures';

    public static function exists(int $appointmentId): bool
    {
        return DB::table(self::TABLE)->where('appointment_id', $appointmentId)->exists();
    }

    public static function clear(int $appointmentId): void
    {
        DB::table(self::TABLE)->where('appointment_id', $appointmentId)->delete();
    }

    /** Registra un fallo sumando un intento. $status: 'pending' (se reintenta sola) o 'failed' (atención manual). */
    public static function record(int $appointmentId, string $message, string $status = 'failed'): void
    {
        $row = DB::table(self::TABLE)->where('appointment_id', $appointmentId);

        if ($row->exists()) {
            $row->update([
                'attempts'   => DB::raw('COALESCE(attempts, 0) + 1'),
                'status'     => $status,
                'last_error' => substr($message, 0, 500),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table(self::TABLE)->insert([
            'appointment_id' => $appointmentId,
            'attempts'       => 1,
            'status'         => $status,
            'last_error'     => substr($message, 0, 500),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    /** Suma un intento de sincronización sin cambiar el estado (lo usa el job de reagendamiento). */
    public static function bump(int $appointmentId): void
    {
        $row = DB::table(self::TABLE)->where('appointment_id', $appointmentId);

        if ($row->exists()) {
            $row->update(['attempts' => DB::raw('COALESCE(attempts, 0) + 1'), 'updated_at' => now()]);

            return;
        }

        DB::table(self::TABLE)->insert([
            'appointment_id' => $appointmentId,
            'attempts'       => 1,
            'status'         => 'pending',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public static function setStatus(int $appointmentId, string $status, ?string $error = null): void
    {
        DB::table(self::TABLE)->where('appointment_id', $appointmentId)->update([
            'status'     => $status,
            'last_error' => $error === null ? null : substr($error, 0, 500),
            'updated_at' => now(),
        ]);
    }
}
