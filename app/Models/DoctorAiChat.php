<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** chatmed: un chat del asistente clínico por cita. Guarda contadores; el contenido se borra al terminar la cita. */
class DoctorAiChat extends Model
{
    protected $table = 'doctor_ai_chats';

    protected $fillable = [
        'appointment_id', 'doctor_id', 'user_id', 'tier', 'user_message_count', 'offtopic_count',
        'tokens_in', 'tokens_out', 'model', 'purge_at', 'purged_at',
    ];

    protected $casts = [
        'purge_at' => 'datetime',
        'purged_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(DoctorAiMessage::class, 'doctor_ai_chat_id');
    }
}
