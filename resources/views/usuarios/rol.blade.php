<x-app-layout>
    <x-slot name="header"><h1 class="text-2xl font-semibold text-gray-800">Cambiar rol de {{ $usuario->name }} {{ $usuario->apellido }}</h1></x-slot>
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8">
        <a href="{{ route('usuarios.index') }}" class="text-indigo-700 underline">Volver a Usuarios</a>
        @if ($errors->any())<div role="alert" tabindex="-1" autofocus class="rounded-lg bg-red-50 p-4"><h2>Revisá la propuesta</h2><ul>@foreach ($errors->all() as $error)<li><a class="underline" href="#rol_id">{{ $error }}</a></li>@endforeach</ul></div>@endif
        @if ($roles->isEmpty())
            <p role="status" class="rounded-xl bg-slate-50 p-4">No hay destinos compatibles disponibles.</p>
        @else
        <div class="grid gap-5 lg:grid-cols-5">
        <form method="POST" action="{{ route('usuarios.roles.revisar', $usuario->id) }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-3">
            @csrf
            <h2 class="text-lg font-semibold">Rol de destino</h2>
            <x-input-label for="rol_id" value="Rol propuesto" />
            <select id="rol_id" name="rol_id" required aria-describedby="rol-ayuda rol-error" aria-invalid="{{ $errors->has('rol_id') ? 'true' : 'false' }}" class="w-full rounded-md border-gray-300">
                @foreach ($roles as $rol)<option value="{{ $rol->id }}" @selected(old('rol_id', $revision['propuesta']['rol_id'] ?? $rolActual->id) == $rol->id)>{{ $rol->name }} — {{ $rol->canonical_code ? 'Canónico' : 'Personalizado' }}</option>@endforeach
            </select>
            <div id="rol-error"><x-input-error :messages="$errors->get('rol_id')" /></div>
            <p id="rol-ayuda">Cada usuario tiene un único rol. Si confirmás el cambio, el destino reemplaza al rol actual.</p>
            <x-primary-button id="revisar-rol">Revisar cambio de rol</x-primary-button>
        </form>
        <aside class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold">Cuenta y rol actual</h2>
            <dl class="space-y-2">
                <div><dt class="text-sm font-semibold">Estado de la cuenta</dt><dd>{{ $usuario->activo ? 'Activa' : 'Inactiva' }}</dd></div>
                <div><dt class="text-sm font-semibold">Rol vigente</dt><dd class="break-words">{{ $rolActual->name }}</dd></div>
            </dl>
            <p class="text-slate-700">Se conservan los perfiles y los registros históricos de la cuenta.</p>
        </aside>
        </div>
        @endif
        @isset($revision)
            @include('roles.revision-operacion')
        @endisset
    </div>
</x-app-layout>
