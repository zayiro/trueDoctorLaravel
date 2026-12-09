<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** El paciente declaró «no tengo ninguna» en una sección clínica (ver PatientProfileScore::SECTIONS). */
class PatientSectionDeclaration extends Model
{
    protected $fillable = ['patient_id', 'section', 'declared_at'];

    protected $casts = ['declared_at' => 'datetime'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
