<?php

// publicaciones-base: lista curada de categorías (etiquetas amables; no son síntomas ni van en la URL).
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PublicationCategory extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order', 'active'];

    protected $casts = [
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function publications(): BelongsToMany
    {
        return $this->belongsToMany(Publication::class, 'publication_category_publication', 'publication_category_id', 'publication_id');
    }
}
