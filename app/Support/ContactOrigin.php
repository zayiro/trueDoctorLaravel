<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\Doctor;

/**
 * Un mensaje enviado desde el formulario del perfil público guarda en su texto el encabezado
 * «[Contacto desde perfil público]» y una línea «Doctor ID: N». Con eso se arma el enlace al perfil
 * de origen para el administrador. Si no hay encabezado, si el médico ya no existe o no tiene
 * enlace público, devuelve null y la vista simplemente no muestra el enlace.
 */
class ContactOrigin
{
    public const HEADER = '[Contacto desde perfil público]';

    /** @var array<int, array{url: string, name: string}|null> */
    private static array $memo = [];

    /** @return array{url: string, name: string}|null */
    public static function profileUrl(ContactMessage $message): ?array
    {
        $text = trim((string) $message->message);

        if (! str_starts_with($text, self::HEADER)) {
            return null;
        }
        // La primera línea «Doctor ID:» es la del encabezado (lo que escribe el visitante va después).
        if (! preg_match('/^Doctor ID:\s*(\d+)\s*$/m', $text, $m)) {
            return null;
        }

        $id = (int) $m[1];
        if (! array_key_exists($id, self::$memo)) {
            self::$memo[$id] = self::lookup($id);
        }

        return self::$memo[$id];
    }

    /** @return array{url: string, name: string}|null */
    private static function lookup(int $id): ?array
    {
        try {
            $doctor = Doctor::with('user')->find($id);
            if (! $doctor || trim((string) $doctor->slug) === '') {
                return null;
            }

            $title = match ((string) $doctor->gender) {
                'female' => 'Dra.',
                'male'   => 'Dr.',
                default  => 'Dr(a).',
            };

            return [
                'url'  => route('partner.profile.show', ['slug' => $doctor->slug]),
                'name' => $title . ' ' . trim((string) ($doctor->user?->name ?? 'médico')),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }
}
