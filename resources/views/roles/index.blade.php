<x-app-layout>
    <x-slot name="header">
        <div class="mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-x-8 gap-y-4">
            <div class="min-w-0">
                <h1 class="break-words text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Roles y permisos</h1>
                <p class="mt-2 text-sm text-slate-600 sm:text-base">Consultá las protecciones, los permisos asociados y los usuarios visibles de cada rol.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('permisos.index') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Ver catálogo de permisos</a>
                @if (app(\App\Services\RolesPermisos\AccesoCreacionRoles::class)->actorVigente(auth()->user()) && app(\App\Services\RolesPermisos\EstadoGestionRoles::class)->estructuraDisponible())
                    <a href="{{ route('roles.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                        <span aria-hidden="true" class="text-base leading-none">+</span>
                        Añadir nuevo rol
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div id="roles-contenido" class="mx-auto max-w-6xl space-y-5 px-4 py-6 text-base leading-relaxed text-slate-800 sm:px-6 sm:py-8 lg:px-8">
        @if ($errors->any())
            <div role="alert" tabindex="-1" autofocus class="rounded-xl border border-red-300 bg-red-50 p-4 text-red-900">
                <h2 class="font-semibold">Revisá los filtros de consulta</h2>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->getMessages() as $campo => $mensajes)
                        @foreach ($mensajes as $mensaje)
                            <li><a href="{{ in_array($campo, ['buscar', 'tipo'], true) ? '#filtro-'.$campo : '#resultados-titulo' }}" class="underline">{{ $mensaje }}</a></li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-labelledby="filtros-titulo" class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-5">
            <h2 id="filtros-titulo" class="sr-only">Buscar roles</h2>
            <form method="GET" action="{{ route('roles.index') }}" class="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.65fr)_auto]">
                <div class="min-w-0">
                    <x-input-label for="filtro-buscar" value="Denominación" />
                    <x-text-input id="filtro-buscar" name="buscar" type="search" maxlength="100" placeholder="Ej. kinesiologo" class="mt-1 min-h-[44px] w-full" :value="is_string(old('buscar')) ? old('buscar') : ($filtros['buscar'] ?? '')" aria-describedby="buscar-error" :aria-invalid="$errors->has('buscar') ? 'true' : 'false'" />
                    <div id="buscar-error"><x-input-error :messages="$errors->get('buscar')" /></div>
                </div>
                <div class="min-w-0">
                    <x-input-label for="filtro-tipo" value="Tipo de rol" />
                    <select id="filtro-tipo" name="tipo" class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 text-slate-900 focus:border-indigo-500 focus:ring-indigo-500" aria-describedby="tipo-error" aria-invalid="{{ $errors->has('tipo') ? 'true' : 'false' }}">
                        <option value="">Todos</option>
                        <option value="canonico" @selected(($filtros['tipo'] ?? '') === 'canonico')>Canónicos protegidos</option>
                        <option value="personalizado" @selected(($filtros['tipo'] ?? '') === 'personalizado')>Personalizados ordinarios</option>
                    </select>
                    <div id="tipo-error"><x-input-error :messages="$errors->get('tipo')" /></div>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-1 lg:pt-6">
                    <button type="submit" class="inline-flex min-h-[44px] items-center rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Buscar</button>
                    <a href="{{ route('roles.index') }}" class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Limpiar filtros</a>
                </div>
            </form>
        </section>

        <section aria-labelledby="resultados-titulo" class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-4 sm:px-6">
                <h2 id="resultados-titulo" tabindex="-1" class="text-xl font-semibold tracking-tight text-slate-900">Roles <span class="text-base font-medium text-slate-600">({{ $roles->total() }})</span></h2>
                <p id="alcance-usuarios" class="text-sm text-slate-600">Usuarios visibles dentro de tu ámbito de consulta.</p>
            </div>
            @if ($roles->isEmpty())
                <div class="border-t border-slate-200 p-4 sm:p-6">
                    <x-catalogos.empty-state :titulo="($filtros['tipo'] ?? '') === 'personalizado' && empty($filtros['buscar']) ? 'No hay roles personalizados' : 'No se encontraron coincidencias'" descripcion="Revisá los filtros o volvé al listado completo.">
                        <a href="{{ route('roles.index') }}" class="mt-3 inline-flex min-h-[44px] items-center rounded-sm text-indigo-700 underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">Ver todos los roles</a>
                    </x-catalogos.empty-state>
                </div>
            @else
                <div class="overflow-x-auto" role="region" aria-label="Tabla de roles" tabindex="0">
                    <table role="table" class="block w-full text-left sm:table" aria-describedby="alcance-usuarios proteccion-roles">
                        <caption class="sr-only">Denominación, clasificación, protección y asociaciones actuales por rol</caption>
                        <thead role="rowgroup" class="sr-only border-y border-slate-200 bg-slate-50 sm:not-sr-only sm:table-header-group">
                            <tr role="row" class="text-sm text-slate-700">
                                <th role="columnheader" scope="col" class="px-3 py-3 ps-5 font-semibold lg:ps-6">Denominación y tipo</th>
                                <th role="columnheader" scope="col" class="px-3 py-3 font-semibold">Protección</th>
                                <th role="columnheader" scope="col" class="px-3 py-3 font-semibold">Permisos asociados</th>
                                <th role="columnheader" scope="col" class="px-3 py-3 font-semibold">Usuarios visibles</th>
                                <th role="columnheader" scope="col" class="px-3 py-3 pe-5 text-right font-semibold lg:pe-6">Acción</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup" class="block sm:table-row-group">
                            @foreach ($roles as $rol)
                                <tr role="row" class="grid grid-cols-2 items-center gap-x-3 gap-y-2 border-t border-slate-200 px-4 py-3 focus-within:bg-indigo-50/50 hover:bg-slate-50 sm:table-row sm:p-0">
                                    <th role="rowheader" scope="row" class="min-w-0 break-words font-semibold text-slate-900 sm:max-w-xs sm:px-3 sm:py-3 sm:ps-5 lg:ps-6">
                                        {{ $rol['nombre'] }}
                                        <span class="mt-0.5 block text-xs font-medium text-slate-600">{{ $rol['tipo'] }}</span>
                                    </th>
                                    <td role="cell" class="justify-self-end sm:px-3 sm:py-3">
                                        <span @class([
                                            'inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold leading-5',
                                            'border-indigo-200 bg-indigo-50 text-indigo-800' => $rol['canonico'],
                                            'border-slate-200 bg-slate-50 text-slate-700' => ! $rol['canonico'],
                                        ])>{{ $rol['canonico'] ? 'Protegido' : $rol['proteccion'] }}</span>
                                    </td>
                                    <td role="cell" class="text-sm tabular-nums sm:px-3 sm:py-3">
                                        <span aria-hidden="true" class="block text-xs text-slate-600 sm:hidden">Permisos asociados</span>
                                        {{ $rol['permisos'] }}
                                    </td>
                                    <td role="cell" class="text-sm tabular-nums sm:px-3 sm:py-3">
                                        <span aria-hidden="true" class="block text-xs text-slate-600 sm:hidden">Usuarios visibles</span>
                                        {{ $rol['usuarios_visibles'] }}
                                    </td>
                                    <td role="cell" class="col-span-2 sm:whitespace-nowrap sm:px-3 sm:py-1 sm:pe-5 sm:text-right lg:pe-6">
                                        <a id="rol-{{ $rol['id'] }}" href="{{ route('roles.show', ['rol' => $rol['id'], ...$filtros, 'page' => $roles->currentPage()]) }}" aria-label="Ver detalle de {{ $rol['nombre'] }}" class="inline-flex min-h-[44px] scroll-mt-4 items-center gap-2 rounded-sm text-sm font-semibold text-indigo-700 underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 target:bg-indigo-50 target:ring-2 target:ring-indigo-600">
                                            Ver detalle <span aria-hidden="true">→</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p id="proteccion-roles" class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:px-6">Los roles protegidos conservan su denominación y no admiten baja.</p>
                @if ($roles->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3 sm:px-6">{{ $roles->links('roles.paginacion') }}</div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
