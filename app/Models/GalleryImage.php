<?php

// galeria-video
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryImage extends Model
{
    protected $fillable = [
        'galleryable_id',
        'galleryable_type',
        'path',
        'type',
        'mime',
        'size',
        'caption',
        'order',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function galleryable()
    {
        return $this->morphTo();
    }

    /** true si el archivo es un video (las filas anteriores a los videos son fotos). */
    public function isVideo(): bool
    {
        return ($this->attributes['type'] ?? 'image') === 'video';
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
