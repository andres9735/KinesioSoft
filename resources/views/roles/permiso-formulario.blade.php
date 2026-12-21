@php
    $titulo = match ($operacion) {
        'crear' => 'Crear permiso',
        'editar' => 'Editar permiso',
        default => 'Dar de baja permiso',
    };
    $accion = match ($operacion) {
        'crear' => 'creación',
        'editar' => 'edición',
        default => 'baja',
    };
    $parametros = $id ? [$id] : [];
    $volver = $id ? route('permisos.detalle', $id) : route('permisos.index');
    $propuesta = $revision['propuesta'] ?? [];
@endphp
<x-app-layout>
    <x-slot name="header">
        <a href="{{ $volver }}" class="text-sm font-semibold text-indigo-700 hover:underline">← {{ $permiso ? 'Detalle del permiso' : 'Catálogo de permisos' }}</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $titulo }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div class="grid gap-5 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <section class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
                @if ($errors->any())
                    <div role="alert" data-permiso-error="{{ $errors->first() }}" class="mb-4 rounded-lg bg-red-50 p-3 text-red-800">
                        <p class="font-semibold">Revisá la propuesta</p>
                        <ul class="ml-5 list-disc">
                            @foreach ($errors->getMessages() as $campo => $mensajes)
                                <li><a href="#{{ $campo }}" class="underline">{{ $mensajes[0] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($operacion === 'baja' && $rolesVigentes > 0)
                    <h2 class="font-semibold">Baja bloqueada</h2>
                    <p class="mt-2 text-slate-700">Retirá primero este permiso de los roles vigentes que lo heredan.</p>
                    <a href="{{ $volver }}" class="mt-4 inline-block text-indigo-700 underline">Volver al detalle</a>
                @else
                    <form action="{{ route('permisos.'.$operacion.'.revisar', $parametros) }}" method="POST" class="space-y-5">
                        @csrf
                        @if ($operacion !== 'baja')
                            <div>
                                <label for="nombre" class="block text-sm font-semibold">Nombre visible</label>
                                <input id="nombre" name="nombre" required maxlength="100" aria-invalid="{{ $errors->has('nombre') ? 'true' : 'false' }}" @error('nombre') aria-describedby="nombre-error" @enderror class="mt-1 w-full rounded-lg border-slate-300" value="{{ old('nombre', $propuesta['nombre'] ?? $permiso['etiqueta'] ?? '') }}">
                                @error('nombre') <p id="nombre-error" class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="descripcion" class="block text-sm font-semibold">Descripción</label>
                                <textarea id="descripcion" name="descripcion" required maxlength="300" rows="4" aria-invalid="{{ $errors->has('descripcion') ? 'true' : 'false' }}" @error('descripcion') aria-describedby="descripcion-error" @enderror class="mt-1 w-full rounded-lg border-slate-300">{{ old('descripcion', $propuesta['descripcion'] ?? $permiso['descripcion'] ?? '') }}</textarea>
                                @error('descripcion') <p id="descripcion-error" class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                            </div>
                            @if ($operacion === 'crear')
                                <div>
                                    <label for="funcion" class="block text-sm font-semibold">Qué habilita</label>
                                    <select id="funcion" name="funcion" required aria-invalid="{{ $errors->has('funcion') ? 'true' : 'false' }}" @error('funcion') aria-describedby="funcion-error" @enderror class="mt-1 w-full rounded-lg border-slate-300">
                                        <option value="">Seleccioná una función</option>
                                        @foreach ($opciones as $clave => $etiqueta)
                                            <option value="{{ $clave }}" @selected(old('funcion', $propuesta['funcion'] ?? '') === $clave)>{{ $etiqueta }}</option>
                                        @endforeach
                                    </select>
                                    @error('funcion') <p id="funcion-error" class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        @else
                            <p class="text-slate-700">El permiso dejará de estar disponible para nuevas asignaciones. Su código y su historial seguirán disponibles.</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-4">
                            <button id="revisar-permiso" type="submit" class="rounded-lg bg-indigo-700 px-4 py-2.5 font-semibold text-white">Revisar {{ $accion }}</button>
                            <a href="{{ $volver }}" class="text-indigo-700 underline">Cancelar</a>
                        </div>
                    </form>
                @endif
            </section>

            <aside class="rounded-2xl bg-white p-5 text-sm text-slate-700 ring-1 ring-slate-200">
                @if ($permiso)
                    <h2 class="font-semibold text-slate-900">{{ $permiso['etiqueta'] }}</h2>
                    <p class="mt-2">{{ $permiso['funcion'] }}</p>
                    <p class="mt-1 break-all font-mono">{{ $permiso['nombre'] }}</p>
                    <p class="mt-3">Roles vigentes asociados: {{ $rolesVigentes }}</p>
                    @if ($operacion === 'editar')
                        <p class="mt-3">Los roles asociados conservarán el mismo acceso.</p>
                    @endif
                @else
                    <h2 class="font-semibold text-slate-900">Asignación a roles</h2>
                    <p class="mt-2">El permiso se crea sin roles asociados. Para concederlo, configurá un rol compatible desde su detalle.</p>
                    <p class="mt-3">Gestionar requiere también poder consultar el mismo catálogo o un ámbito más amplio.</p>
                @endif
            </aside>
        </div>

        @if ($revision)
            <dialog open data-revision-permiso aria-labelledby="revision-permiso-titulo" class="max-h-[90vh] w-[calc(100%-2rem)] max-w-2xl rounded-2xl p-0 shadow-xl ring-1 ring-slate-200 backdrop:bg-slate-900/55">
                <div class="space-y-5 p-5 sm:p-7">
                    <h2 id="revision-permiso-titulo" tabindex="-1" class="text-2xl font-semibold text-slate-900">Revisar {{ $accion }}</h2>
                    @if ($operacion === 'editar')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                                <h3 class="font-semibold">Situación actual</h3>
                                <p class="mt-2 break-words">{{ $revision['antes']['display_name'] }}</p>
                                <p class="mt-1 break-words text-sm text-slate-700">{{ $revision['antes']['description'] }}</p>
                            </div>
                            <div class="min-w-0 rounded-xl bg-indigo-50 p-4">
                                <h3 class="font-semibold">Resultado propuesto</h3>
                                <p class="mt-2 break-words">{{ $revision['despues']['display_name'] }}</p>
                                <p class="mt-1 break-words text-sm text-slate-700">{{ $revision['despues']['description'] }}</p>
                            </div>
                        </div>
                    @else
                        <p class="break-words font-semibold">{{ $revision['despues']['display_name'] }}</p>
                        @if ($operacion === 'crear')
                            <p class="break-words text-sm text-slate-700">{{ $revision['despues']['description'] }}</p>
                        @endif
                    @endif
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="font-semibold">Código</dt><dd class="break-all font-mono">{{ $revision['despues']['name'] }}</dd></div>
                        <div><dt class="font-semibold">Qué habilita</dt><dd>{{ $permiso['funcion'] ?? $opciones[$propuesta['funcion']] }}</dd></div>
                        <div><dt class="font-semibold">Roles vigentes asociados</dt><dd>{{ $rolesVigentes }}</dd></div>
                        @if ($operacion === 'baja')
                            <div><dt class="font-semibold">Estado propuesto</dt><dd>Dado de baja</dd></div>
                        @endif
                    </dl>
                    <p class="border-t pt-3 text-sm text-slate-600">La revisión vence a los 15 minutos y se vuelve a validar al confirmar.</p>
                    <div class="flex flex-wrap justify-end gap-3">
                        <form method="dialog">
                            <button type="submit" data-volver-permiso class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">Volver a la propuesta</button>
                        </form>
                        <form action="{{ route('permisos.'.$operacion.'.confirmar', $parametros) }}" method="POST">
                            @csrf
                            @if ($operacion !== 'crear')
                                @method($operacion === 'editar' ? 'PUT' : 'DELETE')
                            @endif
                            <input type="hidden" name="contexto" value="{{ $contexto }}">
                            <button type="submit" class="rounded-lg px-4 py-2.5 font-semibold text-white {{ $operacion === 'baja' ? 'bg-red-700' : 'bg-indigo-700' }}">Confirmar {{ $accion }}</button>
                        </form>
                    </div>
                </div>
            </dialog>
        @endif
    </div>
</x-app-layout>
