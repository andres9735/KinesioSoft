<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-slate-900">No se confirmó el permiso</h1>
    </x-slot>
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <p role="alert" data-permiso-error="{{ $mensaje }}" class="rounded-xl bg-red-50 p-4 text-red-800">{{ $mensaje }}</p>
        <a href="{{ route('permisos.index') }}" class="mt-4 inline-block text-indigo-700 underline">Volver al catálogo</a>
    </div>
</x-app-layout>
