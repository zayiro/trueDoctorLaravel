<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Estudio o formación que declara un médico (pregrado, especialización, curso…).
 */
class DoctorEducation extends Model
{
    protected $table = 'doctor_educations';

    protected $fillable = ['doctor_id', 'type', 'title', 'institution', 'year', 'sort'];

    protected $casts = [
        'year' => 'integer',
        'sort' => 'integer',
    ];
}
