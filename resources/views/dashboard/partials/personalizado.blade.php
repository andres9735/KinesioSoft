<section class="space-y-4 rounded-2xl bg-white p-6 shadow-sm">
    <h2 class="text-xl font-semibold">Tus funciones disponibles</h2>
    <p>Rol asignado: {{ $rolLabel }}.</p>
    @if (app(\App\Services\RolesPermisos\ResolverPermisosEfectivos::class)->puedeEntrarCatalogos($user))
        <a class="inline-flex rounded-lg bg-indigo-600 px-4 py-3 text-white" href="{{ route('catalogos.index') }}">Acceder a Catálogos</a>
    @else
        <p>Tu rol todavía no tiene funciones disponibles. Consultá con la administración si necesitás un cambio de acceso.</p>
    @endif
</section>
