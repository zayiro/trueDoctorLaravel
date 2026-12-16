{{-- Bloque conservado tal cual de la ficha anterior (Fase B). --}}
{{-- Formulario de Contacto Dinámico con Alpine.js Fetch --}}
                <div class="text-md text-gray-600">                                
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-8 mt-5"
                        x-data="{ 
                            nameText: '',
                            emailText: '',
                            phoneText: '',
                            messageText: '',
                            isSubmitting: false,
                            isSuccess: false,
                            errorMessage: '',
                            
                            async submitForm() {
                                this.isSubmitting = true;
                                this.errorMessage = '';
                                try {
                                    const response = await fetch('/partner-profile/contact', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=&quot;csrf-token&quot;]').getAttribute('content')
                                        },
                                        body: JSON.stringify({
                                            doctor_id: '{{ $doctor->id }}',
                                            client_name: this.nameText,
                                            client_email: this.emailText,
                                            client_phone: this.phoneText,
                                            message_content: this.messageText
                                        })
                                    });

                                    const data = await response.json().catch(() => ({}));

                                    if (response.status === 422) {
                                        const firstError = Object.values(data.errors ?? {})[0];
                                        throw new Error(firstError ? firstError[0] : 'Revisa los datos del formulario.');
                                    }
                                    if (response.status === 429) {
                                        throw new Error('Demasiados intentos. Espera un momento e inténtalo de nuevo.');
                                    }
                                    if (!response.ok) {
                                        throw new Error(data.message || 'Hubo un problema al enviar el mensaje.');
                                    }

                                    this.isSuccess = true;
                                    this.nameText = '';
                                    this.emailText = '';
                                    this.phoneText = '';
                                    this.messageText = '';
                                } catch (error) {
                                    this.errorMessage = error.message;
                                } finally {
                                    this.isSubmitting = false;
                                }
                            }
                        }">

                        <!-- PANTALLA DE ÉXITO -->
                        <div x-show="isSuccess" x-cloak class="text-center py-8 space-y-4">
                            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-emerald-100 text-emerald-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-bold text-slate-900">¡Mensaje enviado con éxito!</h3>
                            <p class="text-sm text-slate-500 max-w-xs mx-auto">
                                Recibimos tu mensaje. Lo revisamos y se lo enviamos al especialista; si responde, lo hará a tu correo.
                            </p>
                            <button type="button" @click="isSuccess = false" class="text-xs font-semibold text-sky-600 hover:text-sky-700 underline">
                                Enviar otro mensaje
                            </button>
                        </div>
                        <!-- CUERPO DEL FORMULARIO -->
                        <div x-show="!isSuccess">
                            <div class="mb-6">
                                <h2 class="text-lg font-bold text-slate-900 leading-tight">
                                    Contactar con {{ $doctor->gender === 'female' ? 'Dra. ' : 'Dr. ' }}{{ $doctor->user->name }}
                                </h2>
                                <p class="text-sm text-slate-500 mt-1">Déjale un mensaje y se pondrá en contacto contigo.</p>
                            </div>

                            <form @submit.prevent="submitForm()" class="space-y-4">
                                <div x-show="errorMessage" x-cloak class="p-3 bg-rose-50 border border-rose-100 text-rose-700 text-xs rounded-xl" x-text="errorMessage"></div>

                                <div>
                                    <label for="client_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        Nombre completo
                                    </label>
                                    <input type="text" id="client_name" x-model="nameText" placeholder="Ej. Ana García" required :disabled="isSubmitting"
                                        class="w-full bg-slate-50/50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent focus:bg-white transition-all placeholder:text-slate-400 disabled:opacity-50 disabled:cursor-not-allowed">
                                </div>

                                <div>
                                    <label for="client_email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                        Correo electrónico
                                    </label>
                                    <input type="email" id="client_email" x-model="emailText" placeholder="tu@correo.com" required :disabled="isSubmitting"
                                        class="w-full bg-slate-50/50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent focus:bg-white transition-all placeholder:text-slate-400 disabled:opacity-50 disabled:cursor-not-allowed">
                                </div>

                                <div>
                                    <label for="client_phone" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.83a1 1 0 01.9.553l2 4a1 1 0 01-.145 1.055L17 14l-2 2a11.042 11.042 0 01-5.5-5.5l2-2 2.943-2.943a1 1 0 011.055-.145l4 2a1 1 0 01.553.9v.583a2 2 0 01-2 2H3z"/></svg>
                                        Teléfono <span class="text-slate-400 font-normal lowercase">(opcional)</span>
                                    </label>
                                    <input type="tel" id="client_phone" x-model="phoneText" placeholder="+57 300 000 000" :disabled="isSubmitting"
                                        class="w-full bg-slate-50/50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent focus:bg-white transition-all placeholder:text-slate-400 disabled:opacity-50 disabled:cursor-not-allowed">
                                </div>
                                <div>
                                    <label for="message_content" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                        Mensaje
                                    </label>
                                    <textarea id="message_content" x-model="messageText" maxlength="1000" rows="4" required :disabled="isSubmitting"
                                            placeholder="Cuéntale brevemente el motivo de consulta o tus necesidades..."
                                            class="w-full bg-slate-50/50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent focus:bg-white transition-all placeholder:text-slate-400 resize-none disabled:opacity-50 disabled:cursor-not-allowed"></textarea>
                                    <div class="text-right text-slate-400 text-xs mt-1">
                                        <span x-text="messageText.length"></span>/1000
                                    </div>
                                </div>

                                <div class="pt-2">
                                    <button type="submit" :disabled="isSubmitting"
                                            class="group w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-4 px-6 rounded-xl transition-all duration-200 shadow-md shadow-blue-600/15 flex items-center justify-center gap-2 text-base transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                                        <svg x-show="isSubmitting" x-cloak class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.001 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span x-text="isSubmitting ? 'Procesando...' : 'Enviar mensaje'"></span>
                                        <svg x-show="!isSubmitting" class="w-4 h-4 text-blue-200 group-hover:text-white group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </button>
                                </div>

                                {{-- REVISAR CON ABOGADO: aviso de revisión previa del mensaje y de no escribir datos clínicos en este formulario --}}
                                <p class="text-center text-slate-500 text-xs mt-4 leading-normal">
                                    Revisamos cada mensaje antes de enviarlo al profesional. No escribas datos clínicos ni urgencias en este formulario.
                                </p>
                            </form>
                        </div>
                    </div>                    
                </div>
