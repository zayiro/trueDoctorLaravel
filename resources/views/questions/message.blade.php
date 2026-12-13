<x-guest-layout meta_title="{{ $title }} | OpenDoctor" meta_robots="noindex,nofollow">
    <main class="min-h-[60vh] bg-gradient-to-b from-slate-50 to-white">
        <div class="mx-auto max-w-xl px-4 py-16 text-center">
            <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                <x-ui-icon name="chat" class="h-6 w-6" />
            </span>
            <h1 class="text-2xl font-black text-slate-900">{{ $title }}</h1>
            <p class="mt-3 text-slate-600">{{ $text }}</p>
            @if (!empty($cta))
                <a href="{{ $cta['url'] }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700">
                    {{ $cta['label'] }}
                    <x-ui-icon name="arrow-right" class="h-4 w-4" />
                </a>
            @endif
        </div>
    </main>
</x-guest-layout>
