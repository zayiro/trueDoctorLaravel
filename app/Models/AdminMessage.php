<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminMessage extends Model
{
    protected $fillable = ['admin_id', 'audience', 'target_user_id', 'subject', 'body', 'total', 'sent_count', 'failed_count'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(AdminMessageRecipient::class);
    }
}
