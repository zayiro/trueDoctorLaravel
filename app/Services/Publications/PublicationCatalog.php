<?php

// publicaciones-web: lo que ve el público (listado, página de una publicación, página del autor, sitemap). Solo lectura.
namespace App\Services\Publications;

use App\Models\Doctor;
use App\Models\Publication;
use App\Models\PublicationCategory;
use App\Support\PublicationVisibility;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class PublicationCatalog
{
    private const WITH = ['doctor.user', 'doctor.specialties', 'categories', 'media'];

    public function listing(?string $categorySlug, ?string $search, int $perPage = 12): LengthAwarePaginator
    {
        $query = Publication::public()->with(self::WITH);

        if ($categorySlug) {
            $query->whereHas('categories', fn ($c) => $c->where('publication_categories.slug', $categorySlug));
        }
        if ($search) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like));
        }

        return $query->orderByDesc('published_at')->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /** Categorías que tienen al menos una publicación visible (para los filtros). */
    public function categories(): Collection
    {
        return PublicationCategory::active()->whereHas('publications', fn ($p) => $p->public())->get(['id', 'name', 'slug']);
    }

    public function findPublic(string $slug): ?Publication
    {
        return Publication::public()->with(self::WITH)->where('slug', $slug)->first();
    }

    /** Las últimas publicaciones visibles de un médico (para su ficha pública). Si algo falla devuelve vacío: la ficha nunca debe romperse. */
    public function latestFor(Doctor $doctor, int $limit = 3): Collection
    {
        try {
            return Publication::public()->with('media')->where('doctor_id', $doctor->id)
                ->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('publication.profile.failed', ['doctor_id' => $doctor->id, 'error' => substr($e->getMessage(), 0, 300)]);

            return new Collection();
        }
    }

    /** Otras publicaciones del mismo médico. */
    public function moreFrom(Publication $publication, int $limit = 3): Collection
    {
        return Publication::public()->with(self::WITH)
            ->where('doctor_id', $publication->doctor_id)->where('id', '!=', $publication->id)
            ->orderByDesc('published_at')->limit($limit)->get();
    }

    /** El médico de la página de autor: visible y con al menos una publicación visible; si no, null. */
    public function author(string $doctorSlug): ?Doctor
    {
        $doctor = Doctor::query()->publiclyVisible()->with(['user', 'specialties'])->where('slug', $doctorSlug)->first();

        return ($doctor && in_array((int) $doctor->id, PublicationVisibility::doctorIds(), true)) ? $doctor : null;
    }

    public function byAuthor(Doctor $doctor, int $perPage = 12): LengthAwarePaginator
    {
        return Publication::public()->with(self::WITH)->where('doctor_id', $doctor->id)
            ->orderByDesc('published_at')->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /** Para el sitemap: las publicaciones visibles y los autores que tienen alguna. */
    public function sitemapPages(): array
    {
        return [
            'publications' => Publication::public()->select(['id', 'slug', 'published_at', 'content_updated_at', 'updated_at'])->orderByDesc('published_at')->get(),
            'authors'      => Doctor::query()->whereIn('id', PublicationVisibility::doctorIds())->select(['id', 'slug', 'updated_at'])->get(),
        ];
    }
}
