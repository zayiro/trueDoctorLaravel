<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PromoCode extends Model
{
    protected $fillable = [
        'user_id',
        'owner_type',
        'owner_id',
        'code',
        'type',
        'reward',
        'max_uses',
        'uses',
        'starts_at',
        'expires_at',
        'is_active',
        'applies_to',
    ];

    public const MODULE_APPOINTMENT   = 'appointment';
    public const MODULE_EXAM          = 'exam';
    public const MODULE_SKIN_ANALYSIS = 'skin_analysis';

    public const MODULE_LABELS = [
        self::MODULE_APPOINTMENT   => 'Citas médicas',
        self::MODULE_EXAM          => 'Exámenes médicos',
        self::MODULE_SKIN_ANALYSIS => 'Análisis de piel',
    ];

    public const MODULES = [
        self::MODULE_APPOINTMENT,
        self::MODULE_EXAM,
        self::MODULE_SKIN_ANALYSIS,
    ];

    /** Quién asume el descuento. Sin dueño (null) lo asume OpenDoctor. */
    public const OWNER_DOCTOR = 'doctor';
    public const OWNER_CLINIC = 'clinic';

    // Indica a Laravel que trate estos campos como fechas/fechas con hora automáticamente
    protected $casts = [
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
        'is_active'  => 'boolean',
        'applies_to' => 'array',
    ];

    // Un código pertenece a un usuario
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** ¿Es un código de OpenDoctor (creado por el administrador o automático)? */
    public function isPlatform(): bool
    {
        return $this->owner_type === null;
    }

    /** Códigos de un doctor o de una clínica en concreto. */
    public function scopeOwnedBy(Builder $query, string $type, int $id): Builder
    {
        return $query->where('owner_type', $type)->where('owner_id', $id);
    }

    /** Porcentaje máximo de descuento que puede asumir un doctor o clínica. */
    public static function ownerMaxPercent(): float
    {
        return (float) config('booking.promo_owner_max_percent', 50);
    }

    /**
     * Verifica si el cupón es válido de forma general y para un usuario específico.
     * 
     * @param int|null $userId ID del usuario que intenta aplicar el código.
     */
    public function isValid(?int $userId = null): bool
    {
        // Si el código es individual, debe pertenecer al usuario que lo intenta usar
        if ($this->user_id !== null && $this->user_id !== $userId) {
            return false;
        }

        return $this->isRedeemable();
    }

    /** ¿Lo puede usar este usuario? Un código personal es solo de su dueño; los demás sirven para cualquiera. */
    public function isUsableBy(?int $userId): bool
    {
        return $this->user_id === null || ($userId !== null && (int) $this->user_id === $userId);
    }

    /** ¿El dueño del código (si es personal) ya confirmó su correo? Los códigos sin dueño siempre pasan. */
    public function ownerEmailVerified(): bool
    {
        if ($this->user_id === null) {
            return true;
        }

        $owner = $this->user;

        return $owner !== null && $owner->email_verified_at !== null;
    }

    /** Código personal cuyo dueño todavía no confirma su correo. */
    public function needsEmailVerification(): bool
    {
        return !$this->ownerEmailVerified();
    }

    /**
     * ¿El código se puede usar ahora? (activo, con cupo y dentro de su vigencia)
     */
    public function isRedeemable(): bool
    {
        // Un código personal solo se puede usar si su dueño ya confirmó su correo.
        if (!$this->ownerEmailVerified()) {
            return false;
        }

        if (!$this->is_active) {
            return false;
        }
        if ($this->max_uses !== null && $this->uses >= $this->max_uses) {
            return false;
        }
        if ($this->starts_at && now()->lt(Carbon::parse($this->starts_at))) {
            return false;
        }
        if ($this->expires_at && now()->gt(Carbon::parse($this->expires_at))) {
            return false;
        }

        return true;
    }

    /**
     * Descuento en pesos sobre un precio. 'percent' = porcentaje; cualquier otro tipo se trata como monto fijo.
     */
    public function discountFor(int $price): int
    {
        $discount = $this->type === 'percent'
            ? (int) round($price * (float) $this->reward / 100)
            : (int) round((float) $this->reward);

        return max(0, min($discount, $price));
    }

    /**
     * Descuento en pesos enteros para una cita (misma regla que usa el cobro).
     * Los códigos de doctor/clínica nunca superan el porcentaje máximo del precio.
     */
    public function appointmentDiscountPesos(float $price): int
    {
        $reward = (float) $this->reward;

        $discount = $this->type === 'percent'
            ? floor($price * $reward / 100)
            : floor(min($reward, $price));

        if (!$this->isPlatform()) {
            $discount = min($discount, floor($price * self::ownerMaxPercent() / 100));
        }

        return (int) max(0, $discount);
    }

    /** Nombre de quien asume el descuento, para mostrar en listados. */
    public function ownerLabel(): string
    {
        if ($this->isPlatform()) {
            return 'OpenDoctor';
        }

        if ($this->owner_type === self::OWNER_CLINIC) {
            return Clinic::with('user')->find($this->owner_id)?->user?->name ?? 'Clínica #' . $this->owner_id;
        }

        $doctor = Doctor::with('user')->find($this->owner_id);

        return $doctor?->user?->name ? 'Dr(a). ' . $doctor->user->name : 'Doctor #' . $this->owner_id;
    }

    /**
     * Solo códigos que sirven para un módulo. Un código sin módulos no sirve en ninguno.
     * Los códigos de doctor/clínica solo existen para citas.
     */
    public function scopeForModule(Builder $query, string $module): Builder
    {
        $query->whereJsonContains('applies_to', $module);

        if ($module !== self::MODULE_APPOINTMENT) {
            $query->whereNull('owner_type');
        }

        return $query;
    }

    // ---- Código de bienvenida (única fuente: lo usan el observer de usuarios y el panel)
    public const WELCOME_REWARD   = 100.00; // % de descuento
    public const WELCOME_MAX_USES = 1;      // un solo uso

    /** El código de bienvenida del usuario: lo devuelve si ya existe y, si no, lo crea (idempotente). */
    public static function welcomeFor(User $user): self
    {
        $existing = static::where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        do {
            $code = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(7));
        } while (static::where('code', $code)->exists());

        return static::create([
            'user_id'    => $user->id,
            'code'       => $code,
            'applies_to' => [self::MODULE_EXAM, self::MODULE_SKIN_ANALYSIS],
            'type'       => 'percent',
            'reward'     => self::WELCOME_REWARD,
            'max_uses'   => self::WELCOME_MAX_USES,
            'uses'       => 0,
            'expires_at' => null,
            'is_active'  => true,
        ]);
    }

    /** Usos que le quedan al código; null si es ilimitado. */
    public function remainingUses(): ?int
    {
        return $this->max_uses === null ? null : max(0, (int) $this->max_uses - (int) $this->uses);
    }

    public function appliesTo(string $module): bool
    {
        return in_array($module, $this->applies_to ?? [], true);
    }
}
