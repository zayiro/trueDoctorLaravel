<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Orientación IA de una cita. Solo la lee el médico tratante (App\Services\AppointmentBrief\BriefViewer).
 * Nunca se incluye en listados, exportaciones ni vistas de administración.
 */
class AppointmentAiBrief extends Model
{
    protected $table = 'appointment_ai_briefs';

    protected $fillable = ['appointment_id', 'status', 'content', 'model', 'tokens_in', 'tokens_out', 'error', 'generated_at'];

    /** El contenido clínico no sale en toArray()/toJson() por accidente. */
    protected $hidden = ['content'];

    protected $casts = [
        'content'      => 'encrypted:array',
        'generated_at' => 'datetime',
    ];
}
