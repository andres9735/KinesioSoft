<x-app-layout>
    <x-slot name="header"><h1 class="text-2xl font-semibold text-gray-800">Crear rol personalizado</h1></x-slot>
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-base leading-relaxed sm:px-6">
        @if ($errors->any())
            <div role="alert" tabindex="-1" autofocus class="rounded-xl border border-red-300 bg-red-50 p-4 text-red-900">
                <h2 class="font-semibold">Revisá la propuesta</h2>
                <ul class="list-inside list-disc">@foreach ($errors->all() as $mensaje)<li><a href="#denominacion" class="underline">{{ $mensaje }}</a></li>@endforeach</ul>
            </div>
        @endif
        <div class="grid gap-5 lg:grid-cols-5">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-3">
            <h2 class="mb-4 text-lg font-semibold">Denominación del rol</h2>
            <form method="POST" action="{{ route('roles.review') }}" class="space-y-6">
                @csrf
                <div>
                    <x-input-label for="denominacion" value="Denominación (obligatoria)" />
                    @php($borradorNombre = old('denominacion', $nombre['nombre'] ?? ''))
                    <x-text-input id="denominacion" name="denominacion" type="text" required maxlength="100" class="mt-1 w-full" :value="is_string($borradorNombre) ? $borradorNombre : ''" aria-describedby="denominacion-ayuda denominacion-error" :aria-invalid="$errors->has('denominacion') ? 'true' : 'false'" />
                    <p id="denominacion-ayuda" class="mt-2 text-gray-600">Hasta 100 caracteres visibles. No se admiten nombres canónicos ni equivalentes de denominaciones vigentes o históricas. Se conservan los espacios interiores y los signos.</p>
                    <div id="denominacion-error"><x-input-error :messages="$errors->get('denominacion')" /></div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <x-primary-button id="revisar-rol" class="justify-center">Revisar creación</x-primary-button>
                    <a href="{{ route('roles.index') }}" class="rounded-md px-4 py-3 text-center text-indigo-700 underline focus:outline-none focus:ring-2 focus:ring-indigo-500">Cancelar</a>
                </div>
            </form>
        </section>
        <aside class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold">Rol inicial</h2>
            <p>La creación no concede permisos ni asigna este rol a usuarios. Puede ser el único rol de una cuenta.</p>
            @include('roles.catalogo-creacion')
            <p class="text-slate-700">Su denominación permanecerá reservada para esta identidad.</p>
        </aside>
        </div>

        @isset($contexto)
            @component('roles.modal-revision', [
                'tituloModal' => 'Revisar creación',
                'destinoConfirmacion' => route('roles.store'),
                'metodoConfirmacion' => 'POST',
                'contextoConfirmacion' => $contexto,
                'accionConfirmacion' => 'Confirmar creación',
            ])
                <section class="space-y-2 rounded-xl border border-slate-200 bg-white p-4">
                    <h3 class="text-sm font-semibold text-slate-700">Nombre propuesto</h3>
                    <p class="break-words text-xl font-semibold">{{ $nombre['nombre'] }}</p>
                    <p>El rol personalizado empieza sin permisos ni usuarios asignados.</p>
                </section>
            @endcomponent
        @endisset
    </div>
</x-app-layout>
