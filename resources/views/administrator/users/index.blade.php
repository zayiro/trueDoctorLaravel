@php
$breadcrumbs = [
    [
        'name' => 'Dashboard',
        'href' => route('administrator.dashboard'),
    ],
    [
        'name' => 'Gestión de Usuarios',
    ]
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="px-4 py-8 space-y-6">
        
        <!-- Encabezado de Control -->
        <div class="border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Directorio Operativo de Usuarios</h1>
            <p class="text-sm text-slate-500 mt-1">Busca, administra, activa o recupera accesos de usuarios ante cualquier reporte técnico urgente.</p>
            <div class="my-3 flex flex-wrap gap-2">
                <a href="{{ route('administrator.messages.create') }}" class="py-2 px-3 text-xs font-semibold rounded-lg bg-white text-indigo-700 border border-indigo-200 hover:bg-indigo-50 transition inline-flex items-center gap-2"><x-ui-icon name="bell" class="h-4 w-4" /> Aviso a un grupo</a>
                <a href="{{ route('administrator.messages.index') }}" class="py-2 px-3 text-xs font-semibold rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition">Avisos enviados</a>
            </div>
            <!-- Botón de Registro Rápido de Staff -->
            <div class="my-3">
                <a href="{{ route('administrator.users.createAdmin') }}" class="py-2 px-3 text-xs font-semibold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition">
                    + Nuevo Admin
                </a>
            </div>
        </div>

        <!-- Alertas de Sistema -->
        @if (session('success'))
            <div class="p-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 border border-emerald-200 shadow-sm">
                <span class="font-semibold">Éxito:</span> {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200 shadow-sm">
                <span class="font-semibold">Error:</span> {{ session('error') }}
            </div>
        @endif

        <!-- Formulario Integrado de Búsqueda -->
        <form action="{{ route('administrator.users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="sm:col-span-2">
                <label for="search" class="sr-only">Buscar usuario</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Buscar por nombre o correo electrónico..." class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5">
            </div>
            <div>
                <label for="role" class="sr-only">Filtrar por Rol</label>
                <select name="role" id="role" onchange="this.form.submit()" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5">
                    <option value="">Todos los Roles</option>
                    <option value="doctor" {{ request('role') === 'doctor' ? 'selected' : '' }}>Médicos</option>
                    <option value="clinic" {{ request('role') === 'clinic' ? 'selected' : '' }}>Clínicas</option>
                    <option value="patient" {{ request('role') === 'patient' ? 'selected' : '' }}>Pacientes</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administradores</option>
                </select>
            </div>
        </form>
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase tracking-wider">
                            <th class="p-4">Usuario / Correo</th>
                            <th class="p-4">Rol del Ecosistema</th>
                            <th class="p-4">Estado Acceso</th>
                            <th class="p-4 text-right">Acciones de Soporte</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                        @forelse ($users as $item)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                
                                <!-- Información del Usuario -->
                                <td class="p-4">
                                    @php $profileOwner = $item->role === 'doctor' ? $item->doctor : ($item->role === 'clinic' ? $item->clinic : null); @endphp
                                    <div class="font-semibold text-slate-900">
                                        @if ($profileOwner && $profileOwner->slug)
                                            <a data-profile-link href="{{ route('partner.profile.show', ['slug' => $profileOwner->slug]) }}" target="_blank" rel="noopener" title="Ver perfil público" class="inline-flex items-center gap-1 hover:text-blue-600 hover:underline">
                                                {{ $item->name }}
                                                <svg data-profile-icon class="w-4 h-4" style="color:#2563eb" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M10.5 6H7.5A1.5 1.5 0 006 7.5v9A1.5 1.5 0 007.5 18h9a1.5 1.5 0 001.5-1.5v-3"/></svg>
                                            </a>
                                        @else
                                            {{ $item->name }}
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-400 mt-0.5">{{ $item->email }}</div>
                                    <div class="text-[10px] text-slate-400 mt-1">ID Cuenta: #{{ $item->id }}</div>
                                </td>
                                
                                <!-- Rol Visual -->
                                <td class="p-4">
                                    @php
                                        $roleBadge = [
                                            'doctor'  => 'bg-blue-50 text-blue-700 border-blue-100',
                                            'clinic'  => 'bg-purple-50 text-purple-700 border-purple-100',
                                            'patient' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                            'admin'   => 'bg-amber-50 text-amber-700 border-amber-100',
                                        ][$item->role] ?? 'bg-slate-50 text-slate-700 border-slate-100';
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $roleBadge }} uppercase tracking-wider">
                                        @switch($item->role)
                                            @case('patient')
                                                <span>Paciente</span>
                                                @break

                                            @case('doctor')
                                                <span>Doctor</span>
                                                @break

                                            @case('clinic')
                                                <span>Centro Médico</span>
                                                @break

                                            @case('admin')
                                                <span>Administrador</span>
                                                @break

                                            @default
                                                <span>Usuario</span>
                                        @endswitch

                                    </span>
                                    @if(isset($planNames[$item->id]) || isset($courtesyOffers[$item->id]))
                                        <div class="text-[10px] text-slate-400 mt-1">Plan: {{ $planNames[$item->id] ?? 'sin plan' }}@if(isset($courtesyActive[$item->id])) · cortesía @endif</div>
                                    @endif
                                </td>
                                <!-- Estado Operativo -->
                                <td class="p-4">
                                    @php
                                        // Resolver estado dinámico según el rol
                                        $profileActive = null;
                                        if ($item->role === 'doctor') {
                                            $profileActive = $item->doctor?->active;
                                        } elseif ($item->role === 'clinic') {
                                            $profileActive = $item->clinic?->active;
                                        } elseif ($item->role === 'patient') {
                                            $profileActive = $item->patient?->active;
                                        }
                                    @endphp
                                    
                                    @if($profileActive)
                                        <span class="inline-flex items-center text-xs font-semibold text-emerald-600 gap-1">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Activo / Visible
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-xs font-semibold text-red-600 gap-1">
                                            <span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span> Restringido / Oculto
                                        </span>
                                    @endif
                                </td>

                                <!-- Botones de Control Directo -->
                                <td class="p-4 text-right align-middle">
                                    <div class="inline-flex items-center justify-end gap-x-2">
                                        
                                        <!-- Acceso directo a la comisión especial (solo médicos y clínicas) -->
                                        @if(in_array($item->role, ['doctor', 'clinic'], true))
                                            <a href="{{ route('administrator.commissions.index', ['type' => $item->role, 'q' => $item->email]) }}" class="py-1.5 px-3 text-xs font-semibold rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition" title="Porcentaje de comisión de este usuario{{ isset($rates[$item->id]) ? ' — virtual '.$rates[$item->id]['virtual'].'%, presencial '.$rates[$item->id]['presential'].'%'.($rates[$item->id]['special'] ? ' (especial)' : '') : '' }}"><span class="block leading-tight">% Comisión</span>@if(isset($rates[$item->id]))<span class="block text-[10px] font-medium leading-tight {{ $rates[$item->id]['special'] ? 'text-indigo-600' : 'text-slate-400' }}">V {{ $rates[$item->id]['virtual'] }}% · P {{ $rates[$item->id]['presential'] }}%{{ $rates[$item->id]['special'] ? ' ★' : '' }}</span>@endif</a>
                                        @endif

                                        <!-- Subir de plan sin costo (cortesía): solo médicos/clínicas en plan gratuito -->
                                        @if(isset($courtesyOffers[$item->id]))
                                            <a href="{{ route('administrator.users.courtesy.create', $item) }}" class="py-1.5 px-3 text-xs font-semibold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition" title="Regalar el {{ $courtesyOffers[$item->id]->name }} por {{ $courtesyOffers[$item->id]->durationLabel() }}">Subir a {{ $courtesyOffers[$item->id]->name }}</a>
                                        @endif

                                        <!-- Quitar una cortesía vigente (vuelve al plan gratuito) -->
                                        @if(isset($courtesyActive[$item->id]) && !isset($courtesyOffers[$item->id]))
                                            <a href="{{ route('administrator.users.courtesy.revoke', $item) }}" class="py-1.5 px-3 text-xs font-semibold rounded-lg bg-white text-red-600 border border-red-200 hover:bg-red-50 transition" title="Retirar el plan regalado">Quitar cortesía</a>
                                        @endif

                                        <!-- Enviar aviso (correo + notificación en su cuenta) -->
                                        <button type="button" x-data x-on:click="$dispatch('open-user-message', { action: @js(route('administrator.users.message', $item)), name: @js($item->name) })" class="p-1.5 rounded-lg bg-white text-indigo-600 border border-slate-200 hover:bg-slate-50 transition" title="Enviar aviso por correo y notificación" aria-label="Enviar aviso a {{ $item->name }}">
                                            <x-ui-icon name="bell" class="h-4 w-4" />
                                        </button>

                                        <!-- Switch de Estado (Activar/Desactivar) -->
                                        <form action="{{ route('administrator.users.toggle', $item) }}" method="POST" onsubmit="return confirm('¿Deseas alterar el estado de acceso de este usuario en producción?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="py-1.5 px-3 text-xs font-semibold rounded-lg {{ $profileActive ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700' }} transition">
                                                {{ $profileActive ? 'Suspender' : 'Activar' }}
                                            </button>
                                        </form>

                                        <!-- Envío de Enlace de Contraseña -->
                                        <form action="{{ route('administrator.users.reset', $item) }}" method="POST" onsubmit="return confirm('¿Enviar correo de recuperación de contraseña a este usuario?');">
                                            @csrf
                                            <button type="submit" class="p-1.5 text-xs font-semibold rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition" title="Restablecer Contraseña">
                                                🔑 Reestablecer
                                            </button>
                                        </form>

                                        <!-- Eliminar usuario -->
                                        <form action="{{ route('administrator.users.destroy', $item) }}" method="POST"
                                            onsubmit="return confirm('¿Estás seguro? Esta acción eliminará al usuario y todos sus datos. Es irreversible.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-xs bg-red-600 hover:bg-red-700 text-white font-semibold px-3 py-2 rounded-lg shadow-sm transition">
                                                Eliminar usuario
                                            </button>
                                        </form>

                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-12 text-center bg-slate-50/30">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-slate-100 text-slate-400 rounded-full mt-3 mb-3 text-xl">🔍</div>
                                    <div class="text-sm font-semibold text-slate-900">Sin coincidencias</div>
                                    <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto mb-3">No se encontraron usuarios activos que coincidan con los parámetros ingresados.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Paginación con soporte Query String -->
        @if($users->hasPages())
            <div class="mt-4">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@include('administrator.users._message-modal')
</x-admin-layout>
