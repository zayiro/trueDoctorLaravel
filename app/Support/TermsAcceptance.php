<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de la aceptación de Términos de Servicio y autorización de tratamiento de datos.
 *
 * VERSION: súbela (por ejemplo a la fecha del cambio) cada vez que cambien los textos legales
 * (terms.blade.php / privacy.blade.php). Así se sabe qué versión aceptó cada persona
 * y a quien tenga una versión anterior se le pide aceptar la nueva (aviso en su dashboard).
 */
class TermsAcceptance
{
    public const VERSION = '2026-11-25';

    /** Roles a los que se les pide aceptar. El administrador (interno) no. */
    private const ROLES = ['patient', 'doctor', 'clinic'];

    /**
     * Guarda fecha y versión en el usuario y una fila de prueba (IP, navegador) en terms_acceptances.
     * Nunca rompe el flujo: si algo falla, solo deja un aviso en el log.
     */
    public static function record($user, string $source = 'registro'): void
    {
        try {
            $user->forceFill([
                'terms_accepted_at' => now(),
                'terms_version'     => self::VERSION,
            ])->save();
        } catch (\Throwable $e) {
            Log::warning('terms.record_failed', ['user_id' => $user->id ?? null, 'message' => $e->getMessage()]);
        }

        try {
            if (Schema::hasTable('terms_acceptances')) {
                $req = app()->bound('request') ? request() : null;
                DB::table('terms_acceptances')->insert([
                    'user_id'     => $user->id,
                    'version'     => self::VERSION,
                    'accepted_at' => now(),
                    'source'      => $source,
                    'ip_address'  => $req?->ip(),
                    'user_agent'  => mb_substr((string) ($req?->userAgent() ?? ''), 0, 255) ?: null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('terms.history_failed', ['user_id' => $user->id ?? null, 'message' => $e->getMessage()]);
        }
    }

    /** ¿Debe aceptar (nunca lo hizo o aceptó una versión anterior)? */
    public static function needsAcceptance($user): bool
    {
        if (! $user || ! in_array((string) ($user->role ?? ''), self::ROLES, true)) {
            return false;
        }

        return empty($user->terms_accepted_at) || (string) $user->terms_version !== self::VERSION;
    }
}
