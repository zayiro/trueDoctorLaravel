<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Pregunta de un paciente dirigida a una especialidad. El correo va cifrado y el enlace privado solo se guarda en hash. */
class Question extends Model
{
    public const STATUS_UNVERIFIED     = 'unverified';     // esperando que confirme su correo
    public const STATUS_PENDING_REVIEW = 'pending_review'; // confirmada, esperando el filtro automático
    public const STATUS_NEEDS_REVIEW   = 'needs_review';   // en la cola del administrador
    public const STATUS_APPROVED       = 'approved';       // aprobada: lista para que un médico la responda
    public const STATUS_REJECTED       = 'rejected';       // no se publica
    public const STATUS_EXPIRED        = 'expired';        // nadie la respondió a tiempo

    protected $fillable = [
        'token_hash', 'specialty_id', 'body', 'email', 'email_hash', 'ip_hash', 'status',
        'consent_terms_at', 'consent_health_at', 'followup_consent_at', 'consent_version',
        'verified_at', 'expires_at', 'verification_sent_at', 'resend_count',
        'access_token', 'doctors_notified_at', 'first_answer_at', 'answers_notified_at', 'window_closed_at',
        'urgency', 'ai_verdict', 'ai_reasons', 'ai_model', 'filtered_at', 'moderated_by', 'moderated_at', 'reject_reason',
    ];

    protected $hidden = ['token_hash', 'access_token', 'email', 'email_hash', 'ip_hash'];

    protected function casts(): array
    {
        return [
            'email'                => 'encrypted',
            'access_token'         => 'encrypted',
            'doctors_notified_at'  => 'datetime',
            'first_answer_at'      => 'datetime',
            'answers_notified_at'  => 'datetime',
            'window_closed_at'     => 'datetime',
            'consent_terms_at'     => 'datetime',
            'consent_health_at'    => 'datetime',
            'followup_consent_at'  => 'datetime',
            'verified_at'          => 'datetime',
            'expires_at'           => 'datetime',
            'verification_sent_at' => 'datetime',
            'ai_reasons'           => 'array',
            'filtered_at'          => 'datetime',
            'moderated_at'         => 'datetime',
        ];
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function publishedAnswers(): HasMany
    {
        return $this->answers()->where('status', QuestionAnswer::STATUS_PUBLISHED);
    }

    /**
     * Enlace privado de seguimiento. Si la pregunta no guardó su clave (preguntas anteriores), se genera una nueva
     * (el enlace anterior deja de servir) y se guarda cifrada para poder reenviarlo en los avisos.
     */
    public function accessUrl(): string
    {
        if (! $this->access_token) {
            $token = self::newToken();
            $this->forceFill(['token_hash' => self::hashToken($token), 'access_token' => $token])->save();
        }

        return route('questions.status', ['token' => $this->access_token]);
    }

    public static function newToken(): string
    {
        return Str::random(48);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Huella de un correo o una IP (para límites de envío sin guardarlos en claro). */
    public static function fingerprint(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($value)), (string) config('app.key'));
    }

    public static function findByToken(string $token): ?self
    {
        if (! preg_match('/^[A-Za-z0-9]{40,64}$/', $token)) {
            return null;
        }

        return static::where('token_hash', self::hashToken($token))->first();
    }

    public function isUnverified(): bool
    {
        return $this->status === self::STATUS_UNVERIFIED;
    }

    /** ¿Ya confirmó el correo y la revisión no ha terminado? */
    public function isAwaitingDecision(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING_REVIEW, self::STATUS_NEEDS_REVIEW], true);
    }

    public function isExpired(): bool
    {
        return $this->isUnverified() && $this->expires_at !== null && $this->expires_at->isPast();
    }
}
