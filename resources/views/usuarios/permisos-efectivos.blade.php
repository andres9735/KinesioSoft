<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-gray-800">Permisos efectivos</h1>
        <p class="mt-1 text-slate-700">Cuenta de {{ $usuario->name }} {{ $usuario->apellido }}</p>
    </x-slot>
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8">
        @php
            [$heredados, $incompatibles] = $permisos->partition('compatible');
        @endphp

        <div class="grid items-start gap-5 lg:grid-cols-5">
            <section aria-labelledby="heredados-titulo" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-3">
                <h2 id="heredados-titulo" class="text-lg font-semibold">Permisos heredados del rol</h2>
                @if ($rol)
                    <p class="text-sm text-slate-700">
                        Rol fuente: <a class="text-indigo-700 underline" href="{{ route('roles.show', $rol->id) }}">{{ $rol->name }}</a> · {{ $rol->canonical_code ? 'Canónico' : 'Personalizado' }}
                    </p>
                    @if ($heredados->isNotEmpty())
                        <ul class="divide-y divide-slate-200">
                            @foreach ($heredados as $permiso)
                                <li class="space-y-1 break-words py-3">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <strong>{{ $permiso['etiqueta'] }}</strong>
                                        <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-900">Fuente: {{ $rol->name }}.</span>
                                    </div>
                                    <code class="block break-all text-xs text-slate-700">{{ $permiso['nombre'] }}</code>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="rounded-lg bg-slate-50 p-3">El rol asignado no tiene permisos funcionales heredados.</p>
                    @endif
                @else
                    <p class="rounded-lg bg-slate-50 p-3">Herencia sin determinar.</p>
                @endif
            </section>

            <div class="space-y-5 lg:col-span-2">
                <section aria-labelledby="condiciones-titulo" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 id="condiciones-titulo" class="text-lg font-semibold">Condiciones de uso</h2>
                    <p class="text-sm text-slate-700">Condiciones conocidas de la cuenta y el perfil.</p>
                    <ul class="space-y-2">
                        @foreach ($condiciones as $condicion)<li>{{ $condicion }}</li>@endforeach
                    </ul>
                    @unless ($usuario->activo)
                        <p class="rounded-lg bg-amber-50 p-3 text-amber-950">La cuenta está inactiva y tiene restringido el ejercicio de sus permisos.</p>
                    @endunless
                    @if ($rol?->name === 'kinesiologo')
                        <p class="text-sm text-slate-700">El acceso clínico requiere habilitación profesional y autorización sobre el turno y el paciente.</p>
                    @endif
                </section>

                @if (! $rol || ($directos && $herenciaActiva) || $incompatibles->isNotEmpty())
                    <section aria-labelledby="incidencias-titulo" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 id="incidencias-titulo" class="text-lg font-semibold">Incidencias</h2>
                        <div class="space-y-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-950">
                            @unless ($rol)
                                <p>No se puede determinar una herencia válida: la cuenta debe tener un único rol vigente.</p>
                            @endunless
                            @if ($directos && $herenciaActiva)
                                <p>Hay permisos directos residuales. Quedan fuera de la herencia y carecen de efecto sobre el acceso clínico.</p>
                            @endif
                            @if ($incompatibles->isNotEmpty())
                                <p>Estos permisos asociados son incompatibles con el rol y quedan fuera de la herencia válida.</p>
                                <ul class="list-inside list-disc">
                                    @foreach ($incompatibles as $permiso)<li>{{ $permiso['etiqueta'] }}</li>@endforeach
                                </ul>
                            @endif
                        </div>
                    </section>
                @endif

                @if ($directos && ! $herenciaActiva)
                    <section aria-labelledby="provisionales-titulo" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 id="provisionales-titulo" class="text-lg font-semibold">Concesiones directas provisionales</h2>
                        <p>Las concesiones directas provisionales son anteriores a la transición y se informan por separado de la herencia del rol.</p>
                    </section>
                @endif
            </div>
        </div>
        <a href="{{ route('usuarios.index') }}" class="inline-block text-indigo-700 underline">Volver a Usuarios</a>
    </div>
</x-app-layout>
