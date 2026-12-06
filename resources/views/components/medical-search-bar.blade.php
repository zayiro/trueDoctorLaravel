@props([
    'specialties',
    'cities',
    'symptoms',
    'showCity' => true,
    'collapsible' => false,
])

@php
    // Resumen de la búsqueda activa (solo se usa cuando collapsible = true)
    $currentSpecialtySlug = request('specialty');
    $currentSpecialtyName = null;
    if (filled($currentSpecialtySlug)) {
        $currentSpecialtyName = collect($specialties)->firstWhere('slug', $currentSpecialtySlug)?->name
            ?? ucwords(str_replace('-', ' ', $currentSpecialtySlug));
    }
    $currentCityName = request('city_name');

    $hasActiveSearch = filled($currentSpecialtyName) || filled($currentCityName);
    $useCollapsible  = $collapsible && $hasActiveSearch;
    $startCollapsed  = $useCollapsible;

    // Especialidades con al menos un médico habilitado (check verde en el desplegable)
    $enabledSpecialtyIds = \App\Support\SpecialtyAvailability::enabledIds();
@endphp

<!-- BARRA DE BÚSQUEDA CON TABS RESPONSIVOS -->
<div x-data="{ activeTab: 'specialty', expanded: {{ $startCollapsed ? 'false' : 'true' }} }">

    @if($useCollapsible)
    <!-- 🔽 RESUMEN COMPACTO DE LA BÚSQUEDA (toca para expandir/ocultar) -->
    <button type="button"
        @click="expanded = !expanded"
        :aria-expanded="expanded.toString()"
        class="w-full flex items-center justify-between gap-3 bg-slate-50 hover:bg-slate-100 border border-slate-200/70 rounded-2xl px-4 py-3 text-left transition"
        :class="expanded ? 'mb-5' : ''">
        <div class="flex items-center gap-3 min-w-0">
            <div class="p-2 bg-blue-50 text-blue-600 rounded-xl flex-shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.604 10.604z" /></svg>
            </div>
            <div class="min-w-0">
                @if(filled($currentSpecialtyName))
                    <p class="text-sm text-slate-700 truncate">
                        <span class="text-xs font-black text-slate-600 uppercase tracking-wider">Especialidad:</span>
                        <span class="font-bold">{{ $currentSpecialtyName }}</span>
                    </p>
                @endif
                @if(filled($currentCityName))
                    <p class="text-sm text-slate-700 truncate">
                        <span class="text-xs font-black text-slate-600 uppercase tracking-wider">Ciudad:</span>
                        <span class="font-bold">{{ $currentCityName }}</span>
                    </p>
                @endif
                <p class="text-[11px] font-bold text-blue-600 mt-0.5" x-text="expanded ? 'Ocultar buscador' : 'Cambiar búsqueda'">Cambiar búsqueda</p>
            </div>
        </div>
        <svg class="w-5 h-5 text-slate-500 flex-shrink-0 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
    </button>
    @endif

    <!-- CONTENIDO COMPLETO DEL BUSCADOR -->
    <div x-show="expanded"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        @if($startCollapsed) style="display: none;" @endif>
    
    <!-- Pestañas de Navegación (Mobile y Desktop) -->
    <div class="flex gap-0 border-b border-slate-200 mb-6 overflow-x-auto">
        <button 
            @click="activeTab = 'specialty'"
            :class="activeTab === 'specialty' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-slate-600 hover:text-slate-900'"
            class="px-3 md:px-4 py-3 font-bold text-xs md:text-sm transition uppercase tracking-wide whitespace-nowrap flex-shrink-0"
        >
            Buscar por Especialidad
        </button>
        <button 
            @click="activeTab = 'symptom'"
            :class="activeTab === 'symptom' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-slate-600 hover:text-slate-900'"
            class="px-3 md:px-4 py-3 font-bold text-xs md:text-sm transition uppercase tracking-wide whitespace-nowrap flex-shrink-0"
        >
             por Síntoma
        </button>
    </div>
    
    <!-- TAB 1: BÚSQUEDA DE ESPECIALIDADES -->
    <div x-show="activeTab === 'specialty'" 
        x-cloak>
        <form x-data="{ loading: false }" 
            x-on:submit="
                loading = handleSearchSubmit($event)
                
                if (typeof gtag === 'function') {
                    const specialtyVal = document.getElementById('specialty')?.value.trim() || '';
                    const cityInput = document.getElementById('city');
                    const cityVal = cityInput ? cityInput.value.trim() : '';

                    if (specialtyVal !== '' || cityVal !== '') {
                        gtag('event', 'search_specialist', { 
                            'search_term': specialtyVal !== '' ? specialtyVal : 'No especificada',
                            'search_city': cityVal !== '' ? cityVal : 'No especificada'
                        });
                    }
                }
            "
            action="{{ route('search') }}" 
            method="GET" 
            class="bg-white p-4 rounded-[1.5rem] shadow-md flex flex-col md:flex-row items-stretch md:items-center gap-4 border border-slate-100 w-full"
            @restore-booking-buttons.window="loading = false">            
            <div class="flex-1 min-w-[200px] relative" 
                x-data="specialtyAutocomplete([                    
                    @foreach($specialties as $s)
                        { id: '{{ $s->slug }}', name: '{{ addslashes($s->name) }}', available: {{ isset($enabledSpecialtyIds[$s->id]) ? 'true' : 'false' }} },
                    @endforeach
                ])"
                x-on:click.away="closeDropdown()"
                x-on:keydown.escape="closeDropdown()"
            >
                <input type="hidden" name="specialty" :value="selectedSlug">
                <label for="specialty" class="block text-xs font-black text-slate-600 uppercase ml-1 mb-1 tracking-wider">Especialidad Médica</label>
                
                <div class="relative">
                    <input 
                        type="text"
                        id="specialty" 
                        x-model="searchQuery"  
                        @click="$el.select()"                      
                        x-on:focus="openDropdown()"
                        x-on:input="openDropdown()"
                        x-on:keydown.arrow-down.prevent="highlightNext()"
                        x-on:keydown.arrow-up.prevent="highlightPrevious()"
                        x-on:keydown.enter.prevent="selectHighlighted()"
                        placeholder="¿Qué especialidad buscas?" 
                        autocomplete="off" 
                        class="w-full border-0 focus:ring-2 focus:ring-indigo-500 font-bold text-slate-700 bg-slate-50 rounded-2xl py-3 pl-11 pr-10 text-sm shadow-inner transition-all">
                    
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.604 10.604z" /></svg>
                    </div>

                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <button type="button" aria-label="Limpiar selección" x-show="searchQuery.length > 0" x-on:click="clearSelection()" class="text-slate-400 hover:text-slate-600 focus:outline-none p-1 rounded-full hover:bg-slate-200/50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                        <button type="button" aria-label="Abrir lista de opciones" x-show="searchQuery.length === 0" x-on:click="toggleDropdown()" class="text-slate-400 hover:text-slate-600 focus:outline-none p-1">
                            <svg class="w-4 h-4 transition-transform duration-250" :class="isOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                        </button>
                    </div>
                </div>

                <div x-show="isOpen" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95 translate-y-1" x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="transition ease-in duration-100" class="absolute z-50 w-full min-w-[280px] md:min-w-[340px] mt-2 bg-white border border-slate-150/80 rounded-2xl shadow-xl max-h-72 overflow-y-auto p-1.5 space-y-0.5" style="display: none;">
                    <template x-for="(specialty, index) in filteredItems().slice(0, 10)" :key="specialty.id">
                        <button type="button" x-on:click="selectItem(specialty)" x-on:mouseenter="highlightedIndex = index" :class="highlightedIndex === index ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-50'" class="w-full text-left px-4 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wide transition flex items-center justify-between gap-3 group">
                            <span x-text="specialty.name"></span>
                            <span class="flex items-center gap-2 flex-shrink-0">
                                <!-- Check verde: hay médicos habilitados en esta especialidad -->
                                <span x-show="specialty.available" class="inline-flex" title="Hay médicos disponibles en esta especialidad">
                                    <svg class="w-5 h-5" :class="highlightedIndex === index ? 'text-emerald-300' : 'text-emerald-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" /></svg>
                                    <span class="sr-only">Con médicos disponibles</span>
                                </span>
                                <!-- Check de selección actual (ya existía) -->
                                <svg x-show="selectedSlug === specialty.id" class="w-4 h-4 flex-shrink-0" :class="highlightedIndex === index ? 'text-white' : 'text-indigo-600'" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                            </span>
                        </button>
                    </template>
                    <div x-show="filteredItems().length === 0" class="px-4 py-3 text-center text-xs font-bold text-slate-400 italic">No encontramos esa especialidad...</div>
                </div>
            </div>
            <!-- 📍 AUTOCOMPLETADO: CIUDADES (FUSIONADO CON COMPONENTE API / GPS) -->
            @if($showCity)
            <div class="flex-1 min-w-[200px] relative" 
                x-data="cityAutocomplete()"
                x-on:click.away="closeDropdown()"
                x-on:keydown.escape="closeDropdown()"
            >
                <!-- Campos ocultos para enviar al backend (Mapean con los estados reactivos) -->
                
                <input type="hidden" name="city_id" :value="selectedCity.id || ''" />
                <input type="hidden" name="city_countryCode" :value="selectedCity.countryCode || ''" />
                <input type="hidden" name="city_lat" :value="selectedCity.lat || ''" />
                <input type="hidden" name="city_lng" :value="selectedCity.lng || ''" />
                <input type="hidden" name="city_name" :value="selectedCity.name || ''" />
                <input type="hidden" name="city_countryName" :value="selectedCity.countryName || ''" />
                
                <label for="city" class="block text-xs font-black text-slate-600 uppercase ml-1 mb-1 tracking-wider">En qué ciudad?</label>
                
                <div class="relative">
                    <input 
                        type="text"
                        name="city"
                        id="city"
                        x-model="searchQuery"
                        @click="$el.select()"
                        x-on:focus="openDropdown()"
                        x-on:input="search()"
                        x-on:keydown.arrow-down.prevent="highlightNext()"
                        x-on:keydown.arrow-up.prevent="highlightPrevious()"
                        x-on:keydown.enter.prevent="selectHighlighted()"
                        placeholder="Todas las ciudades" 
                        autocomplete="off" 
                        class="w-full border-0 focus:ring-2 focus:ring-indigo-500 font-bold text-slate-700 bg-slate-50 rounded-2xl py-3 pl-11 pr-12 text-sm shadow-inner transition-all">
                    
                    <!-- Ícono de ubicación inicial (Izquierda) -->
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    </div>

                    <!-- Botoneras de control integradas (Derecha) -->
                    <div class="absolute inset-y-0 right-0 pr-2 flex items-center gap-0.5">
                        <!-- Limpiar selección -->
                        <button type="button" aria-label="Limpiar selección" x-show="searchQuery.length > 0" x-on:click="clearSelection()" class="text-slate-400 hover:text-slate-600 focus:outline-none p-1 rounded-full hover:bg-slate-200/50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                        
                        <!-- Desplegar por defecto si está vacío -->
                        <button type="button" aria-label="Abrir lista de opciones" x-show="searchQuery.length === 0" x-on:click="toggleDropdown()" class="text-slate-400 hover:text-slate-600 focus:outline-none p-1">
                            <svg class="w-4 h-4 transition-transform duration-250" :class="isOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                        </button>
                    </div>
                </div>

                <!-- Desplegable unificado con estructura original y contenido dinámico de API -->
                <div x-show="isOpen && filteredItems().length > 0" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95 translate-y-1" x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="transition ease-in duration-100" class="absolute z-50 w-full min-w-[280px] md:min-w-[340px] mt-2 bg-white border border-slate-150/80 rounded-2xl shadow-xl max-h-72 overflow-y-auto p-1.5 space-y-0.5" style="display: none;">
                    <template x-for="(city, index) in filteredItems().slice(0, 10)" :key="city.id">
                        <button type="button" x-on:click="selectItem(city)" x-on:mouseenter="highlightedIndex = index" :class="highlightedIndex === index ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-50'" class="w-full text-left px-4 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wide transition flex items-center justify-between group">
                            <div>
                                <span x-text="city.name"></span>
                                <span class="block text-base font-normal lowercase tracking-normal text-slate-400 group-hover:text-indigo-200 mt-0.5" :class="highlightedIndex === index ? 'text-indigo-200' : 'text-slate-400'">
                                    <span x-text="city.adminName1 || ''"></span><span x-show="city.adminName1">, </span><span x-text="city.countryName || ''"></span>
                                </span>
                            </div>
                            <svg x-show="selectedSlug == city.id" class="w-4 h-4 flex-shrink-0" :class="highlightedIndex === index ? 'text-white' : 'text-indigo-600'" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                        </button>
                    </template>
                </div>
                
                <!-- Feedback visual de carga del Componente 1 -->
                <div x-show="loading" class="absolute right-14 top-[54%] -translate-y-1/2 flex items-center text-xs font-bold text-slate-400 italic bg-slate-50 pl-2">
                    Buscando...
                </div>
                
                <!-- Mensaje de no coincidencia -->
                <div x-show="isOpen && filteredItems().length === 0" class="absolute z-50 w-full min-w-[280px] md:min-w-[340px] mt-2 bg-white border border-slate-150/80 rounded-2xl shadow-xl p-4 text-center text-xs font-bold text-slate-400 italic">
                    No encontramos esa ciudad...
                </div>
            </div>
            @endif
            <!-- 🚀 BOTÓN BUSCAR ESPECIALIDADES -->
            <div class="pt-5 w-full md:w-auto">
                <button type="submit" 
                        :disabled="loading" 
                        :class="loading ? 'opacity-75 cursor-not-allowed bg-indigo-500 shadow-none' : 'bg-blue-600 hover:bg-blue-700'" 
                        class="w-full text-white px-10 py-4 rounded-2xl font-bold text-sm transition shadow-md uppercase tracking-wider flex items-center justify-center gap-2 min-w-[140px]">
                    
                    <svg x-show="!loading" class="w-5 h-5 text-white flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.604 10.604z" />
                    </svg>

                    <svg x-show="loading" class="animate-spin h-4 w-4 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" style="display: none;">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>

                    <span x-text="loading ? 'Buscando...' : 'Buscar'">Buscar</span>
                </button>
            </div>

        </form>
    </div>

    <!-- TAB 2: BÚSQUEDA DE SÍNTOMAS -->
    <div x-show="activeTab === 'symptom'" 
        x-cloak>
        <form x-data="symptomForm()" 
            x-on:submit="loading = true"
            action="{{ route('search.symptom.view') }}" 
            method="GET" 
            class="bg-white p-4 rounded-[1.5rem] shadow-md flex flex-col md:flex-row items-stretch md:items-center gap-4 border border-slate-100 w-full"
            @restore-booking-buttons.window="loading = false">
                        
            <div class="flex-1 min-w-[200px] relative">                
                <label for="symptom" class="block text-xs font-black text-slate-600 uppercase ml-1 mb-1 tracking-wider">¿Qué síntomas tienes?</label>
                <div class="relative">                    
                    <input type="search" 
                    name="symptom" 
                    id="symptom" 
                    value="{{ request('symptom') }}" 
                    :placeholder="placeholders[currentIndex]" 
                    required 
                    minlength="3" 
                    class="w-full border-0 focus:ring-2 focus:ring-indigo-500 font-bold text-slate-700 bg-slate-50 rounded-2xl py-3 pl-11 pr-3 text-sm shadow-inner transition-all">
                    
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.604 10.604z" /></svg>
                    </div>
                </div>
            </div>

            <div class="pt-5 w-full md:w-auto">
                <button type="submit" 
                        :disabled="loading"
                        :class="loading ? 'opacity-75 cursor-not-allowed bg-indigo-500 shadow-none' : 'bg-blue-600 hover:bg-blue-700'"
                        class="w-full text-white px-10 py-4 rounded-2xl font-bold text-sm transition shadow-md uppercase tracking-wider flex items-center justify-center gap-2 min-w-[140px]">
                    
                    <svg x-show="!loading" class="w-5 h-5 text-white flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.604 10.604z" />
                    </svg>

                    <svg x-show="loading" class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" style="display: none;">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>

                    <span x-text="loading ? 'Buscando...' : 'Buscar'">Buscar</span>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Muestra el componente de doctores cerca a mi -->
    <div class=""><x-nearby-doctors-trigger :radius="50" /></div>
    </div>
    <!-- /CONTENIDO COMPLETO DEL BUSCADOR -->
</div>
<script>
    window.handleSearchSubmit = function(event) {
        const specialtyInput = document.querySelector('input[name="specialty"]');
        const cityInput = document.querySelector('input[name="city"]');
        
        const specialtyValue = specialtyInput ? specialtyInput.value : '';
        const cityValue = cityInput ? cityInput.value : '';

        if (!specialtyValue.trim() && !cityValue.trim()) {
            event.preventDefault();
            alert('Por favor, selecciona una especialidad o una ciudad de la lista para iniciar la búsqueda.');
            return false;
        }

        return true;
    };

    document.addEventListener('alpine:init', () => {
        // Motor base para Especialidades
        Alpine.data('specialtyAutocomplete', (itemsList) => ({
            items: itemsList,
            searchQuery: '',
            selectedSlug: new URLSearchParams(window.location.search).get('specialty') || '',
            isOpen: false,
            highlightedIndex: -1,
            init() {
                const activeItem = this.items.find(i => i.id === this.selectedSlug);
                if (activeItem) this.searchQuery = activeItem.name;
            },
            filteredItems() {
                if (this.searchQuery.trim() === '') return this.items;
                const normalizedQuery = this.searchQuery.toLowerCase().trim();
                return this.items.filter(i => i.name.toLowerCase().includes(normalizedQuery));
            },
            openDropdown() { this.isOpen = true; this.highlightedIndex = -1; },
            closeDropdown() { this.isOpen = false; this.highlightedIndex = -1; },
            toggleDropdown() { this.isOpen ? this.closeDropdown() : this.openDropdown(); },
            selectItem(item) {
                this.selectedSlug = item.id;
                this.searchQuery = item.name;
                this.closeDropdown();
            },
            clearSelection() { this.selectedSlug = ''; this.searchQuery = ''; this.closeDropdown(); },
            highlightNext() {
                const maxIndex = Math.min(this.filteredItems().length, 10) - 1;
                this.highlightedIndex = this.highlightedIndex < maxIndex ? this.highlightedIndex + 1 : 0;
            },
            highlightPrevious() {
                const maxIndex = Math.min(this.filteredItems().length, 10) - 1;
                this.highlightedIndex = this.highlightedIndex > 0 ? this.highlightedIndex - 1 : maxIndex;
            },
            selectHighlighted() {
                const activeList = this.filteredItems().slice(0, 10);
                if (this.highlightedIndex >= 0 && activeList[this.highlightedIndex]) {
                    this.selectItem(activeList[this.highlightedIndex]);
                }
            }
        }));

        // Motor Inteligente para Ciudades (API Asíncrona + GPS)
        Alpine.data('cityAutocomplete', () => ({
            searchQuery: '',
            suggestions: [],
            isOpen: false,
            loading: false,
            selectedSlug: new URLSearchParams(window.location.search).get('city_id') || '',
            selectedCity: {},
            highlightedIndex: -1,
            searchTimeout: null,
            
            init() {
                const defaults = this.getDefaultCities();
                const activeItem = defaults.find(i => i.id == this.selectedSlug || i.slug == this.selectedSlug);
                if (activeItem) {
                    this.selectedCity = activeItem;
                    this.searchQuery = activeItem.name + ', ' + activeItem.countryName;
                    this.selectedSlug = activeItem.id;
                    this.suggestions = [activeItem];
                } else if (this.selectedSlug && new URLSearchParams(window.location.search).get('city_name')) {
                    const p = new URLSearchParams(window.location.search);
                    this.selectedCity = { id: p.get('city_id'), name: p.get('city_name'), countryName: p.get('city_countryName') || 'Colombia', countryCode: p.get('city_countryCode') || 'CO', lat: p.get('city_lat') || '', lng: p.get('city_lng') || '' };
                    this.searchQuery = this.selectedCity.name + ', ' + this.selectedCity.countryName;
                    this.suggestions = [this.selectedCity];
                }
            },
            filteredItems() {
                return this.suggestions;
            },
            openDropdown() { 
                this.isOpen = true; 
                this.highlightedIndex = -1; 
                if (this.selectedCity.id && this.suggestions.length === 0) {
                    this.suggestions = [this.selectedCity];
                } else if (this.searchQuery.length < 2) {
                    this.suggestions = this.getDefaultCities();
                }
            },
            closeDropdown() { this.isOpen = false; this.highlightedIndex = -1; },
            toggleDropdown() { this.isOpen ? this.closeDropdown() : this.openDropdown(); },
            
            search() {
                this.isOpen = true;
                clearTimeout(this.searchTimeout);

                const label = this.selectedCity.id ? `${this.selectedCity.name}, ${this.selectedCity.countryName || 'Colombia'}` : '';
                if (this.selectedCity.id && this.searchQuery === label) {
                    this.suggestions = [this.selectedCity];
                    return;
                }
                if (this.selectedCity.id) {
                    // El texto cambió: se descarta la ciudad anterior para no enviar un código viejo.
                    this.selectedCity = {};
                    this.selectedSlug = '';
                }

                // 🔥 Si ya hay una ciudad seleccionada y el query es igual a su nombre, no busques
                if (this.selectedCity.id && this.searchQuery === this.selectedCity.name) {
                    this.suggestions = [this.selectedCity]; // Muestra solo la seleccionada
                    return;
                }
                
                if (this.searchQuery.length < 3) {
                    this.suggestions = this.getDefaultCities();
                    return;
                }
                
                this.loading = true;
                this.searchTimeout = setTimeout(() => {
                    fetch(`{{ route('cities.search') }}?q=${encodeURIComponent(this.searchQuery.split(',')[0].trim())}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.data && data.data.length > 0) {
                                this.suggestions = data.data;
                            } else {
                                this.suggestions = [];
                            }
                            this.loading = false;
                        })
                        .catch(err => {
                            console.error('Error:', err);
                            this.suggestions = [];
                            this.loading = false;
                        });
                }, 300);
            },
            
            selectItem(city) {
                this.selectedCity = city;
                this.selectedSlug = city.id;
                this.searchQuery = `${city.name}, ${city.countryName || 'Colombia'}`;
                this.closeDropdown();
            },
            clearSelection() { 
                this.selectedSlug = ''; 
                this.searchQuery = ''; 
                this.selectedCity = {};
                this.suggestions = this.getDefaultCities();
                this.closeDropdown(); 
            },
            highlightNext() {
                const maxIndex = Math.min(this.filteredItems().length, 10) - 1;
                this.highlightedIndex = this.highlightedIndex < maxIndex ? this.highlightedIndex + 1 : 0;
            },
            highlightPrevious() {
                const maxIndex = Math.min(this.filteredItems().length, 10) - 1;
                this.highlightedIndex = this.highlightedIndex > 0 ? this.highlightedIndex - 1 : maxIndex;
            },
            selectHighlighted() {
                const activeList = this.filteredItems().slice(0, 10);
                if (this.highlightedIndex >= 0 && activeList[this.highlightedIndex]) {
                    this.selectItem(activeList[this.highlightedIndex]);
                }
            },
            
            getCurrentLocation() {
                if (!navigator.geolocation) {
                    alert('La geolocalización no está disponible en tu navegador');
                    return;
                }
                
                this.loading = true;
                this.isOpen = true;
                
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const { latitude, longitude } = position.coords;
                        
                        fetch(`{{ route('cities.nearby') }}?lat=${latitude}&lng=${longitude}`)
                            .then(res => res.json())
                            .then(data => {
                                if (data.data && data.data.length > 0) {
                                    this.selectItem(data.data[0]);
                                } else {
                                    alert('No se encontraron ciudades cercanas');
                                }
                                this.loading = false;
                            })
                            .catch(err => {
                                console.error('Error:', err);
                                alert('Error al buscar tu ubicación');
                                this.loading = false;
                            });
                    },
                    (error) => {
                        console.error('Error de geolocalización:', error);
                        alert('No pudimos detectar tu ubicación');
                        this.loading = false;
                    }
                );
            },
            
            getDefaultCities() {
                return [
                    { id: 3686110, name: 'Bogotá', countryName: 'Colombia', countryCode: 'CO', adminName1: 'Bogotá' },
                    { id: 3674730, name: 'Medellín', countryName: 'Colombia', countryCode: 'CO', adminName1: 'Antioquia' },
                    { id: 3687238, name: 'Cali', countryName: 'Colombia', countryCode: 'CO', adminName1: 'Valle del Cauca' },
                    { id: 3668740, name: 'Barranquilla', countryName: 'Colombia', countryCode: 'CO', adminName1: 'Atlántico' },
                    { id: 3657050, name: 'Cartagena', countryName: 'Colombia', countryCode: 'CO', adminName1: 'Bolívar' },
                ];
            }
        }));
    });

    function symptomForm() {
        return {
            loading: false,
            placeholders: (@json($symptoms) || []).map(text => 'Ej: ' + text),
            currentIndex: 0,
            init() {
                if (this.placeholders.length === 0) {
                    this.placeholders = ['Ej: Siento que la habitación me da vueltas al acostarme...'];
                }
                setInterval(() => {
                    this.currentIndex = (this.currentIndex + 1) % this.placeholders.length;
                }, 5000);
            }
        }
    }
</script>
