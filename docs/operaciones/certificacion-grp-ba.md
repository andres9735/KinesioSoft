# GRP-01…06 — B-A: preparación offline de certificación

Fecha: 05/12/2026. Metodología V1.1. Estado: infraestructura preparada y validada offline; pruebas físicas NO EJECUTADAS. No inicia B-M.

## Fuentes, alcance y conservación

- [Matriz académica aprobada](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md), secciones C, D (MDB-01…11), G y H. Se conserva sin cambios; SHA-256 `db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620`.
- [Diseño técnico y cierre B-L](../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md), AT-02/05/09/10, DT-03 y apartado del 04/12/2026. B-L histórico: individuales 134/784, puerta GRP 246/1430 y regresiones 85/372. No se repitieron ni sustituyeron sus resultados.
- [Respaldo y recuperación](respaldo-recuperacion-certificacion.md): captura y recuperación del 30/11/2026 verificadas en sus ejecuciones históricas; no son autorización vigente.
- [README del arnés](../../tests/Integration/Certificacion/README.md), código de soporte, suites, guardas y migraciones 000001/000002 leídos sin ejecutarlos.

Rama inicial/final: `feature/gestion-roles-permisos`; HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`. Índice sin cambios staged y stash `514c8a890a1b51caa07795ea410e724336fffdef` preservados. Se comparan huellas de 1047 archivos iniciales pertinentes y las 25 huellas finales de B-L. No se inspecciona `docs/archivo/` ni se modifica código funcional, vistas, Requests, Actions, pruebas Feature, migraciones, entorno, dependencias o arneses de respaldo/restauración.

## Tres estados de esquema, sin inferir el estado vivo

El [manifiesto estático](../../tests/Integration/Certificacion/Support/baseline-grp.json) fija nombres de tablas, nombres y SHA-256 de los 64 archivos locales de migración, e inventario de seis triggers. Los 65 nombres históricos se derivaron de las migraciones anteriores y se contrastaron con los nombres del inventario del respaldo del 30/11/2026; no se leyó el dump SQL ni se publicaron filas, grants o credenciales. El hash del inventario se conserva en el manifiesto. Las cifras son expectativas, no constatación de MariaDB actual.

| Estado explícito | Tablas / migraciones registradas esperadas | Diferencias verificables |
|---|---:|---|
| A — anterior a GRP | 65 / 62 | Tablas históricas exactas, marcador y migrations incluidos; sin las tres tablas GRP ni columnas canonical_code/deleted_at. |
| B — después de 000001 | 68 / 63 | Añade role_name_reservations, role_module_state y role_operation_receipts; conserva IDs/pivotes; auditoria_id aún NOT NULL. |
| C — después de 000002 | 68 / 64 | Mismas 68 tablas; auditoria_id nullable y definiciones catalogos.consultar/catalogos.gestionar incorporadas por la migración. |

`BaselineEsquema` exige los nombres y migraciones exactos de la etapa elegida, con todos los archivos locales actuales íntegros. Por eso A no exige que el checkout vuelva a 62 archivos: compara sus 62 migraciones registradas con el subconjunto explícito del manifiesto de 64. No elige la etapa por un recuento ni avanza automáticamente a C.

En B/C comprueba las columnas críticas, canonical_code único nullable, nombre utf8mb4_bin, clave VARBINARY(1600) con UNIQUE completo sin prefijo, PK/índice único de comprobante, FK a roles/users/auditorias del mismo esquema con RESTRICT/NO ACTION y CHECK id=1/revision>=0. Rechaza motores distintos de InnoDB, formatos distintos de Dynamic, vistas, triggers alterados o tablas/migraciones inesperadas. La nulabilidad distingue B de C. El preflight usa sólo SELECT/SHOW de identidad y metadatos antes de los fixtures; no corrige el esquema.

Estas guardas detectan divergencias críticas; la comparación integral de SHOW CREATE, todas las FK/índices, defaults, JSON/CHECK y la ejecución de constraints pertenecen a MDB-11. Las consultas nuevas de information_schema están preparadas pero NO se enviaron a MariaDB. La ausencia completa de rutinas/eventos exige evidencia operativa vigente y cobertura de visibilidad en B-M; no se reutiliza la constatación administrativa vencida del 30/11.

### Dependencias que no se ejecutan

000001 usa ALTER/CREATE/INDEX/REFERENCES, alinea collation y crea tres tablas; no concilia ni inicializa estado. Revisar límites físicos de índices y DDL parcial del motor. 000002 combina ALTER con DML insertOrIgnore de dos permisos: no es una migración de sólo DDL; requiere autorizar también esos INSERT y revisar permisos específicos, sin usar otra cuenta como fallback. Los down() están bloqueados; no existe promesa de rollback del DDL ni se usa fresh/reset/wipe.

La conciliación es una operación separada: inventario histórico por ID, cuatro canónicos inequívocos, reservas completas y fila 1 en fase permitida. B/C de esquema no significan identidades conciliadas ni AT-10 realizado. MA/MDB-01 conservan EstadoGestionRoles::exigir/verificarReservas antes de operar. No se llama al comando de preparación, al seeder ni a AT-10.

## Selección cerrada y evidencia

El [catálogo de 46 selecciones](../../tests/Integration/Certificacion/Support/casos-grp.json) enlaza ID/variante, archivo y clase literales, método, dataset numérico exacto, estado de esquema, modalidad, criterio, datos/operación, aserciones, conexiones, limpieza y autorización. Incluye 16 variantes MC/MA existentes y tres alias MDB-01 sobre MA01/MA04; los alias no son pruebas adicionales. Las otras 27 entradas son contratos futuros bloqueados.

El lanzador admite dos formas excluyentes: `-Caso/-Variante` o `-Archivo/-Metodo` con `-Dataset` cuando lo exige el proveedor. Archivo puede ser la ruta literal del catálogo o su clase completa; no acepta carpetas, rutas alternativas ni expresiones de método. `-EstadoEsquema A|B|C` es obligatorio. Se retiró la selección masiva `-Grupo`: no se aceptan argumentos PHPUnit libres.

Antes de acceder a DPAPI, un proceso PHP `-n` sin PDO MySQL valida entrada cerrada, método/proveedor, hashes locales y descubrimiento XML cerrado. `-ValidarOffline` termina allí: no importa credenciales, no carga aplicación y no abre conexiones. `-AutorizarEjecucion` exige además una autorización operacional real del usuario para esa corrida; el switch no la otorga. Una entrada pendiente, concurrente, DDL o AT-10 se rechaza antes de DPAPI incluso con el switch.

El ejecutor vuelve a validar la selección, exige contexto protegido y mantiene destino/cuenta fijos. El bootstrap rechaza PHPUnit directo. La clase base comprueba clase, método y dataset realmente ejecutados antes de crear la aplicación. Se pasa a PHPUnit únicamente el archivo admitido y un filtro completo anclado de clase::método/dataset, generado desde el catálogo. Las guardas verificaron ese filtro mediante el descubrimiento real de PHPUnit, sin ejecutar los métodos físicos.

El JUnit individual debe contener exactamente un testcase de esa clase/método/dataset, aserciones positivas, cero errores/fallos/omisiones y salida 0. También se exige preflight físico y limpieza verificados. Una selección de cero casos, varios casos, incompleta o diferente nunca da PASS. Cada futura corrida crea directorio aleatorio propio bajo storage/framework/testing/certificacion-grp01, con junit.xml y resultado.json (fecha UTC, selección, identidad prevista/efectiva según preflight, resultado y limpieza). Se suprime cualquier aparición literal de la contraseña y se mantienen excepciones sanitizadas. La carpeta conserva su nombre histórico, no limita el caso a GRP-01.

### Comandos permitidos de validación offline

```powershell
powershell.exe -NoProfile -File .\tests\Integration\Certificacion\Ejecutar-Certificacion.ps1 -Caso MC01 -Variante unica -EstadoEsquema A -ValidarOffline
powershell.exe -NoProfile -File .\tests\Integration\Certificacion\Ejecutar-Certificacion.ps1 -Caso MDB-06 -Variante noop -EstadoEsquema C -ValidarOffline
powershell.exe -NoProfile -File .\tests\Integration\Certificacion\Ejecutar-Certificacion.ps1 -Archivo tests/Integration/Certificacion/CrearRolesMariaDbTest.php -Metodo test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion -Dataset 0 -EstadoEsquema C -ValidarOffline
```

VALIDADO_OFFLINE comprueba el contrato de selección, incluso para un método pendiente. No ejecuta la prueba ni lo habilita. Para una selección implementada, el comando físico futuro tendría la misma selección con `-AutorizarEjecucion` en lugar de `-ValidarOffline`, únicamente tras la aprobación operativa específica. No se ejecutó esa forma.

## Modalidades y protección de fixtures

### Integración transaccional ordinaria

Un único PDO cert, transacción exterior por caso y savepoints interiores. Se bloquean commit exterior, reconexión, PDO alternativo, conexiones dinámicas, DDL, SQL múltiple, comentarios, escritura sobre migrations/marcador y modificación de phase. Se conservan los fakes de correo/notificaciones/colas, HTTP sin solicitudes no simuladas, caché/sesiones array, NullHandler, storage/vistas/cachés propios y exportaciones visuales deshabilitadas.

RegistroFixtures captura automáticamente INSERT individuales de usuarios, roles, permisos, auditorías, reservas y comprobantes (incluidas denegaciones). Las escrituras de pivotes deben pertenecer al usuario/rol propio. UPDATE/DELETE deben comenzar su WHERE con una identidad registrada, sin OR/subconsultas; se revalida después de callbacks antes de PDO. No permite cambiar permisos de un canónico permanente ajeno. Los fixtures auxiliares conservan nombres aleatorios/correos example.invalid; en B/C reservan únicamente los roles recién creados, sin conciliar identidades históricas.

Al finalizar se revierte y se comprueba ausencia de IDs propios, pivotes por usuario/rol/permiso y conservación de la fila coordinadora. Ante fallo se intenta rollback de emergencia y la corrida falla. No hay limpieza global. El registro no contiene valores clínicos ni snapshots personales. Una inserción masiva de entidades con ID queda rechazada; los pivotes propios pueden usar INSERT múltiple validado.

Rollback no restaura AUTO_INCREMENT; los huecos se autorizan y registran, nunca se reinician secuencias. No acredita callbacks de commit físico, visibilidad de otra conexión, esperas o concurrencia. Los permisos reconocidos existentes se reutilizan; los ausentes que el ensayo necesite se crean sólo en su transacción. Para MDB-06, el canónico y todos sus beneficiarios deberán ser propios del destino descartable autorizado; la guarda actual impide modificar el canónico permanente.

### Concurrencia, commits y DDL

Los contratos se alojan en siete estructuras de suites futuras bajo EnsayoFisicoPendiente. Su setUp aborta y sus métodos permanecen incompletos: no contienen aserciones físicas implementadas. El selector los bloquea antes de credenciales. No heredan ni usan la transacción exterior ordinaria para fingir concurrencia.

B-M debe implementar conexiones/procesos independientes, barreras con plazo y ambos órdenes, comprobación desde conexión nueva, manifiesto de IDs/namespace, recuperación verificada y limpieza después de cerrar todas las conexiones. Se revisarán DDL, triggers y commits en etapas independientes sobre destino descartable identificado; no se conectará 3307 para esta campaña. No existe todavía un lanzador operativo para ese nuevo destino. No se propone habilitar sus métodos quitando únicamente el bloqueo.

## Fichas de los escenarios físicos aprobados

Las siguientes fichas conservan las entradas/operaciones, aserciones y límites de la sección D de la matriz. Los comandos individuales y métodos por variante figuran en la tabla posterior y el catálogo JSON. Todas las variantes físicas están NO EJECUTADAS.

| ID y fuente | Entrada y operación | Aserciones esperadas | Dependencia / límite |
|---|---|---|---|
| **MDB-01** — CA-02-06, T-05 | Actor/rol propios; crear, repetir y fallar auditoría, mediante variantes separadas de MA01/MA04. | Reserva/rol/auditoría/comprobante/revisión atómicos; mismo PDO; rollback y ausencia de IDs propios. | Actualizar baseline/selección; no repetirlo como SQLite. |
| **MDB-02** — DT-02, CA-02-03/04, CA-03-02/07 | Dos identidades sintéticas, variantes Unicode y claves largas; comprobar índice completo y FK. | Igualdad por normalizador, diferencias interiores preservadas, unicidad binaria y RESTRICT reales; sin truncamiento. | DDL ya preparado fuera del test. Ensayo de estructura preferentemente descartable. |
| **MDB-03** — CA-02-05/06, T-01/06 | Dos conexiones/procesos: misma creación/replay y revocación de actor frente a confirmación; barreras explícitas. | Una creación/auditoría por solicitud reconocida; sin autoridad si revocación consolidó primero. | Destino descartable y commits autorizados; no usar transacción exterior ordinaria. |
| **MDB-04** — CA-03-06, CA-04-07 | Dos revisiones y conexiones sobre mismo rol: renombrados, reservas equivalentes o configuraciones. Cada variante prepara datos propios. | Un resultado válido y conflicto de la otra propuesta; sin sobrescritura silenciosa; auditorías sólo de cambios reales. Verificar desde conexión nueva. | Ambos órdenes forzados; no inferir concurrencia de un incremento manual de revisión. |
| **MDB-05** — CA-03-05/07, D-09.10 | Conexión A asigna; B da baja. Repetir con orden inverso sobre fixtures nuevos. | Si asignación gana, baja rechazada; si baja gana, asignación rechazada. Ninguna referencia operativa inválida. | Limpieza por namespace tras finalizar conexiones; historial del fixture preservado hasta verificar. |
| **MDB-06** — CA-04-04/07/08, T-05 | Configurar adicionales de kinesiologo, no-op y fallo de auditoría con fixtures propios. | Obligatorios intactos, delta exacto, beneficiarios históricos, comprobante nullable y rollback real. | Actualizar guardas de composición; no modificar miembros reales del canónico permanente por inferencia. |
| **MDB-07** — CA-05-01/07/08 | Sustitución con historia sintética y dos sustituciones simultáneas sobre la misma cuenta. | Un rol final, historia/autorías iguales, conflicto sin acumulación; fallo de auditoría revierte perfil/pivote. | Variante ordinaria transaccional y variante concurrente separadas. |
| **MDB-08** — CA-05-05 | Dos superadmins sintéticos; dos inactivaciones independientes, con actores/objetivos definidos por reglas actuales. | Nunca quedan cero activos por la carrera; operación perdedora rechazada; auditoría coherente. | Destino descartable; ambos órdenes; no ejecutar contra cuentas administrativas permanentes. |
| **MDB-09** — T-06/07, AT-09 | Conexión clínica con contexto/relaciones antiguas frente a revocación o sustitución administrativa. Incluir fallo de invalidación posterior. | Revocación antes del punto decisivo → denegación; operación protegida primero → puede terminar y siguiente denegada. Historia válida no se revierte retrospectivamente. | REPEATABLE READ, lecturas bloqueantes actuales, procesos independientes y locks clínicos conservados. |
| **MDB-10** — D-07, AT-10, T-02/05/08 | Cinco profesionales sintéticos, 15 directos y miembros adicionales; inventariar/aplicar/verificar en procesos nuevos. | Herencia antes de retirar; exactamente 15 retirados, cero residuales, ajenos iguales; fase pendiente hasta verificación; replay y fallo posterior sin restauración automática. | Operación excepcional, commit físico y autorización propia; no activación real. |
| **MDB-11** — AT-02, migraciones 000001/000002 | Copia descartable con IDs/pivotes preexistentes; revisar y aplicar únicamente DDL autorizado; conciliar en etapa distinta. | IDs/FK/pivotes conservados, índices/collation/CHECK efectivos, comprobantes nullable, definiciones reales; DDL parcial detectado. | Preparación de esquema separada de pruebas funcionales; no rollback prometido para DDL. |

### Métodos, datasets y comando individual por variante

Cada fila identifica archivo y método exactos. El comando de la última columna es offline y puede revisarse sin credenciales. Para las entradas pendientes no existe todavía comando físico habilitado; B-M deberá implementar/revisar el protocolo y el destino antes de habilitarlo.

| Caso / variante | Archivo / método / dataset | Estado / modalidad / esquema | Comando individual offline |
|---|---|---|---|
| MC01 / unica | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_piloto_consulta_autorizada_del_listado` · sin dataset | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC01 -Variante unica -EstadoEsquema A -ValidarOffline` |
| MC02 / unica | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_catalogo_autorizado_interseca_definiciones_y_conserva_incidencias` · sin dataset | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC02 -Variante unica -EstadoEsquema A -ValidarOffline` |
| MC03 / unica | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_detalle_muestra_permisos_y_miembros_del_rol_propio` · sin dataset | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC03 -Variante unica -EstadoEsquema A -ValidarOffline` |
| MC04 / paciente | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_actor_ordinario_no_accede_a_los_tres_recorridos` · #0 | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC04 -Variante paciente -EstadoEsquema A -ValidarOffline` |
| MC04 / kinesiologo | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_actor_ordinario_no_accede_a_los_tres_recorridos` · #1 | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC04 -Variante kinesiologo -EstadoEsquema A -ValidarOffline` |
| MC05 / administrador | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_visibilidad_de_beneficiarios_segun_el_actor` · #0 | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC05 -Variante administrador -EstadoEsquema A -ValidarOffline` |
| MC05 / superadmin | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_visibilidad_de_beneficiarios_segun_el_actor` · #1 | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC05 -Variante superadmin -EstadoEsquema A -ValidarOffline` |
| MC06 / unica | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_asociaciones_spatie_son_integras_idempotentes_y_distinguen_directos` · sin dataset | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC06 -Variante unica -EstadoEsquema A -ValidarOffline` |
| MC07 / unica | [ConsultarRolesMariaDbTest.php](../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php) · `test_fallo_de_consulta_se_simula_sin_ddl` · sin dataset | implementado / transaccional / A,B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MC07 -Variante unica -EstadoEsquema A -ValidarOffline` |
| MA01 / administrador | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion` · #0 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA01 -Variante administrador -EstadoEsquema B -ValidarOffline` |
| MA01 / superadmin | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion` · #1 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA01 -Variante superadmin -EstadoEsquema B -ValidarOffline` |
| MA02 / doble | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_actor_incompatible_y_revision_sin_escritura_funcional` · #0 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA02 -Variante doble -EstadoEsquema B -ValidarOffline` |
| MA02 / paciente | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_actor_incompatible_y_revision_sin_escritura_funcional` · #1 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA02 -Variante paciente -EstadoEsquema B -ValidarOffline` |
| MA02 / kinesiologo | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_actor_incompatible_y_revision_sin_escritura_funcional` · #2 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA02 -Variante kinesiologo -EstadoEsquema B -ValidarOffline` |
| MA03 / unica | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_contexto_obsoleto_historico_y_reserva_protegida` · sin dataset | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA03 -Variante unica -EstadoEsquema B -ValidarOffline` |
| MA04 / unica | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_fallo_de_auditoria_revierte_creacion_reserva_revision_y_comprobante` · sin dataset | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MA04 -Variante unica -EstadoEsquema B -ValidarOffline` |
| MDB-01 / administrador | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion` · #0 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-01 -Variante administrador -EstadoEsquema B -ValidarOffline` |
| MDB-01 / superadmin | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion` · #1 | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-01 -Variante superadmin -EstadoEsquema B -ValidarOffline` |
| MDB-01 / fallo-auditoria | [CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) · `test_fallo_de_auditoria_revierte_creacion_reserva_revision_y_comprobante` · sin dataset | implementado / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-01 -Variante fallo-auditoria -EstadoEsquema B -ValidarOffline` |
| MDB-02 / unicode | [IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) · `test_mdb02_equivalencia_unicode` · sin dataset | pendiente-bm / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-02 -Variante unicode -EstadoEsquema B -ValidarOffline` |
| MDB-02 / clave-larga | [IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) · `test_mdb02_indice_completo` · sin dataset | pendiente-bm / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-02 -Variante clave-larga -EstadoEsquema B -ValidarOffline` |
| MDB-02 / fk-restrict | [IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) · `test_mdb02_fk_restrict` · sin dataset | pendiente-bm / transaccional / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-02 -Variante fk-restrict -EstadoEsquema B -ValidarOffline` |
| MDB-03 / creacion | [ConcurrenciaCreacionMariaDbTest.php](../../tests/Integration/Certificacion/ConcurrenciaCreacionMariaDbTest.php) · `test_mdb03_creacion_simultanea` · sin dataset | pendiente-bm / concurrencia / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-03 -Variante creacion -EstadoEsquema B -ValidarOffline` |
| MDB-03 / replay | [ConcurrenciaCreacionMariaDbTest.php](../../tests/Integration/Certificacion/ConcurrenciaCreacionMariaDbTest.php) · `test_mdb03_replay_simultaneo` · sin dataset | pendiente-bm / concurrencia / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-03 -Variante replay -EstadoEsquema B -ValidarOffline` |
| MDB-03 / revocacion | [ConcurrenciaCreacionMariaDbTest.php](../../tests/Integration/Certificacion/ConcurrenciaCreacionMariaDbTest.php) · `test_mdb03_revocacion_frente_confirmacion` · sin dataset | pendiente-bm / concurrencia / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-03 -Variante revocacion -EstadoEsquema B -ValidarOffline` |
| MDB-04 / renombrar | [IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) · `test_mdb04_renombrados_concurrentes` · sin dataset | pendiente-bm / concurrencia / B,C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-04 -Variante renombrar -EstadoEsquema B -ValidarOffline` |
| MDB-04 / permisos | [ConfigurarPermisosMariaDbTest.php](../../tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php) · `test_mdb04_configuraciones_concurrentes` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-04 -Variante permisos -EstadoEsquema C -ValidarOffline` |
| MDB-05 / asignacion-primero | [IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) · `test_mdb05_asignacion_precede_baja` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-05 -Variante asignacion-primero -EstadoEsquema C -ValidarOffline` |
| MDB-05 / baja-primero | [IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) · `test_mdb05_baja_precede_asignacion` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-05 -Variante baja-primero -EstadoEsquema C -ValidarOffline` |
| MDB-06 / adicionales | [ConfigurarPermisosMariaDbTest.php](../../tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php) · `test_mdb06_adicionales_clinicos` · sin dataset | pendiente-bm / transaccional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-06 -Variante adicionales -EstadoEsquema C -ValidarOffline` |
| MDB-06 / noop | [ConfigurarPermisosMariaDbTest.php](../../tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php) · `test_mdb06_noop` · sin dataset | pendiente-bm / transaccional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-06 -Variante noop -EstadoEsquema C -ValidarOffline` |
| MDB-06 / fallo-auditoria | [ConfigurarPermisosMariaDbTest.php](../../tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php) · `test_mdb06_rollback_auditoria` · sin dataset | pendiente-bm / transaccional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-06 -Variante fallo-auditoria -EstadoEsquema C -ValidarOffline` |
| MDB-07 / historia | [SustituirRolMariaDbTest.php](../../tests/Integration/Certificacion/SustituirRolMariaDbTest.php) · `test_mdb07_historia_conservada` · sin dataset | pendiente-bm / transaccional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-07 -Variante historia -EstadoEsquema C -ValidarOffline` |
| MDB-07 / fallo-auditoria | [SustituirRolMariaDbTest.php](../../tests/Integration/Certificacion/SustituirRolMariaDbTest.php) · `test_mdb07_rollback_auditoria` · sin dataset | pendiente-bm / transaccional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-07 -Variante fallo-auditoria -EstadoEsquema C -ValidarOffline` |
| MDB-07 / simultanea | [SustituirRolMariaDbTest.php](../../tests/Integration/Certificacion/SustituirRolMariaDbTest.php) · `test_mdb07_sustituciones_simultaneas` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-07 -Variante simultanea -EstadoEsquema C -ValidarOffline` |
| MDB-08 / orden-a | [SustituirRolMariaDbTest.php](../../tests/Integration/Certificacion/SustituirRolMariaDbTest.php) · `test_mdb08_inactivacion_orden_a` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-08 -Variante orden-a -EstadoEsquema C -ValidarOffline` |
| MDB-08 / orden-b | [SustituirRolMariaDbTest.php](../../tests/Integration/Certificacion/SustituirRolMariaDbTest.php) · `test_mdb08_inactivacion_orden_b` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-08 -Variante orden-b -EstadoEsquema C -ValidarOffline` |
| MDB-09 / revocacion-primero | [PermisosEfectivosMariaDbTest.php](../../tests/Integration/Certificacion/PermisosEfectivosMariaDbTest.php) · `test_mdb09_revocacion_precede_operacion` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-09 -Variante revocacion-primero -EstadoEsquema C -ValidarOffline` |
| MDB-09 / operacion-primero | [PermisosEfectivosMariaDbTest.php](../../tests/Integration/Certificacion/PermisosEfectivosMariaDbTest.php) · `test_mdb09_operacion_precede_revocacion` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-09 -Variante operacion-primero -EstadoEsquema C -ValidarOffline` |
| MDB-09 / fallo-cache | [PermisosEfectivosMariaDbTest.php](../../tests/Integration/Certificacion/PermisosEfectivosMariaDbTest.php) · `test_mdb09_fallo_invalidacion` · sin dataset | pendiente-bm / concurrencia / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-09 -Variante fallo-cache -EstadoEsquema C -ValidarOffline` |
| MDB-10 / aplicar | [TransicionClinicaMariaDbTest.php](../../tests/Integration/Certificacion/TransicionClinicaMariaDbTest.php) · `test_mdb10_transicion_sintetica` · sin dataset | pendiente-bm / commit-excepcional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-10 -Variante aplicar -EstadoEsquema C -ValidarOffline` |
| MDB-10 / replay | [TransicionClinicaMariaDbTest.php](../../tests/Integration/Certificacion/TransicionClinicaMariaDbTest.php) · `test_mdb10_replay_transicion` · sin dataset | pendiente-bm / commit-excepcional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-10 -Variante replay -EstadoEsquema C -ValidarOffline` |
| MDB-10 / fallo-posterior | [TransicionClinicaMariaDbTest.php](../../tests/Integration/Certificacion/TransicionClinicaMariaDbTest.php) · `test_mdb10_fallo_posterior` · sin dataset | pendiente-bm / commit-excepcional / C | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-10 -Variante fallo-posterior -EstadoEsquema C -ValidarOffline` |
| MDB-11 / 000001 | [MigracionesGrpMariaDbTest.php](../../tests/Integration/Certificacion/MigracionesGrpMariaDbTest.php) · `test_mdb11_estructura_000001` · sin dataset | pendiente-bm / ddl / A | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-11 -Variante 000001 -EstadoEsquema A -ValidarOffline` |
| MDB-11 / 000002 | [MigracionesGrpMariaDbTest.php](../../tests/Integration/Certificacion/MigracionesGrpMariaDbTest.php) · `test_mdb11_estructura_000002` · sin dataset | pendiente-bm / ddl / B | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-11 -Variante 000002 -EstadoEsquema B -ValidarOffline` |
| MDB-11 / parcial | [MigracionesGrpMariaDbTest.php](../../tests/Integration/Certificacion/MigracionesGrpMariaDbTest.php) · `test_mdb11_ddl_parcial` · sin dataset | pendiente-bm / ddl / A,B | `powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 -Caso MDB-11 -Variante parcial -EstadoEsquema A -ValidarOffline` |

## Verificación offline del 05/12/2026

Preflight del proceso de pruebas: PASS, sólo driver PDO SQLite, SQLite :memory: vacío, sin Laravel arrancado y sin PDO MySQL en padre/hijos. No se cargó .env ni se accedió a DPAPI. Los componentes que usan PDO crean únicamente SQLite en memoria; la gramática MySQL se inspecciona/compila sin enviarla a MariaDB. No hay fixtures persistentes.

| Clase de guardas | Casos | Aserciones | Resultado |
|---|---:|---:|---|
| `GuardasGrp02Test` | 16 | 21 | PASS |
| `GuardasCertificacionTest` | 121 | 196 | PASS |
| `RegistroFixturesTest` | 17 | 28 | PASS |
| `BaselineEsquemaTest` | 20 | 30 | PASS |
| `SeleccionCertificacionTest` | 74 | 470 | PASS |

Total final: **248 casos / 745 aserciones, cero errores, fallos u omisiones**, con orden aleatorio y semilla 20261205. Incluye 137 casos anteriores de guardas y 111 nuevos; no son pruebas funcionales MariaDB. Las corridas solapadas no se suman. No se ejecutaron las suites físicas ni la regresión funcional B-L.

Evidencia nueva ignorada por Git: `storage/framework/testing/grp-ba-20261205-057e912d/`. [JUnit definitivo](../../storage/framework/testing/grp-ba-20261205-057e912d/junit/guardas-verificado.xml), [resultados por clase](../../storage/framework/testing/grp-ba-20261205-057e912d/resultados-offline.json), [preflight](../../storage/framework/testing/grp-ba-20261205-057e912d/preflight-offline.json) y [validaciones del lanzador](../../storage/framework/testing/grp-ba-20261205-057e912d/validaciones-lanzador.json). No se sobrescribieron evidencias históricas.

Comando real de pruebas desde la raíz, precedido por PHPRC y PHP_INI_SCAN_DIR exclusivos:

```powershell
$baArea = 'C:/xampp/htdocs/Proyecto2026/KinesioSoft/storage/framework/testing/grp-ba-20261205-057e912d'
$baPhprcAnterior = $env:PHPRC
$baScanAnterior = $env:PHP_INI_SCAN_DIR
try {
  $env:PHPRC = "$baArea/php.ini"
  $env:PHP_INI_SCAN_DIR = "$baArea/scan"
  & C:/xampp/php/php.exe -c "$baArea/php.ini" vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap "$baArea/bootstrap-offline.php" --do-not-cache-result --order-by=random --random-order-seed=20261205 --log-junit "$baArea/junit/guardas-nueva-etiqueta.xml" tests/Unit/Certificacion
} finally {
  $env:PHPRC = $baPhprcAnterior
  $env:PHP_INI_SCAN_DIR = $baScanAnterior
}
```

Usar nombre JUnit nuevo, sin sobrescribir el definitivo. Para seleccionar un método de guardas de esta suite, añadir `--filter` con el nombre exacto conocido y sustituir el directorio por su archivo. Esta flexibilidad del comando local offline no se transmite al lanzador físico, que rechaza argumentos arbitrarios. El bootstrap no arranca la aplicación y exige que sólo esté disponible PDO SQLite.

Sintaxis de los 22 PHP intervenidos: PASS; Pint acotado `--test` sobre esos 22, con caché exclusiva: PASS ([log](../../storage/framework/testing/grp-ba-20261205-057e912d/logs/pint-verificado.txt)); sintaxis PowerShell: PASS. El XML real pasó la validación de esquema PHPUnit y su allowlist en las guardas y el selector. Las tres formas documentadas del lanzador se validaron offline, salida 0: MC01/unica/A, MDB-06/noop/C y selección MA01 por archivo/método/dataset 0 en C. Nunca se importó DPAPI ni se arrancó el ejecutor físico.

Se conservaron los diagnósticos intermedios: comparación inicial de separadores de Windows en el preflight (bloqueó antes de tests), recorrido incorrecto de filtros anidados de PHPUnit (19 errores) y nombre de una variante negativa de collation que no aplicaba la mutación prevista (un fallo). Se corrigieron los tests/normalización de rutas, sin debilitar aserciones. Los ficheros guardas-final.xml, selector-revisado.xml y guardas-cierre.xml NO son evidencias PASS. El estado final se acredita exclusivamente por guardas-verificado.xml y selector-corregido.xml para su corrida focalizada.

## Archivos y comprobación de conservación

| Archivo de B-A | Operación |
|---|---|
| [tests/Integration/Certificacion/Support/baseline-grp.json](../../tests/Integration/Certificacion/Support/baseline-grp.json) | Nuevo |
| [tests/Integration/Certificacion/Support/BaselineEsquema.php](../../tests/Integration/Certificacion/Support/BaselineEsquema.php) | Nuevo |
| [tests/Integration/Certificacion/Support/casos-grp.json](../../tests/Integration/Certificacion/Support/casos-grp.json) | Nuevo |
| [tests/Integration/Certificacion/Support/SeleccionCertificacion.php](../../tests/Integration/Certificacion/Support/SeleccionCertificacion.php) | Nuevo |
| [tests/Integration/Certificacion/Support/ResultadoSeleccion.php](../../tests/Integration/Certificacion/Support/ResultadoSeleccion.php) | Nuevo |
| [tests/Integration/Certificacion/Support/EnsayoFisicoPendiente.php](../../tests/Integration/Certificacion/Support/EnsayoFisicoPendiente.php) | Nuevo |
| [tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php](../../tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php) | Nuevo |
| [tests/Integration/Certificacion/ConcurrenciaCreacionMariaDbTest.php](../../tests/Integration/Certificacion/ConcurrenciaCreacionMariaDbTest.php) | Nuevo |
| [tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php](../../tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php) | Nuevo |
| [tests/Integration/Certificacion/SustituirRolMariaDbTest.php](../../tests/Integration/Certificacion/SustituirRolMariaDbTest.php) | Nuevo |
| [tests/Integration/Certificacion/PermisosEfectivosMariaDbTest.php](../../tests/Integration/Certificacion/PermisosEfectivosMariaDbTest.php) | Nuevo |
| [tests/Integration/Certificacion/TransicionClinicaMariaDbTest.php](../../tests/Integration/Certificacion/TransicionClinicaMariaDbTest.php) | Nuevo |
| [tests/Integration/Certificacion/MigracionesGrpMariaDbTest.php](../../tests/Integration/Certificacion/MigracionesGrpMariaDbTest.php) | Nuevo |
| [phpunit.cert.xml](../../phpunit.cert.xml) | Modificación acotada |
| [tests/Integration/Certificacion/Support/RegistroFixtures.php](../../tests/Integration/Certificacion/Support/RegistroFixtures.php) | Nuevo |
| [tests/Integration/Certificacion/Support/GuardasCertificacion.php](../../tests/Integration/Certificacion/Support/GuardasCertificacion.php) | Modificación acotada |
| [tests/Integration/Certificacion/Support/ConexionCertificacion.php](../../tests/Integration/Certificacion/Support/ConexionCertificacion.php) | Modificación acotada |
| [tests/Integration/Certificacion/Support/ContextoCertificacion.php](../../tests/Integration/Certificacion/Support/ContextoCertificacion.php) | Modificación acotada |
| [tests/Integration/Certificacion/seleccionar.php](../../tests/Integration/Certificacion/seleccionar.php) | Nuevo |
| [tests/Integration/Certificacion/Ejecutar-Certificacion.ps1](../../tests/Integration/Certificacion/Ejecutar-Certificacion.ps1) | Modificación acotada |
| [tests/Integration/Certificacion/ejecutar.php](../../tests/Integration/Certificacion/ejecutar.php) | Modificación acotada |
| [tests/Integration/Certificacion/Support/MariaDbCertificacionTestCase.php](../../tests/Integration/Certificacion/Support/MariaDbCertificacionTestCase.php) | Modificación acotada |
| [tests/Unit/Certificacion/BaselineEsquemaTest.php](../../tests/Unit/Certificacion/BaselineEsquemaTest.php) | Nuevo |
| [tests/Unit/Certificacion/SeleccionCertificacionTest.php](../../tests/Unit/Certificacion/SeleccionCertificacionTest.php) | Nuevo |
| [tests/Unit/Certificacion/RegistroFixturesTest.php](../../tests/Unit/Certificacion/RegistroFixturesTest.php) | Nuevo |
| [tests/Integration/Certificacion/CrearRolesMariaDbTest.php](../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php) | Modificación acotada |
| [docs/operaciones/certificacion-grp-ba.md](../../docs/operaciones/certificacion-grp-ba.md) | Nuevo |
| [tests/Integration/Certificacion/README.md](../../tests/Integration/Certificacion/README.md) | Modificación acotada |

Total: 28 archivos (19 nuevos y nueve preexistentes). Se verificaron 1038 archivos preexistentes intactos fuera de las nueve modificaciones autorizadas y las 25 huellas finales de B-L. En CrearRolesMariaDbTest sólo se actualiza el comentario de descubrimiento: no cambia su lógica. En README se conserva el texto histórico completo dentro de un bloque de procedencia. Los métodos futuros incompletos son estructuras explícitas, no resultados simulados.

Se revisan los archivos nuevos completos en UTF-8 y sus enlaces locales. Las diferencias propias de los 28 archivos se comprueban con git diff --no-index --check contra copias iniciales (o /dev/null para los nuevos), además de git diff --check para lo rastreado. Esto cubre los archivos que siguen sin seguimiento. Las huellas iniciales/finales y el inventario quedan en el área de evidencia. El diseño técnico/B-L y la matriz permanecen intactos; sólo cambia documentación de certificación.

## Propuesta concreta de B-M — no iniciada

1. Autorizar un destino descartable NUEVO e independiente (puerto distinto de 3307, esquema y datadir propios, PID/server_id/bind verificables, sin bases protegidas, cuentas propias y ACL). No reutilizar la instancia retenida de restauración ni secretos del origen. No hay un destino operativo elegido por B-A.

2. Aprobar y preparar el lanzador específico de esa identidad, con perfil SQL separado para transaccionales, concurrencia y DDL; cuotas/plazos y manifiesto de recursos. La infraestructura histórica de destino fijo no se flexibiliza con un argumento host/puerto. Revisar visibilidad completa de objetos, seis triggers/definidores, restauración recuperable y secreto temporal.

3. Ejecutar MDB-11 por etapas autorizadas: restauración/copia descartable y comparación A; aplicar exclusivamente 000001 y comparar B; autorizar separadamente 000002 con su DML y comparar C. Ante DDL parcial, detener e inventariar; no repetir/reconstruir automáticamente. Conciliar identidades bajo autorización distinta; no ejecutar AT-10 todavía.

4. Implementar y revisar las aserciones/fixtures físicos de los contratos pendientes, manteniendo los IDs de este catálogo. Autorizar una selección individual transaccional por vez o una lista cerrada explícita: piloto MC01, MDB-01 y MDB-02; después MDB-06 y la variante ordinaria MDB-07 con todo el historial sintético y tablas clínicas propias previamente delimitadas. Las guardas actuales no permiten esas escrituras clínicas; se ampliarán sólo contra plantillas revisadas del destino descartable.

5. En campañas independientes, autorizar barreras/commits y ambos órdenes para MDB-03/04/05/07/08/09; verificar desde conexión nueva y comprobar limpieza/recuperación. MDB-10 conserva autorización excepcional propia, 15 directos sintéticos, aplicación y verificación en procesos nuevos. No mezclarlo con las pruebas ordinarias ni convertirlo en AT-10 permanente.

6. Registrar entorno, método/dataset, evidencia individual, secuencias afectadas, estado después de limpieza y reservas. Sólo una ejecución verificable acredita MariaDB; nada de B-A equivale a certificación ni aceptación E2E.

No se ejecutaron conexiones MariaDB, migraciones, seeders, conciliación, AT-10, Playwright, builds, servidores ni operaciones Git de escritura. No se inicia B-M.

**B-A PREPARACIÓN OFFLINE COMPLETADA — PENDIENTE DE CERTIFICACIÓN FÍSICA**


## Actualización operativa B-M.2R — 05/12/2026

La preparación vigente y la política de dos bases se documentan en [certificacion-grp-bm2r.md](certificacion-grp-bm2r.md). Este apartado conserva íntegros los resultados e instrucciones históricos anteriores como procedencia; no los reactiva. La separación de inspección administrativa/ejecutor, los ocho contratos transaccionales nuevos, los permisos pendientes y el procedimiento excepcional de recuperación sobre la misma kinesiosoftcert no autorizan operaciones persistentes. No se ejecutaron conexiones, migraciones, respaldos ni restauraciones durante B-M.2R. El arnés ordinario sigue bloqueando concurrencia, commits y DDL.
