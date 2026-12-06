<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientHistory extends Model
{
    /** Única definición de «historia firmada»: firmada, o firmada con notas aclaratorias después. */
    public const CLOSED_STATUSES = ['signed', 'amended'];

    // 1. Campos permitidos para asignación masiva (Alineados con la nueva DB)
    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'entry_type',
        'status',
        'cie10_code',
        'ai_assisted',
        'ai_mode',
        'ai_language',
        'soap_subjective',
        'soap_objective',
        'soap_assessment',
        'soap_plan',
        'note_format',
        'note_format_version',
        'note_data',
        'signed_at',
        'signed_outside_window',
    ];

    // 2. Conversiones de tipo (Casts)
    /** Texto corto de cómo se redactó la nota asistida por IA (modo e idioma); null si no hay dato. Única fuente para las vistas. */
    public function aiDetail(): ?string
    {
        if (! $this->ai_assisted) {
            return null;
        }
        $parts = [];
        if ($this->ai_mode === 'dictation') {
            $parts[] = 'Dictado';
        } elseif ($this->ai_mode === 'consultation') {
            $parts[] = 'Consulta grabada';
        }
        if ($this->ai_language === 'en') {
            $parts[] = 'en inglés';
        } elseif ($this->ai_language === 'es') {
            $parts[] = 'en español';
        }

        return $parts ? implode(' · ', $parts) : null;
    }

    protected $casts = [
        'ai_assisted' => 'boolean',
        'note_data' => 'array',
        'signed_at' => 'datetime',
        'signed_outside_window' => 'boolean',
        
        // ⚠️ NOTA SOBRE ENCRIPTACIÓN: 
        // Tu migración original tenía el comentario: "SOAP (se encriptan en el modelo con AES-256)".
        // Si deseas que Laravel encripte/desencripte estos campos automáticamente al guardar/leer, 
        // descomenta las siguientes 4 líneas. Si prefieres texto plano por ahora, déjalas comentadas.
        // 'soap_subjective' => 'encrypted',
        // 'soap_objective'  => 'encrypted',
        // 'soap_assessment' => 'encrypted',
        // 'soap_plan'       => 'encrypted',
    ];

    // 3. Relaciones
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    // ✅ RELACIÓN NUEVA Y CRÍTICA: 
    // Necesaria para que funcione la agrupación por cita en show.blade.php 
    // ($notes->first()->appointment)
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PatientHistoryAttachment::class);
    }

    /**
     * Notas extemporáneas o aclaratorias asociadas a esta historia clínica (máximo 3).
     */
    public function notes(): HasMany
    {
        return $this->hasMany(PatientHistoryNote::class)->orderBy('created_at', 'asc');
    }

    /** ¿La historia está firmada (cerrada)? Es lo que habilita certificados e incapacidades y bloquea editar el SOAP. */
    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }
}