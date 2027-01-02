<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consulta de roles no disponible — KinesioSoft</title>
    @php($esRevision = request()->routeIs('roles.renombrar.*', 'roles.baja.*', 'roles.permisos.*', 'roles.review', 'roles.store', 'usuarios.roles.*'))
    @vite($esRevision ? ['resources/css/app.css', 'resources/js/app.js'] : ['resources/css/app.css'])
</head>
<body class="bg-gray-100 font-sans text-gray-900">
    <main class="mx-auto max-w-2xl px-4 py-12">
        <section role="alert" class="rounded-2xl bg-white p-6 shadow-sm">
            @if ($bajaBloqueada ?? false)
                <h1 class="text-2xl font-semibold">Baja bloqueada</h1>
                <div class="mt-4 space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-950" @if (! request()->isMethod('GET')) data-error-revision-rol="{{ $mensaje }}" @endif>
                    <p>{{ $mensaje }}</p>
                    <p>La baja requiere que el rol esté libre de asignaciones, incluidas las de cuentas inactivas.</p>
                    <p>Cambiá el rol de los usuarios asignados desde Gestión de Usuarios antes de volver a revisar. Así cada cuenta conserva un rol vigente.</p>
                </div>
            @else
                <h1 class="text-2xl font-semibold" @if ($esRevision) data-error-revision-rol="{{ $mensaje }}" @endif>{{ $mensaje }}</h1>
                @unless ($esRevision)
                    <p class="mt-4">No se presenta un resultado parcial. Volvé a intentar la consulta más tarde.</p>
                @endunless
            @endif
            @if (request()->routeIs('usuarios.roles.*'))
                <a href="{{ route('usuarios.index') }}" class="mt-6 inline-block text-indigo-700 underline">Volver a Usuarios</a>
            @else
                <a href="{{ route('roles.index') }}" class="mt-6 inline-block text-indigo-700 underline">Volver al listado de roles</a>
            @endif
        </section>
    </main>
</body>
</html>
