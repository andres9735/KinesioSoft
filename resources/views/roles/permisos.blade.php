<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('roles.index') }}" class="text-sm font-semibold text-indigo-700 hover:underline">← Roles y permisos</a>
                <h1 class="mt-2 text-2xl font-semibold text-slate-900 sm:text-3xl">Catálogo de permisos</h1>
            </div>
            @if ($administracionDisponible)
                <a href="{{ route('permisos.crear.formulario') }}" class="rounded-lg bg-indigo-700 px-4 py-2.5 font-semibold text-white">Nuevo permiso</a>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        <form action="{{ route('permisos.index') }}" method="GET" class="grid gap-4 rounded-2xl bg-white p-4 ring-1 ring-slate-200 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_1fr_1fr_auto] lg:items-end">
            <div>
                <label for="buscar" class="block text-sm font-semibold">Nombre o código</label>
                <input id="buscar" name="buscar" maxlength="100" value="{{ $filtros['buscar'] }}" class="mt-1 w-full rounded-lg border-slate-300">
            </div>
            <div>
                <label for="estado" class="block text-sm font-semibold">Estado</label>
                <select id="estado" name="estado" class="mt-1 w-full rounded-lg border-slate-300">
                    @foreach (['activos' => 'Activos', 'retirados' => 'Dados de baja', 'todos' => 'Todos los estados'] as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($filtros['estado'] === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tipo" class="block text-sm font-semibold">Tipo</label>
                <select id="tipo" name="tipo" class="mt-1 w-full rounded-lg border-slate-300">
                    @foreach (['todos' => 'Todos los tipos', 'sistema' => 'Del sistema', 'administrables' => 'Administrables'] as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($filtros['tipo'] === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">Buscar</button>
                <a href="{{ route('permisos.index') }}" class="text-indigo-700 underline">Limpiar</a>
            </div>
        </form>

        <section aria-labelledby="catalogo-titulo" class="rounded-2xl bg-white ring-1 ring-slate-200">
            <div class="flex flex-wrap items-baseline justify-between gap-2 p-4">
                <h2 id="catalogo-titulo" class="text-lg font-semibold">Permisos existentes y reconocidos: {{ $permisos->count() }}</h2>
                <p class="text-sm text-slate-600">Los permisos se asignan desde el detalle de cada rol.</p>
            </div>
            @if ($permisos->isEmpty())
                <p class="border-t border-slate-200 p-4 text-slate-600">No hay permisos que coincidan con los filtros.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="catalogo-titulo">
                    <table class="w-full min-w-[40rem] border-collapse text-left text-sm">
                        <thead class="border-y border-slate-200 bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3">Permiso</th>
                                <th scope="col" class="px-4 py-3">Qué habilita</th>
                                <th scope="col" class="px-4 py-3">Estado</th>
                                <th scope="col" class="px-4 py-3">Roles vigentes</th>
                                <th scope="col" class="px-4 py-3">Consulta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($permisos as $permiso)
                                <tr>
                                    <th scope="row" class="max-w-xs px-4 py-3">
                                        <span class="block break-words text-slate-900">{{ $permiso['etiqueta'] }}</span>
                                        <span class="block break-all font-mono text-xs font-normal text-slate-600">{{ $permiso['nombre'] }}</span>
                                    </th>
                                    <td class="px-4 py-3">{{ $permiso['funcion'] }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $permiso['activo'] ? 'bg-emerald-50 text-emerald-900' : 'bg-slate-100 text-slate-700' }}">{{ $permiso['activo'] ? 'Activo' : 'Dado de baja' }}</span>
                                        @if ($permiso['sistema'])
                                            <span class="inline-block rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-900">Del sistema</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $permiso['roles']->count() }}</td>
                                    <td class="px-4 py-3"><a href="{{ route('permisos.detalle', $permiso['id']) }}" aria-label="Ver detalle de {{ $permiso['etiqueta'] }}" class="whitespace-nowrap text-indigo-700 underline">Ver detalle</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="clasificacion-titulo" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
            <h2 id="clasificacion-titulo" class="text-xl font-semibold">Clasificaciones y límites</h2>
            <ul class="mt-3 list-inside list-disc space-y-2 text-base">
                <li>Los tres permisos clínicos son sensibles, obligatorios y exclusivos de kinesiologo.</li>
                <li>No hay permisos reservados implementados en el catálogo funcional actual.</li>
                <li>Consultar catálogos y Gestionar catálogos son delegables a roles personalizados y a kinesiologo; Gestionar requiere Consultar.</li>
                <li>Las facultades administrativas se verifican en el servidor; no se inventan definiciones para representarlas.</li>
                <li>Los permisos clínicos no sustituyen habilitación profesional ni autorización sobre turno y paciente.</li>
            </ul>
        </section>
        @if ($incidencias->isNotEmpty())
            <section aria-labelledby="incidencias-titulo" class="rounded-2xl border border-amber-200 bg-amber-50 p-6">
                <h2 id="incidencias-titulo" class="text-xl font-semibold">Incidencias de integridad del catálogo</h2>
                <p class="mt-2 text-base">Estas definiciones existen en la base, pero no tienen clasificación y consumidor verificados. No se ofrecen como permisos funcionales delegables.</p>
                <ul class="mt-3 list-inside list-disc break-all font-mono text-base">
                    @foreach ($incidencias as $incidencia)
                        <li>{{ $incidencia['nombre'] }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-app-layout>
