{{-- publicaciones-web: publicaciones de un médico --}}
@php
    $name = trim((string) ($doctor->user?->name ?? ''));
@endphp
<x-guest-layout
    :meta_title="'Publicaciones de ' . $name . ' | ' . config('app.name')"
    :meta_description="'Lee lo que ha publicado ' . $name . ' en ' . config('app.name') . ': artículos y consejos de salud.'"
    :meta_robots="$publications->currentPage() > 1 ? 'noindex,follow' : 'index,follow'"
    :meta_canonical="route('publications.author', $doctor->slug)">
    @push('meta')
        {!! \App\Support\PublicationSeo::listingJsonLd($publications) !!}
    @endpush

    @include('public.publications._author')
</x-guest-layout>
