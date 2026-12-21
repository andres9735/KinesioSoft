<x-app-layout>
    <x-slot name="header"><h1 class="text-2xl font-semibold text-gray-800">{{ $titulo }}: {{ $rol->name }}</h1></x-slot>
    <div id="operacion-titulo" tabindex="-1" class="mx-auto max-w-5xl space-y-6 px-4 py-8">
        <a href="{{ route('roles.show', $rol->id) }}" class="text-indigo-700 underline">Volver al rol</a>
        @if ($errors->any())
            <div role="alert" tabindex="-1" autofocus class="rounded-xl border border-red-300 bg-red-50 p-4">
                <h2 class="font-semibold">Revisá la propuesta</h2>
                <ul>@foreach ($errors->messages() as $campo => $mensajes)@foreach ($mensajes as $error)<li><a class="underline" href="#{{ str_starts_with($campo, 'denominacion') ? 'denominacion' : (str_starts_with($campo, 'permisos') ? 'permisos' : 'operacion-titulo') }}">{{ $error }}</a></li>@endforeach @endforeach</ul>
            </div>
        @endif
        <div class="grid items-start gap-5 lg:grid-cols-5">
        <form method="POST" action="{{ route('roles.'.$operacion.'.revisar', $rol->id) }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-3">
            @csrf
            @if ($operacion === 'renombrar')
                <x-input-label for="denominacion" value="Nueva denominación" />
                @php
                    $borradorNombre = old('denominacion', $revision['propuesta']['denominacion'] ?? $rol->name);
                @endphp
                <x-text-input id="denominacion" name="denominacion" :value="is_string($borradorNombre) ? $borradorNombre : ''" maxlength="100" required aria-describedby="denominacion-ayuda denominacion-error" :aria-invalid="$errors->has('denominacion') ? 'true' : 'false'" class="w-full" />
                <p id="denominacion-ayuda">Hasta 100 caracteres visibles, sin controles. Se conservan espacios interiores y signos.</p>
                <div id="denominacion-error"><x-input-error :messages="$errors->get('denominacion')" /></div>
                <p>El rol conserva su identidad, usuarios y permisos. Las denominaciones anteriores quedan reservadas.</p>
            @elseif ($operacion === 'baja')
                <h2 class="text-lg font-semibold">Efecto de la baja</h2>
                <p>El rol dejará de estar disponible para nuevas asignaciones. Se conservarán su identificador, su historial y sus nombres reservados.</p>
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-950">La baja requiere que el rol esté libre de asignaciones, incluidas las de cuentas inactivas.</p>
            @else
                @php
                    $obligatorios = $opciones->where('obligatorio', true);
                    $adicionales = $opciones->where('obligatorio', false)->groupBy('ambito');
                    $seleccion = old('permisos', old('permisos_presentes') ? [] : ($revision['propuesta']['permisos'] ?? $opciones->whereIn('nombre', $permisosActuales)->pluck('id')->all()));
                    $seleccion = collect(is_array($seleccion) ? $seleccion : [])->filter(fn ($id) => is_string($id) || is_int($id))->map(fn ($id) => (string) $id)->all();
                @endphp
                <input type="hidden" name="permisos_presentes" value="1">
                @if ($obligatorios->isNotEmpty())
                    <section aria-labelledby="clinicos-obligatorios" class="space-y-2">
                        <h2 id="clinicos-obligatorios" class="text-lg font-semibold">Permisos clínicos obligatorios</h2>
                        <p class="text-sm text-slate-700">Ámbito clínico autorizado. Estos permisos son exclusivos de kinesiólogo.</p>
                        <ul class="divide-y divide-slate-200">
                            @foreach ($obligatorios as $opcion)
                                <li class="py-2">
                                    <strong>{{ $opcion['etiqueta'] }}</strong>
                                    @if (in_array($opcion['nombre'], $permisosActuales, true))
                                        <span class="ml-2 inline-block rounded-full bg-amber-50 px-2 py-1 text-xs text-amber-950">Obligatorio</span>
                                        <input type="hidden" name="permisos[]" value="{{ $opcion['id'] }}">
                                    @else
                                        <span class="ml-2 inline-block rounded-full bg-amber-50 px-2 py-1 text-xs text-amber-950">Pendiente de herencia</span>
                                    @endif
                                    <code class="block break-all text-sm text-slate-700">{{ $opcion['nombre'] }}</code>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                <fieldset id="permisos" tabindex="-1" aria-describedby="permisos-ayuda permisos-error" aria-invalid="{{ $errors->has('permisos') || $errors->has('permisos.*') ? 'true' : 'false' }}" class="space-y-4" @disabled($transicionPendiente)>
                    <legend class="text-lg font-semibold">Permisos adicionales por ámbito</legend>
                    <div id="permisos-error"><x-input-error :messages="array_merge($errors->get('permisos'), collect($errors->get('permisos.*'))->flatten()->all())" /></div>
                    <p id="permisos-ayuda" class="text-sm text-slate-700">Gestionar requiere consulta del mismo catálogo o consulta general.</p>
                    @forelse ($adicionales as $ambito => $permisosDelAmbito)
                        <section class="space-y-2 border-t border-slate-200 pt-3">
                            <h3 class="font-semibold">{{ $ambito }}</h3>
                            @foreach ($permisosDelAmbito as $opcion)
                                <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <input type="checkbox" name="permisos[]" value="{{ $opcion['id'] }}" class="mt-1 rounded border-slate-300 text-indigo-700" @checked(in_array((string) $opcion['id'], $seleccion, true))>
                                    <span class="min-w-0">
                                        <span class="block font-semibold">{{ $opcion['etiqueta'] }}</span>
                                        <span class="block text-sm text-slate-700">{{ $opcion['descripcion'] }}</span>
                                        <code class="block break-all text-sm text-slate-700">{{ $opcion['nombre'] }}</code>
                                    </span>
                                </label>
                            @endforeach
                        </section>
                    @empty
                        <p class="rounded-lg bg-slate-50 p-3">No hay permisos adicionales compatibles.</p>
                    @endforelse
                </fieldset>
                @if ($transicionPendiente)
                    <p role="status" class="rounded-lg bg-amber-50 p-4">Los permisos clínicos obligatorios aún requieren completar la transición supervisada. No se modificarán desde este formulario.</p>
                @endif
            @endif
            <div class="flex flex-wrap gap-4">
                @if (! ($transicionPendiente ?? false))
                    <x-primary-button id="revisar-rol">{{ match ($operacion) { 'renombrar' => 'Revisar renombrado', 'baja' => 'Revisar baja', default => 'Revisar permisos' } }}</x-primary-button>
                @endif
                <a class="self-center text-indigo-700 underline" href="{{ route('roles.show', $rol->id) }}">Cancelar</a>
            </div>
        </form>
        <aside class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
            @if ($operacion === 'permisos')
                <h2 class="text-lg font-semibold">Impacto en las cuentas</h2>
                <p>La composición se aplica a las cuentas actuales y futuras con este rol. Cada cuenta conserva su asignación.</p>
                <p class="text-slate-700">En la revisión vas a ver los permisos que cambian y las cuentas que podés consultar.</p>
            @else
                <h2 class="text-lg font-semibold">Rol seleccionado</h2>
                <dl class="space-y-2">
                    <div><dt class="text-sm font-semibold">Denominación</dt><dd class="break-words">{{ $rol->name }}</dd></div>
                    <div><dt class="text-sm font-semibold">Identificador</dt><dd>#{{ $rol->id }}</dd></div>
                    <div><dt class="text-sm font-semibold">Tipo</dt><dd>Personalizado ordinario</dd></div>
                </dl>
            @endif
        </aside>
        </div>
        @isset($revision)
            @include('roles.revision-operacion')
        @endisset
    </div>
</x-app-layout>
