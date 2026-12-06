<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientMedication extends Model
{
    protected $fillable = [
        'patient_id',
        'name',
        'dosage',
        'frequency',
        'notes',
        'active',
        'appointment_id', // med-cita: cita en la que se formuló (nulo = lo registró el paciente)
        'doctor_id',      // med-cita: médico que lo formuló (nulo = lo registró el paciente)
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    /** Nombre del médico que lo formuló, o null si lo registró el paciente. */
    public function prescriberName(): ?string
    {
        if (!$this->doctor_id) {
            return null;
        }

        return $this->doctor?->user?->name;
    }
}
