@php
    // Recordatorio de consultorio físico: toda la regla y los textos viven en App\Services\Plans\PhysicalOfficeNudge.
    $nudge = auth()->check() ? app(\App\Services\Plans\PhysicalOfficeNudge::class)->for(auth()->user(), session('doctor_context')) : null;
@endphp
@if ($nudge)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 mb-4 rounded-2xl border border-blue-100 bg-blue-50 text-blue-900" role="note">
        <div>
            <p class="text-sm font-bold">{{ $nudge['title'] }}</p>
            <p class="text-sm mt-0.5">{{ $nudge['text'] }}</p>
        </div>
        <a href="{{ $nudge['url'] }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">{{ $nudge['label'] }}</a>
    </div>
@endif
