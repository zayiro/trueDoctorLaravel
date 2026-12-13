<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminMessageRecipient extends Model
{
    protected $fillable = ['admin_message_id', 'user_id', 'status', 'error', 'notified_at', 'mailed_at', 'sent_at'];

    protected $casts = ['notified_at' => 'datetime', 'mailed_at' => 'datetime', 'sent_at' => 'datetime'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(AdminMessage::class, 'admin_message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
