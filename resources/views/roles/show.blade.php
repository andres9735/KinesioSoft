<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-5 px-4 py-6 text-base leading-relaxed text-slate-800 sm:px-6 sm:py-8 lg:px-8">
        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-300 bg-green-50 p-4 text-green-900">{{ session('success') }}</p>
        @endif

        <a href="{{ route('roles.index', $volver) }}#rol-{{ $rol['id'] }}" class="-my-2 inline-flex min-h-[44px] items-center gap-2 rounded-sm text-sm font-semibold text-indigo-700 underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
            <span aria-hidden="true">←</span> Volver al listado
        </a>

        <header class="flex flex-wrap items-start justify-between gap-x-8 gap-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="min-w-0">
                <h1 class="break-words text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">{{ $rol['nombre'] }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                    <span>{{ $rol['tipo'] }}</span>
                    <span @class([
                        'inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold leading-5',
                        'border-indigo-200 bg-indigo-50 text-indigo-800' => $rol['canonico'],
                        'border-slate-200 bg-slate-50 text-slate-700' => ! $rol['canonico'],
                    ])>{{ $rol['canonico'] ? 'Protegido' : $rol['proteccion'] }}</span>
                </div>
                <p class="mt-3 text-sm text-slate-600">
                    @if ($rol['canonico'])
                        El rol conserva su denominación y no admite baja.
                    @else
                        La asignación de este rol carece de efectos sobre el perfil clínico o administrativo.
                    @endif
                </p>
            </div>
            <nav aria-label="Acciones del detalle" class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('permisos.index') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Ver catálogo de permisos</a>
                @if (! $rol['canonico'] || $rol['nombre'] === 'kinesiologo')
                    <a href="{{ route('roles.permisos.formulario', $rol['id']) }}" class="inline-flex min-h-[44px] items-center rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Configurar permisos</a>
                @endif
            </nav>
        </header>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
            <div class="min-w-0 space-y-5">
                <section aria-labelledby="permisos-titulo" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                    <h2 id="permisos-titulo" class="text-xl font-semibold tracking-tight text-slate-900">Permisos asociados</h2>
                    <p class="mt-1 break-words text-sm text-slate-600">Asociaciones del rol {{ $rol['nombre'] }}.</p>

                    @if ($obligatorios)
                        @php
                            $adicionales = $permisos->where('delegable', true);
                            $incidencias = $permisos->where('obligatorio', false)->where('delegable', false);
                        @endphp
                        <section aria-labelledby="obligatorios-titulo" class="mt-5">
                            <h3 id="obligatorios-titulo" class="font-semibold text-slate-900">Clínicos obligatorios</h3>
                            <p class="mt-1 text-sm text-slate-600">Exclusivos de kinesiologo. No revocables desde la administración ordinaria.</p>

                            <ul class="mt-3 divide-y divide-slate-200 border-y border-slate-200">
                                @foreach ($obligatorios as $obligatorio)
                                    <li class="py-3">
                                        <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-900">{{ $obligatorio['etiqueta'] }}</p>
                                                <code class="block break-all text-sm text-slate-600">{{ $obligatorio['nombre'] }}</code>
                                            </div>
                                            <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold leading-5 text-amber-900">Sensible · Obligatorio</span>
                                        </div>
                                        <p class="mt-1 text-sm text-slate-600">{{ $obligatorio['descripcion'] }}</p>
                                        @if (! $obligatorio['registrado'])
                                            <p class="mt-1 text-sm font-semibold text-red-800">Incidencia: definición obligatoria no registrada.</p>
                                        @elseif ($obligatorio['asociado'])
                                            <p class="mt-1 text-sm font-semibold text-emerald-800">Asociado a este rol; fuente de herencia: kinesiologo.</p>
                                        @else
                                            <p class="mt-1 text-sm font-semibold text-amber-900">Pendiente de herencia desde kinesiologo.</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @if ($directosClinicos || collect($obligatorios)->contains('asociado', false))
                                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">
                                    <p class="font-semibold">Estado provisional previo al cierre de AT-10.</p>
                                    <p class="mt-1">Las concesiones directas provisionales quedan fuera de las asociaciones del rol.</p>
                                </div>
                            @endif
                            <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-950">La autorización clínica también exige habilitación profesional, turno asignado y paciente autorizado.</p>
                        </section>
                    @endif

                    @if ($permisos->isEmpty())
                        <p class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">Este rol todavía no tiene permisos asignados.</p>
                    @elseif (! $obligatorios)
                        <div class="mt-4 grid gap-3">
                            @foreach ($permisos as $permiso)
                                <div class="min-w-0">
                                    @include('roles.permiso')
                                    @if ($permiso['obligatorio'])
                                        <p class="mt-2 text-sm font-semibold text-red-800">Incidencia: asociación incompatible con la exclusividad de kinesiologo.</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($obligatorios && $permisos->isNotEmpty())
                        <section aria-labelledby="adicionales-titulo" class="mt-5">
                            <h3 id="adicionales-titulo" class="font-semibold text-slate-900">Adicionales de Catálogos</h3>
                            @forelse ($adicionales as $permiso)
                                <div class="mt-3">@include('roles.permiso')</div>
                            @empty
                                <p class="mt-2 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">Sin permisos adicionales compatibles.</p>
                            @endforelse
                        </section>
                        @if ($incidencias->isNotEmpty())
                            <section aria-labelledby="incidencias-titulo" class="mt-5">
                                <h3 id="incidencias-titulo" class="font-semibold text-red-800">Asociaciones sin clasificación verificada</h3>
                                @foreach ($incidencias as $permiso)
                                    <div class="mt-3">@include('roles.permiso')</div>
                                @endforeach
                            </section>
                        @endif
                    @endif
                </section>

                @unless ($rol['canonico'])
                    <section aria-labelledby="gestion-titulo" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                        <h2 id="gestion-titulo" class="text-xl font-semibold tracking-tight text-slate-900">Gestión del rol</h2>
                        <p class="mt-1 text-sm text-slate-600">La baja requiere que el rol esté sin usuarios asignados, incluidos los inactivos.</p>
                        <div class="mt-3 flex flex-wrap gap-2.5">
                            <a href="{{ route('roles.renombrar.formulario', $rol['id']) }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Renombrar rol</a>
                            <a href="{{ route('roles.baja.formulario', $rol['id']) }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2">Dar de baja rol</a>
                        </div>
                    </section>
                @endunless
            </div>

            <div class="min-w-0 space-y-5">
                <section aria-labelledby="miembros-titulo" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 id="miembros-titulo" class="text-xl font-semibold tracking-tight text-slate-900">Usuarios visibles ({{ $miembros->total() }})</h2>
                    <p class="mt-1 text-sm text-slate-600">Solo se muestran cuentas dentro de tu ámbito de consulta.</p>
                    @if ($miembros->isEmpty())
                        <p class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">No hay usuarios asignados visibles dentro de tu ámbito.</p>
                    @else
                        <ul class="mt-3 divide-y divide-slate-200 border-y border-slate-200">
                            @foreach ($miembros as $miembro)
                                <li class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-2.5 text-sm">
                                    <div class="min-w-0 break-words">
                                        <span class="font-medium text-slate-900">{{ $miembro->name }} {{ $miembro->apellido }}</span>
                                        @if ((int) $miembro->id === (int) auth()->id())
                                            <span class="block text-xs text-slate-600">Tu cuenta · Solo consulta</span>
                                        @endif
                                    </div>
                                    <span class="text-xs leading-6 text-slate-600">Usuario #{{ $miembro->id }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($miembros->hasPages())
                            <div class="mt-4">{{ $miembros->links('roles.paginacion') }}</div>
                        @endif
                    @endif
                </section>

                <section aria-labelledby="identidad-titulo" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 id="identidad-titulo" class="text-xl font-semibold tracking-tight text-slate-900">Identidad y denominaciones</h2>
                    <dl class="mt-3 grid gap-2 text-sm">
                        <div class="grid grid-cols-2 gap-2">
                            <dt class="text-slate-600">Identificador</dt>
                            <dd class="font-semibold text-slate-900">#{{ $rol['id'] }}</dd>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <dt class="text-slate-600">Clasificación</dt>
                            <dd class="font-semibold text-slate-900">{{ $rol['tipo'] }}</dd>
                        </div>
                    </dl>
                    @if ($reservas->isNotEmpty())
                        <div class="mt-4 border-t border-slate-200 pt-3 text-sm">
                            <h3 class="font-semibold text-slate-900">Denominaciones reservadas para esta identidad</h3>
                            <ul class="mt-2 list-inside list-disc space-y-1 break-words">
                                @foreach ($reservas as $denominacion)
                                    <li>{{ $denominacion }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-2 text-slate-600">Las denominaciones permanecen reservadas para esta identidad, incluso después de una baja.</p>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
