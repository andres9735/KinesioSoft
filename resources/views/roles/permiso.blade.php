<article class="min-w-0 rounded-xl border border-gray-200 p-4">
    <h3 class="font-semibold text-gray-900">{{ $permiso['etiqueta'] }}</h3>
    <p class="mt-1 break-all font-mono text-base text-gray-600">{{ $permiso['nombre'] }}</p>
    <p class="mt-2 text-base text-gray-700">{{ $permiso['descripcion'] }}</p>
    <p class="mt-2 text-base font-semibold">
        {{ $permiso['clasificacion'] }}
        @if ($permiso['obligatorio'])
            · Obligatorio
        @endif
    </p>
    <p class="mt-2 text-base text-gray-700">{{ $permiso['restriccion'] }}</p>
</article>
