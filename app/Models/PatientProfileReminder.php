<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientProfileReminder extends Model
{
    public const KIND_PERIODIC = 'periodic';
    public const KIND_PRE_APPOINTMENT = 'pre_appointment';

    protected $fillable = ['patient_id', 'kind', 'appointment_id', 'percent', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];
}
