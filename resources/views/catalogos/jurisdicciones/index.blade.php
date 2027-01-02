<x-app-layout>
    @php($puedeGestionarCatalogos = app(\App\Services\RolesPermisos\ResolverPermisosEfectivos::class)->catalogos(auth()->user(), true))
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <h2 class="font-semibold text-2xl text-gray-800 leading-tight">
                    Jurisdicciones
                </h2>
                <p class="text-sm text-gray-500">
                    Administre las jurisdicciones disponibles del sistema.
                </p>
            </div>

            @if ($puedeGestionarCatalogos)
                <a href="{{ route('catalogos.jurisdicciones.create') }}"
                class="inline-flex items-center justify-center rounded-xl bg-green-600 px-5 py-2.5 text-sm font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-green-700">
                    Nueva jurisdicción
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 overflow-hidden">
                <x-catalogos.filtros
                    :action="route('catalogos.jurisdicciones.index')"
                    :q="$q"
                    :estado="$estado"
                    placeholder="Nombre de la jurisdicción"
                />
                <div class="border-b bg-gray-50 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-800">Listado de jurisdicciones</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        {{ $jurisdicciones->total() }} resultado(s) encontrado(s).
                    </p>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Nombre</th>
                                <th class="px-4 py-3 text-left font-semibold">Estado</th>
                                <th class="px-4 py-3 text-left font-semibold">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($jurisdicciones as $jurisdiccion)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3 font-medium text-gray-900 break-words">{{ $jurisdiccion->nombre }}</td>
                                    <td class="px-4 py-3">
                                        <x-catalogos.estado-badge :activo="$jurisdiccion->activo" texto-activo="Activa" texto-inactivo="Inactiva" class="inline-flex items-center" />
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <a href="{{ route('catalogos.jurisdicciones.show', $jurisdiccion) }}"
                                               class="inline-flex items-center rounded-md bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200">
                                                Consultar
                                            </a>
                                            @if ($puedeGestionarCatalogos)
                                                <a href="{{ route('catalogos.jurisdicciones.edit', $jurisdiccion) }}"
                                                   class="inline-flex items-center rounded-md bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                                    Editar
                                                </a>
                                            @endif

                                            @if ($puedeGestionarCatalogos)
                                                <form method="POST"
                                                      action="{{ route($jurisdiccion->activo ? 'catalogos.jurisdicciones.inactivar' : 'catalogos.jurisdicciones.reactivar', $jurisdiccion) }}"
                                                      class="js-confirm-action"
                                                      data-confirm-title="{{ $jurisdiccion->activo ? '¿Inactivar jurisdicción?' : '¿Reactivar jurisdicción?' }}"
                                                      data-confirm-text="{{ $jurisdiccion->activo
                                                            ? 'La jurisdicción dejará de estar disponible para nuevos formularios.'
                                                            : 'La jurisdicción volverá a estar disponible para su uso.' }}"
                                                      data-confirm-button="{{ $jurisdiccion->activo ? 'Sí, inactivar' : 'Sí, reactivar' }}"
                                                      data-cancel-button="Cancelar"
                                                      data-confirm-icon="{{ $jurisdiccion->activo ? 'warning' : 'question' }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit"
                                                            class="inline-flex items-center rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $jurisdiccion->activo
                                                                ? 'bg-red-50 text-red-700 hover:bg-red-100'
                                                                : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                                                        {{ $jurisdiccion->activo ? 'Inactivar' : 'Reactivar' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-12">
                                        <x-catalogos.empty-state
                                            :titulo="$q !== '' || $estado !== 'todos' ? 'No se encontraron jurisdicciones' : 'No hay jurisdicciones registradas'"
                                            :descripcion="$q !== '' || $estado !== 'todos' ? 'Pruebe con otros criterios de búsqueda.' : 'Aún no se cargaron jurisdicciones en el sistema.'"
                                        >
                                            @if ($q === '' && $estado === 'todos')
                                            <div class="mt-6">
                                                @if ($puedeGestionarCatalogos)
                                                    <a
                                                        href="{{ route('catalogos.jurisdicciones.create') }}"
                                                        class="inline-flex items-center justify-center rounded-xl bg-green-600 px-5 py-2.5 text-sm font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-green-700"
                                                    >
                                                        Crear primera jurisdicción
                                                    </a>
                                                @endif
                                            </div>
                                            @endif
                                        </x-catalogos.empty-state>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-gray-100 md:hidden">
                    @forelse ($jurisdicciones as $jurisdiccion)
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="min-w-0 flex-1 break-words font-semibold text-gray-900">{{ $jurisdiccion->nombre }}</h4>
                                <x-catalogos.estado-badge :activo="$jurisdiccion->activo" texto-activo="Activa" texto-inactivo="Inactiva" class="shrink-0" />
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('catalogos.jurisdicciones.show', $jurisdiccion) }}" class="rounded-md bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700">Consultar</a>
                                @if ($puedeGestionarCatalogos)
                                    <a href="{{ route('catalogos.jurisdicciones.edit', $jurisdiccion) }}" class="rounded-md bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">Editar</a>
                                @endif
                                @if ($puedeGestionarCatalogos)
                                    <form method="POST"
                                          action="{{ route($jurisdiccion->activo ? 'catalogos.jurisdicciones.inactivar' : 'catalogos.jurisdicciones.reactivar', $jurisdiccion) }}"
                                          class="js-confirm-action"
                                          data-confirm-title="{{ $jurisdiccion->activo ? '¿Inactivar jurisdicción?' : '¿Reactivar jurisdicción?' }}"
                                          data-confirm-text="{{ $jurisdiccion->activo ? 'La jurisdicción dejará de estar disponible para nuevos formularios.' : 'La jurisdicción volverá a estar disponible para su uso.' }}"
                                          data-confirm-button="{{ $jurisdiccion->activo ? 'Sí, inactivar' : 'Sí, reactivar' }}"
                                          data-cancel-button="Cancelar"
                                          data-confirm-icon="{{ $jurisdiccion->activo ? 'warning' : 'question' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-md px-3 py-1.5 text-xs font-semibold {{ $jurisdiccion->activo ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' }}">
                                            {{ $jurisdiccion->activo ? 'Inactivar' : 'Reactivar' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="px-4 py-8 text-center text-sm text-gray-500">{{ $q !== '' || $estado !== 'todos' ? 'No se encontraron jurisdicciones.' : 'No hay jurisdicciones registradas.' }}</p>
                    @endforelse
                </div>

                <div class="border-t bg-white px-6 py-4">
                    {{ $jurisdicciones->links() }}
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
