<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Informe clínico con IA del paciente. El contenido es dato sensible de salud: va cifrado, nunca sale en toArray()/toJson()
 * y solo lo leen el propio paciente y, con su permiso, los médicos con cita (ver los visores de la fase 3b).
 */
class PatientAiReport extends Model
{
    protected $table = 'patient_ai_reports';

    protected $fillable = ['patient_id', 'status', 'content', 'provider', 'model', 'tokens_in', 'tokens_out', 'cost_usd', 'source_hash', 'error', 'generated_at'];

    protected $hidden = ['content'];

    protected $casts = [
        'content'      => 'encrypted:array',
        'generated_at' => 'datetime',
        'cost_usd'     => 'float',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /** Última versión terminada del paciente (la que se muestra), o null. */
    public static function latestDoneFor(int $patientId): ?self
    {
        return self::where('patient_id', $patientId)->where('status', 'done')->orderByDesc('id')->first();
    }
}
