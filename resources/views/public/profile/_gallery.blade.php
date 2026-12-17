{{-- galeria-video: fotos y videos de la ficha del médico --}}
{{-- SECCIÓN DE GALERÍA INTERACTIVA --}}
                @if($doctor->gallery && $doctor->gallery->isNotEmpty())
                    @php
                        $galleryItems = $doctor->gallery->map(fn ($g) => [
                            'url'     => \Storage::url($g->path),
                            'video'   => $g->isVideo(),
                            'caption' => (string) ($g->caption ?? ''),
                        ])->values()->all();
                    @endphp

                    <div class="space-y-3"
                        x-data="{
                            isOpen: false,
                            currentIndex: 0,
                            items: @js($galleryItems),
                            next() { this.currentIndex = (this.currentIndex + 1) % this.items.length },
                            prev() { this.currentIndex = (this.currentIndex - 1 + this.items.length) % this.items.length }
                        }"
                        @keydown.window.escape="isOpen = false"
                        @keydown.window.arrow-right="if(isOpen) next()"
                        @keydown.window.arrow-left="if(isOpen) prev()">

                        <h2 class="text-md font-bold text-sky-600 uppercase tracking-wider mb-2">Instalaciones y Consultorio</h2>

                        <div class="grid grid-cols-3 gap-3">
                            @foreach($doctor->gallery->take(3) as $index => $image)
                                <div class="relative aspect-video rounded-xl overflow-hidden border border-slate-200/60 bg-slate-100 cursor-pointer group shadow-xs hover:border-sky-500 transition-all duration-200"
                                    @click="isOpen = true; currentIndex = {{ $index }}">
                                    @if($image->isVideo())
                                        <video src="{{ \Storage::url($image->path) }}#t=0.1" preload="metadata" muted playsinline
                                            aria-label="Video {{ $index + 1 }} de {{ $doctor->user->name }}"
                                            class="w-full h-full object-cover"></video>
                                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                            <span class="bg-black/40 text-white rounded-full flex items-center justify-center" style="width:2.5rem;height:2.5rem;">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                            </span>
                                        </div>
                                    @else
                                        <img src="{{ \Storage::url($image->path) }}" width="640" height="360"
                                            alt="Instalación {{ $index + 1 }} de {{ $doctor->user->name }}"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                            loading="lazy">
                                    @endif

                                    @if($index === 2 && $doctor->gallery->count() > 3)
                                        <div class="absolute inset-0 bg-slate-900/60 flex items-center justify-center text-white text-xs font-bold font-mono tracking-wide backdrop-blur-xs">
                                            +{{ $doctor->gallery->count() - 3 }} más
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- VENTANA POPUP FLOTANTE (LIGHTBOX) -->
                        <div class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/90 p-4 drop-shadow-2xl backdrop-blur-md"
                            x-show="isOpen"
                            @click.self="isOpen = false"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            x-cloak>

                            <button type="button" @click="isOpen = false"
                                    class="absolute top-4 right-4 text-white/80 hover:text-white p-2 rounded-xl bg-white/10 hover:bg-white/20 transition-all focus:outline-none z-50">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>

                            <div class="relative max-w-4xl max-h-[85vh] flex items-center justify-center">
                                <button type="button" @click="prev()" x-show="items.length > 1"
                                        class="absolute left-4 bg-white/10 hover:bg-white/20 text-white p-3 rounded-xl transition-all focus:outline-none z-40 select-none">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                    </svg>
                                </button>

                                {{-- Video: al cerrar o pasar a otro archivo se destruye el reproductor y se detiene --}}
                                <template x-if="isOpen && items[currentIndex].video">
                                    <video :src="items[currentIndex].url" controls autoplay playsinline
                                        class="max-w-full max-h-[80vh] rounded-2xl shadow-2xl bg-black"></video>
                                </template>
                                <template x-if="isOpen && !items[currentIndex].video">
                                    <img :src="items[currentIndex].url"
                                        class="max-w-full max-h-[80vh] rounded-2xl object-contain shadow-2xl select-none"
                                        :alt="items[currentIndex].caption || 'Galería de instalaciones ampliada'">
                                </template>

                                <button type="button" @click="next()" x-show="items.length > 1"
                                        class="absolute right-4 bg-white/10 hover:bg-white/20 text-white p-3 rounded-xl transition-all focus:outline-none z-40 select-none">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                </button>
                            </div>

                            <div class="absolute bottom-4 bg-white/10 backdrop-blur-md px-4 py-1.5 rounded-full text-white text-xs font-medium tracking-wide">
                                <span x-text="currentIndex + 1"></span> / <span x-text="items.length"></span>
                            </div>
                        </div>
                    </div>
                @endif
