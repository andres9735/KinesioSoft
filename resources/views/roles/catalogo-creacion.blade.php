@if ($delegables)
    <p class="text-gray-600">Hay permisos operativos delegables disponibles: {{ implode(', ', $delegables) }}. Podrán configurarse después, si son compatibles; la creación mantiene el rol vacío.</p>
@else
    <p class="text-gray-600">Actualmente no hay permisos operativos delegables. Crear este rol no habilitará nuevas operaciones.</p>
@endif
