<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('permisos.index') }}" class="text-sm font-semibold text-indigo-700 hover:underline">← Catálogo de permisos</a>
        <h1 class="mt-2 break-words text-2xl font-semibold text-slate-900">{{ $permiso['etiqueta'] }}</h1>
        <p class="break-all font-mono text-sm text-slate-600">{{ $permiso['nombre'] }}</p>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6">
        @if (session('success') || session('info'))
            <p role="status" class="rounded-xl bg-white p-4 text-slate-800 ring-1 ring-slate-200">{{ session('success') ?? session('info') }}</p>
        @endif

        <section aria-labelledby="permiso-alcance" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
            <h2 id="permiso-alcance" class="text-lg font-semibold">Qué habilita</h2>
            <p class="mt-2 font-medium">{{ $permiso['funcion'] }}</p>
            <p class="mt-1 break-words text-slate-700">{{ $permiso['descripcion'] }}</p>
            <p class="mt-3 text-sm text-slate-600">{{ $permiso['restriccion'] }}</p>
            <p class="mt-4 text-sm font-medium">{{ $permiso['activo'] ? 'Activo' : 'Dado de baja' }} · {{ $permiso['sistema'] ? 'Del sistema' : 'Administrable' }}</p>
        </section>

        <section aria-labelledby="permiso-roles" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
            <h2 id="permiso-roles" class="text-lg font-semibold">Roles vigentes ({{ $roles->count() }})</h2>
            <ul class="mt-3 space-y-2">
                @forelse ($roles as $rol)
                    <li><a href="{{ route('roles.show', $rol) }}" class="text-indigo-700 underline">{{ $rol->name }}</a></li>
                @empty
                    <li class="text-slate-600">Sin roles vigentes asociados.</li>
                @endforelse
            </ul>
            @if ($administrable && $roles->isNotEmpty())
                <p class="mt-3 text-sm text-slate-600">Para dar de baja el permiso, retiralo primero de los roles vigentes que lo heredan.</p>
            @endif
        </section>

        @if ($historicos->isNotEmpty())
            <section aria-labelledby="permiso-historia" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
                <h2 id="permiso-historia" class="text-lg font-semibold">Roles históricos</h2>
                <ul class="mt-3 space-y-2 text-slate-700">
                    @foreach ($historicos as $rol)
                        <li>{{ $rol->name }} · Dado de baja</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($administrable)
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('permisos.editar.formulario', $permiso['id']) }}" class="rounded-lg bg-indigo-700 px-4 py-2.5 font-semibold text-white">Editar permiso</a>
                @if ($roles->isEmpty())
                    <a href="{{ route('permisos.baja.formulario', $permiso['id']) }}" class="rounded-lg border border-red-200 bg-white px-4 py-2.5 font-semibold text-red-800">Dar de baja</a>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
