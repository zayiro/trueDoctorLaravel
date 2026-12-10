<x-guest-layout
    :meta_canonical="route('partner.profile.show', ['slug' => $partner->slug])"
    meta_title="Agenda médica de {{ $profileType === 'clinic' ? $partner->name : ucfirst($partner->user->name) }} | OpenDoctor"
    meta_description="Reserva tu cita médica en línea con {{ $profileType === 'clinic' ? $partner->name : ucfirst($partner->user->name) }}. Citas médicas presenciales y telemedicina disponibles."
    keywords="citas médicas en línea, citas médicas, {{ $profileType === 'clinic' ? $partner->name : ucfirst($partner->user->name) }}, telemedicina, consulta médica, agenda médica"
>

   <style>
        /* 📅 REDUCCIÓN TIPOGRÁFICA Y ESCALA PREMIUM RESPONSIVA DE FLATPICKR */
    .flatpickr-calendar {
        font-family: inherit !important;
        font-size: 14px !important; /* Subimos un punto para mejor legibilidad */
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02) !important;
        border-radius: 1.5rem !important;
        border: 1px solid #f1f5f9 !important;
        padding: 12px !important; /* Más aire interno */
        box-sizing: border-box !important;
        
        /* 📱 COMPORTAMIENTO MÓVIL: Ocupa el 100% del ancho del contenedor del input */
        width: 100% !important; 
        min-width: 100% !important;
        max-width: 100% !important;
    }

    /* 💻 COMPORTAMIENTO ESCRITORIO (A partir de pantallas medianas/grandes) */
    @media (min-width: 768px) {
        .flatpickr-calendar {
            /* Subimos a 290px (los 280px antiguos + los 10px ideales que solicitaste) */
            width: 290px !important; 
            min-width: 290px !important;
            max-width: 290px !important;
        }
        
        .flatpickr-days, 
        .dayContainer,
        .flatpickr-weekdays {
            width: 266px !important;
            min-width: 266px !important;
            max-width: 266px !important;
        }
    }

    /* 🚀 FLEXIBILIDAD EN MÓVILES: Si está en móvil, obliga a las grillas internas a estirarse uniformemente */
    @media (max-width: 767px) {
        .flatpickr-innerContainer,
        .flatpickr-rContainer,
        .flatpickr-days,
        .dayContainer,
        .flatpickr-weekdays {
            width: 100% !important;
            min-width: 100% !important;
            max-width: 100% !important;
        }

        /* Hace que la fila de días de la semana se distribuya de forma homogénea */
        .flatpickr-weekdays {
            display: flex !important;
            justify-content: space-between !important;
            height: 32px !important;
        }

        .flatpickr-weekday {
            flex: 1 !important;
            max-width: none !important;
            text-align: center !important;
        }

         /* Hace que la grilla de días ocupe todo el espacio de forma perfectamente cuadriculada */
        .dayContainer {
            display: grid !important;
            grid-template-columns: repeat(7, 1fr) !important;
            
            /* 🚀 SEPARACIÓN DE DÍAS: Añade 4px de margen de separación interna entre celdas */
            gap: 4px !important; 
            
            /* Añade un pequeño margen extra en los bordes para que no pegue con la caja principal */
            padding: 2px !important; 
        }

        /* Las celdas de los días individuales crecen proporcionalmente al ancho de la pantalla */
        .flatpickr-day {
            width: 100% !important;
            max-width: none !important;
            height: auto !important;
            aspect-ratio: 1 / 1 !important; /* Garantiza que sigan siendo cuadrados perfectos */
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            
            /* 🚀 MARGEN DE SEGURIDAD: Añade 2px de margen externo individual para el desborde */
            margin: 2px !important; 
            border-radius: 0.75rem !important;
        }
    }

    /* Reducción proporcional de la cabecera de meses y flechas */
    .flatpickr-months .flatpickr-month {
        height: 36px !important;
    }
    .flatpickr-current-month {
        font-size: 14px !important;
        font-weight: 800 !important;
    }

    /* 🎨 Días habilitados en Verde suave OpenDoctor */
    .flatpickr-day.has-agenda-slot {
        background-color: #f0fdf4 !important; 
        color: #166534 !important; 
        font-weight: 900 !important;
        border: 1px solid #bbf7d0 !important;
        position: relative;
    }
    
    .flatpickr-day.has-agenda-slot::after {
        content: '';
        position: absolute;
        top: 4px;
        right: 4px;
        width: 4px;
        height: 4px;
        background-color: #22c55e;
        border-radius: 50%;
    }
    
    .flatpickr-day.has-agenda-slot:hover {
        background-color: #dcfce7 !important;
    }
    
    /* Día seleccionado en Azul Corporativo */
    .flatpickr-day.selected, .flatpickr-day.selected:hover {
        background-color: #4f46e5 !important;
        color: white !important;
        border-color: #4f46e5 !important;
    }

</style>
 
    {{-- 🔒 INICIALIZACIÓN HÍBRIDA MAESTRA: Envía de forma explícita el context ID de la clínica a JavaScript --}}
    <div class="mt-5 bg-gray-100 min-h-screen py-12" x-data="bookingSystem({{ $partner->id }}, '{{ $profileType }}', {{ $partner->settings->max_advance_days ?? 30 }}, {{ $fromClinicId ?? 'null' }})">    
        
        <!-- Overlay de Carga Atómico Global (Pantalla de Espera) -->
        <div id="loading-overlay" style="display:none;" class="fixed inset-0 bg-white/95 z-[9999] flex flex-col items-center justify-center backdrop-blur-sm">            
            <div class="flex flex-col items-center">
                <svg class="animate-spin h-16 w-16 text-indigo-600 mb-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <p class="text-xl font-black text-slate-800 tracking-tight">Confirmando reservación médica...</p>
                <p id="getHourText" class="text-sm text-slate-400 font-medium hidden">Buscando los mejores espacios horarios libres para ti</p>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- COLUMNA IZQUIERDA: Tarjeta Informativa del Socio Médico -->
                <div class="lg:col-span-1" x-data="{ open: window.innerWidth >= 1024 }">
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5 sticky top-10 space-y-5 dark:bg-gray-800 dark:border-gray-700">
                        
                        <div class="text-center relative">
                            <button @click="open = !open" type="button" class="absolute top-0 right-0 p-2 text-slate-400 hover:text-slate-600 lg:hidden focus:outline-none transition-transform duration-200" :class="open ? 'rotate-180' : ''" title="Alternar información del perfil">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </button>

                            <img src="{{ $partner->user->profile_photo_url ?? asset('images/default-clinic.png') }}" 
                                 alt="Foto de perfil de {{ $profileType === 'clinic' ? $partner->name : ucfirst($partner->user->name) }}" 
                                 class="w-32 h-32 rounded-full mx-auto border-4 border-indigo-50 shadow-sm object-cover"
                                 loading="lazy">
                            
                            <div class="font-black text-xs text-indigo-600 uppercase tracking-widest mt-4 dark:text-indigo-400">
                                @if($profileType === 'clinic') Centro Médico @else {{ $partner->gender === 'female' ? 'Doctora' : 'Doctor' }} @endif
                            </div>
                            <h1 class="text-2xl font-black text-slate-800 mt-0.5 tracking-tight dark:text-white">
                                @if($profileType === 'clinic') {{ $partner->name }} @else Dr(a). {{ ucfirst($partner->user->name) }} @endif
                            </h1>
                            <p class="text-slate-500 font-semibold text-sm mt-0.5 dark:text-gray-400">
                                {{ $currentSpecialty->name ?? 'Atención Médica' }}
                            </p>
                            
                            <div class="flex justify-center mt-2.5">
                                @include('partials.stars', ['rating' => $partner->rating])
                            </div>
                        </div>

                        <!-- Bloque Informativo Colapsable (Móviles / Desktop Abierto) -->
                        <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-5 lg:!block">
                            <div class="p-4 text-sm text-slate-600 bg-indigo-50/60 rounded-2xl text-center border border-indigo-100/30 leading-relaxed font-medium dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">
                                @if($profileType === 'clinic')
                                    Agende una cita presencial o virtual en minutos con nuestro personal de salud calificado en la sede que prefiera.
                                @else
                                    Agende una cita presencial o virtual en minutos con <strong>{{ $partner->gender === 'female' ? 'la doctora ' . $partner->user->name : 'el doctor ' . $partner->user->name }}</strong> en la sede que mejor se adapte a sus necesidades.
                                @endif
                            </div>

                            @auth
                                @if(Auth::user()->role === 'patient')
                                    <div x-data="{ open: false }">
                                        <button @click="open = true"
                                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-2xl transition flex items-center justify-center gap-2">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/>
                                            </svg>
                                            Enviar mensaje
                                        </button>

                                        <div x-show="open" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" style="display:none;">
                                            <div class="bg-white rounded-3xl shadow-xl p-6 w-full max-w-md" @click.outside="open = false">
                                                <h3 class="text-lg font-black text-slate-800 mb-1">
                                                    Enviar mensaje a Dr(a). {{ ucfirst($partner->user->name) }}
                                                </h3>
                                                <p class="text-xs text-slate-400 mb-4">Tu mensaje es privado y confidencial.</p>

                                                <form action="{{ route('chat.start') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="doctor_id" value="{{ $partner->id }}">

                                                    <textarea name="body" required rows="4"
                                                        placeholder="Escribe tu consulta..."
                                                        class="w-full rounded-2xl border border-slate-200 focus:ring-2 focus:ring-blue-300 focus:outline-none px-4 py-3 text-sm text-slate-700 placeholder-slate-300 resize-none mb-4">
                                                    </textarea>

                                                    <div class="flex gap-2">
                                                        <button type="button" @click="open = false"
                                                            class="flex-1 border border-slate-200 text-slate-500 font-bold py-2.5 rounded-2xl text-sm hover:bg-slate-50 transition">
                                                            Cancelar
                                                        </button>
                                                        <button type="submit"
                                                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-2xl text-sm transition">
                                                            Enviar
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <a href="{{ route('login') }}"
                                    class="w-full border border-blue-200 text-blue-600 font-bold py-3 px-6 rounded-2xl transition hover:bg-blue-50 flex items-center justify-center shadow gap-2">
                                    Inicia sesión para enviar un mensaje
                                </a>
                            @endauth

                            @php $galleryPics = $partner->gallery->filter(fn ($g) => ! $g->isVideo())->values(); @endphp {{-- galeria-video: este perfil muestra solo fotos --}}
                            @if($galleryPics->isNotEmpty())
                                <div class="mt-8" 
                                    x-data="{ 
                                        open: false, 
                                        currentIndex: 0, 
                                        images: [
                                            @foreach($galleryPics as $image)
                                                { url: '{{ $image->url }}', caption: '{{ $image->caption ?? '' }}' },
                                            @endforeach
                                        ],
                                        next() { this.currentIndex = (this.currentIndex + 1) % this.images.length },
                                        prev() { this.currentIndex = (this.currentIndex - 1 + this.images.length) % this.images.length }
                                    }"
                                    @keydown.escape.window="open = false"
                                    @keydown.arrow-right.window="if(open) next()"
                                    @keydown.arrow-left.window="if(open) prev()">
                                    
                                    <h3 class="text-lg font-black text-slate-800 mb-4">Galería</h3>
                                    
                                    <!-- Grid de Miniaturas -->
                                    @php
                                        $totalImages = count($galleryPics);
                                        $limit = 3;
                                    @endphp

                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                        @foreach($galleryPics as $index => $image)
                                            @if($index < $limit)
                                                @php
                                                    $isLastVisible = ($index === $limit - 1) && ($totalImages > $limit);
                                                    $remainingCount = $totalImages - $limit;
                                                @endphp
                                                
                                                <button type="button"
                                                    @click="open = true; currentIndex = {{ $index }}"
                                                    class="group relative rounded-2xl overflow-hidden aspect-square bg-slate-100 shadow-sm text-left focus:outline-none focus:ring-2 focus:ring-emerald-500 w-full">
                                                    
                                                    <img src="{{ $image->url }}" alt="{{ $image->caption ?? 'Imagen de galería' }}"
                                                        class="w-full h-full object-cover transition group-hover:scale-105 duration-300">
                                                    
                                                    <!-- Indicador de "+ Más fotos" si excede el límite -->
                                                    @if($isLastVisible)
                                                        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-[2px] flex flex-col items-center justify-center text-white transition group-hover:bg-slate-900/70">
                                                            <span class="text-2xl font-bold">+{{ $remainingCount }}</span>
                                                            <span class="text-xs font-medium tracking-wide uppercase mt-0.5">Ver galería</span>
                                                        </div>
                                                    @else
                                                        <!-- Subtítulo normal solo si no es la última foto con contador -->
                                                        @if($image->caption)
                                                            <div class="absolute bottom-0 left-0 right-0 bg-black/40 text-white text-xs px-3 py-2 line-clamp-1">
                                                                {{ $image->caption }}
                                                            </div>
                                                        @endif
                                                    @endif
                                                </button>
                                            @else
                                                <!-- Botones ocultos para Alpine: Permiten que el modal navegue por toda la galería al hacer clic en el + -->
                                                <button type="button" @click="open = true; currentIndex = {{ $index }}" class="hidden"></button>
                                            @endif
                                        @endforeach
                                    </div>

                                    
                                    <!-- Modal tipo Carrusel (Lightbox) - Pantalla Completa Optimizada para Móvil -->
                                     <template x-teleport="body">
                                        <div x-show="open" 
                                            x-transition.opacity
                                            @click.self="open = false"
                                            @keydown.escape.window="open = false"
                                            @keydown.arrow-right.window="if(open) next()"
                                            @keydown.arrow-left.window="if(open) prev()"
                                            class="fixed inset-0 flex flex-col items-center justify-between bg-slate-950/90 backdrop-blur-md p-4 md:p-6"
                                            style="display: none; z-index: 111;">
                                            
                                            <!-- Encabezado del Modal (Botón Cerrar aislado del contenido) -->
                                            <div class="w-full flex justify-end items-center z-50 h-12">
                                                <button @click="open = false" 
                                                        class="text-blue-600/100 dark:text-sky-400/100 hover:text-black p-2.5 rounded-full hover:bg-white/10 transition focus:outline-none focus:ring-2 focus:ring-white"
                                                        aria-label="Cerrar galería">
                                                     X
                                                </button>
                                            </div>

                                            <!-- Área Central: Controles y Contenedor de Imagen -->
                                            <div class="relative w-full flex-1 flex items-center justify-center select-none z-30 min-h-0">
                                                
                                                <!-- Controles Laterales Flotantes -->
                                                <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 w-full flex items-center justify-between px-2 md:px-6 z-45 pointer-events-none">
                                                    <!-- Botón Anterior -->
                                                    <button @click="prev()" 
                                                            class="pointer-events-auto text-white bg-slate-900/60 hover:bg-slate-800 p-2.5 md:p-3 rounded-full transition focus:outline-none focus:ring-2 focus:ring-emerald-500 backdrop-blur-sm shadow-md"
                                                            aria-label="Imagen anterior">
                                                        <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-5 md:size-6">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                                                        </svg>
                                                    </button>

                                                    <!-- Botón Siguiente -->
                                                    <button @click="next()" 
                                                            class="pointer-events-auto text-white bg-slate-900/60 hover:bg-slate-800 p-2.5 md:p-3 rounded-full transition focus:outline-none focus:ring-2 focus:ring-emerald-500 backdrop-blur-sm shadow-md"
                                                            aria-label="Siguiente imagen">
                                                        <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-5 md:size-6">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                                        </svg>
                                                    </button>
                                                </div>

                                                <!-- Imagen Activa con límites seguros dinámicos -->
                                                <div @click.self="open = false" class="w-full h-full flex items-center justify-center p-2">
                                                    <img :src="images[currentIndex].url" 
                                                        class="max-w-[90vw] max-h-[65vh] md:max-h-[75vh] w-auto h-auto object-contain rounded-xl shadow-2xl transition-all duration-300 border border-white/10"
                                                        :alt="images[currentIndex].caption">
                                                </div>

                                            </div>

                                            <!-- Pie de página: Texto y Contador -->
                                            <div class="text-center w-full max-w-2xl px-4 z-30 pb-4 h-16 flex flex-col justify-end items-center">
                                                <p x-text="images[currentIndex].caption" 
                                                x-show="images[currentIndex].caption"
                                                class="text-white text-xs md:text-sm font-medium mb-1.5 drop-shadow-md line-clamp-2"></p>
                                                <span class="text-slate-300 text-[11px] md:text-xs tracking-wider bg-slate-900/50 px-3 py-1 rounded-full backdrop-blur-sm" 
                                                    x-text="`${currentIndex + 1} / ${images.length}`"></span>
                                            </div>

                                        </div>
                                    </template>

                                </div>
                            @endif


                            <div class="bg-slate-50 rounded-2xl p-2 border border-slate-100/70 space-y-4 dark:bg-gray-700/50 dark:border-gray-600">    
                                <!-- Perfil Médico / Reseña Corta -->
                                <div class="space-y-1">
                                    <h2 class="text-lg font-black text-slate-800">Sobre el especialista</h2>                                    
                                    <div class="text-sm text-slate-600 leading-relaxed dark:text-gray-300">                                    
                                        @if($partner->bio)
                                            <span>{{ str(strip_tags($partner->bio))->limit(120, '...') }}</span>
                                        @else
                                            <span class="text-sm text-slate-400 dark:text-gray-500">Perfil profesional en proceso de actualización.</span>                                        
                                        @endif
                                    </div>
                                </div>

                                <!-- Especialidades Habilitadas -->
                                <div class="space-y-1 border-t border-slate-200/50 pt-3 dark:border-gray-700">
                                    <h2 class="text-lg font-black text-slate-800">Especialista en</h2> 
                                    <div class="text-sm text-slate-400 dark:text-gray-500">    
                                        @php
                                            $partnerSpecialties = $partner->specialties->isNotEmpty() ? $partner->specialties->pluck('name')->toArray() : [];
                                            if (!empty($partnerSpecialties)) {
                                                $specialtiesList = implode(', ', $partnerSpecialties);
                                            }
                                        @endphp
                                        
                                        <div class="flex flex-wrap gap-2">
                                            @if(!empty($partnerSpecialties) && count($partnerSpecialties) > 0)
                                                @foreach($partnerSpecialties as $item)
                                                    <span class="text-sm text-gray-800 px-2.5 py-1 rounded-lg border border-slate-200/70 font-medium shadow-2xs transition-colors hover:border-slate-300 bg-blue-200 dark:border-blue-600 whitespace-nowrap">
                                                        {{ trim($item) }}
                                                    </span>
                                                @endforeach
                                            @else
                                                <span class="text-sm text-slate-800 px-2.5 py-1 rounded-lg border border-slate-200/70 font-medium shadow-2xs transition-colors hover:border-slate-300 bg-blue-200 dark:border-blue-600 whitespace-nowrap">
                                                    Medicina General
                                                </span>
                                            @endif
                                        </div>

                                    </div>
                                </div>
                                
                                <!-- Código Legal y Trayectoria -->
                                <div class="grid grid-cols-2 gap-4 border-t border-slate-200/50 pt-3 dark:border-gray-700">
                                    @if($profileType === 'doctor')
                                        <div class="space-y-0.5">
                                            <h3 class="text-base font-black text-slate-800">Licencia Médica</h3>
                                            <div class="text-sm text-slate-400 dark:text-gray-500">{{ $partner->medical_license ?? 'N/A' }}</div>
                                        </div>
                                    @else
                                        <div class="space-y-0.5">
                                            <h3 class="text-base font-black text-slate-800">Código REPS</h3>
                                            <div class="text-sm text-slate-400 dark:text-gray-500">{{ $partner->reps_code ?? 'N/A' }}</div>
                                        </div>
                                    @endif
                                    
                                    <div class="space-y-0.5">
                                        <h3 class="text-base font-black text-slate-800">Trayectoria</h3>
                                        <div class="text-sm text-slate-400 dark:text-gray-500">{{ $partner->experience_years ? $partner->experience_years . ' años' : 'N/A' }}</div>
                                    </div>
                                </div>

                                <!-- Idiomas de Atención (Exclusivo Doctores) -->
                                @if($profileType === 'doctor')
                                    <div class="space-y-1 border-t border-slate-200/50 pt-3 dark:border-gray-700">
                                        <h2 class="text-lg font-black text-slate-800">Idiomas de atención</h2>
                                        <div class="text-sm text-slate-400 dark:text-gray-500">    
                                           @php
                                                $langNames = ['es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués', 'fr' => 'Francés', 'de' => 'Alemán'];
                                                $rawLang = $partner->languages;
                                                $decodedLang = is_array($rawLang) ? $rawLang : (json_decode($rawLang, true) ?? []);
                                                $partnerLanguages = array_map(fn($code) => $langNames[$code] ?? strtoupper($code), $decodedLang);
                                            @endphp

                                            <div class="flex flex-wrap gap-2">
                                                @if(!empty($partnerLanguages) && count($partnerLanguages) > 0)
                                                    @foreach($partnerLanguages as $language)
                                                        <span class="text-sm text-gray-800 px-2.5 py-1 rounded-lg border border-slate-200/70 font-medium shadow-2xs transition-colors hover:border-slate-300 bg-blue-200 dark:border-blue-600 whitespace-nowrap">
                                                            {{ $language }}
                                                        </span>
                                                    @endforeach
                                                @else
                                                    <span class="text-sm text-gray-800 px-2.5 py-1 rounded-lg border border-slate-200/70 font-medium shadow-2xs transition-colors hover:border-slate-300 bg-blue-200 dark:border-blue-600 whitespace-nowrap">
                                                        Español
                                                    </span>
                                                @endif
                                            </div>

                                        </div>
                                    </div>
                                @endif

                                <!-- Experiencias y Tratamientos -->
                                <div class="space-y-1 border-t border-slate-200/50 pt-3 dark:border-gray-700">
                                    <h2 class="text-lg font-black text-slate-800">Es experto en</h2>
                                    <div class="text-sm text-slate-400 dark:text-gray-500">
                                        @if($profileType === 'doctor' && isset($partner->expertises))
                                            @forelse($partner->expertises as $expertise)
                                                <span class="text-sm text-slate-400 dark:text-gray-500 px-2.5 py-1 rounded-lg border border-slate-200/70 font-medium shadow-2xs transition-colors hover:border-slate-300 dark:bg-gray-800 dark:border-gray-600" title="Síntomas: {{ $expertise->symptoms_keywords }}">
                                                    🔍 {{ $expertise->disease_name }}
                                                </span>
                                            @empty
                                                <span class="text-sm text-slate-400 dark:text-gray-500">Consulta general y preventiva.</span>
                                            @endforelse
                                        @else
                                            <span class="text-sm text-slate-400 dark:text-gray-500">Consulta institucional y especializada.</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="text-center py-3">
                                    <a href="{{ route('partner.profile.show', ['slug' => $partner->slug]) }}" 
                                    target="_blank" 
                                    rel="noopener noreferrer"
                                    class="inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-200">
                                        Ver perfil completo del especialista
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA: FLUJO TRANSACCIONAL DE TRES PASOS -->
                <div class="lg:col-span-2 space-y-6">                    
                    <!-- ======================================================== -->
                    <!-- 🏢 1. SELECTOR DE SEDES DE ATENCIÓN (FÍSICA O VIRTUAL)    -->
                    <!-- ======================================================== -->
                    <section class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8 space-y-4 dark:bg-gray-800 dark:border-gray-700">
                        <div class="border-b border-slate-100 dark:border-gray-700 pb-3 p-4 bg-blue-100">
                            <h2 class="text-lg font-black text-slate-800 dark:text-white tracking-tight">1. Elige la Sede de Atención</h2>
                            <p class="text-sm text-slate-400 dark:text-gray-400">Selecciona el consultorio presencial o la opción de telemedicina.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @forelse($partner->addresses as $addr)
                                <label class="group cursor-pointer block select-none h-full">
                                    <!-- Contenedor de la Tarjeta (Borde dinámico controlado por Alpine) -->
                                    <div class="p-5 bg-white border border-slate-200 rounded-2xl hover:bg-slate-50 transition-all h-full flex flex-col justify-between shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:hover:bg-gray-600"
                                        :class="selectedAddress === {{ $addr->id }} ? 'bg-indigo-50/40 border-indigo-600 dark:bg-indigo-950/30' : ''">
                                        
                                        <!-- Bloque Superior: Información de la Sede -->
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-extrabold text-sm text-slate-800 dark:text-white truncate">
                                                    {{ $addr->name }}
                                                </span>
                                                
                                                <!-- Badge de Modalidad -->
                                                @if($addr->type === 'virtual')
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-purple-50 text-purple-700 border border-purple-100 dark:bg-purple-950/30 dark:text-purple-400 dark:border-purple-900 flex-shrink-0">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25z"></path></svg>
                                                        Virtual
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-blue-50 text-blue-700 border border-blue-100 dark:bg-blue-950/30 dark:text-blue-400 dark:border-blue-900 flex-shrink-0">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 115 0z"></path></svg>
                                                        Presencial
                                                    </span>
                                                @endif
                                            </div>
                                            
                                            <!-- Detalle de Dirección / Estado Virtual -->
                                            <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed dark:text-gray-400">
                                                @if($addr->type === 'virtual')
                                                    <span class="font-medium">Tu consulta por video desde el navegador, sin instalar nada.</span>
                                                @else
                                                    {{ $addr->address }} • <span class="font-semibold">{{ $addr->city->name ?? 'Ubicación' }}</span>
                                                @endif
                                            </p>

                                            <!-- Micro-alerta Institucional si aplica -->
                                            @if($addr->clinic_id)
                                                <div class="pt-1 flex items-center gap-1 text-[10px] font-bold text-purple-600 dark:text-purple-400">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"></path></svg>
                                                    Sede Corporativa
                                                </div>
                                            @endif
                                        </div>

                                        <!-- 🔽 Bloque Inferior: Input Radio Visible + Badges de Estado Reales -->
                                        <div class="mt-4 pt-3 border-t border-slate-100 dark:border-gray-600 flex items-center justify-between">
                                            <div class="flex items-center gap-2.5">
                                                <!-- 🔒 VINCULACIÓN AL ALPINE + INPUT RADIO COMPLETAMENTE VISIBLE -->
                                                <input type="radio" 
                                                    id="addr_{{ $addr->id }}" 
                                                    name="address_id" 
                                                    value="{{ $addr->id }}" 
                                                    :checked="selectedAddress === {{ $addr->id }}"
                                                    x-on:change="selectAddress({{ $addr->id }}, '{{ $addr->type }}')" 
                                                    {{ (isset($preSelectedAddress) && $preSelectedAddress->id == $addr->id) ? 'checked' : '' }}
                                                    class="w-4 h-4 text-indigo-600 bg-slate-100 border-slate-300 focus:ring-indigo-500 focus:ring-2 accent-indigo-600 cursor-pointer">
                                                
                                                <span class="text-xs font-bold text-slate-600 dark:text-gray-300 group-hover:text-indigo-600 transition-colors">
                                                    Seleccionar sede
                                                </span>
                                            </div>

                                            <!-- Badges de Estado Dinámicos (Controlados por Alpine al 100%) -->
                                            <div class="flex-shrink-0">
                                                <!-- Estado: NO Seleccionado -->
                                                <span x-show="selectedAddress !== {{ $addr->id }}"
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200 dark:bg-gray-600 dark:text-gray-300 dark:border-gray-500">
                                                    Disponible
                                                </span>
                                                <!-- Estado: SELECCIONADO -->
                                                <span x-show="selectedAddress === {{ $addr->id }}"
                                                    x-cloak
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-sm dark:bg-emerald-950/50 dark:text-emerald-400 dark:border-emerald-900 animate-pulse">
                                                    Elegida
                                                </span>
                                            </div>
                                        </div>

                                    </div>
                                </label>
                            @empty
                                <div class="col-span-1 sm:col-span-2 p-6 bg-slate-50 border border-dashed rounded-2xl text-center text-xs font-bold text-slate-400 dark:bg-gray-700/50 dark:border-gray-600">
                                    No hay consultorios médicos habilitados o disponibles en este momento.
                                </div>
                            @endforelse
                        </div>
                    </section>



                    <!-- ========================================================================= -->
                    <!-- 🩺 2. SELECTOR DE SERVICIOS (Filtrado por Sede vía Alpine.js Unificado) -->
                    <!-- ========================================================================= -->
                    <section class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8 space-y-4 dark:bg-gray-800 dark:border-gray-700" 
                        x-show="selectedAddress !== null" 
                        x-init="@if(isset($preSelectedAddress) && $preSelectedAddress) $nextTick(() => { selectAddress({{ $preSelectedAddress->id }}, '{{ $preSelectedAddress->type }}') }); @endif" 
                        x-transition>
                        
                        <div class="border-b border-slate-100 dark:border-gray-700 pb-3 p-4 bg-blue-100">
                            <h2 class="text-lg font-black text-slate-800 dark:text-white tracking-tight">2. Elige el Servicio Médico</h2>
                            <p class="text-sm text-slate-400 dark:text-gray-400">Los valores y tiempos varían según la sede seleccionada.</p>
                        </div>

                        <!-- Lista de Servicios Disponibles -->
                        <div class="space-y-3" x-show="availableServices.length > 0">
                            <template x-for="service in availableServices" :key="service.id">
                                <label class="group cursor-pointer block select-none">
                                    <!-- Contenedor Principal de la Tarjeta -->
                                    <div class="p-5 bg-white border border-slate-200 rounded-2xl hover:bg-slate-50 transition-all flex flex-col justify-between shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:hover:bg-gray-600"
                                        :class="selectedService === service.id ? 'bg-indigo-50/40 border-indigo-600 dark:bg-indigo-950/30' : ''">
                                        
                                        <!-- Bloque Superior: Información del Servicio y Precio -->
                                        <div class="flex items-start justify-between space-y-2 gap-4">
                                            <div class="flex flex-col min-w-0">
                                                <!-- Nombre del Servicio -->
                                                <span class="font-extrabold text-slate-800 text-sm dark:text-white truncate" x-text="service.name"></span>
                                                
                                                <!-- ⏱️ Duración -->
                                                <p class="inline-flex items-center gap-1 text-xs text-slate-500 line-clamp-2 leading-relaxed dark:text-gray-400 mt-2">
                                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                    <span class="font-medium" x-text="'Duración: ' + (service.pivot ? service.pivot.duration : service.duration) + ' min'"></span>
                                                </p>
                                            </div>

                                            <!-- 💵 Precio -->
                                            <span class="text-base font-black text-green-600 dark:text-green-400 flex-shrink-0" 
                                                x-text="'$' + new Intl.NumberFormat('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(service.pivot ? service.pivot.price : service.price)">
                                            </span>
                                        </div>

                                        <!-- 🔽 Bloque Inferior: Input Radio + Mensaje Tipo Badge (Debajo del último texto) -->
                                        <div class="mt-4 pt-3 border-t border-slate-100 dark:border-gray-600 flex items-center justify-between">
                                            <div class="flex items-center gap-2.5">
                                                <!-- 🔒 VINCULACIÓN AL ALPINE + INPUT RADIO VISIBLE -->
                                                <input type="radio" 
                                                    :id="'service_' + service.id"
                                                    name="service_id" 
                                                    :value="service.id" 
                                                    :checked="selectedService === service.id"
                                                    x-on:change="selectService(service.id, (service.pivot ? service.pivot.duration : service.duration))" 
                                                    class="w-4 h-4 text-indigo-600 bg-slate-100 border-slate-300 focus:ring-indigo-500 focus:ring-2 accent-indigo-600 cursor-pointer">
                                                
                                                <span class="text-xs font-bold text-slate-600 dark:text-gray-300 group-hover:text-indigo-600 transition-colors">
                                                    Seleccionar servicio
                                                </span>
                                            </div>

                                            <!-- Badges de Estado Dinámicos vía Alpine.js -->
                                            <div class="flex-shrink-0">
                                                <!-- Estado: NO Seleccionado -->
                                                <span x-show="selectedService !== service.id" 
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200 dark:bg-gray-600 dark:text-gray-300 dark:border-gray-500">
                                                    Disponible
                                                </span>
                                                <!-- Estado: SELECCIONADO -->
                                                <span x-show="selectedService === service.id" 
                                                    x-cloak
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-sm dark:bg-emerald-950/50 dark:text-emerald-400 dark:border-emerald-900 animate-pulse">
                                                    Elegida
                                                </span>
                                            </div>
                                        </div>

                                    </div>
                                </label>
                            </template>
                        </div>

                        <!-- Estado Vacío Condicional del Catálogo de Servicios -->
                        <div class="p-6 bg-slate-50 border-2 border-dashed border-slate-200 rounded-2xl text-center flex flex-col items-center justify-center py-8 dark:bg-gray-700/50 dark:border-gray-600" 
                            x-show="availableServices.length === 0" 
                            x-transition>
                            <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center text-slate-400 mb-3 border border-slate-200/50 shadow-inner dark:bg-gray-700 dark:border-gray-600">
                                <svg class="w-6 h-6 text-slate-400 dark:text-gray-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v3m0 0h.008v.008H12V21zm0-6h.008v.008H12V15zm0-6h.008v.008H12V9zm0-6h.008v.008H12V3zM3.22 8.22a.75.75 0 011.06 0L12 15.69l7.72-7.47a.75.75 0 111.06 1.06l-8.25 8a.75.75 0 01-1.06 0l-8.25-8a.75.75 0 010-1.06z"></path>
                                </svg>
                            </div>
                            @if (!empty($agendaPending))
                                <h4 class="text-slate-800 font-extrabold text-sm uppercase tracking-wider dark:text-white">Agenda en preparación</h4>
                                <p class="text-slate-500 text-xs mt-1 max-w-sm mx-auto leading-relaxed dark:text-gray-400">{{ $agendaPendingText }}</p>
                                <a href="{{ route('partner.profile.show', ['slug' => $partner->slug]) }}#contacto" class="mt-4 inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">Escribir al médico</a>
                            @else
                            <h4 class="text-slate-800 font-extrabold text-sm uppercase tracking-wider dark:text-white">Catálogo No Disponible</h4>
                            <p class="text-slate-500 text-xs mt-1 max-w-sm mx-auto leading-relaxed dark:text-gray-400">
                                @if(isset($fromClinicId) && $fromClinicId) 
                                    La institución médica 
                                @else 
                                    El especialista 
                                @endif 
                                    aún no ha cargado los servicios de salud ni las tarifas correspondientes para esta sede. Por favor, selecciona otra ubicación de la lista de arriba.
                            </p>
                            @endif
                        </div>
                    </section>

                    <!-- ========================================================================= -->
                    <!-- 🗓️ 3. CALENDARIO CON DÍAS DISPONIBLES EN VERDE (Flatpickr + Alpine.js)       -->
                    <!-- ========================================================================= -->
                    <section class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8 space-y-4 dark:bg-gray-800 dark:border-gray-700" 
                        x-show="selectedService !== null" 
                        x-transition>
                        
                        <div class="border-b border-slate-100 dark:border-gray-700 pb-3 p-4 bg-blue-100">
                            <h2 class="text-lg font-black text-slate-800 dark:text-white tracking-tight">3. Selecciona la Fecha y Hora</h2>
                            <p class="text-xs text-slate-400 dark:text-gray-400">Los días destacados en verde cuentan con agenda habilitada para el especialista.</p>
                        </div>

                        <!-- Inicializador de la Instancia en el DOM de Laravel 11 -->                         
                         <div 
                            x-data="{ isOpen: false }" 
                            class="relative z-1"
                         >
                            <!-- 🌫️ CAPA DE OFUSCACIÓN PREMIUM (Backdrop Overlay) -->
                            <div 
                                x-show="isOpen" 
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 backdrop-blur-none"
                                x-transition:enter-end="opacity-100 backdrop-blur-sm"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 backdrop-blur-sm"
                                x-transition:leave-end="opacity-0 backdrop-blur-none"
                                class="fixed inset-0 bg-slate-900/20 z-40 pointer-events-none"
                                x-cloak
                            ></div>

                            <div class="relative transition-all duration-300" id="opendoctor-calendar-wrapper">                                
                                <!-- Contenedor Relativo para anclar el Icono Corporativo -->
                                <div class="relative flex items-center"  @click.stop>
                                    <!-- 🔒 Input Estilizado Premium (Flatpickr) -->
                                    <input type="text" x-ref="datepicker" x-model="selectedDate"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl py-4 pl-5 pr-12 text-base font-bold focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-inner text-slate-700 cursor-pointer dark:bg-gray-700 dark:border-gray-600 dark:text-white transition-all">
                                    
                                    <!-- 📅 Icono Heroicons SVG Nativo: Calendar (Posicionado de forma absoluta a la derecha) -->
                                    <div class="absolute right-4 pointer-events-none text-indigo-600 dark:text-indigo-400">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z"></path>
                                        </svg>
                                    </div>

                                </div>

                            </div>
                        </div>

                        <!-- Grilla Dinámica de Bloques Horarios (Slots Libres) -->
                        <div class="pt-4">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-black uppercase text-slate-400 tracking-wider dark:text-gray-400">Horarios Disponibles</span>
                                <span class="text-xs font-bold text-indigo-600 animate-pulse italic dark:text-indigo-400" x-show="loadingSlots">Consultando disponibilidad...</span>
                            </div>

                            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2">
                                <template x-for="slot in availableSlots" :key="slot.time || slot.start_time || slot">
                                    <button type="button" x-on:click="confirmBooking(slot.time || slot.start_time || slot)" class="p-3 text-center bg-white border border-slate-200 rounded-xl font-bold text-xs text-slate-700 hover:bg-indigo-600 hover:text-white hover:border-indigo-600 transition-all shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white dark:hover:bg-indigo-600">
                                        <!-- Extrae la propiedad de hora del objeto para que no pinte [object Object] -->
                                        <span x-text="slot.time || slot.time_human || slot.start_time || slot"></span>
                                    </button>
                                </template>
                            </div>


                            <div class="p-6 bg-slate-50 border border-dashed rounded-2xl text-center text-xs font-bold text-slate-400 dark:bg-gray-700/30 dark:border-gray-600" 
                                x-show="availableSlots.length === 0 && !loadingSlots && selectedDate">
                                No hay turnos de atención disponibles para la fecha seleccionada. Por favor, elige otro día resaltado.
                            </div>
                        </div>
                    </section>

                </div> <!-- Cierre .lg:col-span-2 -->
            </div> <!-- Cierre .grid -->
        </div> <!-- Cierre .max-w-7xl -->

        <!-- ======================================================== -->
        <!-- ARQUITECTURA REACTIVA DE PRODUCCIÓN: AGENDAMIENTO        -->
        <!-- ======================================================== -->
        <script>
            // 📅 Días con turnos por sede (cada sede tiene su propia agenda)
            window.odEnabledByAddress = @json($enabledDatesByAddress ?? []);
            window.odEnabledDefault = @json($enabledDates ?? []);
            window.odEnabledDates = function () {
                // Sin datos por sede (p. ej. perfil de clínica): se usa la lista de siempre.
                if (!window.odEnabledByAddress || Object.keys(window.odEnabledByAddress).length === 0) return window.odEnabledDefault;
                try {
                    const root = document.querySelector('[x-data^="bookingSystem"]');
                    const data = (root && window.Alpine) ? Alpine.$data(root) : null;
                    const addr = data ? data.selectedAddress : null;
                    if (addr !== null && addr !== undefined) return window.odEnabledByAddress[addr] || [];
                } catch (e) {}
                return window.odEnabledDefault;
            };

            // 📅 Inicializador nativo global (100% invisible para el compilador de Livewire)
            document.addEventListener("DOMContentLoaded", function() {
                const element = document.querySelector('[x-ref="datepicker"]');
                const realEnabledDates = { includes: (d) => window.odEnabledDates().includes(d) };
                
                if (element) {
                    flatpickr(element, {
                        locale: 'es',
                        dateFormat: 'Y-m-d',
                        // 🔒 BLINDAJE DE TIEMPO: Usamos el hoy real de Colombia calculado por PHP
                        minDate: '{{ $todayColombia }}',
                        maxDate: new Date().fp_incr(60),
                        defaultDate: '{{ $nextAvailableDate }}',
                        showMonths: 1,
                        animate: true,
                        
                        // 🔥 REGLA DE ORO DE PRODUCCIÓN: 
                        // Eliminamos la propiedad rígida 'enable' para liberar los clics en todos los días.

                        onOpen: function() {
                            const overlay = document.querySelector('[x-show="isOpen"]');
                            if(overlay) overlay.style.opacity = '1';
                        },
                        onClose: function() {
                            const overlay = document.querySelector('[x-show="isOpen"]');
                            if(overlay) overlay.style.opacity = '0';
                        },
                        onDayCreate: function(dObj, dStr, fp, dayElem) {
                            if (dayElem.classList.contains('nextMonthDay') || dayElem.classList.contains('prevMonthDay')) {
                                return;
                            }
                            const year = dayElem.dateObj.getFullYear();
                            const month = String(dayElem.dateObj.getMonth() + 1).padStart(2, '0');
                            const day = String(dayElem.dateObj.getDate()).padStart(2, '0');
                            const dateString = `${year}-${month}-${day}`;

                            // 🟢 Si el día tiene agenda en el SaaS, se pinta en verde
                            if (realEnabledDates.includes(dateString)) {
                                dayElem.classList.add('has-agenda-slot');
                            } 
                            // ⚪ Si no tiene agenda, Flatpickr le pondrá su estilo gris pero el CSS mantendrá activo el clic
                            else {
                                dayElem.setAttribute('title', 'Sin turnos configurados para esta fecha');
                            }
                        },
                        // 🚀 ACCIÓN UNIVERSAL EN CALIENTE: Registra el clic en cualquier fecha (Gris o Verde)
                        onChange: function(selectedDates, dateStr) {
                            element.value = dateStr;
                            element.dispatchEvent(new Event('input', { bubbles: true }));
                            
                            const alpineData = Alpine.$data(document.querySelector('[x-data^="bookingSystem"]'));
                            if (alpineData) {
                                alpineData.selectedDate = dateStr;
                                
                                // Evaluamos dinámicamente si la fecha elegida tiene turnos reales configurados
                                if (realEnabledDates.includes(dateStr)) {
                                    alpineData.fetchAvailableSlots();
                                } else {
                                    alpineData.availableSlots = []; // Limpieza instantánea para los días grises
                                }
                            }
                        }
                    });
                }
            });

            // 🔒 MÁQUINA DE ESTADOS RECONSTRUIDA EN ALPINE.JS EN PRODUCCIÓN
            document.addEventListener('alpine:init', () => {
                Alpine.data('bookingSystem', (partnerId, profileType, maxAdvanceDays, fromClinicUrl) => ({
                    selectedAddress: null,
                    addressType: null,
                    selectedService: null,
                    serviceDuration: null,
                    selectedDate: '{{ $nextAvailableDate }}',
                    availableServices: [],
                    availableSlots: [],
                    loadingSlots: false,
                    fromClinicId: fromClinicUrl || '{{ $fromClinicId ?? "" }}',

                    addressesServicesPool: {!! json_encode(($partner->addresses ?? collect())->map(function($addr) {
                        return [
                            'id' => $addr->id,
                            'services' => ($addr->services ?? collect())->map(function($srv) {
                                return [
                                    'id' => $srv->id,
                                    'name' => $srv->name,
                                    'duration' => $srv->pivot->duration ?? $srv->duration,
                                    'price' => $srv->pivot->price ?? $srv->price
                                ];
                            })->values()->toArray()
                        ];
                    })->toArray()) !!},

                    init() {
                        this.$watch('selectedDate', (value) => {
                            if (value && this.selectedService) {
                                const realEnabledDates = { includes: (d) => window.odEnabledDates().includes(d) };
                                if (realEnabledDates.includes(value)) {
                                    this.fetchAvailableSlots();
                                } else {
                                    this.availableSlots = [];
                                }
                            }
                        });
                    },

                    selectAddress(id, type) {
                        this.selectedAddress = id;
                        this.addressType = type;
                        this.selectedService = null;
                        this.availableSlots = [];
                        this.fetchServicesLocal();

                        // Cada sede tiene su agenda: si el día elegido no tiene turnos en esta sede, saltamos al primero que sí.
                        const diasSede = (window.odEnabledByAddress || {})[id] || [];
                        if (diasSede.length && !diasSede.includes(this.selectedDate)) {
                            this.selectedDate = diasSede[0];
                        }
                        const fpInput = document.querySelector('[x-ref="datepicker"]');
                        if (fpInput && fpInput._flatpickr) {
                            fpInput._flatpickr.setDate(this.selectedDate, false);
                            fpInput._flatpickr.redraw();
                        }
                    },

                    selectService(id, duration) {
                        this.selectedService = id;
                        this.serviceDuration = duration;
                        
                        const realEnabledDates = { includes: (d) => window.odEnabledDates().includes(d) };
                        if (this.selectedDate && realEnabledDates.includes(this.selectedDate)) {
                            this.fetchAvailableSlots();
                        } else {
                            this.availableSlots = [];
                        }
                    },

                    fetchServicesLocal() {
                        const matchedAddress = this.addressesServicesPool.find(addr => addr.id === this.selectedAddress);
                        this.availableServices = matchedAddress ? matchedAddress.services : [];
                    },

                    async fetchAvailableSlots() {
                        if (!this.selectedAddress || !this.selectedService || !this.selectedDate) return;
                        this.loadingSlots = true;
                        this.availableSlots = [];

                        try {
                            const searchParams = new URLSearchParams({
                                date: this.selectedDate,
                                duration: this.serviceDuration,
                                address_id: this.selectedAddress,
                                is_virtual: this.addressType === 'virtual' ? 'true' : 'false'
                            });

                            if (profileType === 'clinic') {
                                searchParams.append('clinic_id', partnerId);
                            } else {
                                searchParams.append('doctor_id', partnerId);
                                if (this.fromClinicId) {
                                    searchParams.append('clinic_id', this.fromClinicId);
                                }
                            }

                            const url = `/slots?${searchParams.toString()}`;
                            const res = await fetch(url);
                            
                            if (!res.ok) {
                                throw new Error(`HTTP status: ${res.status}`);
                            }

                            this.availableSlots = await res.json();
                        } catch (error) {
                            console.error("Error cargando slots:", error);
                        } finally {
                            this.loadingSlots = false;
                        }
                    },

                    async confirmBooking(time) {
                        document.getElementById('loading-overlay').style.display = 'flex';

                        // 📊 TRACKING: Begin Checkout (usuario selecciona hora y confirma)
                        if (typeof gtag === 'function') {
                            gtag('event', 'begin_checkout', {
                                'items': [{
                                    'item_id': '{{ $partner->id }}',
                                    'item_name': '{{ addslashes($partner->user->name) }}',
                                    'item_category': '{{ $profileType }}',
                                    'price': this.availableServices.find(s => s.id === this.selectedService)?.price || 0
                                }],
                                'value': this.availableServices.find(s => s.id === this.selectedService)?.price || 0,
                                'currency': 'COP',
                                'appointment_date': this.selectedDate,
                                'appointment_time': time
                            });
                        }

                        try {
                            const response = await fetch("{{ route('appointments.step-two') }}", {
                                method: "POST",
                                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
                                body: JSON.stringify({
                                    service_id: this.selectedService,
                                    address_id: this.selectedAddress,
                                    date: this.selectedDate,
                                    hour: time,
                                    clinic_id: this.fromClinicId ? this.fromClinicId : null
                                })
                            });

                            const res = await response.json();

                            if (res.status) {
                                window.location.href = "{{ route('appointments.patient') }}";
                            } else {
                                document.getElementById('loading-overlay').style.display = 'none';
                                alert(res.message);
                            }
                        } catch (error) {
                            document.getElementById('loading-overlay').style.display = 'none';
                            console.error("Fallo crítico:", error);
                        }
                    }
                }));
            });
        </script>

        @if(isset($partner))
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Verificación de seguridad para evitar errores si GA4 está bloqueado o en local
                    if (typeof gtag === 'function') {
                        gtag('event', 'view_medical_profile', {
                            'doctor_id': '{{ $partner->id }}',
                            'doctor_name': '{{ addslashes($partner->user->name) }}',
                            'specialty': '{{ request('specialty') }}',
                            'address_id': '{{ request('address_id') }}'
                        });
                    }
                });
            </script>
        @endif

    </div> <!-- Cierre del div del fondo .bg-gray-100 -->
</x-guest-layout>
