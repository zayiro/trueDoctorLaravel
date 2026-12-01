<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Solicitudes de eliminación de cuenta</h2>
    </x-slot>

    <div class="py-8 px-4 sm:px-6 lg:px-8">
        @include('administrator.deletion-requests._table', ['pending' => $pending, 'history' => $history])
    </div>
</x-admin-layout>
