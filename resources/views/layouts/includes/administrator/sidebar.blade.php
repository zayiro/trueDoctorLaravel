@php
    $user = auth()->user();

    $links = [
        [
            'header' => 'Administración Global',        
        ],
        [
            'name' => 'Dashboard',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z"/></svg>',
            'href' => route('administrator.dashboard'),
            'active' => request()->routeIs('administrator.dashboard'),
        ],
        [
            'name' => 'Actividad médicos',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>',
            'href' => route('administrator.activity.index'),
            'active' => request()->routeIs('administrator.activity.*'),
        ],
        [
            'name' => 'Notificaciones',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>',
            'href' => route('notifications.index'),
            'active' => request()->routeIs('notifications.index'),                        
            'badge' => auth()->user()?->unreadNotifications()->count() ?: null,
            'visible' => true,
        ],
        [
            'name' => 'Contáctenos',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>',
            'href' => route('administrator.contact.index'),
            'active' => request()->routeIs('administrator.contact.index'),
            'badge' => rescue(fn () => \App\Models\ContactMessage::where('is_read', false)->count(), 0) ?: null,
        ],
        [
            'name'   => 'Mensajes a médicos',
            'icon'   => \App\Support\Icons::svg('chat', 'w-5 h-5'),
            'href'   => route('administrator.doctor-messages.index'),
            'active' => request()->routeIs('administrator.doctor-messages.*'),
            'badge'  => rescue(fn () => \App\Services\DoctorContacts\DoctorContactModerator::pendingCount(), 0) ?: null,
        ],
        [
            'name' => 'Perfil clínico paciente',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 0 0 0 6.364L12 20.364l7.682-7.682a4.5 4.5 0 0 0-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 0 0-6.364 0Z"/></svg>',
            'href' => route('administrator.patient-profile.index'),
            'active' => request()->routeIs('administrator.patient-profile.*'),
        ],
        [
            'name' => 'Configuraciones',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>',
            'href' => route('administrator.settings.index'),
            'active' => request()->routeIs('administrator.settings.index'), 
        ],
        [
            'name'   => 'Chat de Salud IA',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.076-4.076a1.526 1.526 0 0 1 1.037-.443 48.282 48.282 0 0 0 5.68-.494c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/></svg>',
            'href'   => route('administrator.ai-chat.index'),
            'active' => request()->routeIs('administrator.ai-chat.*'),
        ],
        [
            'name'   => 'Preguntas y respuestas',
            'icon'   => \App\Support\Icons::svg('chat', 'w-5 h-5'),
            'href'   => route('administrator.questions.index'),
            'active' => request()->routeIs('administrator.questions.*'),
        ],
        [
            'name'   => 'SMS de las citas',
            'icon'   => \App\Support\Icons::svg('bell', 'w-5 h-5'),
            'href'   => route('administrator.appointment-sms.index'),
            'active' => request()->routeIs('administrator.appointment-sms.*'),
        ],
        [
            'name'   => 'Ajustes de agenda',
            'icon'   => \App\Support\Icons::svg('clock', 'w-5 h-5'),
            'href'   => route('administrator.booking-settings.index'),
            'active' => request()->routeIs('administrator.booking-settings.*'),
        ],
        [
            'name'   => 'Citas por cerrar',
            'icon'   => \App\Support\Icons::svg('exclamation-triangle', 'w-5 h-5'),
            'href'   => route('administrator.appointments-review.index'),
            'active' => request()->routeIs('administrator.appointments-review.*'),
        ],
        [
            // chatmed-b
            'name'   => 'Chat IA médicos',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.076-4.076a1.526 1.526 0 0 1 1.037-.443 48.282 48.282 0 0 0 5.68-.494c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/></svg>',
            'href'   => route('administrator.doctor-ai.index'),
            'active' => request()->routeIs('administrator.doctor-ai.*'),
        ],
        [
            'name'   => 'Orientación IA',
            'icon'   => \App\Support\Icons::svg('chat', 'w-5 h-5'),
            'href'   => route('administrator.ai-brief.index'),
            'active' => request()->routeIs('administrator.ai-brief.*'),
        ],
        [
            'name'   => 'Liquidaciones',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg>',
            'href'   => route('administrator.payouts.index'),
            'active' => request()->routeIs('administrator.payouts.index'),
        ],
        [
            'name'   => 'Comisiones especiales',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185ZM9.75 9h.008v.008H9.75V9Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm4.125 4.5h.008v.008h-.008V13.5Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>',
            'href'   => route('administrator.commissions.index'),
            'active' => request()->routeIs('administrator.commissions.*'),
        ],
        [
            'name' => 'Accesos a fichas',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>',
            'href' => route('administrator.access-log.index'),
            'active' => request()->routeIs('administrator.access-log.*'),
            'visible' => true,
        ],
        [
            'name' => 'Reembolsos de planes',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg>',
            'href' => route('administrator.plan-refunds.index'),
            'active' => request()->routeIs('administrator.plan-refunds.*'),
            'visible' => true,
        ],
        [
            'name'   => 'Reembolsos',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/></svg>',
            'href'   => route('administrator.refunds.index'),
            'active' => request()->routeIs('administrator.refunds.*'),
            'badge'  => rescue(fn () => \App\Models\PaymentRefund::where('status', 'pending')->count(), 0) ?: null,
        ],
        [
            'name' => 'Directorio de Usuarios',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766A4.125 4.125 0 0 1 8.624 16.5c1.472 0 2.812.493 3.884 1.32M15 11.25a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6.5 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>',
            'href' => route('administrator.users.index'),
            'active' => request()->routeIs('administrator.users.*'),
        ],
        [
            'name'   => 'Solicitudes de eliminación',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>',
            'href'   => rescue(fn () => route('administrator.deletion.index'), '#'),
            'active' => request()->routeIs('administrator.deletion.*'),
            'badge'  => rescue(fn () => \App\Models\AccountDeletionRequest::where('status', 'pending')->count(), 0) ?: null,
        ],
        [
            'name' => 'Aprobaciones',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z"/></svg>',
            'href' => route('administrator.validation.index'),
            'active' => request()->routeIs('administrator.validation.*'),
            // Pendientes = cuentas de médicos/clínicas esperando validación (misma regla que el centro de validación) + verificaciones ReTHUS solicitadas.
            'badge'  => rescue(function () {
                $cuentas = \App\Models\User::whereIn('role', ['doctor', 'clinic'])->where(function ($q) {
                    $q->where(function ($d) {
                        $d->where('role', 'doctor')->whereHas('doctor', fn ($p) => $p->whereIn('validation_status', ['pending_validation', 'missing']));
                    })->orWhere(function ($c) {
                        $c->where('role', 'clinic')->whereHas('clinic', fn ($p) => $p->whereIn('validation_status', ['pending_validation', 'missing']));
                    });
                })->count();
                return $cuentas + \App\Models\Doctor::where('rethus_status', 'requested')->count();
            }, 0) ?: null,
        ],
        [
            'name'   => 'Reseñas reportadas',
            'icon'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5"/></svg>',
            'href'   => route('administrator.review-reports.index'),
            'active' => request()->routeIs('administrator.review-reports.*'),
            'badge'  => rescue(fn () => \App\Models\ReviewReport::pendingReviewsCount(), 0) ?: null,
        ],
        [
            'name' => 'Limpiar caché',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0 0 21 17.25l-5.83-5.83m-3.75 3.75c-.139-.139-.21-.318-.21-.497v-2.25c0-.179.071-.358.21-.497l3.75-3.75c.139-.139.318-.21.497-.21h2.25c.179 0 .358.071.497.21l3.75 3.75c.139.139.21.318.21.497v2.25c0 .179-.071.358-.21.497l-3.75 3.75a.749.749 0 0 1-1.06 0l-3.75-3.75ZM3 16.5V19.5A1.5 1.5 0 0 0 4.5 21h3m-6-4.5V4.5A1.5 1.5 0 0 1 3 3h18a1.5 1.5 0 0 1 1.5 1.5V9M3 16.5h4.5m4.5-12h3M4.5 7.5h15"/></svg>',
            'href' => route('administrator.clearcache.index'),
            'active' => request()->routeIs('administrator.clearcache.*'),
        ],
        [
            'name' => 'Generar sitemap',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15a4.5 4.5 0 0 0 4.5 4.5H18a3.75 3.75 0 0 0 1.332-7.257 3 3 0 0 0-3.758-3.848 5.25 5.25 0 0 0-10.233 2.33A4.502 4.502 0 0 0 2.25 15Z"/></svg>',
            'href' => route('seo.sitemap'),
            'active' => request()->routeIs('seo.sitemap'),
        ],
        [
            'name' => 'Examenes Médicos',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15a4.5 4.5 0 0 0 4.5 4.5H18a3.75 3.75 0 0 0 1.332-7.257 3 3 0 0 0-3.758-3.848 5.25 5.25 0 0 0-10.233 2.33A4.502 4.502 0 0 0 2.25 15Z"/></svg>',
            'href' => route('administrator.exams.index'),
            'active' => request()->routeIs('administrator.exams.index'),
        ],
        [
            'name' => 'Análisis de piel',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z"/></svg>',
            'href' => route('administrator.skin-analyses.index'),
            'active' => request()->routeIs('administrator.skin-analyses.*'),
        ],
        [
            'name' => 'SEO síntomas',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/></svg>',
            'href' => route('administrator.symptoms.index'),
            'active' => request()->routeIs('administrator.symptoms.*'),
        ],
        [
            'name' => 'Google Analytics',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>',
            'href' => route('administrator.analytics.index'),
            'active' => request()->routeIs('administrator.analytics.index'),
        ],
        [
            'name' => 'Códigos de Promoción',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-3.75-3.75h.008v.008h-.008V14.25Zm0 3h.008v.008h-.008V17.25Zm0-6h.008v.008h-.008V11.25Zm0-3h.008v.008h-.008V8.25Zm-3 3h.008v.008h-.008V11.25Zm0 3h.008v.008h-.008V14.25Zm0 3h.008v.008h-.008V17.25Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm11.25-3.75H8.25v7.5h5.25v-7.5Z" /></svg>',
            'href' => route('administrator.promo-codes.index'),
            'active' => request()->routeIs('administrator.promo-codes.*'),
        ],
        [
            'name' => 'Planes',
            'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',
            'href' => route('administrator.plans.index'),
            'active' => request()->routeIs('administrator.plans.*'),
        ],
    ];

    $userRole = match ($user->role) {
        'admin' => 'Administrador',
        'doctor' => 'Especialista',
        'clinic' => 'Clínica',
        'patient' => 'Paciente',
    };
@endphp

<aside id="top-bar-sidebar" class="fixed top-0 left-0 z-40 w-64 h-screen pt-20 transition-transform -translate-x-full bg-slate-50 border-r border-slate-200 sm:translate-x-0 dark:bg-slate-900 dark:border-slate-800" aria-label="Sidebar">
    <!-- CORRECCIÓN CRÍTICA: Contenedor en bloque puro con scroll vertical aislado e inalterable -->
    <div class="h-full px-4 pb-12 overflow-hidden bg-slate-50 dark:bg-slate-900 block">
        
        <!-- Identificación del Socio Comercial (Doctor/Clínica) --> 
        @if($user)
            <div class="pb-4 mb-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div class="flex items-center space-x-3 truncate">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm shrink-0">
                        {{ substr($user->name, 0, 2) }}
                    </div>
                    <div class="truncate">
                        <p class="text-xs font-black text-slate-800 dark:text-slate-200 truncate max-w-[145px]">
                            {{ $user->name }}
                        </p>
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mt-0.5">
                            {{ $userRole }}
                        </p>
                        <p class="text-[10px] font-bold text-indigo-400 tracking-wider mt-0.5">
                            {{ $user->email }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Identidad del Sistema Central (Se mantiene arriba fijo) -->
        <div class="flex items-center ps-2 mb-6 survival-header-2">
            <span class="self-center text-xl font-bold tracking-tight text-slate-800 dark:text-white">
                open<span class="text-blue-600 dark:text-blue-400">doctor</span>
            </span>
            <span class="bg-indigo-600 text-white text-[10px] font-extrabold px-2 py-0.5 rounded ml-2 shadow-sm uppercase tracking-wider">
                ADMIN
            </span>
        </div>

        <!-- Listado de Enlaces Core: AQUÍ SE APLICA EL SCROLL INDEPENDIENTE -->
        <!-- Se añade 'flex-1', 'overflow-y-auto' y clases para ocultar o estilizar la barra si lo deseas -->
        <ul class="space-y-1.5 font-medium flex-1 overflow-y-auto pr-1 scrollbar-thin" style="height: 60dvh; overflow-y: auto;">
            @foreach ($links as $link)
                <li>
                    @isset($link['header'])
                        <div class="px-2 pt-4 pb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                            {{ $link['header'] }}
                        </div>
                    @else
                        @isset($link['submenu'])
                            <div x-data="{ open: {{ $link['active'] ? 'true' : 'false' }} }">
                                <button @click="open = !open" type="button" class="flex items-center justify-between w-full p-2.5 text-sm font-semibold rounded-lg transition-all duration-150 group {{ $link['active'] ? 'bg-blue-50 text-blue-700 border-l-4 border-blue-600 dark:bg-slate-800 dark:text-blue-400' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                                    <div class="flex items-center">
                                        <span class="{{ $link['active'] ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-600' }} transition-colors duration-150">
                                            {!! $link['icon'] !!}
                                        </span>
                                        <span class="ms-3 text-left">{{ $link['name'] }}</span>
                                    </div>
                                    <svg :class="open ? 'rotate-180 text-blue-600' : ''" class="w-4 h-4 text-slate-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <ul x-show="open" x-collapse class="py-1.5 space-y-1 pl-6">
                                    @foreach ($link['submenu'] as $item)
                                        <li>
                                            <a href="{{ $item['href'] }}" class="block p-2 text-sm font-medium rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-slate-800 transition-colors duration-150">
                                                {{ $item['name'] }}
                                            </a>
                                        </li>                            
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <a href="{{ $link['href'] }}" class="flex items-center p-2.5 text-sm font-medium rounded-lg transition-all duration-150 group {{ $link['active'] ? 'bg-blue-50 text-blue-700 font-semibold border-l-4 border-blue-600 dark:bg-slate-800 dark:text-blue-400 dark:border-blue-500' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                                <span class="{{ $link['active'] ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-600' }} transition-colors duration-150">
                                    {!! $link['icon'] !!}
                                </span>
                                <span class="ms-3">{{ $link['name'] }}</span>

                                <!-- Burbuja de notificación condicional -->
                                @if(isset($link['badge']) && $link['badge'] > 0)
                                    <span class="inline-flex items-center justify-center h-5 min-w-[20px] px-1.5 text-[11px] font-bold leading-none text-white bg-red-500 rounded-full">
                                        {{ $link['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endisset
                    @endisset
                </li>            
            @endforeach
        </ul>        
    </div>
</aside>
