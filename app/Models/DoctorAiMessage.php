<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** chatmed: mensaje del asistente clínico. El contenido se guarda cifrado y se borra al terminar la cita. */
class DoctorAiMessage extends Model
{
    protected $table = 'doctor_ai_messages';

    protected $fillable = [
        'doctor_ai_chat_id', 'role', 'kind', 'content', 'counted', 'off_topic', 'model', 'tokens_in', 'tokens_out',
    ];

    protected $casts = [
        'content' => 'encrypted',
        'counted' => 'boolean',
        'off_topic' => 'boolean',
    ];
}
