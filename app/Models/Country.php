<?php

namespace App\Models;

use App\Services\Countries\CountryCatalog;
use Illuminate\Database\Eloquent\Model;

/** País en el que opera (o podría operar) OpenDoctor. Se administra en la tabla countries. */
class Country extends Model
{
    protected $table = 'countries';

    protected $fillable = [
        'iso2', 'name', 'phone_prefix', 'currency', 'timezone', 'payment_provider',
        'professional_verification', 'accepts_professionals', 'accepts_patients', 'sort',
    ];

    protected $casts = [
        'accepts_professionals' => 'boolean',
        'accepts_patients'      => 'boolean',
        'sort'                  => 'integer',
    ];

    protected static function booted(): void
    {
        // El catálogo vive en caché: cualquier cambio lo renueva.
        static::saved(fn () => CountryCatalog::flush());
        static::deleted(fn () => CountryCatalog::flush());
    }
}
