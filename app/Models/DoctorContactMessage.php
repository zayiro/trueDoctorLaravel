<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensaje que un visitante escribe al médico desde su perfil público. Queda pendiente hasta que el administrador lo apruebe o lo descarte. */
class DoctorContactMessage extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';

    protected $fillable = ['doctor_id', 'client_name', 'client_email', 'client_phone', 'message', 'status', 'approved_by', 'approved_at', 'mailed_at'];

    protected $casts = ['approved_at' => 'datetime', 'mailed_at' => 'datetime'];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
