{{-- publicaciones-web: página de una publicación (con datos estructurados para buscadores) --}}
@php
    $cover = \App\Support\PublicationSeo::cover($publication);
@endphp
<x-guest-layout
    :meta_title="$publication->title . ' | ' . config('app.name')"
    :meta_description="\App\Support\PublicationSeo::excerpt($publication->body)"
    :meta_canonical="route('publications.show', $publication->slug)"
    :meta_image="$cover?->url">
    @push('meta')
        {!! \App\Support\PublicationSeo::articleJsonLd($publication) !!}
    @endpush

    @include('public.publications._article')
</x-guest-layout>
