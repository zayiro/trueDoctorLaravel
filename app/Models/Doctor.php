<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany; 
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Doctor extends Model
{
    use \App\Models\Concerns\HasRethusVerification;

    protected $fillable = [
        'slug', 'user_id', 'medical_license', 'phone', 'country_code', 
        'experience_years', 'languages', 'bio', 'rating',
        'reviews_count', 'identification', 'gender',
        'validation_status', 'identity_card_path',
        'professional_card_path', 'active'
        // NOTA: 'plan_id' NO está en fillable para evitar manipulación desde el frontend
    ];

    protected $casts = [
        'languages' => 'json', 
        'social_links'  => 'array',
        'patient_types' => 'array',
        'active'    => 'boolean',
    ];
    
    /** Formación declarada por el médico (perfil público). */
    public function educations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\DoctorEducation::class, 'doctor_id')->orderBy('sort')->orderBy('id');
    }

    /** Seguros y EPS con los que trabaja (catálogo `insurances`). */
    public function insurances(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Insurance::class, 'doctor_insurance')->withTimestamps();
    }

    public function createVirtualAddress()
    {
        $exists = $this->addresses()
            ->where('type', 'virtual')
            ->whereNull('clinic_id')
            ->exists();
        
        if ($exists) {
            return $this->addresses()->where('type', 'virtual')->whereNull('clinic_id')->first();
        }

        $firstCity = City::first();
        
        if (!$firstCity) {
            abort(500, 'Error: Debe inicializar las ciudades antes de generar sedes virtuales.');
        }
        
        return $this->addresses()->create([
            'name'      => 'Atención Virtual / Telemedicina',
            'address'   => 'Plataforma Online',
            'type'      => 'virtual',
            'phone'     => $this->phone ?? 'N/A', 
            'city_id'   => $firstCity->id, 
            'status'    => true,
        ]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted()
    {
        static::creating(function ($doctor) {
            $name = 'doctor';
            
            if ($doctor->user) {
                $name = $doctor->user->name;
            } elseif ($doctor->user_id) {
                $name = User::find($doctor->user_id)?->name ?? 'doctor';
            }
            
            do {
                $code = Str::slug($name) . '-' . strtoupper(Str::random(5));
            } while (self::where('slug', $code)->exists());

            $doctor->slug = $code; 
        });

        static::updated(function ($doctor) {
            if ($doctor->wasChanged('phone')) {
                $doctor->addresses()
                    ->where('type', 'virtual')
                    ->whereNull('clinic_id')
                    ->update(['phone' => $doctor->phone]);
            }
        });
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_doctor')
                    ->withPivot('status', 'relationship')
                    ->withTimestamps();
    }

    public function settings(): HasOne
    {
        return $this->hasOne(DoctorSetting::class, 'doctor_id');
    }

    public function plan(): HasOneThrough
    {
        return $this->hasOneThrough(
            Plan::class,
            DoctorSetting::class,
            'doctor_id', 
            'id',        
            'id',        
            'plan_id'    
        );
    }
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'doctor_specialty')->withTimestamps();
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'doctor_id');
    }

    public function scopeFilterByCity($query, $city)
    {
        if ($city) {
            return $query->whereHas('addresses', function($q) use ($city) {
                $q->where('address', 'like', "%$city%");
            });
        }
    }

    /**
     * Busca un médico por su número de cédula/documento.
     * Utilizado en el flujo de invitación de médicos a clínicas.
     * 
     * Ejemplo:
     * $doctor = Doctor::byIdentification('1234567890')->first();
     */
    public function scopeByIdentification($query, string $identification)
    {
        $cleanIdentification = str_replace('-', '', $identification);
        return $query->where('identification', $cleanIdentification);
    }
    public function canAddMoreAddresses(): bool
    {
        return $this->addressQuota()['can_add'];
    }

    /** Tope y uso de sedes físicas del plan. Única fuente: App\Services\Plans\AddressQuota. */
    public function addressQuota(): array
    {
        return app(\App\Services\Plans\AddressQuota::class)->forDoctor($this);
    }

    public function services()
    {
        return Service::whereHas('specialties', function ($query) {
            $query->where('service_specialty.user_id', $this->user_id);
        });
    }

    public function canAddMoreServices(): bool
    {
        $plan = $this->plan;
        if (!$plan) return true; // Resiliencia para el Staff

        $limit = $plan->max_services ?? 0;

        $currentTotal = DB::table('service_specialty')
            ->where('user_id', $this->user_id)
            ->distinct('service_id')
            ->count();

        return $currentTotal < $limit;
    }
  

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    public function unavailabilities(): HasMany
    {
        return $this->hasMany(Unavailability::class, 'doctor_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'doctor_id');
    }

    public function canDo($feature)
    {
        $plan = $this->plan;
        return $plan ? (bool) $plan->$feature : false;
    }

    public function expertises() 
    {
        return $this->hasMany(MedicalExpertise::class, 'doctor_id');
    }

    public function gallery()
    {
        return $this->morphMany(GalleryImage::class, 'galleryable')
            ->where('active', true)
            ->orderBy('order');
    }

    /** Publicaciones del médico (cualquier estado). Lo público sale de Publication::public(). */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    /** Única definición de «médico visible al público»: cuenta aprobada y activa. */
    public function scopePubliclyVisible($query)
    {
        return $query->where('active', true)->where('validation_status', 'approved');
    }

    public function getCountryNameAttribute()
    {
        $countries = [
            'co' => 'Colombia',
            'mx' => 'México',
            'ar' => 'Argentina',
            'us' => 'Estados Unidos',
            // ... más países
        ];
        
        return $countries[strtolower((string) $this->country_code)]
            ?? (\App\Services\Countries\CountryCatalog::find((string) $this->country_code)['name'] ?? 'Desconocido'); // latam-fase3c
    }

    // Si el doctor independiente tiene su propia dirección
    public function address()
    {
        return $this->morphOne(Address::class, 'addressable'); 
        // O: return $this->belongsTo(Address::class);
    }

    // Relación con la clínica (si es staff)
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function publishedReviews(): MorphMany
    {
        return $this->reviews()->published();
    }

    /**
     * Promedio calculado solo con reseñas publicadas.
     * Preferir la columna denormalizada `rating` en listados (evita una consulta por doctor).
     */
    public function getAverageRatingAttribute(): float
    {
        return round((float) ($this->publishedReviews()->avg('rating') ?? 0), 1);
    }
}
