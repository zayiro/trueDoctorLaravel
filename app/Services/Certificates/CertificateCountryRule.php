<?php

declare(strict_types=1);

namespace App\Services\Certificates;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\Countries\CountryCatalog;

/**
 * latam-fase4b: qué certificados se pueden emitir según el país del médico y del paciente de la cita.
 *
 * Regla (REVISAR CON ABOGADO):
 *  - Paciente y médico de Colombia: se emite cualquier certificado (todo queda como hasta hoy; las demás reglas de
 *    CertificateIssuer —firma, cita completada, historia firmada, ReTHUS para incapacidades— siguen aplicando).
 *  - Si alguno de los dos es de otro país: solo los certificados generales (config certificates.general_types).
 *    La incapacidad no se emite: es un trámite del sistema colombiano.
 *
 * Los países salen de la propia cita (provider_country y patient_country, que se guardan al crearla). Si faltan, Colombia.
 * Si algo falla, no bloquea (queda como antes).
 */
class CertificateCountryRule
{
    /** @return array{ok: bool, reason: ?string, message: ?string} */
    public function allows(Appointment $appointment, ?Doctor $doctor, string $type): array
    {
        $ok = ['ok' => true, 'reason' => null, 'message' => null];

        try {
            $provider = CountryCatalog::normalizeIso((string) $appointment->provider_country) ?? CountryCatalog::DEFAULT_ISO;
            $patient  = CountryCatalog::normalizeIso((string) $appointment->patient_country) ?? CountryCatalog::DEFAULT_ISO;

            if ($provider === 'CO' && $patient === 'CO') {
                return $ok;
            }

            $general = (array) config('certificates.general_types', ['attendance', 'medical']);

            if (in_array($type, $general, true)) {
                return $ok;
            }

            return [
                'ok'      => false,
                'reason'  => 'country',
                // REVISAR CON ABOGADO
                'message' => 'Este tipo de certificado solo se emite en citas entre un paciente y un médico de Colombia. Para esta cita puedes emitir el certificado general.',
            ];
        } catch (\Throwable) {
            return $ok;
        }
    }
}
