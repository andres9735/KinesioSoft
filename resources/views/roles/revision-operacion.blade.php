@php
    [$tituloRevision, $confirmar] = match ($operacion) {
        'renombrar' => ['Revisar renombrado', 'Confirmar renombrado'],
        'baja' => ['Revisar baja del rol', 'Confirmar baja'],
        'permisos' => ['Revisar permisos del rol', 'Confirmar permisos'],
        'asignar' => ['Revisar cambio de rol', 'Confirmar cambio de rol'],
    };
@endphp

@component('roles.modal-revision', [
    'tituloModal' => $tituloRevision,
    'destinoConfirmacion' => $destino,
    'metodoConfirmacion' => $metodo,
    'contextoConfirmacion' => $contexto,
    'accionConfirmacion' => $revision['cambia'] ? $confirmar : 'Confirmar sin cambios',
])
    @if ($operacion === 'renombrar' || $operacion === 'asignar')
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
            @if ($operacion === 'asignar')
                <h3 class="text-lg font-semibold">Cuenta de {{ $revision['usuario']->name }} {{ $revision['usuario']->apellido }}</h3>
            @endif
            <dl class="grid gap-3 sm:grid-cols-2">
                <div class="min-w-0 rounded-lg bg-slate-50 p-3">
                    <dt class="text-sm font-semibold text-slate-700">{{ $operacion === 'renombrar' ? 'Nombre actual' : 'Rol anterior' }}</dt>
                    <dd class="break-words text-lg font-semibold">{{ $revision['antes']['denominacion'] }}</dd>
                </div>
                <div class="min-w-0 rounded-lg bg-indigo-50 p-3">
                    <dt class="text-sm font-semibold text-slate-700">{{ $operacion === 'renombrar' ? 'Nombre nuevo' : ($revision['cambia'] ? 'Rol nuevo' : 'Rol propuesto') }}</dt>
                    <dd class="break-words text-lg font-semibold">{{ $revision['despues']['denominacion'] }}</dd>
                </div>
            </dl>
            @if ($operacion === 'renombrar' && $revision['cambia'])
                <p><strong>El nombre anterior queda reservado para este mismo rol</strong>, incluso después de una baja. Se conservan el identificador, los permisos y las asignaciones.</p>
            @elseif ($operacion === 'asignar')
                <p>{{ $revision['cambia'] ? 'El nuevo rol reemplaza al actual. La cuenta seguirá teniendo un único rol.' : 'La cuenta conserva su rol actual.' }} Los perfiles y registros históricos se conservan.</p>
                @if ($revision['cambia'] && $revision['despues']['permisos'] === [])
                    <p class="rounded-lg bg-amber-50 p-3 text-amber-950">Con el rol nuevo, la cuenta quedará sin permisos funcionales heredados.</p>
                @endif
            @endif
        </section>
    @elseif ($operacion === 'baja')
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
            <h3 class="break-words text-lg font-semibold">{{ $revision['antes']['denominacion'] }}</h3>
            <dl class="grid gap-3 sm:grid-cols-3">
                <div><dt class="font-semibold">Estado actual</dt><dd>Vigente</dd></div>
                <div><dt class="font-semibold">Si confirmás</dt><dd>Retirado</dd></div>
                <div><dt class="font-semibold">Usuarios asignados</dt><dd>{{ $totalAsignados }}</dd></div>
            </dl>
            <div class="grid gap-3 sm:grid-cols-2">
                <section class="rounded-lg bg-slate-50 p-3"><h4 class="font-semibold">Qué cambia</h4><p>El rol deja de estar disponible para nuevas asignaciones.</p></section>
                <section class="rounded-lg bg-slate-50 p-3"><h4 class="font-semibold">Qué se conserva</h4><p>Su identificador, su historial y los nombres reservados para este rol.</p></section>
            </div>
            <p class="rounded-lg bg-amber-50 p-3 text-amber-950">Si aparece una asignación antes de confirmar, la baja se bloquea para que la cuenta conserve su rol.</p>
        </section>
    @endif

    @if (in_array($operacion, ['permisos', 'asignar'], true))
        <section aria-labelledby="delta-titulo" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <h3 id="delta-titulo" class="text-lg font-semibold">Cambios de permisos heredados</h3>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach (['altas' => ['Se agregan', 'bg-emerald-50'], 'bajas' => ['Se retiran', 'bg-rose-50'], 'permanencias' => ['Se conservan', 'bg-slate-50']] as $grupo => [$etiqueta, $fondo])
                    <section class="min-w-0 rounded-lg border border-slate-200 p-3">
                        <h4 class="inline-block rounded-full px-2.5 py-1 text-sm font-semibold {{ $fondo }}">{{ $etiqueta }}</h4>
                        <ul data-delta="{{ $grupo }}" class="mt-2 divide-y divide-slate-200 text-sm">
                            @forelse ($revision['diferencias'][$grupo] as $permiso)
                                <li class="break-words py-2">
                                    {{ $definiciones[$permiso]['etiqueta'] }}
                                    @if ($definiciones[$permiso]['ambito'])
                                        <span class="block text-slate-700">{{ $definiciones[$permiso]['ambito'] }}</span>
                                    @endif
                                </li>
                            @empty
                                <li class="py-2 text-slate-700">Ninguno.</li>
                            @endforelse
                        </ul>
                    </section>
                @endforeach
            </div>
        </section>
    @endif

    @if ($operacion === 'permisos')
        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <h3 class="text-lg font-semibold">Cuentas con el rol {{ $revision['antes']['denominacion'] }}</h3>
            <dl class="grid gap-3 sm:grid-cols-2">
                <div><dt class="font-semibold">Total de cuentas asignadas</dt><dd>{{ $totalAsignados }}</dd></div>
                <div><dt class="font-semibold">Dentro de tu ámbito de consulta</dt><dd>{{ $revision['beneficiariosVisibles']->count() }}</dd></div>
            </dl>
            <ul class="space-y-1">
                @forelse ($revision['beneficiariosVisibles'] as $beneficiario)
                    <li>{{ $beneficiario->name }} {{ $beneficiario->apellido }}</li>
                @empty
                    <li>No hay usuarios asignados visibles dentro de tu ámbito.</li>
                @endforelse
            </ul>
            <p>Si confirmás cambios, la composición se aplicará a todas las cuentas con este rol y a las futuras asignaciones. El rol de cada cuenta se conserva.</p>
        </section>
    @endif

    @unless ($revision['cambia'])
        <p role="status" class="rounded-lg bg-indigo-50 p-3 text-indigo-950">No hay cambios efectivos. Se conserva el estado sin generar una auditoría de cambio.</p>
    @endunless
@endcomponent
