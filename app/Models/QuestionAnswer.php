<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Respuesta de un médico a una pregunta. Guarda el nombre del médico al responder para que siga existiendo si él se retira. */
class QuestionAnswer extends Model
{
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_HIDDEN    = 'hidden';

    /** Nombre que se muestra cuando el médico borró su cuenta (se retira su dato personal). */
    public const ANONYMOUS_NAME = 'Un especialista de OpenDoctor';

    protected $fillable = [
        'question_id', 'doctor_id', 'doctor_name', 'doctor_specialty', 'body', 'status',
        'published_at', 'edited_at', 'hidden_by', 'hidden_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'edited_at' => 'datetime', 'hidden_at' => 'datetime'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PUBLISHED);
    }
}
