<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Autorización opcional para escribirle a quien preguntó (seguimiento). Guarda la especialidad, nunca el texto de la pregunta. */
class QuestionFollowup extends Model
{
    protected $fillable = [
        'question_id', 'email', 'email_hash', 'specialty_id', 'consent_at', 'consent_version',
        'unsubscribe_hash', 'unsubscribed_at', 'sent_count', 'last_sent_at',
    ];

    protected $hidden = ['email', 'email_hash', 'unsubscribe_hash'];

    protected function casts(): array
    {
        return [
            'email'           => 'encrypted',
            'consent_at'      => 'datetime',
            'unsubscribed_at' => 'datetime',
            'last_sent_at'    => 'datetime',
        ];
    }
}
