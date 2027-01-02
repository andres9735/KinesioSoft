<?php

use App\Http\Controllers\AgendaAtencionController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AlertasRecordatorioController;
use App\Http\Controllers\AnulacionBloqueoAgendaController;
use App\Http\Controllers\AnulacionConfiguracionAgendaController;
use App\Http\Controllers\AperturaHistoriaClinicaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\BloqueoAgendaController;
use App\Http\Controllers\CambioDuracionAgendaController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CatalogoPermisosController;
use App\Http\Controllers\CategoriaClinicaController;
use App\Http\Controllers\ColegioEmisorController;
use App\Http\Controllers\ConfiguracionAgendaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DescargarDocumentoClinicoController;
use App\Http\Controllers\DiagnosticoClinicoController;
use App\Http\Controllers\EjercicioDomiciliarioController;
use App\Http\Controllers\EnlaceAsistenciaTurnoController;
use App\Http\Controllers\EspecialidadKinesiologiaController;
use App\Http\Controllers\GeografiaController;
use App\Http\Controllers\GestionPermisoController;
use App\Http\Controllers\GestionRolController;
use App\Http\Controllers\HistoriaClinicaDesdeTurnoController;
use App\Http\Controllers\HistorialConfiguracionAgendaController;
use App\Http\Controllers\JurisdiccionController;
use App\Http\Controllers\MisMatriculasProfesionalesController;
use App\Http\Controllers\MisTurnosController;
use App\Http\Controllers\OfertaAdelantoController;
use App\Http\Controllers\PerfilKinesiologaController;
use App\Http\Controllers\PerfilPacienteController;
use App\Http\Controllers\PermisosEfectivosUsuarioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PruebaFuncionalController;
use App\Http\Controllers\RevisionDeclaracionSaludController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\RolesUsuarioController;
use App\Http\Controllers\SolicitarTurnoController;
use App\Http\Controllers\TecnicaTerapeuticaController;
use App\Http\Controllers\TipoEquipoTerapeuticoController;
use App\Http\Controllers\TituloProfesionalController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ProtegerAccesoEnlaceAsistencia;
use App\Http\Middleware\ProtegerAccesoOfertaAdelanto;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/turnos/adelanto', [OfertaAdelantoController::class, 'mostrar'])
    ->withoutMiddleware('web')->middleware(ProtegerAccesoOfertaAdelanto::class)->name('turnos.adelanto.show');
Route::post('/turnos/adelanto/rechazar', [OfertaAdelantoController::class, 'rechazar'])
    ->withoutMiddleware('web')->middleware(ProtegerAccesoOfertaAdelanto::class)->name('turnos.adelanto.rechazar');
Route::post('/turnos/adelanto/aceptar', [OfertaAdelantoController::class, 'aceptar'])
    ->withoutMiddleware('web')->middleware(ProtegerAccesoOfertaAdelanto::class)->name('turnos.adelanto.aceptar');

// Canal específico por credencial: sin sesión, cookies ni autorización del portal.
Route::get('/turnos/asistencia', EnlaceAsistenciaTurnoController::class)
    ->withoutMiddleware('web')
    ->middleware(ProtegerAccesoEnlaceAsistencia::class)
    ->name('turnos.asistencia.show');

Route::post('/turnos/asistencia/decidir', [EnlaceAsistenciaTurnoController::class, 'decidir'])
    ->withoutMiddleware('web')
    ->middleware(ProtegerAccesoEnlaceAsistencia::class)
    ->name('turnos.asistencia.decidir');

Route::get('/turnos/asistencia/resultado', [EnlaceAsistenciaTurnoController::class, 'resultado'])
    ->withoutMiddleware('web')
    ->middleware(ProtegerAccesoEnlaceAsistencia::class)
    ->name('turnos.asistencia.resultado');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'perfil.completo', 'verified'])
    ->name('dashboard');

Route::get('/turnos/agenda-atencion', [AgendaAtencionController::class, 'index'])
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('turnos.agenda-atencion.index');

Route::get('/turnos/agenda-atencion/turnos/{turno}', [AgendaAtencionController::class, 'show'])
    ->whereNumber('turno')
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('turnos.agenda-atencion.show');

Route::get('/turnos/agenda-atencion/imprimir', [AgendaAtencionController::class, 'imprimir'])
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('turnos.agenda-atencion.imprimir');

Route::get('/turnos/agenda-atencion/pdf', [AgendaAtencionController::class, 'pdf'])
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('turnos.agenda-atencion.pdf');

Route::get('/documentos-clinicos/{documento}/descargar', DescargarDocumentoClinicoController::class)
    ->middleware(['auth', 'verified', 'perfil.completo'])
    ->name('documentos-clinicos.download');

Route::get('/turnos/agenda-atencion/turnos/{turno}/historia-clinica', HistoriaClinicaDesdeTurnoController::class)
    ->whereNumber('turno')
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('historia-clinica.desde-turno');

Route::get('/turnos/agenda-atencion/turnos/{turno}/historia-clinica/apertura', [AperturaHistoriaClinicaController::class, 'create'])
    ->whereNumber('turno')
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('historia-clinica.apertura.create');
Route::post('/turnos/agenda-atencion/turnos/{turno}/historia-clinica/apertura', [AperturaHistoriaClinicaController::class, 'store'])
    ->whereNumber('turno')
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('historia-clinica.apertura.store');

Route::get('/turnos/agenda-atencion/turnos/{turno}/historia-clinica/declaraciones/{declaracion}/revision', [RevisionDeclaracionSaludController::class, 'create'])
    ->whereNumber(['turno', 'declaracion'])
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('historia-clinica.revision.create');
Route::post('/turnos/agenda-atencion/turnos/{turno}/historia-clinica/declaraciones/{declaracion}/revision/vista-previa', [RevisionDeclaracionSaludController::class, 'preview'])
    ->whereNumber(['turno', 'declaracion'])
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('historia-clinica.revision.preview');
Route::post('/turnos/agenda-atencion/turnos/{turno}/historia-clinica/declaraciones/{declaracion}/revision/confirmar', [RevisionDeclaracionSaludController::class, 'confirmar'])
    ->whereNumber(['turno', 'declaracion'])
    ->middleware(['auth', 'perfil.kinesiologo', 'verified', 'perfil.completo'])
    ->name('historia-clinica.revision.confirmar');

Route::get('/turnos/mis-turnos', [MisTurnosController::class, 'index'])
    ->middleware(['auth', 'verified', 'perfil.completo', 'perfil.paciente'])
    ->name('turnos.mis-turnos.index');

Route::get('/turnos/mis-turnos/{turno}', [MisTurnosController::class, 'show'])
    ->whereNumber('turno')
    ->middleware(['auth', 'verified', 'perfil.completo', 'perfil.paciente'])
    ->name('turnos.mis-turnos.show');

Route::post('/turnos/mis-turnos/{turno}/confirmar-asistencia', [MisTurnosController::class, 'confirmar'])
    ->whereNumber('turno')
    ->middleware(['auth', 'verified', 'perfil.completo', 'perfil.paciente'])
    ->name('turnos.mis-turnos.confirmar');

Route::post('/turnos/mis-turnos/{turno}/cancelar', [MisTurnosController::class, 'cancelar'])
    ->whereNumber('turno')
    ->middleware(['auth', 'verified', 'perfil.completo', 'perfil.paciente'])
    ->name('turnos.mis-turnos.cancelar');

Route::middleware(['auth', 'verified', 'perfil.completo', 'perfil.paciente'])->group(function () {
    Route::get('/turnos/solicitar', [SolicitarTurnoController::class, 'create'])
        ->name('turnos.solicitar.create');
    Route::get('/turnos/solicitar/disponibilidad', [SolicitarTurnoController::class, 'disponibilidad'])
        ->name('turnos.solicitar.disponibilidad');
    Route::get('/turnos/solicitar/profesionales-disponibles', [SolicitarTurnoController::class, 'profesionalesDisponibles'])
        ->name('turnos.solicitar.profesionales-disponibles');
    Route::post('/turnos/solicitar', [SolicitarTurnoController::class, 'store'])
        ->name('turnos.solicitar.store');
});

/*
|--------------------------------------------------------------------------
| Completar perfil de paciente
|--------------------------------------------------------------------------
|
| Solo los usuarios autenticados con rol paciente pueden visualizar
| y enviar el formulario de perfil personal.
|
*/

Route::middleware(['auth', 'perfil.paciente'])->group(function () {
    Route::get(
        '/completar-perfil',
        [PerfilPacienteController::class, 'edit']
    )->name('perfil.completar');

    Route::post(
        '/completar-perfil/validar-paso-1',
        [PerfilPacienteController::class, 'validarPaso1']
    )->name('perfil.validar-paso-1');

    Route::post(
        '/completar-perfil/validar-paso-2',
        [PerfilPacienteController::class, 'validarPaso2']
    )->name('perfil.validar-paso-2');

    Route::post(
        '/completar-perfil',
        [PerfilPacienteController::class, 'update']
    )->name('perfil.actualizar');
});

Route::middleware(['auth', 'perfil.paciente'])
    ->prefix('geografia')
    ->name('geografia.')
    ->group(function () {
        Route::get('/provincias', [GeografiaController::class, 'provincias'])
            ->name('provincias.index');

        Route::get(
            '/provincias/{provincia}/localidades',
            [GeografiaController::class, 'localidades']
        )
            ->whereNumber('provincia')
            ->name('localidades.index');

        Route::get(
            '/localidades/{localidad}/calles',
            [GeografiaController::class, 'calles']
        )
            ->whereNumber('localidad')
            ->name('calles.index');
    });

/*
|--------------------------------------------------------------------------
| Completar perfil profesional
|--------------------------------------------------------------------------
|
| Solo los usuarios autenticados con rol kinesiólogo pueden visualizar
| y enviar el formulario de perfil profesional.
|
*/

Route::middleware(['auth', 'perfil.kinesiologo'])->group(function () {
    Route::get(
        '/completar-perfil-profesional',
        [PerfilKinesiologaController::class, 'edit']
    )->name('perfil.kinesiologa.completar');

    Route::post(
        '/completar-perfil-profesional',
        [PerfilKinesiologaController::class, 'update']
    )->name('perfil.kinesiologa.actualizar');
});

/*
|--------------------------------------------------------------------------
| Perfil general de usuario
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Matrículas profesionales de la kinesióloga
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'perfil.completo',
    'verified',
])->group(function () {
    Route::prefix('perfil-profesional/matriculas')
        ->name('perfil.kinesiologa.matriculas.')
        ->group(function () {
            Route::get(
                '/',
                [MisMatriculasProfesionalesController::class, 'index']
            )->name('index');

            Route::get(
                '/crear',
                [MisMatriculasProfesionalesController::class, 'create']
            )->name('create');

            Route::post(
                '/',
                [MisMatriculasProfesionalesController::class, 'store']
            )->name('store');

            Route::get(
                '/{matricula}/editar',
                [MisMatriculasProfesionalesController::class, 'edit']
            )->name('edit');

            Route::put(
                '/{matricula}',
                [MisMatriculasProfesionalesController::class, 'update']
            )->name('update');

            Route::patch(
                '/{matricula}/toggle-activa',
                [MisMatriculasProfesionalesController::class, 'toggleActiva']
            )->name('toggle-activa');
        });
});

/*
|--------------------------------------------------------------------------
| Administración
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'perfil.completo',
    'verified',
    'admin.or.superadmin',
])->group(function () {

    Route::get('/alertas/recordatorios', AlertasRecordatorioController::class)
        ->name('turnos.recordatorios.alertas');

    /*
    |--------------------------------------------------------------------------
    | Auditoría
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/auditorias',
        [AuditoriaController::class, 'index']
    )->name('auditorias.index');

    Route::post(
        '/auditorias/exportar-pdf',
        [AuditoriaController::class, 'exportarPdf']
    )->name('auditorias.exportar-pdf');

    /*
    |--------------------------------------------------------------------------
    | Usuarios
    |--------------------------------------------------------------------------
    */

    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('usuarios.index');

    Route::get('/roles', [RolController::class, 'index'])->name('roles.index');
    Route::get('/roles/crear', [RolController::class, 'create'])->name('roles.create');
    Route::post('/roles/revisar-creacion', [RolController::class, 'review'])->name('roles.review');
    Route::post('/roles', [RolController::class, 'store'])->name('roles.store');
    Route::get('/roles/{rol}', [RolController::class, 'show'])->whereNumber('rol')->name('roles.show');
    Route::get('/permisos', CatalogoPermisosController::class)->name('permisos.index');
    Route::prefix('permisos')->name('permisos.')->controller(GestionPermisoController::class)->group(function () {
        Route::get('/crear', 'formulario')->name('crear.formulario');
        Route::post('/crear/revisar', 'revisar')->name('crear.revisar');
        Route::post('/', 'confirmar')->name('crear.confirmar');
        Route::get('/{permiso}', 'detalle')->whereNumber('permiso')->name('detalle');
        Route::get('/{permiso}/editar', 'formulario')->whereNumber('permiso')->name('editar.formulario');
        Route::post('/{permiso}/editar/revisar', 'revisar')->whereNumber('permiso')->name('editar.revisar');
        Route::put('/{permiso}', 'confirmar')->whereNumber('permiso')->name('editar.confirmar');
        Route::get('/{permiso}/baja', 'formulario')->whereNumber('permiso')->name('baja.formulario');
        Route::post('/{permiso}/baja/revisar', 'revisar')->whereNumber('permiso')->name('baja.revisar');
        Route::delete('/{permiso}', 'confirmar')->whereNumber('permiso')->name('baja.confirmar');
    });

    Route::get('/roles/{rol}/renombrar', [GestionRolController::class, 'renombrar'])->whereNumber('rol')->name('roles.renombrar.formulario');
    Route::post('/roles/{rol}/renombrar/revisar', [GestionRolController::class, 'revisarRenombrado'])->whereNumber('rol')->name('roles.renombrar.revisar');
    Route::put('/roles/{rol}', [GestionRolController::class, 'confirmarRenombrado'])->whereNumber('rol')->name('roles.renombrar.confirmar');
    Route::get('/roles/{rol}/baja', [GestionRolController::class, 'baja'])->whereNumber('rol')->name('roles.baja.formulario');
    Route::post('/roles/{rol}/baja/revisar', [GestionRolController::class, 'revisarBaja'])->whereNumber('rol')->name('roles.baja.revisar');
    Route::delete('/roles/{rol}', [GestionRolController::class, 'confirmarBaja'])->whereNumber('rol')->name('roles.baja.confirmar');
    Route::get('/roles/{rol}/permisos', [GestionRolController::class, 'permisos'])->whereNumber('rol')->name('roles.permisos.formulario');
    Route::post('/roles/{rol}/permisos/revisar', [GestionRolController::class, 'revisarPermisos'])->whereNumber('rol')->name('roles.permisos.revisar');
    Route::put('/roles/{rol}/permisos', [GestionRolController::class, 'confirmarPermisos'])->whereNumber('rol')->name('roles.permisos.confirmar');
    Route::get('/usuarios/{user}/roles', [RolesUsuarioController::class, 'edit'])->whereNumber('user')->name('usuarios.roles.edit');
    Route::post('/usuarios/{user}/roles/revisar', [RolesUsuarioController::class, 'review'])->whereNumber('user')->name('usuarios.roles.revisar');
    Route::put('/usuarios/{user}/roles', [RolesUsuarioController::class, 'update'])->whereNumber('user')->name('usuarios.roles.confirmar');
    Route::get('/usuarios/{user}/permisos-efectivos', PermisosEfectivosUsuarioController::class)->whereNumber('user')->name('usuarios.permisos-efectivos');

    Route::get('/usuarios/crear', [UserController::class, 'create'])
        ->name('usuarios.create');

    Route::post('/usuarios', [UserController::class, 'store'])
        ->name('usuarios.store');

    Route::get('/usuarios/{user}/editar', [UserController::class, 'edit'])
        ->name('usuarios.edit');

    Route::put('/usuarios/{user}', [UserController::class, 'update'])
        ->name('usuarios.update');

    Route::patch(
        '/usuarios/{user}/toggle-activo',
        [UserController::class, 'toggleActivo']
    )->name('usuarios.toggle-activo');

    /*
    |--------------------------------------------------------------------------
    | Catálogos
    |--------------------------------------------------------------------------
    */

    Route::prefix('catalogos')->name('catalogos.')->group(function () {
        Route::get('/', [CatalogoController::class, 'index'])
            ->name('index');

        /*
        |--------------------------------------------------------------------------
        | Jurisdicciones
        |--------------------------------------------------------------------------
        */

        Route::prefix('jurisdicciones')
            ->name('jurisdicciones.')
            ->group(function () {
                Route::get(
                    '/',
                    [JurisdiccionController::class, 'index']
                )->name('index');

                Route::get(
                    '/crear',
                    [JurisdiccionController::class, 'create']
                )->name('create');

                Route::post(
                    '/',
                    [JurisdiccionController::class, 'store']
                )->name('store');

                Route::get(
                    '/{jurisdiccion}',
                    [JurisdiccionController::class, 'show']
                )->name('show');

                Route::get(
                    '/{jurisdiccion}/editar',
                    [JurisdiccionController::class, 'edit']
                )->name('edit');

                Route::put(
                    '/{jurisdiccion}',
                    [JurisdiccionController::class, 'update']
                )->name('update');

                Route::patch(
                    '/{jurisdiccion}/inactivar',
                    [JurisdiccionController::class, 'inactivar']
                )->name('inactivar');

                Route::patch(
                    '/{jurisdiccion}/reactivar',
                    [JurisdiccionController::class, 'reactivar']
                )->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Títulos profesionales
        |--------------------------------------------------------------------------
        */

        Route::prefix('titulos-profesionales')
            ->name('titulos.')
            ->group(function () {
                Route::get(
                    '/',
                    [TituloProfesionalController::class, 'index']
                )->name('index');

                Route::get(
                    '/crear',
                    [TituloProfesionalController::class, 'create']
                )->name('create');

                Route::post(
                    '/',
                    [TituloProfesionalController::class, 'store']
                )->name('store');

                Route::get(
                    '/{titulo}',
                    [TituloProfesionalController::class, 'show']
                )->name('show');

                Route::get(
                    '/{titulo}/editar',
                    [TituloProfesionalController::class, 'edit']
                )->name('edit');

                Route::put(
                    '/{titulo}',
                    [TituloProfesionalController::class, 'update']
                )->name('update');

                Route::patch(
                    '/{titulo}/inactivar',
                    [TituloProfesionalController::class, 'inactivar']
                )->name('inactivar');

                Route::patch(
                    '/{titulo}/reactivar',
                    [TituloProfesionalController::class, 'reactivar']
                )->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Colegios emisores
        |--------------------------------------------------------------------------
        */

        Route::prefix('colegios-emisores')
            ->name('colegios.')
            ->group(function () {
                Route::get(
                    '/',
                    [ColegioEmisorController::class, 'index']
                )->name('index');

                Route::get(
                    '/crear',
                    [ColegioEmisorController::class, 'create']
                )->name('create');

                Route::post(
                    '/',
                    [ColegioEmisorController::class, 'store']
                )->name('store');

                Route::get(
                    '/{colegio}',
                    [ColegioEmisorController::class, 'show']
                )->name('show');

                Route::get(
                    '/{colegio}/editar',
                    [ColegioEmisorController::class, 'edit']
                )->name('edit');

                Route::put(
                    '/{colegio}',
                    [ColegioEmisorController::class, 'update']
                )->name('update');

                Route::patch(
                    '/{colegio}/inactivar',
                    [ColegioEmisorController::class, 'inactivar']
                )->name('inactivar');

                Route::patch(
                    '/{colegio}/reactivar',
                    [ColegioEmisorController::class, 'reactivar']
                )->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Especialidades de kinesiología
        |--------------------------------------------------------------------------
        */

        Route::prefix('especialidades-kinesiologia')
            ->name('especialidades.')
            ->group(function () {
                Route::get(
                    '/',
                    [EspecialidadKinesiologiaController::class, 'index']
                )->name('index');

                Route::get(
                    '/crear',
                    [EspecialidadKinesiologiaController::class, 'create']
                )->name('create');

                Route::post(
                    '/',
                    [EspecialidadKinesiologiaController::class, 'store']
                )->name('store');

                Route::get(
                    '/{especialidad}',
                    [EspecialidadKinesiologiaController::class, 'show']
                )->name('show');

                Route::get(
                    '/{especialidad}/editar',
                    [EspecialidadKinesiologiaController::class, 'edit']
                )->name('edit');

                Route::put(
                    '/{especialidad}',
                    [EspecialidadKinesiologiaController::class, 'update']
                )->name('update');

                Route::patch(
                    '/{especialidad}/inactivar',
                    [EspecialidadKinesiologiaController::class, 'inactivar']
                )->name('inactivar');

                Route::patch(
                    '/{especialidad}/reactivar',
                    [EspecialidadKinesiologiaController::class, 'reactivar']
                )->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Diagnósticos clínicos
        |--------------------------------------------------------------------------
        */

        Route::prefix('diagnosticos-clinicos')
            ->name('diagnosticos.')
            ->group(function () {
                Route::get(
                    '/',
                    [DiagnosticoClinicoController::class, 'index']
                )->name('index');

                Route::get(
                    '/create',
                    [DiagnosticoClinicoController::class, 'create']
                )->name('create');

                Route::post(
                    '/',
                    [DiagnosticoClinicoController::class, 'store']
                )->name('store');

                Route::get(
                    '/{diagnosticoClinico}',
                    [DiagnosticoClinicoController::class, 'show']
                )->name('show');

                Route::get(
                    '/{diagnosticoClinico}/edit',
                    [DiagnosticoClinicoController::class, 'edit']
                )->name('edit');

                Route::put(
                    '/{diagnosticoClinico}',
                    [DiagnosticoClinicoController::class, 'update']
                )->name('update');

                Route::patch(
                    '/{diagnosticoClinico}/inactivar',
                    [DiagnosticoClinicoController::class, 'inactivar']
                )->name('inactivar');

                Route::patch(
                    '/{diagnosticoClinico}/reactivar',
                    [DiagnosticoClinicoController::class, 'reactivar']
                )->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Pruebas funcionales
        |--------------------------------------------------------------------------
        */

        Route::prefix('pruebas-funcionales')
            ->name('pruebas.')
            ->group(function () {
                Route::get('/', [PruebaFuncionalController::class, 'index'])->name('index');
                Route::get('/create', [PruebaFuncionalController::class, 'create'])->name('create');
                Route::post('/', [PruebaFuncionalController::class, 'store'])->name('store');
                Route::get('/{pruebaFuncional}', [PruebaFuncionalController::class, 'show'])->name('show');
                Route::get('/{pruebaFuncional}/edit', [PruebaFuncionalController::class, 'edit'])->name('edit');
                Route::put('/{pruebaFuncional}', [PruebaFuncionalController::class, 'update'])->name('update');
                Route::patch('/{pruebaFuncional}/inactivar', [PruebaFuncionalController::class, 'inactivar'])->name('inactivar');
                Route::patch('/{pruebaFuncional}/reactivar', [PruebaFuncionalController::class, 'reactivar'])->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Técnicas terapéuticas
        |--------------------------------------------------------------------------
        */

        Route::prefix('tecnicas-terapeuticas')
            ->name('tecnicas.')
            ->group(function () {
                Route::get('/', [TecnicaTerapeuticaController::class, 'index'])->name('index');
                Route::get('/create', [TecnicaTerapeuticaController::class, 'create'])->name('create');
                Route::post('/', [TecnicaTerapeuticaController::class, 'store'])->name('store');
                Route::get('/{tecnicaTerapeutica}', [TecnicaTerapeuticaController::class, 'show'])->name('show');
                Route::get('/{tecnicaTerapeutica}/edit', [TecnicaTerapeuticaController::class, 'edit'])->name('edit');
                Route::put('/{tecnicaTerapeutica}', [TecnicaTerapeuticaController::class, 'update'])->name('update');
                Route::patch('/{tecnicaTerapeutica}/inactivar', [TecnicaTerapeuticaController::class, 'inactivar'])->name('inactivar');
                Route::patch('/{tecnicaTerapeutica}/reactivar', [TecnicaTerapeuticaController::class, 'reactivar'])->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Categorías clínicas
        |--------------------------------------------------------------------------
        */

        Route::prefix('categorias-clinicas')
            ->name('categorias.')
            ->group(function () {
                Route::get('/', [CategoriaClinicaController::class, 'index'])->name('index');
                Route::get('/create', [CategoriaClinicaController::class, 'create'])->name('create');
                Route::post('/', [CategoriaClinicaController::class, 'store'])->name('store');
                Route::get('/{categoriaClinica}', [CategoriaClinicaController::class, 'show'])->name('show');
                Route::get('/{categoriaClinica}/edit', [CategoriaClinicaController::class, 'edit'])->name('edit');
                Route::put('/{categoriaClinica}', [CategoriaClinicaController::class, 'update'])->name('update');
                Route::patch('/{categoriaClinica}/inactivar', [CategoriaClinicaController::class, 'inactivar'])->name('inactivar');
                Route::patch('/{categoriaClinica}/reactivar', [CategoriaClinicaController::class, 'reactivar'])->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Ejercicios domiciliarios
        |--------------------------------------------------------------------------
        */

        Route::prefix('ejercicios-domiciliarios')
            ->name('ejercicios.')
            ->group(function () {
                Route::get('/', [EjercicioDomiciliarioController::class, 'index'])->name('index');
                Route::get('/create', [EjercicioDomiciliarioController::class, 'create'])->name('create');
                Route::post('/', [EjercicioDomiciliarioController::class, 'store'])->name('store');
                Route::get('/{ejercicioDomiciliario}', [EjercicioDomiciliarioController::class, 'show'])->name('show');
                Route::get('/{ejercicioDomiciliario}/edit', [EjercicioDomiciliarioController::class, 'edit'])->name('edit');
                Route::put('/{ejercicioDomiciliario}', [EjercicioDomiciliarioController::class, 'update'])->name('update');
                Route::patch('/{ejercicioDomiciliario}/inactivar', [EjercicioDomiciliarioController::class, 'inactivar'])->name('inactivar');
                Route::patch('/{ejercicioDomiciliario}/reactivar', [EjercicioDomiciliarioController::class, 'reactivar'])->name('reactivar');
            });

        /*
        |--------------------------------------------------------------------------
        | Tipos de equipo terapéutico
        |--------------------------------------------------------------------------
        */

        Route::prefix('tipos-equipo-terapeutico')
            ->name('tipos-equipo.')
            ->group(function () {
                Route::get('/', [TipoEquipoTerapeuticoController::class, 'index'])->name('index');
                Route::get('/create', [TipoEquipoTerapeuticoController::class, 'create'])->name('create');
                Route::post('/', [TipoEquipoTerapeuticoController::class, 'store'])->name('store');
                Route::get('/{tipoEquipoTerapeutico}', [TipoEquipoTerapeuticoController::class, 'show'])->name('show');
                Route::get('/{tipoEquipoTerapeutico}/edit', [TipoEquipoTerapeuticoController::class, 'edit'])->name('edit');
                Route::put('/{tipoEquipoTerapeutico}', [TipoEquipoTerapeuticoController::class, 'update'])->name('update');
                Route::patch('/{tipoEquipoTerapeutico}/inactivar', [TipoEquipoTerapeuticoController::class, 'inactivar'])->name('inactivar');
                Route::patch('/{tipoEquipoTerapeutico}/reactivar', [TipoEquipoTerapeuticoController::class, 'reactivar'])->name('reactivar');
            });
    });
});

/*
|--------------------------------------------------------------------------
| Agenda de atención de la kinesióloga
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'perfil.completo',
    'perfil.kinesiologo',
])
    ->prefix('turnos/agenda')
    ->name('turnos.agenda.')
    ->group(function () {
        Route::get('/', [AgendaController::class, 'index'])
            ->name('index');

        Route::get('/configuraciones/crear', [ConfiguracionAgendaController::class, 'create'])
            ->name('configuraciones.create');
        Route::post('/configuraciones', [ConfiguracionAgendaController::class, 'store'])
            ->name('configuraciones.store');
        Route::get('/configuraciones/historial', [HistorialConfiguracionAgendaController::class, 'index'])
            ->name('configuraciones.historial');

        Route::get('/duracion/crear', [CambioDuracionAgendaController::class, 'create'])
            ->name('duracion.create');
        Route::post('/duracion', [CambioDuracionAgendaController::class, 'store'])
            ->name('duracion.store');

        Route::get('/configuraciones/{configuracion}/editar', [ConfiguracionAgendaController::class, 'edit'])
            ->whereNumber('configuracion')
            ->name('configuraciones.edit');
        Route::put('/configuraciones/{configuracion}', [ConfiguracionAgendaController::class, 'update'])
            ->whereNumber('configuracion')
            ->name('configuraciones.update');
        Route::get('/configuraciones/{configuracion}/anular', [AnulacionConfiguracionAgendaController::class, 'create'])
            ->whereNumber('configuracion')
            ->name('configuraciones.anular.create');
        Route::patch('/configuraciones/{configuracion}/anular', [AnulacionConfiguracionAgendaController::class, 'store'])
            ->whereNumber('configuracion')
            ->name('configuraciones.anular.store');
        Route::get('/configuraciones/{configuracion}', [ConfiguracionAgendaController::class, 'show'])
            ->whereNumber('configuracion')
            ->name('configuraciones.show');

        Route::get('/bloqueos/crear', [BloqueoAgendaController::class, 'create'])
            ->name('bloqueos.create');
        Route::post('/bloqueos/revisar', [BloqueoAgendaController::class, 'review'])
            ->name('bloqueos.review');
        Route::post('/bloqueos', [BloqueoAgendaController::class, 'store'])
            ->name('bloqueos.store');
        Route::get('/bloqueos/{bloqueo}/anular', [AnulacionBloqueoAgendaController::class, 'create'])
            ->whereNumber('bloqueo')
            ->name('bloqueos.anular.create');
        Route::patch('/bloqueos/{bloqueo}/anular', [AnulacionBloqueoAgendaController::class, 'store'])
            ->whereNumber('bloqueo')
            ->name('bloqueos.anular.store');
        Route::get('/bloqueos/{bloqueo}', [BloqueoAgendaController::class, 'show'])
            ->whereNumber('bloqueo')
            ->name('bloqueos.show');
    });

require __DIR__.'/auth.php';
