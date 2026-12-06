<?php

// publicaciones-base: publicación del médico (texto + fotos/videos) con moderación.
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Publication extends Model
{
    public const STATUS_PENDING  = 'pending';   // en revisión (primera vez, o editada tras ser rechazada)
    public const STATUS_APPROVED = 'approved';  // publicada
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_HIDDEN   = 'hidden';    // la ocultó el propio médico

    public const STATUS_LABELS = [
        self::STATUS_PENDING  => 'En revisión',
        self::STATUS_APPROVED => 'Publicada',
        self::STATUS_REJECTED => 'Rechazada',
        self::STATUS_HIDDEN   => 'Oculta',
    ];

    /** Carpeta (disco public) de los archivos: publications/{id del usuario}/ */
    public const MEDIA_DIR = 'publications';

    /** Valores con los que nace una publicación (los mismos de la tabla), para que el modelo ya los tenga al crearla. */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'edited_needs_review' => false,
    ];

    protected $fillable = [
        'doctor_id', 'title', 'slug', 'body', 'status', 'rejection_reason',
        'reviewed_by_user_id', 'reviewed_at', 'published_at', 'content_updated_at',
        'edited_needs_review', 'patient_consent_confirmed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'published_at' => 'datetime',
        'content_updated_at' => 'datetime',
        'patient_consent_confirmed_at' => 'datetime',
        'edited_needs_review' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Publication $p) {
            if (blank($p->slug)) {
                $p->slug = static::makeSlug((string) $p->title);
            }
        });
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PublicationCategory::class, 'publication_category_publication', 'publication_id', 'publication_category_id');
    }

    /** Fotos y videos (misma tabla que la galería): la portada es la primera foto. */
    public function media(): MorphMany
    {
        return $this->morphMany(GalleryImage::class, 'galleryable')->where('active', true)->orderBy('order');
    }

    // ------------------------------------------------------------------ visibilidad

    /**
     * Lo que ve el público: aprobada y de un médico visible (Doctor::publiclyVisible) con verificación vigente donde aplica
     * (ReTHUS). La regla vive en PublicationVisibility: si el ReTHUS vence, sus publicaciones dejan de verse solas.
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->whereIn('doctor_id', \App\Support\PublicationVisibility::doctorIds());
    }

    /** Cola del administrador: las nuevas en revisión y las aprobadas que el médico editó después. */
    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where(function ($w) {
            $w->where('status', self::STATUS_PENDING)
              ->orWhere(fn ($x) => $x->where('status', self::STATUS_APPROVED)->where('edited_needs_review', true));
        });
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    /** Aprobada, editada por el médico y todavía sin revisar (etiqueta «Editada» en la cola). */
    public function isEditedAwaitingReview(): bool
    {
        return $this->status === self::STATUS_APPROVED && $this->edited_needs_review;
    }

    // ------------------------------------------------------------------ ciclo de vida (una sola fuente)

    /**
     * El médico guardó cambios (llamar después de fill()). Regla única:
     *  - aprobada y cambió el título o el texto: sigue visible, se guarda la fecha de actualización y entra a la cola como «Editada»;
     *  - rechazada y cambió el título o el texto: vuelve a «en revisión»;
     *  - cualquier otro cambio (categorías, CIE-10, fotos) no cambia fechas ni estado.
     */
    public function saveAsDoctorEdit(): void
    {
        if ($this->isDirty(['title', 'body'])) {
            if ($this->status === self::STATUS_APPROVED) {
                $this->content_updated_at = now();
                $this->edited_needs_review = true;
            } elseif ($this->status === self::STATUS_REJECTED) {
                $this->status = self::STATUS_PENDING;
                $this->rejection_reason = null;
            }
        }
        $this->save();
    }

    /** El médico puede editarla mientras no esté oculta (para editarla hay que mostrarla de nuevo). */
    public function isEditableByDoctor(): bool
    {
        return $this->status !== self::STATUS_HIDDEN;
    }

    /**
     * El médico agregó o quitó fotos/videos (llamar después de guardar):
     *  - aprobada y agregó archivos: sigue visible y entra a la cola como «Editada» (la fecha de actualización no cambia);
     *  - rechazada: cualquier cambio de archivos la manda de nuevo a revisión.
     */
    public function flagMediaChanged(bool $added): void
    {
        if ($this->status === self::STATUS_APPROVED && $added) {
            $this->edited_needs_review = true;
            $this->save();
        } elseif ($this->status === self::STATUS_REJECTED) {
            $this->status = self::STATUS_PENDING;
            $this->rejection_reason = null;
            $this->save();
        }
    }

    /** El médico oculta una publicación aprobada: deja de verse, sin perder nada. */
    public function hideByDoctor(): bool
    {
        if ($this->status !== self::STATUS_APPROVED) {
            return false;
        }
        $this->status = self::STATUS_HIDDEN;
        $this->save();

        return true;
    }

    /** El médico vuelve a mostrar una publicación que había ocultado. */
    public function showByDoctor(): bool
    {
        if ($this->status !== self::STATUS_HIDDEN) {
            return false;
        }
        $this->status = self::STATUS_APPROVED;
        $this->save();

        return true;
    }

    /** El administrador aprueba (o deja como está una publicación editada). La fecha de publicación se fija la primera vez. */
    public function approve(int $reviewerUserId): void
    {
        $this->forceFill([
            'status' => self::STATUS_APPROVED,
            'published_at' => $this->published_at ?? now(),
            'rejection_reason' => null,
            'edited_needs_review' => false,
            'reviewed_by_user_id' => $reviewerUserId,
            'reviewed_at' => now(),
        ])->save();
    }

    /** El administrador rechaza (si estaba publicada, deja de verse). */
    public function reject(int $reviewerUserId, string $reason): void
    {
        $this->forceFill([
            'status' => self::STATUS_REJECTED,
            'rejection_reason' => Str::limit(trim($reason), 500, ''),
            'edited_needs_review' => false,
            'reviewed_by_user_id' => $reviewerUserId,
            'reviewed_at' => now(),
        ])->save();
    }

    // ------------------------------------------------------------------ CIE-10 (hasta 3, opcional)

    /** Códigos CIE-10 relacionados: [{id, code, description}]. */
    public function cie10(): Collection
    {
        return DB::table('publication_cie10_code as pc')
            ->join('cie10_codes as c', 'c.id', '=', 'pc.cie10_code_id')
            ->where('pc.publication_id', $this->id)
            ->orderBy('c.code')
            ->get(['c.id', 'c.code', 'c.description']);
    }

    /** Reemplaza los códigos CIE-10 de la publicación (ids de cie10_codes). */
    public function syncCie10(array $ids): void
    {
        $ids = collect($ids)->map(fn ($i) => (int) $i)->filter()->unique()->values();
        $valid = $ids->isEmpty() ? collect() : DB::table('cie10_codes')->whereIn('id', $ids)->pluck('id');

        DB::table('publication_cie10_code')->where('publication_id', $this->id)->delete();
        foreach ($valid as $id) {
            DB::table('publication_cie10_code')->insert(['publication_id' => $this->id, 'cie10_code_id' => $id]);
        }
    }

    // ------------------------------------------------------------------ dirección web estable

    /** Slug único a partir del título. No cambia al editar el título (la dirección de la publicación es estable). */
    public static function makeSlug(string $title): string
    {
        $base = Str::slug(Str::limit(trim($title), 80, ''));
        $base = $base !== '' ? $base : 'publicacion';

        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
