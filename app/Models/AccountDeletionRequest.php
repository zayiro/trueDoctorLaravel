<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Solicitud de un usuario para que se elimine su cuenta. Queda en espera (config account_deletion.grace_days,
 * 15 por defecto) y solo un administrador la ejecuta.
 */
class AccountDeletionRequest extends Model
{
    public const PENDING = 'pending';
    public const CANCELLED = 'cancelled';
    public const EXECUTED = 'executed';
    public const CLOSED = 'closed';

    protected $fillable = [
        'user_id', 'role', 'name', 'email', 'reason', 'status',
        'requested_at', 'scheduled_for', 'cancelled_at', 'resolved_at', 'resolved_by', 'admin_note',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'scheduled_for' => 'datetime',
        'cancelled_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isDue(): bool
    {
        return $this->scheduled_for !== null && $this->scheduled_for->lte(now());
    }

    public static function graceDays(): int
    {
        return max(1, (int) config('account_deletion.grace_days', 15));
    }
}
