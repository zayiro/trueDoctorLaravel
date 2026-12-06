<?php

// publicaciones-web: textos para buscadores y datos estructurados (JSON-LD) de las publicaciones.
namespace App\Support;

use App\Models\Publication;
use Illuminate\Support\Str;

final class PublicationSeo
{
    /** Resumen de una sola línea para tarjetas y descripción de la página. */
    public static function excerpt(string $body, int $limit = 160): string
    {
        $flat = trim((string) preg_replace('/\s+/u', ' ', $body));

        return Str::limit($flat, $limit, '…');
    }

    /** Nombre del médico para mostrar. */
    public static function authorName(Publication $p): string
    {
        return trim((string) ($p->doctor?->user?->name ?? ''));
    }

    /** Portada: la primera foto. */
    public static function cover(Publication $p): ?\App\Models\GalleryImage
    {
        return $p->media->first(fn ($m) => ! $m->isVideo());
    }

    public static function video(Publication $p): ?\App\Models\GalleryImage
    {
        return $p->media->first(fn ($m) => $m->isVideo());
    }

    /** Fecha de la última modificación visible: la de actualización si existe, si no la de publicación. */
    public static function modifiedAt(Publication $p): \Illuminate\Support\Carbon
    {
        return $p->content_updated_at ?? $p->published_at ?? $p->created_at;
    }

    /** Etiqueta <script> con los datos estructurados de una publicación (BlogPosting con autor, categorías, CIE-10 y video). */
    public static function articleJsonLd(Publication $p): string
    {
        $doctor = $p->doctor;
        $url    = route('publications.show', $p->slug);
        $cover  = self::cover($p);
        $video  = self::video($p);

        $author = array_filter([
            '@type'    => 'Person',
            'name'     => self::authorName($p),
            'url'      => $doctor ? route('partner.profile.show', $doctor->slug) : null,
            'jobTitle' => $doctor?->specialties?->pluck('name')->first(),
        ]);

        $about = $p->cie10()->map(fn ($c) => [
            '@type' => 'MedicalCondition',
            'name'  => (string) $c->description,
            'code'  => ['@type' => 'MedicalCode', 'codeValue' => (string) $c->code, 'codingSystem' => 'ICD-10'],
        ])->all();

        $data = array_filter([
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            'headline'         => Str::limit($p->title, 110, ''),
            'description'      => self::excerpt($p->body, 200),
            'inLanguage'       => 'es',
            'url'              => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'datePublished'    => ($p->published_at ?? $p->created_at)->toIso8601String(),
            'dateModified'     => self::modifiedAt($p)->toIso8601String(),
            'author'           => $author,
            'publisher'        => ['@type' => 'Organization', 'name' => 'OpenDoctor', 'url' => 'https://opendoctor.online', 'logo' => ['@type' => 'ImageObject', 'url' => asset('/images/logoAuth.jpg')]],
            'image'            => $cover ? [url($cover->url)] : null,
            'keywords'         => $p->categories->pluck('name')->implode(', ') ?: null,
            'about'            => $about ?: null,
            'isAccessibleForFree' => true,
            'video'            => $video ? array_filter([
                '@type'        => 'VideoObject',
                'name'         => $p->title,
                'description'  => self::excerpt($p->body, 200),
                'thumbnailUrl' => $cover ? [url($cover->url)] : null,
                'uploadDate'   => ($video->created_at ?? $p->published_at)->toIso8601String(),
                'contentUrl'   => url($video->url),
            ]) : null,
        ], fn ($v) => $v !== null && $v !== []);

        return self::script($data);
    }

    /** Datos estructurados del listado (CollectionPage con la lista de la página actual). */
    public static function listingJsonLd(iterable $publications): string
    {
        $items = [];
        $i = 1;
        foreach ($publications as $p) {
            $items[] = ['@type' => 'ListItem', 'position' => $i++, 'url' => route('publications.show', $p->slug), 'name' => $p->title];
        }

        return self::script([
            '@context'   => 'https://schema.org',
            '@type'      => 'CollectionPage',
            'name'       => 'Publicaciones de médicos',
            'url'        => route('publications.index'),
            'inLanguage' => 'es',
            'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items],
        ]);
    }

    private static function script(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return '<script type="application/ld+json">' . $json . '</script>';
    }
}
