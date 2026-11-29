{{-- Bloque conservado tal cual de la ficha anterior (Fase B). --}}
{{-- SECCIÓN DE GALERÍA DE IMÁGENES INTERACTIVA --}}
                @if($doctor->gallery && $doctor->gallery->isNotEmpty())
                    @php
                        $galleryImages = $doctor->gallery->map(fn($img) => \Storage::url($img->path))->toArray();
                    @endphp

                    <div class="space-y-3" 
                        x-data="{ 
                            isOpen: false, 
                            currentIndex: 0, 
                            images: {{ json_encode($galleryImages) }},
                            next() { this.currentIndex = (this.currentIndex + 1) % this.images.length },
                            prev() { this.currentIndex = (this.currentIndex - 1 + this.images.length) % this.images.length }
                        }"
                        @keydown.window.escape="isOpen = false"
                        @keydown.window.arrow-right="if(isOpen) next()"
                        @keydown.window.arrow-left="if(isOpen) prev()">
                        
                        <h2 class="text-md font-bold text-sky-600 uppercase tracking-wider mb-2">Instalaciones y Consultorio</h2>
                        
                        <div class="grid grid-cols-3 gap-3">
                            @foreach($doctor->gallery->take(3) as $index => $image)
                                <div class="relative aspect-video rounded-xl overflow-hidden border border-slate-200/60 bg-slate-100 cursor-pointer group shadow-xs hover:border-sky-500 transition-all duration-200"
                                    @click="isOpen = true; currentIndex = {{ $index }}">
                                    <img src="{{ \Storage::url($image->path) }}" 
                                        alt="Instalación {{ $index + 1 }} de {{ $doctor->user->name }}" 
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                        loading="lazy">
                                    
                                    @if($index === 2 && $doctor->gallery->count() > 3)
                                        <div class="absolute inset-0 bg-slate-900/60 flex items-center justify-center text-white text-xs font-bold font-mono tracking-wide backdrop-blur-xs">
                                            +{{ $doctor->gallery->count() - 3 }} fotos
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- VENTANA POPUP FLOTANTE (LIGHTBOX) -->
                        <div class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/90 p-4 drop-shadow-2xl backdrop-blur-md"
                            x-show="isOpen" 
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

                            <div class="relative max-w-4xl max-h-[85vh] flex items-center justify-center" @click.away="isOpen = false">
                                <button type="button" @click="prev()" x-show="images.length > 1"
                                        class="absolute left-4 bg-white/10 hover:bg-white/20 text-white p-3 rounded-xl transition-all focus:outline-none z-40 select-none">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                    </svg>
                                </button>

                                <img :src="images[currentIndex]" 
                                    class="max-w-full max-h-[80vh] rounded-2xl object-contain shadow-2xl select-none"
                                    alt="Galería de instalaciones ampliada"
                                    loading="lazy">

                                <button type="button" @click="next()" x-show="images.length > 1"
                                        class="absolute right-4 bg-white/10 hover:bg-white/20 text-white p-3 rounded-xl transition-all focus:outline-none z-40 select-none">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                </button>
                            </div>

                            <div class="absolute bottom-4 bg-white/10 backdrop-blur-md px-4 py-1.5 rounded-full text-white text-xs font-medium tracking-wide">
                                <span x-text="currentIndex + 1"></span> / <span x-text="images.length"></span>
                            </div>
                        </div>
                    </div>
                @endif
