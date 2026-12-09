<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lo que la IA leyó de un archivo adjunto (cifrado). Lo gestiona solo PatientAttachmentExtraction. */
class PatientAttachmentExtract extends Model
{
    protected $table = 'patient_attachment_extracts';

    protected $fillable = ['attachment_id', 'patient_id', 'status', 'content', 'provider', 'model', 'error', 'generated_at'];

    protected $hidden = ['content'];

    protected $casts = [
        'content'      => 'encrypted:array',
        'generated_at' => 'datetime',
    ];
}
