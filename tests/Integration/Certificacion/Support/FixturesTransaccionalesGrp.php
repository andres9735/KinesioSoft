<?php

namespace Tests\Integration\Certificacion\Support;

use App\Models\ColegioEmisor;
use App\Models\DeclaracionSaludPaciente;
use App\Models\EspecialidadKinesiologia;
use App\Models\HistoriaClinica;
use App\Models\ItemDatosClinicosBase;
use App\Models\Jurisdiccion;
use App\Models\Kinesiologa;
use App\Models\MatriculaProfesionalKinesiologia;
use App\Models\Paciente;
use App\Models\Role;
use App\Models\TituloProfesional;
use App\Models\Turno;
use App\Models\User;
use App\Models\VersionDatosClinicosBase;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

trait FixturesTransaccionalesGrp
{
    protected array $composicionesIniciales = [];

    /** Preparación MDB-08; no habilita commits ni sustituye el censo entre conexiones. */
    protected function prepararParSuperadminsCert(string $orden): array
    {
        $ajenos = User::query()->where('activo', true)->role('superadmin')->orderBy('id')->pluck('id')->all();
        if ($ajenos !== []) {
            throw new \RuntimeException('MDB-08 bloqueado: hay superadmins activos previos; no se inactivan para acomodar el ensayo.');
        }
        $a = $this->usuarioPropio('superadmin', 'SuperA');
        $b = $this->usuarioPropio('superadmin', 'SuperB');
        $this->assertTrue($this->registroCert()->propio('users', $a->id));
        $this->assertTrue($this->registroCert()->propio('users', $b->id));
        $plan = PlanEnsayosEspeciales::ultimoSuperadmin([], [(int) $a->id, (int) $b->id], $orden);
        $this->assertSame([(int) $a->id, (int) $b->id], User::query()->where('activo', true)->role('superadmin')->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all());

        return compact('a', 'b', 'plan');
    }

    protected function permisoReal(string $nombre): Permission
    {
        $p = Permission::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
        if ($p->wasRecentlyCreated) {
            $this->registrarIdFixture('permissions', $p->id);
        }

        return $p;
    }

    protected function revisionCert(User $actor, string $operacion, int $objetivo, array $propuesta): string
    {
        $this->actingAs($actor);
        $r = app(RevisarGestionRolesService::class)->preparar($actor, $operacion, $objetivo, $propuesta);

        return app(ContextoGestionRoles::class)->emitir($actor, 'certificacion-individual', $operacion, $objetivo,
            $r['propuesta'], $r['snapshot'], (int) app(EstadoGestionRoles::class)->exigir()->revision);
    }

    protected function prepararComposicionCompartida(): Role
    {
        $r = Role::query()->where('canonical_code', 'kinesiologo')->where('name', 'kinesiologo')->where('guard_name', 'web')->sole();
        $permitidos = [];
        foreach (['historias-clinicas.consultar', 'historias-clinicas.abrir', 'historias-clinicas.revisar', 'catalogos.consultar', 'catalogos.gestionar'] as $n) {
            $permitidos[] = (int) $this->permisoReal($n)->id;
        }
        $antes = DB::table('role_has_permissions')->where('role_id', $r->id)->orderBy('permission_id')->get()->map(fn ($p) => (array) $p)->all();
        $this->assertSame([], array_values(array_diff(array_map('intval', array_column($antes, 'permission_id')), $permitidos)));
        $this->composicionesIniciales[(int) $r->id] = $antes;
        $this->registroCert()->autorizarComposicionCompartida('MDB-06', $this->autorizarCompartidoCert(), (int) $r->id, $permitidos);
        $r->givePermissionTo(['historias-clinicas.consultar', 'historias-clinicas.abrir', 'historias-clinicas.revisar']);

        return $r;
    }

    protected function fallarSiguienteAuditoria(): object
    {
        $estado = (object) ['alcanzada' => false];
        DB::connection()->beforeExecuting(function ($sql) use ($estado): void {
            if (! $estado->alcanzada && preg_match('/\Ainsert into [\x60"]auditorias[\x60"]/D', $sql)) {
                $estado->alcanzada = true;
                throw new QueryException(DB::getDefaultConnection(), 'INSERT [fallo obligatorio sintético]', [], new \RuntimeException('Fallo sintético de auditoría'));
            }
        });

        return $estado;
    }

    protected function profesionalCert(): Kinesiologa
    {
        $t = TituloProfesional::create(['slug' => strtolower($this->namespaceFixture).'-titulo', 'nombre' => $this->namespaceFixture.' Título', 'activo' => true]);
        $e = EspecialidadKinesiologia::create(['slug' => strtolower($this->namespaceFixture).'-especialidad', 'nombre' => $this->namespaceFixture.' Especialidad', 'activo' => true]);
        $j = Jurisdiccion::create(['slug' => strtolower($this->namespaceFixture).'-jurisdiccion', 'nombre' => $this->namespaceFixture.' Jurisdicción', 'activo' => true]);
        $c = ColegioEmisor::create(['sigla' => strtoupper(substr(hash('sha256', $this->namespaceFixture), 0, 8)), 'nombre' => $this->namespaceFixture.' Colegio', 'jurisdiccion_id' => $j->id, 'activo' => true]);
        $u = $this->usuarioPropio('kinesiologo', 'Profesional');
        $u->forceFill(['dni' => (string) random_int(10000000, 99999999), 'fecha_nacimiento' => '1990-01-01', 'sexo' => 'femenino', 'telefono' => '3764000000'])->save();
        $k = Kinesiologa::create(['user_id' => $u->id, 'titulo_profesional_id' => $t->id]);
        MatriculaProfesionalKinesiologia::create(['kinesiologa_id' => $k->id, 'nro_matricula_profesional' => 'CERT-'.$u->id,
            'jurisdiccion_id' => $j->id, 'colegio_emisor_id' => $c->id, 'activa' => true]);
        $k->especialidades()->attach($e);

        return $k;
    }

    protected function historiaCert(): array
    {
        $k = $this->profesionalCert();
        $u = $this->usuarioPropio('paciente', 'Paciente');
        $p = Paciente::create(['user_id' => $u->id, 'activo' => true]);
        $d = DeclaracionSaludPaciente::create(['paciente_id' => $p->id, 'objetivo_salud' => 'Objetivo sintético de certificación',
            'peso_kg' => '70.00', 'altura_cm' => '170.00', 'ocupacion' => 'Ocupación sintética',
            'nivel_actividad_fisica' => 'MODERADO', 'detalle_actividad_fisica' => 'Actividad sintética de certificación',
            'antecedentes_respuesta' => 'si', 'cirugias_respuesta' => 'no', 'alergias_respuesta' => 'no', 'medicacion_respuesta' => 'no',
            'estado' => DeclaracionSaludPaciente::ESTADO_PENDIENTE_REVISION]);
        $d->items()->create(['tipo' => 'ANTECEDENTE', 'descripcion' => 'Original sintético propio']);
        $t = Turno::factory()->for($k)->for($p)->create();
        $h = HistoriaClinica::create(['paciente_id' => $p->id, 'nro_historia_clinica' => $this->namespaceFixture, 'activa' => true]);
        // Datos sintéticos explícitos: no requiere descubrir columnas adicionales
        // por mass assignment. save conserva eventos, validaciones y guardas SQL.
        $v = new VersionDatosClinicosBase;
        $v->forceFill(['historia_clinica_id' => $h->id, 'kinesiologa_id' => $k->id, 'autor_user_id' => $k->user_id,
            'especialidad_id' => $k->especialidades()->sole()->id, 'turno_origen_id' => $t->id, 'numero_version' => 1,
            'clave_apertura' => (string) Str::uuid(), 'huella_solicitud' => str_repeat('a', 64), 'autor_nombre_snapshot' => 'Autor sintético',
            'especialidad_nombre_snapshot' => 'Especialidad sintética', 'origen' => 'CARGA_PROFESIONAL_DIRECTA',
            'procedencia_relevamiento' => 'REFERIDO_PACIENTE', 'relevamientos' => [], 'resultado_nucleo_familiar' => 'INFORMACION_NO_DISPONIBLE', 'created_at' => now()])->save();
        (new ItemDatosClinicosBase)->forceFill(['version_datos_clinicos_base_id' => $v->id, 'tipo' => 'personales',
            'descripcion' => 'Versión sintética original', 'procedencia' => 'REFERIDO_PACIENTE', 'estado_codificacion' => 'PENDIENTE_CODIFICACION'])->save();

        return compact('k', 'p', 'd', 't', 'h', 'v');
    }

    protected function huellasHistoriaPropia(): array
    {
        $huellas = [];
        foreach ($this->registroCert()->ids() as $tabla => $ids) {
            if (in_array($tabla, RegistroFixtures::CLINICAS, true)) {
                $huellas[$tabla] = hash('sha256', json_encode(DB::table($tabla)->whereIn('id', $ids)->orderBy('id')->get()->all(), JSON_THROW_ON_ERROR));
            }
        }
        $k = $this->registroCert()->ids()['kinesiologas'] ?? [];
        $huellas['kinesiologa_especialidad'] = hash('sha256', json_encode(DB::table('kinesiologa_especialidad')->whereIn('kinesiologa_id', $k)->orderBy('especialidad_id')->get()->all(), JSON_THROW_ON_ERROR));
        $turnos = $this->registroCert()->ids()['turnos'] ?? [];
        $huellas['revisiones_enlace_asistencia_turno'] = hash('sha256', json_encode(DB::table('revisiones_enlace_asistencia_turno')->whereIn('turno_id', $turnos)->orderBy('turno_id')->get()->all(), JSON_THROW_ON_ERROR));

        return $huellas;
    }
}
