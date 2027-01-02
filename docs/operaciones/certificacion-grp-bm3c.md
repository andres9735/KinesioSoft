# GRP — B-M.3C: preparación de certificación de concurrencia

Fecha: 07/12/2026. Estado actualizado: **CIERRE PARCIAL DOCUMENTADO por autorización expresa; concurrencia funcional no certificada; último estado comprobado 206/8; B-M.3D pendiente de autorización**. Decisión y límites consolidados en la sección 18.

Repositorio: `C:\xampp\htdocs\Proyecto2026\KinesioSoft`. Rama `feature/gestion-roles-permisos`; HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`.

Este informe registra exclusivamente B-M.3C. Las secciones 1–11 conservan la preparación y las previsiones previas a la autorización agrupada. La sección 12 registra la autorización posterior, la única ejecución física y su recuperación. El primer ensayo falló; la campaña no continuó. La sección 13 documenta la corrección offline posterior, sin nuevas conexiones MariaDB ni reutilizar la autorización v1. B-M.3D no está iniciado.

## 1. Fuentes y continuidad

- [AGENTS.md](../../AGENTS.md) y [metodología](../metodologia-desarrollo-codex.md).
- [Matriz académica V1.1](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md), especialmente sección F, MDB-03/04/05/07/08/09; permanece inmutable.
- [Diseño técnico AT-01…AT-10](../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md), especialmente AT-09 y revalidación bajo coordinación.
- [Cierre B-M.3B](certificacion-grp-bm3b.md), evidencias B-M.3A, B-M.2R y B-A; catálogo `tests/Integration/Certificacion/Support/casos-grp.json` y baseline de esquema existentes.
- Actions, servicios de revisión/contexto/estado, Policies y auditoría vigentes; se reutilizan sin modificar código funcional.
- Solicitud original de B-M.3C y respuesta del usuario con constatación administrativa de las 12:15:09 (-03:00), ventana exclusiva y autorización de continuidad limitada a preparación y lectura.

Los resultados históricos B-M.3B (24 casos individuales/664 aserciones y puerta conjunta de esos mismos casos; 95 offline/203) permanecen separados. No se volvieron a ejecutar esas suites, migraciones, conciliaciones ni respaldos.

## 2. Estado físico comprobado antes de cualquier ensayo

Único destino: TCP `127.0.0.1:3307/kinesiosoftcert`, MariaDB `10.11.19-MariaDB`. Inspección administrativa de metadatos con `kscertmig`; captura y arranque de aplicación con `kscertrun`. No hubo conexión de Codex como root ni cambios de privilegios.

La declaración del usuario acredita `root@localhost`, `ALL PRIVILEGES ON *.*` y cero eventos, procedimientos y funciones, a las 12:15:09 (-03:00). No contiene salida de SHOW GRANTS ni credenciales. Su vigencia documental termina a las 14:15:09 (-03:00); cada sobre derivado dura como máximo quince minutos. La declaración no se presenta como una consulta administrativa realizada por Codex.

El inspector existente contrastó identidad, marcador, inventario C, restricciones y triggers. La captura de lectura inicial (`preflight-lectura.json`, 15:22:37Z) comprobó:

| Elemento | Resultado de lectura |
| --- | --- |
| Tablas / migraciones / filas | 68 / 64 / 199 |
| Estado del módulo | ID 1, `identidades_preparadas`, revisión 1 |
| Canónicos | 10 `kinesiologo`; 34 `superadmin`; 35 `administrador`; 36 `paciente` |
| Reservas / comprobantes | 5 / 0 |
| Superadmins activos preexistentes | 0; condición necesaria para MDB-08 con cuentas propias |
| PDO ordinarios independientes visibles | 2; PROCESSLIST permite observar las conexiones propias sin conceder PROCESS |
| Motor / aislamiento / restricciones | InnoDB, REPEATABLE-READ; FK y CHECK activos |
| Marcador | `CERTIFICACION_SINTETICA`, identidad `ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929` |

El arranque del nuevo ejecutor en modo `PreflightLectura` produjo `PREFLIGHT_APLICACION_LECTURA`: entorno testing, conexión cert fija, configuración no cacheada, storage privado, transportes simulados/bloqueados y DML/commits deshabilitados. Este modo tampoco aplica los SET de sesión del futuro régimen de commits.

El código verifica de nuevo precondiciones antes de abrir escrituras; la autorización no sustituye un sobre vigente. Apache no es una precondición del recorrido PHP CLI.

## 3. Matriz de selección de las trece variantes

Los criterios abreviados CA-02, CA-03, etc. conservan los correspondientes identificadores CA-GRP de la matriz. Todas las variantes seleccionadas requieren PDO independientes, transacciones reales y commits: una ejecución secuencial o con rollback exterior único no demuestra espera física, relectura posterior al mutex, serialización ni persistencia visible desde una conexión nueva.

Clasificación **I**: indispensable para la propiedad indicada, preparada y condicionada a autorización. **B**: indispensable para su propiedad clínica, pero no ejecutable con seguridad bajo las condiciones actuales. Ninguna variante se declara sustituida por evidencia secuencial.

| ID exacto / criterio / GRP | Riesgo y justificación de necesidad | Operaciones y órdenes preparados | Aserciones físicas previstas | Clase |
| --- | --- | --- | --- | --- |
| MDB-03/creacion; CA-02-05/06, T-01/06; GRP-02 | Dos solicitudes distintas con la misma denominación podrían crear identidades o efectos duplicados; la unicidad secuencial no prueba serialización de confirmaciones revisadas con la misma revisión. | Dos actores ordinarios propios, misma denominación y contextos distintos. A primero y B primero, sobre fixtures nuevos. Ambos órdenes comprueban que el resultado no depende del actor que gana. | Una creación, reserva, comprobante y auditoría de cambio; perdedor 409; resultado leído desde nueva conexión. | I |
| MDB-03/replay; CA-02-06; GRP-02 | Dos procesos pueden intentar consumir simultáneamente el mismo contexto. El replay después de terminar no prueba esta carrera. | Mismo actor/contexto; A primero. El intercambio de participantes es simétrico, por lo que no agrega otro orden. | Ambos obtienen el mismo ID; un rol, reserva, comprobante y evento de cambio; ningún segundo efecto. | I |
| MDB-03/revocacion; CA-02-05, T-01/06; GRP-02 | Un actor con relaciones precargadas podría confirmar después de perder actividad. | B, superadmin sintético, inactiva al administrador A; B obtiene primero el mutex. A intenta crear con contexto emitido antes. | Inactividad confirmada; A recibe 403; cero roles, reservas o comprobantes nuevos; una auditoría de inactivación. Se comprueba la rama de revocación consolidada primero. | I |
| MDB-04/renombrar; CA-03-06; GRP-03 | Dos revisiones del mismo rol pueden sobrescribirse silenciosamente. | Un actor propio, rol propio y dos nombres nuevos distintos; A primero y B primero. Ambas propuestas pueden ser ganadoras; cada rama exige preservar su nombre/reserva. | Un nombre final conforme al ganador, reservas inicial y ganadora, un comprobante, un cambio; perdedor 409, sin reserva del nombre perdedor. | I |
| MDB-04/permisos; CA-04-07; GRP-04 | Dos composiciones revisadas pueden acumularse o sobrescribirse. | Rol propio: A propone consultar; B consultar+gestionar. Ambos órdenes, porque los conjuntos finales esperados son distintos. | Conjunto exacto del ganador, sin unión accidental; un comprobante y cambio; perdedor 409. | I |
| MDB-05/asignacion-primero; CA-03-05/07, D-09.10; GRP-03/05 | La baja podría ignorar una asignación que acaba de consolidarse. | A asigna el rol destino propio a cuenta propia; B intenta darlo de baja; A primero. | Cuenta con exactamente ese rol vigente; baja 409; rol no retirado; un cambio y comprobante. | I |
| MDB-05/baja-primero; mismos criterios; GRP-03/05 | La asignación podría utilizar un destino retirado tras su revisión. Es la rama inversa, con otro resultado válido. | B da de baja el rol propio; A intenta asignarlo; B primero, fixtures nuevos. | Rol retirado; asignación 409; cuenta conserva rol base vigente y único; un cambio y comprobante. | I |
| MDB-07/simultanea; CA-05-01/08; GRP-05 | Dos sustituciones sobre la misma cuenta pueden dejar dos roles o una mezcla. La conservación histórica secuencial de B-M.3B no prueba cardinalidad concurrente. | Cuenta ordinaria y tres personalizados propios (base y dos destinos); A primero y B primero, para comprobar cada destino final. | Un único destino vigente del ganador, sin acumulación; perdedor 409; un comprobante y cambio. Datos clínicos preexistentes iguales. No se crean historias clínicas propias. | I |
| MDB-08/orden-a; CA-05-05; GRP-05/Usuarios | Dos superadmins podrían inactivarse simultáneamente y dejar cero activos. Una prueba secuencial no acredita protección bajo contención. | Censo previo cero; dos superadmins sintéticos intentan autoinactivarse; A primero. | Antes del retiro técnico queda exactamente uno activo; B es rechazado como último superadmin; una auditoría real. | I |
| MDB-08/orden-b; CA-05-05; GRP-05/Usuarios | La protección debe conservar al participante inverso cuando cambia el ganador. | Misma propiedad, B primero, dos cuentas sintéticas nuevas. | B inactivo, A protegido; exactamente uno activo antes del retiro; un cambio. | I |
| MDB-09/revocacion-primero; T-06/07, AT-09; transversal clínico | Relaciones clínicas antiguas no deben habilitar tras revocación consolidada. La operación administrativa ordinaria no prueba locks clínicos ni lectura actual bajo REPEATABLE READ. | Requiere operación clínica real y revocación conforme al contrato. Sin implementación física habilitada. | Pendiente: denegación antes del punto decisivo y preservación clínica. | B |
| MDB-09/operacion-primero; T-06/07, AT-09; transversal clínico | Debe terminar la operación protegida que tomó primero sus locks, denegando la siguiente sin invalidar historia retrospectivamente. | Rama inversa clínica; sin implementación física habilitada. | Pendiente: commit clínico válido primero y denegación posterior. | B |
| MDB-09/fallo-cache; T-06/07, AT-09; transversal clínico | Un fallo de invalidación posterior no debe recuperar autoridad antigua. Un mock aislado no certifica esta propiedad clínica entre procesos. | Requiere fixture clínico, punto de fallo acotado y recuperación permitida. Sin implementación física habilitada. | Pendiente: autorización actual independiente de caché antigua y fallo posterior. | B |

MDB-09 permanece bloqueado: la fase es `identidades_preparadas`, no está definido `historias-clinicas.abrir` y no se autorizó activar AT-10 ni redefinir las asociaciones clínicas. Los fixtures que consolidaran historia clínica inmutable no tienen un retiro físico admisible ya delimitado. No se crean para después eludir triggers o borrar historia. Es necesaria una decisión separada sobre fase, operación, datos y recuperación; estas tres variantes no forman parte del paquete solicitado.

MDB-07/simultanea cubre CA-05-01/08 con personalizados compatibles. CA-05-07 conserva la evidencia histórica separada de B-M.3B y el control de igualdad de los datos clínicos originales; no se declara una carrera clínica certificada por esa combinación.

## 4. Ficha común, conexiones y sincronización

Cada método conserva ID y criterio del catálogo. Los datos tienen namespace aleatorio `BMC3-…`, correos `example.invalid`, contraseña aleatoria desconocida no retenida y ningún token de recuerdo. Los contextos de revisión son emitidos por los servicios reales antes de iniciar los trabajadores. Credencial Run y APP_KEY efímera viajan sólo por stdin; se persisten hashes de operaciones, nunca contextos cifrados recuperables, contraseñas ni claves.

Por subensayo se usan coordinador de aplicación, observador PDO, trabajador A y trabajador B; tras terminar ambos se abre un observador nuevo. Máximo simultáneo previsto: cuatro conexiones Run. Nunca se usa Mig para las operaciones funcionales.

1. Preparación transaccional propia: tomar mutex del módulo, comprobar reservas/catálogos/censo cuando corresponda, crear datos y aumentar revisión una vez.
2. Lanzar primero al participante seleccionado; publica PID y preparación. La primera lectura transaccional relevante es el mutex del módulo utilizado por la Action vigente. La precarga del actor ocurre fuera de esa transacción, como en el recorrido administrativo; no se introduce artificialmente una vista MVCC previa al mutex.
3. Tras acreditar `lock_adquirido`, lanzar al otro proceso. El observador debe encontrar en PROCESSLIST su SELECT FOR UPDATE sobre `role_module_state`; el segundo aún no debe haber publicado adquisición del lock.
4. Registrar esa observación y liberar la barrera del primero. La segunda adquisición debe ocurrir después. Se comprueba el orden causal con reloj monotónico compartido y los resultados de ambos procesos.
5. Esperar el cierre de ambos y la desaparición de sus sesiones; verificar resultado confirmado desde un PDO nuevo. Un código inesperado, deadlock, timeout, proceso incompleto o selección vacía falla el ensayo.
6. Retirar sólo fixtures registrados y comprobar originales, revisión y estado terminal.

Las señales son archivos CreateNew con participante/evento/PID/tiempo; el paso de tiempo por sí solo no libera una barrera. Barreras: quince segundos; `innodb_lock_wait_timeout=10`, `lock_wait_timeout=10`, `max_statement_time=15` sólo en sesiones de ensayo; episodios acotados a sesenta segundos. No se cambia configuración del servidor. Los errores guardan clase, ubicación, SQLSTATE/código nativo cuando están disponibles y hashes; no mensajes SQL ni argumentos sensibles. No se infiere ausencia general de deadlocks de una corrida exitosa.

Las operaciones invocan Actions reales. Los conflictos 409 de estas invocaciones directas pueden producir `gestion_roles_rechazada`, separado del único evento de cambio esperado. No se contabiliza ese rechazo como modificación exitosa ni se fuerza una auditoría HTTP que el recorrido HTTP no produzca.

## 5. DML y privilegios del paquete propuesto

Se reutilizan exclusivamente privilegios actuales de Run, contrastados por las guardas. No se solicitan GRANT, REVOKE, nuevas cuentas ni elevación. Un DML que esos privilegios no permitan falla; no hay fallback administrativo.

| Tabla | Escrituras delimitadas |
| --- | --- |
| `users` | INSERT de actores/cuentas propios; UPDATE de actividad/token/fecha de esas mismas cuentas. No DELETE. |
| `roles` | INSERT de personalizados propios; UPDATE de nombre y/o retiro lógico de esos IDs. Canónicos 10/34/35/36 sólo se leen. |
| `model_has_roles` | INSERT y DELETE únicamente de membresías de usuarios propios; pueden referenciar los canónicos 34/35 como actores del ensayo. |
| `model_has_permissions` | Sólo DELETE limitado a usuarios propios durante retiro; no concesión directa nueva. |
| `role_has_permissions` | INSERT/DELETE sólo para personalizados propios, usando definiciones existentes 34/35 de Catálogos. |
| `role_name_reservations` | INSERT de denominaciones de roles propios; se conservan, no UPDATE/DELETE. |
| `role_operation_receipts` | INSERT propio producido por Actions; se conserva. |
| `auditorias` | INSERT real con actor/entidad propios, eventos permitidos; se conserva sin UPDATE/DELETE. |
| `role_module_state` | Sólo revisión de ID 1, exactamente +1 bajo su lock en preparación, cambio y retiro; fase intacta. |

No DML en definiciones de `permissions`, perfiles o tablas clínicas. Los seis triggers y las FK/RESTRICT existentes permanecen activos; sus restricciones impiden una limpieza mediante borrado de historia y no se deshabilitan. No se prevén efectos indirectos sobre datos ajenos: su igualdad se exige después.

Límites por subensayo: hasta dos usuarios, tres roles, tres reservas, dos comprobantes, dos auditorías y cuatro incrementos de revisión; dos trabajadores. Paquete cerrado: diez métodos, catorce subensayos, hasta **56 commits físicos** incluyendo preparación, dos transacciones de trabajadores y retiro. Las transacciones denegadas pueden confirmar sin cambio funcional. No hay reintento automático de operaciones ni repetición conjunta de los ensayos.

## 6. Residuos, retiro y recuperación que requieren aprobación expresa

No es posible borrar legítimamente auditorías inmutables y comprobantes con sus FK. El paquete propone conservar su trazabilidad y retirar toda vigencia funcional de los fixtures.

| Variante | Subensayos | Usuarios inactivos | Roles retirados | Reservas | Comprobantes | Auditorías |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| MDB-03/creacion | 2 | 4 | 2 | 2 | 2 | 2 |
| MDB-03/replay | 1 | 1 | 1 | 1 | 1 | 1 |
| MDB-03/revocacion | 1 | 2 | 0 | 0 | 0 | 1 |
| MDB-04/renombrar | 2 | 2 | 2 | 4 | 2 | 4 |
| MDB-04/permisos | 2 | 2 | 2 | 2 | 2 | 4 |
| MDB-05/asignacion-primero | 1 | 2 | 2 | 2 | 1 | 2 |
| MDB-05/baja-primero | 1 | 2 | 2 | 2 | 1 | 2 |
| MDB-07/simultanea | 2 | 4 | 6 | 6 | 2 | 4 |
| MDB-08/orden-a | 1 | 2 | 0 | 0 | 0 | 1 |
| MDB-08/orden-b | 1 | 2 | 0 | 0 | 0 | 1 |
| **Total previsto si todo conforma** | **14** | **23** | **17** | **19** | **11** | **22** |

Total previsto: **92 filas nuevas conservadas**, 199 → 291 filas; cero usuarios sintéticos activos, cero membresías/directos de esos usuarios, cero permisos de roles propios y cero personalizados propios vigentes al terminar. Los recuentos se verifican por episodio, no se aceptan por estimación.

Retiro técnico explícito: bajo mutex, eliminar exclusivamente los pivotes propios registrados, inactivar usuarios propios, anular remember_token, retirar lógicamente roles propios y aumentar revisión. En MDB-08 esto incluye retirar las membresías y actividad del **último superadmin sintético después de verificar la protección funcional**. Es una operación técnica de limpieza propuesta, no una inactivación funcional de una cuenta administrativa ajena. Devuelve el censo original a cero y evita dejar una cuenta privilegiada sintética operativa. Debe aprobarse junto con el paquete.

La revisión prevista es **1 → 43** (+42: preparación, cambio y retiro por cada uno de los catorce subensayos). Límite adicional total +56; nunca se reduce. Los AUTO_INCREMENT pueden avanzar también por intentos revertidos; se registran y no se reinician. Los estados de éxito y fallo se evalúan con sus efectos reales, sin declarar 291/revisión 43 si una ejecución se interrumpe.

Antes de cada commit se escribe y sincroniza un diario de IDs propios. Un fallo detiene el paquete, conserva evidencia, termina únicamente procesos hijos propios y exige ausencia de sesiones antes de intentar el retiro técnico delimitado. No se borran auditorías, reservas, comprobantes, usuarios ni roles para reconstruir el estado inicial. No se restaura el dump ni se reduce revisión.

Si se interrumpe el coordinador, `RetirarCorrida` sólo admite el intento cerrado identificado, su namespace, diario e inspección vigente; requiere que todas las conexiones originales hayan desaparecido. Puede completar el mismo retiro dentro del presupuesto de revisión y verificar preservación. No vuelve a ejecutar la operación funcional ni convierte el ensayo fallido en PASS. Si no puede acreditar propiedad, sesiones ausentes o presupuesto, se detiene esa recuperación y se informa la operación exacta pendiente. No hay autorización implícita de restauración.

## 7. Preservación antes/después

Por episodio se calcula hash de las filas originales de las 68 tablas, excluyendo sólo los IDs propios del diario y normalizando exclusivamente la revisión de ID 1 que se controla por separado. Se compara DDL sin AUTO_INCREMENT, inventario, contenido original y asociaciones. Los contadores se informan aparte. Las filas sintéticas retenidas de episodios anteriores pasan a ser originales para el siguiente; no pueden modificarse silenciosamente.

La comprobación terminal exige sesiones hijas ausentes, usuarios propios inactivos, sin membresías ni directos, roles propios retirados, ninguna eliminación histórica y originales iguales. La revisión final exitosa de cada episodio debe ser exactamente inicial +3. Roles canónicos, fase, marcador, migraciones, permisos, asociaciones clínicas, perfiles, turnos, historias, declaraciones, revisiones y autorías originales se preservan. No se accede a `kinesiosoft_db`.

## 8. Archivos y métodos preparados — estado previo a la campaña

Todos son nuevos; el arnés ordinario y sus stubs históricos permanecen intactos.

- `tests/Integration/Certificacion/ConcurrenciaGrpMariaDbTest.php`: diez métodos de la tabla siguiente.
- `tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1`, `seleccionar-concurrencia.php`, `ejecutar-concurrencia.php`: selección cerrada, aprobación por hash y ejecución individual.
- `tests/Integration/Certificacion/Support/Concurrencia/`: `PlanConcurrencia`, `CanalBarreras`, `GuardasConcurrencia`, `EntornoConcurrencia`, `GestorConcurrencia`, `ConexionConcurrencia`, `RegistroEnsayo`, `ProcesosConcurrencia`, `OperacionesEnsayo`, `EnsayoConcurrente`, `CampaniaConcurrencia` (once archivos PHP).
- `tests/Unit/Certificacion/ConcurrenciaSeguraTest.php`: pruebas offline del protocolo y sus guardas.
- Este informe operativo. Evidencia efímera/privada únicamente en el área ignorada indicada abajo.

| Selección | Método de `ConcurrenciaGrpMariaDbTest` | Estado físico actual |
| --- | --- | --- |
| MDB-03 / creacion | `test_mdb03_creacion_simultanea` | NO EJECUTADA |
| MDB-03 / replay | `test_mdb03_replay_simultaneo` | NO EJECUTADA |
| MDB-03 / revocacion | `test_mdb03_revocacion_frente_confirmacion` | NO EJECUTADA |
| MDB-04 / renombrar | `test_mdb04_renombrados_concurrentes` | NO EJECUTADA |
| MDB-04 / permisos | `test_mdb04_configuraciones_concurrentes` | NO EJECUTADA |
| MDB-05 / asignacion-primero | `test_mdb05_asignacion_precede_baja` | NO EJECUTADA |
| MDB-05 / baja-primero | `test_mdb05_baja_precede_asignacion` | NO EJECUTADA |
| MDB-07 / simultanea | `test_mdb07_sustituciones_simultaneas` | NO EJECUTADA |
| MDB-08 / orden-a | `test_mdb08_inactivacion_orden_a` | NO EJECUTADA |
| MDB-08 / orden-b | `test_mdb08_inactivacion_orden_b` | NO EJECUTADA |

## 9. Ejecución individual reproducible

Ejecutar con Windows PowerShell 5.1 desde la raíz del repositorio. Cambiar únicamente Caso/Variante por una de las diez filas seleccionadas. La selección offline no carga credenciales ni PDO MySQL:

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante creacion -ValidarOffline
```

El preflight de aplicación real requiere sobre de inspección vigente y ventana confirmada, pero sigue sin autorizar DML:

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante creacion -PreflightLectura -VentanaExclusiva -InspeccionAdministrativa $sobreVigente -Sha256Inspeccion $hashSobre
```

**Comando futuro, no ejecutado; requiere aprobación agrupada y archivo operativo nuevo derivado de esa respuesta:**

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante creacion -AutorizarCommits -VentanaExclusiva -InspeccionAdministrativa $sobreVigente -Sha256Inspeccion $hashSobre -AutorizacionPaquete $aprobacionExplicita -Sha256Autorizacion $hashAprobacion
```

Las variables representan rutas/hash de evidencia privada validada, no credenciales. No usar `php artisan test`, PHPUnit global ni el lanzador transaccional ordinario como sustituto. El nuevo lanzador pasa archivo único y filtro anclado exacto; exige un caso y aserciones positivas, sin fallos/errores/omisiones. Para métodos con dos órdenes el único caso PHPUnit contiene los dos episodios independientes y evidencia separada.

El manifiesto privado `paquete-propuesto.json` identifica el contenido canónico de PlanConcurrencia y hashes de fuentes. La autorización exige exactamente propósito, hash del paquete, commits, residuos inmutables, ventana y origen de la respuesta. `autorizacion-propuesta-NO-OPERATIVA.json` conserva **commits=false** y **residuos_inmutables=false**; no habilita ejecución. Cualquier cambio en las fuentes fijadas invalida el hash autorizado.

Hash canónico del paquete propuesto: `34db0f3db4de319e0c3ac60ea9fe786335f0123eba9e1477f2559f3b21ba835a`. Es el hash calculado por PlanConcurrencia, no el hash de los bytes del JSON con formato legible.

Cada selección tiene marcador CreateNew de intento único y un candado de campaña. Un intento incompleto/fallido bloquea el resto. No se reejecutan los mismos casos como puerta conjunta con nuevos commits: se podrán consolidar sus JUnit/resultados individuales, manteniendo identidad y cardinalidad. Una repetición física necesitaría nueva delimitación de sus efectos.

## 10. Verificaciones realizadas y evidencia de preparación

Área nueva y privada, con ACL limitada al usuario, SYSTEM y administradores:

`C:\xampp\htdocs\Proyecto2026\KinesioSoft\storage\framework\testing\grp-bm3c-20261207-8a64e915`

| Verificación | Resultado / evidencia |
| --- | --- |
| Suite offline focalizada | **PASS, 35 casos / 55 aserciones**; `offline-protocolo-verificado.xml`. SQLite aislado, sin PDO MySQL; no es certificación MariaDB. |
| Selección cerrada de trece variantes | Diez válidas offline; tres MDB-09 bloqueadas antes de credenciales; catorce órdenes; `selecciones-offline.json`. |
| Sintaxis PHP | PASS, quince archivos PHP nuevos, PHP `-n`. |
| AST PowerShell | PASS, lanzador nuevo. |
| Pint acotado | PASS, los quince PHP nuevos; sin formatear archivos anteriores. |
| Descubrimiento PHPUnit | Diez métodos; listado, sin ejecución física. |
| Whitespace | PASS, diff completo de cada archivo nuevo contra vacío y `git diff --check`; no sólo archivos rastreados. |
| Guardas de arranque físico | PASS de preflight **sólo lectura**; `corrida-c9be563ff9ec4ccb8c139e1a9a009c76/proceso.json`. |
| Preservación física inicial | Captura de 68 tablas, hashes/conteos/DDL/contadores; `preflight-lectura.json`. |
| Preservación física al cerrar preparación | **PASS sólo lectura**, 13:30:36 (-03:00); las 68 tablas conservan datos, DDL y AUTO_INCREMENT; 199 filas y revisión 1. `preflight-cierre.json` y `preservacion-preparacion.json`. No se hizo ningún ensayo con commits. |
| Autorización operativa | PENDIENTE; ningún archivo de autorización con commits habilitados. |
| Métodos MariaDB concurrentes | **Cero ejecutados; cero PASS físicos; ningún JUnit de ensayo físico nuevo.** |

La suite offline verifica límites, autorización ausente/alterada, namespace/IDs propios, guardas de DML y revisión, diario previo al commit, rechazo ante fallo de diario, barreras, transporte entre procesos, lectura de pipes, comparación de originales y retiro terminal. Su PDO SQLite verifica el mecanismo técnico aislado; no demuestra bloqueos InnoDB ni persistencia MariaDB.

Las corridas offline previas de preparación (23/34, 30/50 y 35/55) se conservan como evidencia de evolución y no se suman a los 35 casos finales. Se conservó también el error del verificador documental al contar órdenes vacías; se corrigió ese contador sin acceder a la base ni ejecutar ensayos físicos.

## 11. Git y pendientes al cerrar la preparación

El índice inicial estaba vacío; hash `5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b`. Stash preexistente `514c8a890a1b51caa07795ea410e724336fffdef`. Se inventariaron por SHA-256 1084 archivos anteriores antes de la preparación, incluidos cambios locales y documentos no rastreados. El diff rastreado previo era 48 archivos, +738/-563; no pertenece a este bloque.

La matriz aprobada conserva SHA-256 `db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620`. No se incorpora al staging. Evidencias históricas y archivos originales se preservan; los nuevos archivos se mantienen sin seguimiento. No se ejecutó ninguna operación de escritura Git.

Comprobación final de preservación: **1084/1084 archivos anteriores sin cambios**, y **359/359 archivos del manifiesto histórico B-M.3B con hash idéntico**. Índice, stash, rama y HEAD coinciden con el inicio. Este bloque agrega diecisiete archivos versionables (quince PHP, un PowerShell y este informe), sin modificar archivos anteriores. El diff rastreado conserva sus 48 archivos y +738/-563 preexistentes.

Pendientes: aprobación expresa del paquete y residuos; sobres físicos vigentes al ejecutar; ensayos seleccionados y sus comprobaciones posteriores. Las tres variantes MDB-09 requieren resolver sus dependencias clínicas y recuperación sin ampliar silenciosamente este paquete. No se declara certificación integral ni se inicia B-M.3D.

## 12. Campaña autorizada del 07/12/2026 e incidencia de cierre

### 12.1 Autorización y precondiciones

El usuario aprobó expresamente las diez variantes, catorce subensayos, máximo 56 commits, nueve tablas/DML delimitados, residuos y retiro técnico, fijando el hash canónico `34db0f3db4de319e0c3ac60ea9fe786335f0123eba9e1477f2559f3b21ba835a`. Se comprobó ese mismo hash antes de ejecutar; no se cambió ningún archivo de ejecución del paquete aprobado.

La ventana exclusiva fue reconfirmada expresamente. La constatación administrativa de las 12:15:09 seguía vigente; sólo se renovó el sobre derivado vencido mediante el inspector ya existente con Mig. La captura previa con Run conservó 199 filas y revisión 1, iguales al cierre de preparación. No hubo nuevas migraciones, respaldos, conciliaciones, DDL, privilegios ni acceso de Codex como root.

Se conservaron `autorizacion-operativa.json`, `inspeccion-campania-inicial.json` y `campania-inicial.json` en el área privada. El archivo de propuesta no operativa previo permaneció intacto; la autorización se registró en un archivo nuevo.

### 12.2 Ficha académica individual ejecutada

| Campo | Evidencia del único ensayo |
| --- | --- |
| ID / requisito | MDB-03/replay; CA-GRP-02-06; idempotencia bajo confirmación simultánea. |
| Método | `ConcurrenciaGrpMariaDbTest::test_mdb03_replay_simultaneo`. |
| Objetivo | Dos procesos consumen el mismo contexto; deben obtener el mismo rol, con un solo comprobante y evento de cambio. |
| Datos | Namespace `BMC3-92cc2b34f0180f32-a`; un actor administrador propio, ID 900156; ninguna cuenta ajena modificada. Contraseña aleatoria no conservada y token nulo. |
| Operaciones | A y B invocaron la creación con el mismo contexto; contextos sólo por stdin, hashes iguales en `caso.json`. |
| Conexiones | Coordinador 4361, observador 4362, A 4363, B 4364; todos Run sobre el destino fijo. |
| Barreras reales | A adquirió el lock; el observador vio el SELECT FOR UPDATE de B antes de liberar A; B adquirió el lock después de la liberación. Se conservaron señales monotónicas y `sql-bloqueante.json`. |
| Resultado | **ERROR / FAIL, sin certificación de idempotencia**: PHPUnit ejecutó 1 caso, 1 aserción, 1 error; cero fallos de aserción. La aserción fue la selección del método; no se alcanzaron las aserciones funcionales finales. |
| Diagnóstico | Trabajador A rechazado por `RegistroFixtures.php:138`; coordinador informó hijo fallido. Sin SQLSTATE/código nativo de error MariaDB en el diagnóstico. |
| Efectos antes del retiro | Un usuario activo con membresía administrador; revisión 2; 201 filas. Ningún rol, reserva, comprobante o auditoría nueva persistente. |
| Retiro | Únicamente usuario propio 900156: quitar pivotes, inactivar y conservar token nulo; revisión 2→3. Sin repetir negocio. |
| Resultado del retiro | `RETIRADO_SIN_CERTIFICAR_ENSAYO`; usuario inactivo, cero membresías/directos, originales iguales, conexiones originales ausentes. |
| JUnit | `corrida-42443ab068a14b5285cda397f14d2678/junit.xml`, duración registrada 8.503447 segundos. |

Comando ejecutado desde la raíz, con variables de evidencia privada validadas:

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante replay -AutorizarCommits -VentanaExclusiva -InspeccionAdministrativa $sobreVigente -Sha256Inspeccion $hashSobre -AutorizacionPaquete $aprobacionExplicita -Sha256Autorizacion $hashAprobacion
```

Se utilizó el envoltorio privado `Ejecutar-Metodo.ps1` para suministrar exactamente esas rutas y hashes. Después del error no se invocó ningún otro método ni se volvió a ejecutar éste.

### 12.3 Defecto comprobado del arnés y recuperación

`ConexionConcurrencia::commit()` contiene el diario y el presupuesto de commits, pero su `transaction()` delega en `parent::transaction()`. La implementación vigente de Laravel (`Illuminate/Database/Concerns/ManagesTransactions.php:54`) llama directamente a `getPdo()->commit()`: ese recorrido no invoca el override público `commit()`. Por ello la preparación se confirmó sin producir el diario previsto ni pasar por ese control de conteo. La prueba offline anterior ejercitaba el commit explícito y no detectó esta diferencia del recorrido real. Su PASS histórico no acredita esta guarda omitida.

Al no existir diarios, los trabajadores importaron un registro vacío; la guarda rechazó la asociación/auditoría sobre actor no registrado. La corrida quedó detenida. La comparación automática inicial informó diferencias en users y model_has_roles al no poder excluir el fixture sin IDs; no se interpretó ese resultado como daño a originales ni como preservación probada.

La inspección posterior **sólo de lectura** acreditó un único usuario con el namespace exacto del caso y correo sintético, ID 900156, su única membresía al rol 35, ausencia de roles propios/directos/comprobantes/auditorías nuevos y ausencia de las cuatro conexiones originales. La comparación de las 68 tablas, excluyendo ese usuario y únicamente su pivote, demostró que los originales seguían iguales. También se comprobó ausencia de procesos `ejecutar-concurrencia.php` antes del retiro.

Se escribió `ids-RECUPERADOS-LECTURA-1.json`, cuya etapa declara expresamente **RECUPERADOS_DESPUES_DEL_COMMIT_NO_DIARIO_PREVIO**, con hash de `incidencia-lectura.json`. No se reconstruyó ni simuló un diario anterior al commit. Ese registro permitió usar el modo de retiro ya aprobado sin modificar el paquete ni ejecutar otra operación funcional.

El modo `RetirarCorrida` comprobó propiedad, conexiones ausentes y presupuesto, y ejecutó el mismo retiro técnico autorizado. No borró filas históricas, no redujo revisión y no restauró la base. El resultado de recuperación se conserva separado del JUnit fallido.

Se identifican **dos commits con efectos persistentes**: preparación del fixture y retiro técnico. Las operaciones funcionales de los trabajadores no dejaron cambios confirmados. **Faltó el registro precommit previsto**; el número se acredita por el recorrido ejecutado y los estados observados, no se presenta como un diario exhaustivo de commits capturados por la guarda defectuosa. No se contabilizan como commits las transacciones de captura terminadas con rollback.

### 12.4 Estado final verificado

La lectura final de las **13:57:31 (-03:00)**, guardada en `incidencia-cierre.json`, comprobó:

| Elemento | Inicial | Final real |
| --- | --- | --- |
| Tablas / migraciones | 68 / 64 | 68 / 64, esquema C intacto |
| Filas totales | 199 | **200** |
| Fase / revisión | `identidades_preparadas` / 1 | Misma fase / **3** |
| Usuarios sintéticos conservados | 0 | **1**, ID 900156, inactivo y token nulo |
| Membresías/directos de ese usuario | 0 | **0 / 0** |
| Roles / reservas / comprobantes nuevos persistentes | 0 / 0 / 0 | **0 / 0 / 0** |
| Auditorías totales | 4 | **4**, ninguna nueva |
| Canónicos / marcador | Cuatro / marcador esperado | Intactos |
| Datos y estructuras originales | Baseline previo | Hashes iguales en las 68 tablas, con revisión controlada aparte |
| Conexiones y procesos de la corrida | Ninguno previo | Ausentes al cierre |

AUTO_INCREMENT real: users 900156→900157; roles 75→76; role_name_reservations 54→55. Los avances de roles/reservas provinieron de intentos revertidos; no prueban filas persistentes. No se reiniciaron contadores. La previsión 291 filas/revisión 43 no se alcanzó ni se forzó.

El único residuo es un usuario sintético retirado dentro de la categoría aprobada. No queda ningún administrador o superadmin sintético operativo. Los datos históricos clínicos, asociaciones originales, cuatro canónicos, fase, restricciones y triggers se preservan; no se modificó kinesiosoft_db.

### 12.5 Estado por variante, reservas y siguiente decisión

| Variantes | Resultado actual |
| --- | --- |
| MDB-03/replay | **ERROR / FAIL**, 1 caso y 1 aserción; retiro verificado. |
| MDB-03/creacion, MDB-03/revocacion, MDB-04/renombrar, MDB-04/permisos, MDB-05/asignacion-primero, MDB-05/baja-primero, MDB-07/simultanea, MDB-08/orden-a, MDB-08/orden-b | **NO EJECUTADAS**, campaña detenida después del primer error. |
| Tres variantes MDB-09 | **BLOQUEADAS y no autorizadas**, sin cambios respecto del plan. |

Hay evidencia de conexiones independientes y contención real sobre el mutex, pero no del resultado funcional de replay. No se declara ningún escenario concurrente PASS ni certificación integral.

Para reanudar hace falta corregir y verificar offline el recorrido real de transacción/diario y la transferencia de IDs; la corrección cambiará el hash aprobado. Debe delimitarse después una continuación que parta de 200 filas/revisión 3, conserve el usuario retirado y contemple expresamente cualquier repetición y sus efectos acumulados. No se cambia silenciosamente el paquete, sus límites ni el baseline para continuar. No se solicitó ni ejecutó otra corrida en este cierre.

La documentación operativa es el único archivo versionable actualizado durante la campaña; el informe previo se conservó en privado como `informe-preparacion-original.md`. Código funcional, tests y arnés aprobado permanecen sin cambios. Evidencias de preparación, JUnit fallido, lectura, ID recuperado y retiro se conservan separados. Sin staging, commit, push ni avance a B-M.3D.

## 13. Corrección focalizada offline y propuesta v2 — 07/12/2026

### 13.1 Alcance y causa raíz confirmada

La solicitud de corrección autoriza únicamente arnés, pruebas offline y documentación. **En este bloque no se abrió ninguna conexión MariaDB, no se accedió a credenciales y no se ejecutó ningún commit físico nuevo.** El baseline conocido es el cierre verificado de las 13:57:31: 200 filas, revisión 3, fase identidades_preparadas, usuario 900156 retirado, 68 tablas y 64 migraciones. No se presenta como una lectura física renovada.

El recorrido demostrado fue:

1. El coordinador abrió `DB::transaction()` para preparar los fixtures. Los INSERT capturaron correctamente sus IDs en `RegistroFixtures` en memoria.
2. `ConexionConcurrencia::transaction()` delegó en el framework. `ManagesTransactions::transaction()` llamó directamente a PDO::commit; no invocó el override público `ConexionConcurrencia::commit()` que contenía el diario.
3. No se escribió el diario precommit. `RegistroEnsayo::ids()` leyó disco y devolvió un array vacío, pese al registro en memoria del coordinador.
4. A y B recibieron ese array vacío. El rechazo de A fue `RegistroFixtures.php:138`, al intentar una asociación/auditoría cuyo actor no estaba registrado. Los intentos de creación no dejaron rol, reserva, comprobante o auditoría persistente.
5. Se confirmó la preparación: usuario propio, membresía administrativa y revisión 2. El retiro posterior pudo completarse porque la lectura contrastó namespace, ID 900156, membresía única, originales y sesiones ausentes; registró expresamente IDs recuperados después del commit y ejecutó sólo el retiro autorizado. El resultado fue 200/3.

La misma implementación de conexión era compartida por los diez métodos preparados: el riesgo del bypass era común. Sólo MDB-03/replay se ejecutó físicamente; no se atribuyen fallos físicos a los demás.

Se reprodujo el defecto con la **copia archivada exacta del arnés anterior**, SHA-256 `13c8b7797bb0d6c8e67c9d26b41b0842b24c6d468c24e38a4c429e96f5404062`: SQLite :memory: pasó de revisión sintética 3 a 4, transacción cerrada y cero llamadas al diario. `reproduccion-defecto-previo.json` conserva esa observación. No se modificó la fuente histórica ni se usó MariaDB.

### 13.2 Corrección efectiva y límites

El control previo está ahora en `fireConnectionEvent('committing')`, evento que Laravel emite inmediatamente antes de PDO::commit tanto en el recorrido de callback como en el commit explícito. Se conserva la implementación transaccional del framework y sus savepoints; no se crea otro motor de transacciones.

- Cada transacción exterior recibe un ID aleatorio único y registra **OPERACION_PREPARADA** antes de comenzar. Ese estado no afirma un commit.
- El primer lock del módulo conserva hashes del estado previo de las nueve tablas autorizadas, sin valores de filas. Después de cada INSERT se capturan y normalizan IDs numéricos; los UUID de comprobantes permanecen strings.
- Antes del commit nativo se exige operación activa, mutex, presupuesto y usuarios registrados. Se escribe **COMMIT_SOLICITADO**, con IDs y hashes previos/previstos; se aplica fsync y se relee/verifica el archivo y su cadena SHA-256 antes de permitir el commit.
- Sólo después de que PDO retorna y Laravel emite `committed` se registra **COMMIT_CONFIRMADO**. Un savepoint anidado no crea otro commit físico ni diario exterior. El rechazo dentro de un savepoint conserva el exterior para registrar la auditoría pertinente.
- Si falla la precondición o el diario antes del commit nativo, se revierte la transacción y se registra **COMMIT_FALLIDO** cuando el almacenamiento lo permite. La conexión queda bloqueada. Una excepción del cuerpo conserva **TRANSACCION_REVERTIDA**.
- Un error durante el commit, pérdida de respuesta o fallo del diario posterior conserva **COMMIT_SOLICITADO** y, cuando puede escribirse, **COMMIT_INCIERTO**. No se repite el callback y no se permite seguir escribiendo con esa conexión.

La preparación confirmada produce un manifiesto de fixtures único, ligado por hash al diario y a su ID de operación. Cada trabajador valida el contenido, hash, IDs exactos y cadena antes de importar fixtures, abrir su entorno y habilitar DML. Un manifiesto vacío, modificado, no confirmado o distinto es rechazado. Los contextos de negocio y secretos siguen viajando sólo por stdin.

Ante un resultado incierto, primero deben desaparecer las conexiones originales. Un observador actual fuera de transacción contrasta las nueve tablas con los hashes del diario y registra **VERIFICACION_POSTERIOR**: CONFIRMADO_POR_ESTADO, SIN_EFECTO_CONFIRMADO o INCIERTO. Si no hay correspondencia exacta, no se compensa ni se reintenta. Un cambio legítimo de otra operación puede volver ese contraste inconcluso; se conserva el bloqueo para revisión, sin inferir éxito. El retiro usa exclusivamente los IDs propios del diario y deja evidencia diferenciada de retiro y verificación; nunca transforma el ensayo fallido en PASS.

El paquete no introduce DDL, permisos nuevos, SQL arbitrario, excepciones clínicas ni cambios de código funcional. B-M.3B conserva su conexión exterior con rollback y sus guardas originales.

### 13.3 Pruebas y trazabilidad offline

Los diez objetivos de la solicitud autorizan estas pruebas de componentes. El mutex físico es simulado sólo donde SQLite no admite FOR UPDATE; el recorrido de transacción, savepoints y commit del framework/PDO se ejecuta realmente sobre SQLite temporal.

| ID de corrección | Dado / cuando / entonces y métodos principales de DiarioConcurrenciaTest |
| --- | --- |
| BMC3-ARN-01 | Dada la conexión real Laravel, cuando se ejecuta transaction(), el PDO observado exige el diario SOLICITADO durable antes de confirmar; después existe CONFIRMADO. `test_transaction_real_laravel_registra_antes_del_pdo_y_propaga_manifiesto`. |
| BMC3-ARN-02 | Dados IDs registrados al insertar, cuando se prepara el manifiesto, coinciden tipos, contenido y diario confirmado; datos distintos se rechazan. Mismo método y `test_manifiesto_vacio_o_anterior_al_commit_no_se_entrega`. |
| BMC3-ARN-03 | Dado un manifiesto válido, dos procesos PHP sin MySQL lo recuperan e importan exactamente; una cadena alterada se rechaza. `test_manifiesto_se_recupera_en_dos_procesos_sin_mysql`, `test_cadena_del_diario_alterada_no_habilita_trabajador`. |
| BMC3-ARN-04 | Sin usuarios registrados, el commit nativo no ocurre y revisión queda igual. `test_sin_fixtures_registrados_no_llega_al_commit_nativo`. |
| BMC3-ARN-05 | Ante fallo al registrar PREPARADA o SOLICITADO, cero commits nativos y cero filas nuevas confirmadas. `test_fallo_diario_impide_pdo_commit`, dos datasets. |
| BMC3-ARN-06 | Ante fallo antes del commit o pérdida de respuesta después, no se repite el cuerpo; el estado sólo se atribuye después del contraste. `test_error_nativo_no_reintenta_y_exige_contraste_durable`, dos datasets; `test_fallo_del_diario_posterior_se_recupera_desde_registro_previo`. |
| BMC3-ARN-07 | Con registro previo recuperado de disco, se pueden contrastar IDs y resultado sin memoria original; divergencia persistida bloquea compensación. Métodos anteriores y `test_discrepancia_persistida_impide_compensar_un_commit_incierto`. |
| BMC3-ARN-08 | Un ID de operación preparado no se admite otra vez; intentos adicionales pedidos al framework no repiten el cuerpo y una conexión incierta no vuelve a ejecutar. `test_id_operacion_no_se_puede_repetir_tras_interrupcion`, métodos de fallo nativo y pruebas de transacciones anidadas. |
| BMC3-ARN-09 | El retiro de IDs propios conserva membresías ajenas; el baseline reconoce 900156 retirado y bloquea su privilegio residual. `test_retiro_solo_alcanza_ids_propios_y_conserva_membresias_ajenas`, `test_baseline_conserva_usuario_retirado_y_bloquea_su_privilegio_residual`. |
| BMC3-ARN-10 | El propósito v1 no habilita v2; se conserva rollback y pertenencia en B-M.3B. `test_autorizacion_v1_no_se_reutiliza_y_baseline_es_200_3` y cuatro archivos de regresión sin modificar. |

Resultado final, sin sumar corridas solapadas:

| Archivo PHPUnit | Casos | Aserciones | Resultado |
| --- | ---: | ---: | --- |
| ConcurrenciaSeguraTest.php | 35 | 55 | PASS |
| DiarioConcurrenciaTest.php | 17 | 116 | PASS |
| GuardasCertificacionTest.php | 121 | 196 | PASS |
| RegistroFixturesTest.php | 17 | 28 | PASS |
| PerfilesTransaccionalesTest.php | 16 | 29 | PASS |
| DesasociacionPropiaCertificacionTest.php | 8 | 17 | PASS |
| **Total final** | **214** | **441** | **PASS, cero errores/fallos/omisiones** |

JUnit final: `storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/correccion-verificada-final.xml`. Las primeras dos filas son 52 casos/171 aserciones del protocolo; las restantes, 162/270 de regresión. Se conservaron todos los intentos offline anteriores, incluido un error por columna faltante en la tabla sintética model_has_permissions del test de baseline; se completó únicamente ese fixture SQLite y se verificó de nuevo. El error físico histórico permanece intacto.

Comando reproducible de la puerta offline, desde la raíz y usando una etiqueta nueva para no sobrescribir JUnit:

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/Ejecutar-Offline.ps1 -Etiqueta etiqueta-nueva -Regresion
```

El envoltorio fija PHPRC/scan propios; sólo PDO SQLite está disponible, DB_DATABASE=:memory:, caché/sesión/correo aislados y exportaciones deshabilitadas. No arranca Laravel como aplicación ni carga .env; no ejecuta migraciones o fixtures en bases persistentes. Los hijos de transporte usan PHP -n, sin PDO MySQL. El bootstrap comprueba el archivo SQLite vacío y efímero antes de la suite.

Para un método individual, usar el mismo PHP/PHPRC/bootstrap aislados y `--filter` anclado con su nombre de la tabla; registrar el JUnit en una ruta nueva del área. No usar php artisan test global. Sintaxis de los 17 PHP del alcance, AST PowerShell, Pint --test acotado, selección offline de trece variantes y whitespace completos: PASS. Las diez variantes administrativas y catorce órdenes siguen preparados; las tres MDB-09 siguen bloqueadas antes de credenciales.

### 13.4 Archivos corregidos y preservación

Modificados en esta corrección:

- `tests/Integration/Certificacion/Support/Concurrencia/ConexionConcurrencia.php`: eventos de commit, operación, diario previo validado, bloqueo por incertidumbre, presupuesto y savepoints.
- `RegistroEnsayo.php` en la misma carpeta: diario durable v2 y manifiesto de trabajadores.
- `EnsayoConcurrente.php` en la misma carpeta: validación previa del manifiesto, contraste antes de retiro incierto, baseline 200/3 y evidencia diferenciada de retiro.
- `EntornoConcurrencia.php` y `PlanConcurrencia.php` en la misma carpeta: propósito, área de evidencia, baseline y presupuestos actualizados.
- `tests/Integration/Certificacion/ejecutar-concurrencia.php`: admite el manifiesto explícito como campo cerrado de entrada.
- `tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1`: nueva área y revisión inicial 3; conserva candado e intentos únicos por paquete.
- `tests/Unit/Certificacion/ConcurrenciaSeguraTest.php`: actualiza las pruebas de commit explícito al diario v2 validado.
- Este informe operativo, conservando las secciones históricas.

Nuevos: `tests/Integration/Certificacion/Support/Concurrencia/DiarioTransaccion.php` y `tests/Unit/Certificacion/DiarioConcurrenciaTest.php`. Scripts, archivos archivados y registros efímeros se guardan únicamente en el área privada ignorada de corrección. Las fuentes previas de los diecisiete archivos de B-M.3C se archivaron antes de editar; el JUnit físico fallido y las evidencias anteriores no se sobrescribieron.

### 13.5 Paquete corregido propuesto, todavía NO autorizado

Propósito: **grp-bm3c-commits-v2**. Hash canónico:

`a8cfec64d3877f7a0a8f2c6c194a51674a94c7e348e71fad269fa90faaf842df`

Manifiesto: `storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/paquete-propuesto.json`. Fija las fuentes, pruebas, implementación real ManagesTransactions y hash de la evidencia física del baseline 200/3. La entrada de la futura campaña contrasta también las filas originales con esa evidencia. La autorización v1 y su hash anterior son inválidos para este paquete. La plantilla nueva conserva commits=false, residuos_inmutables=false y ventana_exclusiva=false; no se creó ninguna autorización operativa v2.

| Efecto propuesto | Continuación v2 | Acumulado con el intento anterior |
| --- | --- | --- |
| Variantes / subensayos | Las mismas diez administrativas / catorce; incluye una nueva ejecución de MDB-03/replay sobre fixtures nuevos | El primer intento fallido se conserva separado; no se convierte en PASS |
| Commits máximos | 56 nuevos, incluidas preparación, ambos trabajadores y retiro | Hasta 58, contando los dos persistentes identificados anteriormente |
| Filas sintéticas históricas previstas | 92 nuevas: 23 usuarios, 17 roles, 19 reservas, 11 comprobantes, 22 auditorías | 93: se suma el usuario 900156 ya retirado |
| Filas totales previstas si todo conforma | 200 → **292** | No se restaura ni se fuerza 199/1 o 291/43 |
| Revisión prevista / límite adicional | 3 → **45** / hasta +56, máximo 59 | Avance previsto desde revisión original 1: +44 |

Por subensayo permanecen los límites de 2 usuarios, 3 roles, 3 reservas, 2 comprobantes, 2 auditorías y +4 de revisión. El destino sigue siendo exclusivamente 127.0.0.1:3307/kinesiosoftcert con Run, sin cambios de cuentas o privilegios. Hasta cuatro conexiones propias simultáneas y timeouts sólo de sesión 10/10/15 segundos.

DML delimitado en las mismas nueve tablas: INSERT/UPDATE de usuarios y roles propios; INSERT/DELETE de sus pivotes, con model_has_permissions limitado al retiro; INSERT de reservas, comprobantes y auditorías propias; incremento de revisión ID 1. No se escriben definiciones de permisos, canónicos compartidos ni datos clínicos. El retiro quita pivotes propios, inactiva usuarios, anula tokens y retira roles lógicamente, incluido el último superadmin sintético después de comprobar la protección; conserva toda historia.

Un fallo detiene el paquete. No hay reintentos de negocio ni repeticiones conjuntas automáticas. El estado incierto requiere primero sesiones ausentes y contraste de persistencia; si no puede resolverse, se detiene también la compensación. El retiro autorizado requiere IDs propios recuperables y su verificación; no permite restauraciones ni reducción de revisión/AUTO_INCREMENT. Las condiciones finales siguen siendo cero usuarios sintéticos activos, cero membresías/directos residuales, roles propios retirados, originales iguales y procesos/sesiones ausentes.

**Reanudar requiere una nueva autorización agrupada expresa de este hash y de los efectos acumulados actualizados**, además de precondiciones físicas vigentes y ventana exclusiva al momento de ejecutar. La constatación anterior ya venció; no se renovó en este bloque exclusivamente offline. No se pide aprobar por separado cada método ni se ejecuta ninguno con la autorización antigua.

**B-M.3C ARNÉS CORREGIDO OFFLINE — REANUDACIÓN FÍSICA PENDIENTE DE AUTORIZACIÓN**
## 14. Ejecución física autorizada del paquete v2 — 07/12/2026

### 14.1 Autorización, hash y precondiciones

El usuario autorizó expresamente el hash canónico `a8cfec64d3877f7a0a8f2c6c194a51674a94c7e348e71fad269fa90faaf842df`, diez variantes administrativas, catorce subensayos y máximo 56 commits nuevos, con el baseline 200/3 y los límites v2. Se verificaron las 366 entradas del manifiesto de corrección sin diferencias y se recalculó el hash antes de conectar. Al cerrar, las 63 fuentes protegidas del paquete siguen idénticas: no se modificó el arnés aprobado.

El usuario renovó desde phpMyAdmin la constatación a las **16:36:20 (-03:00)**: root@localhost conectado/efectivo, kinesiosoftcert, puerto 3307, MariaDB 10.11.19, ALL global y cero eventos/procedimientos/funciones, consultas sin errores. Confirmó ventana exclusiva sin otros escritores/pruebas/DDL. Se conservó esa declaración como fuente del usuario; Codex no conectó como root ni leyó credenciales administrativas root.

Se renovó únicamente el sobre derivado mediante el inspector existente con kscertmig. El preflight de aplicación con kscertrun confirmó testing, conexión cert, configuración no cacheada, fase identidades_preparadas y revisión 3, DML/commits deshabilitados en el modo de lectura y servicios externos bloqueados/simulados. La entrada del episodio comprobó las filas originales y el usuario 900156 contra el baseline 200/3 antes de preparar fixtures.

Evidencias nuevas: `constatacion-administrativa-campania-v2.json`, `autorizacion-operativa-v2.json`, `inspeccion-campania-v2.json`, `git-inicial-campania-v2.json` y el preflight `corrida-934215d7e3384a948f97105c85858c15`. La plantilla no operativa anterior permanece intacta y falsa; la autorización real se registró en otro archivo.

### 14.2 Único ensayo físico y ficha académica

Se ejecutó primero MDB-03/replay, como ordenó el usuario. **Terminó con ERROR y la campaña se detuvo. No hubo reintento ni ejecución de las demás variantes.**

| Campo | Resultado y evidencia |
| --- | --- |
| ID / criterio | MDB-03/replay; CA-GRP-02-06, idempotencia concurrente. |
| Método | `ConcurrenciaGrpMariaDbTest::test_mdb03_replay_simultaneo`. |
| Datos | Namespace BMC3-3d536a615b0ba00d-a; usuario sintético nuevo 900157. El 900156 previo se conservó. |
| Operaciones | A y B recibieron el mismo contexto de creación por stdin; hashes iguales en caso.json. Debían devolver la misma identidad con un solo efecto exitoso. |
| Conexiones | Coordinador 4563, observador 4564, A 4565, B 4566; exclusivamente kscertrun. |
| Diario previo | Preparación C: OPERACION_PREPARADA → COMMIT_SOLICITADO → COMMIT_CONFIRMADO, ID 6c9d65f3e92643d7faa9b7970eb94280. El solicitado con IDs y hashes quedó escrito antes del confirmado. |
| Manifiesto | manifiesto-fixtures.json contiene users=[900157], ID de preparación y SHA del diario confirmado; A y B validaron e importaron el manifiesto y llegaron a sus barreras. No recibieron un registro vacío. |
| Concurrencia real | A adquirió el mutex; el observador vio el SELECT FOR UPDATE de B mientras A lo retenía; B adquirió después de la liberación. Señales monotónicas conservadas. |
| Resultado PHPUnit | **1 caso, 1 aserción, 1 error, 0 fallos de aserción**. Tiempo JUnit: 32.849740 segundos. La aserción fue selección de método; no se alcanzó la verificación funcional final. |
| Error de A | RuntimeException en ManagesTransactions.php:360, sin SQLSTATE/código nativo MariaDB. El registro indica TRANSACCION_REVERTIDA, no COMMIT_CONFIRMADO de negocio. |
| Estado de B | Terminación por el coordinador tras el fallo de A; sólo OPERACION_PREPARADA, sin solicitud/confirmación de commit. No se atribuye una respuesta funcional exitosa. |
| Retiro | El coordinador usó los IDs de los diarios, confirmó su propiedad y retiró el usuario propio. Operación 5233a83605bd9d9a9d2beea5e49114de con SOLICITADO y CONFIRMADO. |
| Preservación | Comparación final de las 68 tablas: originales iguales, sin diferencias de datos/DDL; revisión y AUTO_INCREMENT tratados aparte. |
| JUnit | `corrida-fa53daa6379e4973ae1c9595ac985170/junit.xml`. El JUnit físico v1 anterior no se sobrescribió. |

Las señales prueban el orden: A lock 712753688625500; SQL de B observado 712754834979000; liberación 712754835922800; B lock 712755004873600 (ns monotónicos). Esto acredita contención física del ensayo, pero **no certifica el resultado funcional de replay**, que falló.

Comando individual ejecutado, mediante el envoltorio privado que suministró rutas y hashes ya verificados:

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante replay -AutorizarCommits -VentanaExclusiva -InspeccionAdministrativa $sobreVigente -Sha256Inspeccion $hashSobre -AutorizacionPaquete $autorizacionV2 -Sha256Autorizacion $hashAutorizacionV2
```

No se volvió a invocar ese comando tras el error. No se ejecutó puerta conjunta ni regresiones físicas adicionales. Los 214/441 PASS offline siguen siendo evidencia previa, separada del ERROR físico nuevo.

### 14.3 Diagnóstico demostrado, sin cambiar el paquete

ManagesTransactions.php:360 corresponde al rechazo de `afterCommit()` cuando la conexión no tiene Transactions Manager. `CrearRolPersonalizadoAction` registra un callback mediante DB::afterCommit después de insertar rol/reserva/auditoría/comprobante y antes de terminar su transacción. El gestor personalizado `GestorConcurrencia` inyecta directamente la conexión y sólo establece el dispatcher de eventos; no asigna `db.transactions`. El recorrido estándar `DatabaseManager::configure()` sí llama a `setTransactionManager()`.

Por tanto, el nuevo bloqueo corresponde a la integración del gestor de transacciones del arnés con el callback real de la Action. No se registró un error SQL del motor ni se demostró un defecto funcional GRP. La corrección v2 del diario sí registró la preparación y el retiro; la cobertura offline previa no ejercitaba esta dependencia de afterCommit del recorrido funcional real.

Las inserciones de negocio de A se revirtieron. Los IDs asignados que quedaron en el diario (rol 76, reserva 55, auditoría 77 y UUID de comprobante) **no equivalen a filas confirmadas**: la consulta posterior verificó su ausencia. No se instalaron gestores, cambiaron guardas ni modificaron fuentes para repetir la prueba bajo el hash aprobado.

### 14.4 Commits, retiro y estado final

Se registraron **dos COMMIT_SOLICITADO y dos COMMIT_CONFIRMADO**, ambos del coordinador: preparación y retiro. No hay COMMIT_SOLICITADO de A o B ni commit incierto registrado. Son **2 commits nuevos**, dentro del máximo 56; acumulados con los dos persistentes identificados del intento v1: 4. La campaña se detuvo antes de cualquier nueva operación funcional.

El retiro automático ocurrió dentro del procedimiento aprobado, con diarios disponibles; **no fue necesario recuperar IDs mediante reconstrucción posterior ni ejecutar un segundo retiro**. El coordinador acreditó conexiones hijas ausentes antes de retirar. El archivo fallo-sanitizado.json conserva retiro_intentado_completo=true y comparación de originales igual. Se verificó después con una conexión Run de sólo lectura y con inspección de procesos propios.

Lectura final **16:42:40 (-03:00)**, `estado-final-campania-v2.json`:

| Elemento | Inicial v2 | Final real |
| --- | --- | --- |
| Tablas / migraciones | 68 / 64 | 68 / 64, esquema C y restricciones intactos |
| Filas totales | 200 | **201** |
| Fase / revisión | identidades_preparadas / 3 | Misma fase / **5** |
| Usuarios sintéticos históricos | 900156 inactivo | 900156 y 900157, **ambos inactivos y token nulo** |
| Membresías/directos de ambos | 0 / 0 | **0 / 0** |
| Roles canónicos / roles totales | 4 / 4 | **4 / 4**, identidades intactas |
| Reservas / comprobantes / auditorías totales | 5 / 0 / 4 | **5 / 0 / 4**, sin nuevas filas persistentes |
| Conexiones originales | Ausentes antes de iniciar | Las cuatro ausentes al cierre |
| Procesos ejecutar-concurrencia.php | Ninguno previo | Ninguno al cierre |
| Filas originales, incluidas clínicas | Baseline 200/3 | Hashes iguales en las 68 tablas; ninguna diferencia |

AUTO_INCREMENT real: users 900157→900158; roles 76→77; role_name_reservations 55→56; auditorias 77→78. Los avances de las últimas tres tablas provienen de intentos revertidos. No se reiniciaron contadores ni se redujo revisión. No se forzaron las previsiones 292/45.

El único residuo **nuevo v2** es el usuario 900157 retirado; junto al residuo anterior 900156 hay dos usuarios históricos sintéticos inactivos, sin privilegios. No permanece administrador o superadmin sintético activo. El nuevo baseline físico conocido es **201 filas/revisión 5**; 200/3 queda como baseline inicial histórico de v2 y no debe reutilizarse como expectativa actual.

### 14.5 Estado de escenarios, archivos y reservas para continuar

| Selección | Estado final de esta campaña |
| --- | --- |
| MDB-03/replay, orden A | **ERROR / FAIL**; 1 caso/1 aserción; retiro verificado. |
| MDB-03/creacion; MDB-03/revocacion; MDB-04/renombrar; MDB-04/permisos; MDB-05/asignacion-primero; MDB-05/baja-primero; MDB-07/simultanea; MDB-08/orden-a; MDB-08/orden-b | **NO EJECUTADAS** por detención de campaña. Trece subensayos previstos restantes sin ejecutar. |
| MDB-09/revocacion-primero, /operacion-primero, /fallo-cache | **BLOQUEADAS y no autorizadas**. |

No hay ningún escenario concurrente PASS nuevo ni certificación integral. La única modificación versionable de esta ejecución es el informe operativo; las 63 fuentes del paquete v2 se preservan y no se cambió código funcional, migraciones ni matriz. Los envoltorios, autorización real, lectura final, diarios y manifiesto de cierre se guardan en el área privada ignorada. El informe anterior a esta campaña se archivó como informe-correccion-previo-campania-v2.md antes de actualizarlo.

La continuación requiere resolver de manera focalizada y verificar offline la integración de db.transactions/afterCommit y los savepoints/callbacks del gestor personalizado, sin tocar el dominio. Una corrección cambiará el hash y exigirá delimitar el paquete siguiente desde 201/5, conservando ambos usuarios retirados y todos los efectos acumulados. La autorización v2 no habilita una modificación silenciosa ni otra corrida del ensayo fallido.

No se realizaron staging, commits, push, DDL, migraciones, conciliaciones, cambios de privilegios, restauraciones ni conexiones root. No se tocó kinesiosoft_db y **no se inició B-M.3D**.

**B-M.3C AVANCE PARCIAL — ESCENARIOS PENDIENTES O BLOQUEADOS**
## 15. Corrección urgente y focalizada de afterCommit — 07/12/2026

**Alcance de esta ejecución: offline. Cero conexiones y cero commits nuevos sobre MariaDB.** No se renovó ni se solicitó una nueva constatación administrativa. Se conservan los dos intentos físicos fallidos y sus JUnit sin sobrescribirlos. No se inició B-M.3D.

### 15.1 Causa y corrección mínima

El constructor anterior de GestorConcurrencia.php, líneas 13–15, sólo asignaba el dispatcher y colocaba la conexión en el array del gestor. Omitía DatabaseManager::configure(), que asigna el servicio nativo db.transactions. La excepción física quedó en ManagesTransactions.php:360 al registrar DB::afterCommit dentro de CrearRolPersonalizadoAction.

La corrección mantiene la conexión PDO protegida e inyectada; reemplazar su construcción por una factoría ordinaria podría perder las restricciones de PDO único y de SQL. Se reutiliza **el configurador nativo de Laravel**: GestorConcurrencia.php:17 llama configure($conexion, null), exige un DatabaseTransactionsManager nativo y obtiene exactamente el servicio db.transactions registrado por DatabaseServiceProvider en cada aplicación/trabajador. El mismo manager recibe begin, commit y rollback desde ManagesTransactions; no se añadió una instancia arbitraria ni se ejecutan callbacks anticipadamente. Las restricciones de conexión adicional y reconexión siguen activas.

Hay una segunda consideración del mismo recorrido: Laravel ejecuta los callbacks mediante el manager después del COMMIT PDO y antes del evento final committed. ConexionConcurrencia::afterCommit delega el registro a parent::afterCommit y, cuando el manager realmente invoca el callback, sella COMMIT_CONFIRMADO antes de entregarle el control. Exige nivel cero y PDO fuera de transacción. El evento committed conserva ese mismo sellado idempotente para operaciones sin callbacks. Así, si el callback posterior falla, se propaga el error pero el diario y los datos quedan reconocidos como confirmados; no se produce una falsa marca de rollback o incertidumbre.

El control COMMIT_SOLICITADO previo al PDO permanece intacto. No se cambió el dominio GRP, vendor, migraciones, guardas compartidas ni restricciones MariaDB.

### 15.2 Prueba preventiva con el mecanismo productivo

Archivo nuevo: tests/Unit/Certificacion/AfterCommitConcurrenciaTest.php. Usa **GestorConcurrencia y ConexionConcurrencia productivos**, DB::transaction/afterCommit de la Facade Laravel, Application con DatabaseServiceProvider real y su db.transactions nativo. No usa otro gestor ficticio. La conexión inyectada es un PDO SQLite :memory: real; PDO MySQL no está disponible. La instrumentación observa el instante anterior al commit nativo sin sustituirlo.

Se simulan únicamente el contexto estático sintético de entorno y el resultado del mutex FOR UPDATE que SQLite no soporta. Se ejecutan las guardas de configuración reales. No se carga .env, no se arranca el kernel completo ni se abren conexiones permanentes. Dos aplicaciones y PDO distintos verifican la separación que en ejecución física corresponde a cada trabajador.

| Propiedad requerida | Evidencia ejecutada |
| --- | --- |
| DB::transaction registra afterCommit | Durante el cuerpo, el db.transactions real tiene una transacción pendiente; el callback todavía no se ejecutó. |
| Una ejecución después del commit | El callback ve revisión nueva persistida, PDO fuera de transacción, nivel cero y COMMIT_CONFIRMADO en disco; se ejecuta una vez. |
| Rollback sin callback | Callback cero, revisión anterior, nivel cero y colección pendiente vacía. |
| Savepoints | El callback interior confirmado se difiere hasta el exterior; el del savepoint revertido se descarta, sin perder el exterior. |
| Gestores independientes | A y B usan managers nativos diferentes con el mismo nombre cert; rollback A no dispara su callback ni elimina el de B; commit B sólo ejecuta B. |
| Diario antes de confirmar | El PDO observado exige un COMMIT_SOLICITADO válido y durable mientras la transacción sigue abierta, antes de llamar a parent::commit. |
| Fallo posterior sin falso rollback | El error del callback se propaga, pero revisión nueva permanece y el diario contiene PREPARADA/SOLICITADO/CONFIRMADO, sin REVERTIDA ni INCIERTO. |
| Guardas preservadas | Dos variantes adicionales rechazan otra conexión y reconnect después de aplicar configure nativo. |

La prueba preventiva antes de corregir falló: el manager nativo tenía cero transacciones pendientes mientras la conexión ya estaba dentro de DB::transaction. Se conserva preventiva-antes.xml (1 caso/3 aserciones/1 fallo). Después de corregir, la prueba focalizada pasó. **Resultado preventivo final: 7 casos / 45 aserciones PASS**, aftercommit-verificado.xml.

Regresión proporcional, sin repetir la batería de 214: AfterCommitConcurrenciaTest, ConcurrenciaSeguraTest, DiarioConcurrenciaTest y PerfilesTransaccionalesTest: **75 casos / 245 aserciones PASS**, aftercommit-regresion.xml. El resultado preventivo final incorpora la observación adicional del PDO; estas corridas se solapan y **no se suman**. Pint acotado, sintaxis de 18 PHP, AST PowerShell, whitespace y trece selecciones offline: PASS.

Las siete propiedades de afterCommit quedaron demostradas offline. Esto no declara un nuevo PASS MariaDB: MDB-03/replay deberá demostrar el recorrido completo autorizado y su preservación cuando se apruebe el paquete y se renueven las precondiciones justo antes de ejecutarlo.

### 15.3 Archivos y baseline

Cambios focalizados:

- Support/Concurrencia/GestorConcurrencia.php: configuración nativa y exigencia de db.transactions.
- Support/Concurrencia/ConexionConcurrencia.php: confirmación idempotente antes de callbacks reales posteriores.
- Support/Concurrencia/PlanConcurrencia.php, Support/Concurrencia/EnsayoConcurrente.php y Ejecutar-Concurrencia.ps1: propósito v3, evidencia y baseline 201/5, protección de ambos usuarios retirados y presupuestos actualizados.
- tests/Unit/Certificacion/DiarioConcurrenciaTest.php: adapta sólo las expectativas de baseline y rechaza autorizaciones v1/v2.
- AfterCommitConcurrenciaTest.php: prueba preventiva nueva; este informe: trazabilidad.

Los archivos de Support y el lanzador están bajo tests/Integration/Certificacion. Se archivaron sus versiones previas antes de editar. Las fuentes funcionales permanecen intactas.

Baseline conocido, sin nueva lectura física: **201 filas, revisión 5, 68 tablas, 64 migraciones, fase identidades_preparadas**. Los usuarios 900156 y 900157 deben conservarse inactivos, sin membresías/directos/tokens. El nuevo paquete fija por hash estado-final-campania-v2.json y compara con esa evidencia todas las filas originales antes de preparar fixtures; no intenta restaurar 199/1 o 200/3.

### 15.4 Única propuesta agrupada v3 para reanudación

Hash canónico: **ad487713da3da12ae885a0f320b9bbba91b1aa32d5fbbb79a87d114d419480f4**.

Propósito: grp-bm3c-commits-v3. Manifiesto: storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/paquete-propuesto.json. Se fijan también las implementaciones nativas DatabaseManager, DatabaseTransactionsManager, ManagesTransactions y la prueba preventiva. Las autorizaciones v1/v2 no se reutilizan. La plantilla nueva conserva commits=false, residuos_inmutables=false y ventana_exclusiva=false.

Se propone el mismo conjunto cerrado: MDB-03/creacion, /replay, /revocacion; MDB-04/renombrar, /permisos; MDB-05/asignacion-primero, /baja-primero; MDB-07/simultanea; MDB-08/orden-a y /orden-b. Diez variantes y catorce subensayos; comenzar por MDB-03/replay y continuar sólo si supera las guardas y el resultado. Tres MDB-09 siguen bloqueadas. Sin B-M.3D.

Destino exclusivo 127.0.0.1:3307/kinesiosoftcert, cuenta kscertrun; hasta cuatro conexiones propias simultáneas y los mismos timeouts de sesión. DML únicamente en users, roles, model_has_roles, model_has_permissions (sólo retiro), role_has_permissions, role_name_reservations, role_operation_receipts, auditorias y role_module_state, con las operaciones y límites individuales ya delimitados. No cambia permisos de cuentas, definiciones de permisos, canónicos o clínica.

| Presupuesto | Continuación propuesta | Acumulado con los dos intentos anteriores |
| --- | --- | --- |
| Commits | Hasta 56 nuevos | Hasta 60, incluidos los cuatro anteriores |
| Filas sintéticas históricas | Hasta 92 nuevas previstas: 23 usuarios, 17 roles, 19 reservas, 11 comprobantes, 22 auditorías | 94 previstas, incluidos los dos usuarios retirados anteriores |
| Total de filas si todo conforma | 201 → **293** | Sin modificaciones artificiales |
| Revisión si todo conforma | 5 → **47** | +46 respecto de revisión original 1; máximo adicional +56, techo 61 |

Se mantiene el retiro técnico por IDs propios: quitar pivotes, inactivar usuarios/anular tokens y retirar roles lógicamente, incluido el último superadmin sintético después de verificar la protección, conservando reservas/comprobantes/auditorías. Al cerrar deben quedar cero usuarios sintéticos activos y cero privilegios operativos residuales, con datos/estructuras originales intactos y procesos/conexiones ausentes.

Un fallo detiene la campaña; no se repite el ensayo automáticamente. Los datos ya confirmados no se consideran revertidos si falla un callback posterior. La recuperación se limita al retiro previamente delimitado y al contraste independiente ante incertidumbre, sin restaurar, reducir revisión ni reiniciar contadores. Se conservan diagnósticos y diarios.

**Pendiente una única autorización agrupada de este hash y efectos actualizados.** La constatación administrativa y la ventana exclusiva se renovarán justo antes de la ejecución física, después de esa aprobación. No se solicitaron durante esta corrección. No se ejecutó ningún nuevo subensayo físico.

**B-M.3C ARNÉS CORREGIDO OFFLINE — REANUDACIÓN FÍSICA PENDIENTE DE AUTORIZACIÓN**

## 16. Reanudación autorizada v3: preflight pendiente de constatación y ventana — 07/12/2026

El usuario autorizó expresamente el paquete canónico `ad487713da3da12ae885a0f320b9bbba91b1aa32d5fbbb79a87d114d419480f4`, como última tentativa bajo la estrategia actual: comenzar por MDB-03/replay, continuar las otras nueve variantes sólo si resulta PASS y detener sin repetición ni corrección automática ante otro fallo. Permanecen el destino exclusivo, Run, diez variantes/catorce subensayos, máximo 56 commits nuevos, nueve tablas y retiro acotado. MDB-09 sigue bloqueado y B-M.3D no está autorizado.

Comprobaciones necesarias realizadas en esta reanudación, sin repetir suites históricas:

- Lectura de AGENTS.md, metodología V1.1 e informe operativo completo; inspección focalizada del selector, lanzador, plan, conexión, gestor y procedimiento de constatación existentes.
- Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice vacío con SHA-256 `5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b` y stash `514c8a890a1b51caa07795ea410e724336fffdef`, coincidentes con el estado documentado. Cambios locales anteriores preservados.
- `Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante replay -ValidarOffline`: salida 0; hash canónico exacto. Las 66 fuentes protegidas coinciden con `paquete-propuesto.json`; las 153 entradas de `manifiesto-aftercommit-offline.json` también coinciden. Matriz académica intacta. Cero marcadores de intento v3 existentes.
- La integración nativa `db.transactions`, el sellado idempotente previo a callbacks posteriores y el diario durable previo al COMMIT siguen presentes por inspección y hash; no se atribuye una nueva verificación física de afterCommit.
- Lectura de procesos: CIM desde sandbox denegado; consulta de lectura fuera del sandbox realizada sin imprimir comandos. PHP 11700 y 21512 son servidores iniciados el 02/12; PHP 1048 comenzó el 29/11 y su comando no es visible. Ningún comando visible corresponde al arnés ni a workers/Scheduler. No se detuvieron procesos. La ausencia de sesiones previas en MariaDB aún no fue comprobada.

Evidencias nuevas en `storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/`: `git-inicial-campania-v3.json`, `procesos-previos-campania-v3.json` e `informe-previo-campania-v3.md`. Se preservan los manifiestos, plantillas y JUnit históricos. La escritura inicial de evidencia fue denegada por el sandbox; se completó en el mismo destino privado mediante permiso de ejecución, sin cambiar ACL ni fuentes del paquete.

Se solicitó al usuario una constatación administrativa nueva mediante las consultas de lectura del procedimiento y confirmación expresa de ventana exclusiva sin otros escritores, pruebas ni DDL. La declaración vencida no se renovó por inferencia. **Hasta recibirlas, no se abre la ejecución física ni se genera una autorización operativa que afirme ventana confirmada.**

El usuario respondió con constatación del **07/12/2026 a las 17:16:44 (-03:00)**: identidad conectada y efectiva root@localhost, destino/versión/datadir esperados, ALL global WITH GRANT OPTION, consultas de eventos/procedimientos/funciones sin errores y ventana exclusiva confirmada. Aclaró expresamente que **no declara las cantidades de registros devueltos**. Se conserva esa distinción: no se transforma ejecución sin errores en ausencia de objetos. `RespaldoCertificacion::validateAdministrativeAbsence()` exige los tres conteos cero e `InspeccionAdministrativa::validar()` rechaza cobertura incompleta; se solicitaron únicamente los tres conteos faltantes, sin pedir nuevamente autorización ni ventana. Todavía no se emite sobre administrativo ni autorización operativa habilitante.

Estado al detener este preflight: **MDB-03/replay v3 NO EJECUTADO; cero conexiones MariaDB y cero commits nuevos**. No hay JUnit físico ni ficha de ensayo ejecutado v3. Baseline 201 filas/revisión 5 es el último estado documentado, todavía sin lectura renovada; no se declara estado final nuevo ni integridad física actual comprobada. Las otras nueve variantes siguen NO EJECUTADAS. No corresponde declarar que la última tentativa falló: aún no comenzó. Pendientes: conteos administrativos, inspección vigente, captura Run del baseline/residuos/sesiones, preflight de aplicación y, sólo si todo conforma, ejecución individual de replay.

**B-M.3C — PAQUETE v3 Y VENTANA CONFIRMADOS; PREFLIGHT FÍSICO PENDIENTE DE CONTEOS ADMINISTRATIVOS.**

## 17. Última tentativa física autorizada v3 — 07/12/2026

### 17.1 Continuidad y preflight satisfecho

El usuario completó expresamente los tres conteos: eventos, procedimientos y funciones **0/0/0**, consultas sin errores, a las **17:20:00 (-03:00)**. Se mantuvieron identidad/ALL global de las 17:16:44 y la ventana exclusiva ya confirmada. Se usó el vencimiento conservador 19:16:44 de la constatación inicial; no se atribuyó una nueva consulta de identidad a las 17:20. Codex no usó root ni cambió privilegios. La inspección de metadatos se renovó con Mig por el procedimiento existente; las pruebas y capturas de datos usaron exclusivamente Run.

No se repitieron planificación, auditoría general, suites offline, B-M.3B ni preparación del paquete. El selector volvió a producir exactamente el SHA-256 autorizado `ad487713da3da12ae885a0f320b9bbba91b1aa32d5fbbb79a87d114d419480f4`; rama, HEAD, índice y stash coincidían con la sección 16. No había intentos v3 anteriores.

La nueva declaración completa se conserva en `constatacion-administrativa-campania-v3.json`; la autorización expresa, sin ampliar efectos, en `autorizacion-operativa-v3.json`. Inspector: `inspeccion-grp/b4fd3bad489243599d02712809dc9215/objetos.json`, SHA-256 `88649d1905640909195ce48f22daca335f9717288d56007d87a46fbcdd92a6fe`. Referencia: `inspeccion-campania-v3.json`.

El preflight de aplicación, `corrida-d35465109db44c4ba501f74e6a4fd652/proceso.json`, devolvió **PREFLIGHT_APLICACION_LECTURA**, testing/cert/kscertrun, configuración no cacheada, DML y commits deshabilitados, fase identidades_preparadas/revisión 5 y servicios externos bloqueados/simulados. La captura inicial independiente `estado-inicial-campania-v3.json` confirmó **68 tablas, 64 migraciones, 201 filas/revisión 5**, igualdad de originales contra el cierre v2, cuatro canónicos, ambos usuarios históricos retirados y cero otras sesiones Run visibles. La ausencia de otras cuentas escritoras/DDL se sustenta en la ventana declarada; Run no tiene PROCESS global. Los procesos PHP previos databan del 29/11 y 02/12; ningún arnés B-M.3C visible y ninguna sesión Run residual. No se detuvieron servidores ajenos.

Para registrar esa lectura y la posterior se añadieron exclusivamente los auxiliares privados `Capturar-Lectura-v3.php` y `.ps1`: usan las guardas de identidad, privilegios, esquema e inspección existentes y SELECT/SHOW, sin DML, sin Laravel ni efectos externos. No forman parte del arnés ejecutor ni modifican sus 66 fuentes protegidas. Contrastan hashes/conteos/DDL de las 68 tablas, usuarios retirados, cadenas durables y sesiones propias; conservan sólo hashes de filas, sin datos clínicos ni secretos.

### 17.2 Ficha académica de MDB-03/replay v3

**Único intento físico v3. Resultado ERROR / FAIL. No se repitió. La campaña se detuvo y las otras nueve variantes no se ejecutaron.**

| Campo | Resultado observado |
| --- | --- |
| ID / fuente | MDB-03/replay; CA-GRP-02-06; matriz académica V1.1 inmutable. |
| Método | `ConcurrenciaGrpMariaDbTest::test_mdb03_replay_simultaneo`. |
| Dado / cuando / entonces | Dos trabajadores con el mismo actor/contexto confirman simultáneamente; se esperaba el mismo rol y un único efecto. A confirmó; B terminó con excepción. El resultado esperado conjunto no quedó acreditado. |
| Datos propios | Namespace `BMC3-53d47f6c7a082ea5-a`; usuario 900158, rol 77, reserva 56, auditoría 78 y comprobante `32601579-e7e5-44ce-be6c-e1749f5d5d43`. Ningún contexto cifrado o secreto persistido. |
| Transporte de IDs | Manifiesto de preparación con users=[900158], operación y hash del diario confirmado; ambos trabajadores lo validaron y alcanzaron sus barreras. Hashes de las propuestas A/B iguales en caso.json. |
| Conexiones | Coordinador 4717, observador 4718, A 4719 y B 4720, independientes y exclusivamente Run sobre el destino fijo. |
| Concurrencia | A retuvo el mutex; el observador vio el SELECT FOR UPDATE de B mientras esperaba; B adquirió después de la liberación. SQL conservado como hash, no como argumentos sensibles. |
| PHPUnit | **1 caso, 1 aserción, 1 error, 0 fallos de aserción, 0 omitidos**; JUnit 6.107219 s; lanzador salida **20**. Sólo se alcanzó la aserción de selección exacta de método, no las aserciones funcionales finales. |
| A | Señal `A-confirmado.json`; creación y COMMIT_CONFIRMADO. No es rollback. |
| B | `Illuminate\Database\Eloquent\ModelNotFoundException`, Builder.php:630; sin SQLSTATE/código nativo MariaDB. Diario OPERACION_PREPARADA → TRANSACCION_REVERTIDA; sin solicitud ni confirmación de commit. |
| Retiro | Automático, dentro del catch autorizado, después de verificar hijos ausentes y diarios; `retiro_intentado_completo=true`. No se ejecutó un segundo retiro ni RetirarCorrida. |
| Evidencia | `corrida-26a59a442d404499837c14141e279c54/junit.xml`, `orden-A/fallo-sanitizado.json`, `hijo-B-fallo-5c899637.json`, diarios, manifiesto, barreras y ficha `ficha-academica-mdb03-replay-v3.json`. |

Orden causal comprobado en nanosegundos monotónicos: **715532353510800** (A lock) < **715533955504200** (SQL de B observado) ≤ **715533962571700** (liberación) < **715534861632200** (B lock). A publicó confirmado en 715534883643500; la adquisición de B puede preceder esa publicación porque el lock se libera con el commit nativo. Esto acredita contención real, no un PASS funcional de replay.

### 17.3 Diario, afterCommit y diagnóstico delimitado

Las tres operaciones confirmadas conservan cadena íntegra **OPERACION_PREPARADA → COMMIT_SOLICITADO → COMMIT_CONFIRMADO**, con IDs y hashes antes/previstos. El recorrido inspeccionado escribe/sincroniza/relee SOLICITADO en el evento committing antes del PDO::commit; no se produjo el bypass de v1. El manifiesto confirmado llegó a ambos trabajadores, superando el bloqueo de transferencia de IDs de v1. No hay COMMIT_INCIERTO ni solicitado pendiente; no fue necesaria compensación por commit ambiguo.

La creación de A alcanzó su `DB::afterCommit` real y terminó sin la excepción de Transactions Manager del intento v2. El gestor nativo está configurado; Laravel entrega los callbacks en el commit exterior, después del commit PDO y antes de committed. La envoltura preservada exige nivel cero/PDO fuera de transacción y sella la confirmación antes de entregar el callback de invalidación de caché. El éxito de A y su diario son evidencia física compatible con ese recorrido. **No existe contador ni timestamp independiente del cuerpo del callback en esta campaña**, ni una aserción física final dedicada a su efecto en caché; no se inventa esa medición ni se suma el PASS offline 7/45 como ejecución MariaDB. La invalidación usa caché array aislada y su Action captura errores internos; no se certifica una caché compartida por esta observación.

El fallo concreto de B es ModelNotFoundException en el recorrido de replay. El replay lee el comprobante con FOR UPDATE y luego recupera el rol con `Role::findOrFail()` ordinario (`CrearRolPersonalizadoAction.php:28–34`). La inspección identifica una interferencia del arnés: `ConexionConcurrencia::run()` llama a validar antes de cada consulta; la clausura de `EntornoConcurrencia.php:153–155` llama a `verificarPdo()`, que ejecuta un **SELECT ordinario de kscert_entorno** (InnoDB) en el mismo PDO, incluso dentro de la transacción y antes del mutex. Bajo REPEATABLE READ esa lectura puede fijar una vista anterior al commit de A. La lectura bloqueante del comprobante puede ver el commit reciente, mientras la lectura consistente del rol usa la vista anterior.

Esta explicación está sustentada por el error, la persistencia de A, los órdenes de barrera y el código inmutable. **Es diagnóstico por inspección, sin reproducción adicional ni traza completa de las consultas de B**: no se afirma haber instrumentado el instante exacto de creación de la vista ni aislado exhaustivamente un defecto del dominio. No hubo error SQL de locks/deadlock/timeout del motor. La guarda contradice la intención documentada de no introducir lecturas MVCC previas al mutex; el error no permite certificar replay ni atribuir por sí solo una falla productiva. No se corrigió la guarda, no se creó v4 y no se ejecutó otra tentativa.

### 17.4 Commits, retiro y preservación final

| Operación | ID de operación | Resultado |
| --- | --- | --- |
| Preparación C | `b067b62e8b27d837a853c419cf3fbf74` | Solicitado y confirmado; revisión 5→6. |
| Creación A | `8a5034232410c579f33d1528e86439b1` | Solicitado y confirmado; revisión 6→7. |
| Replay B | `11247a09063d54b3702166fe72a7c805` | Revertida; cero commits. |
| Retiro C | `7255eb672fa43ff220c10c576ebe60a6` | Solicitado y confirmado; revisión 7→8. |

**Tres commits nuevos confirmados**, dentro del máximo 56; **siete identificados acumulados** con los cuatro de v1/v2. No se contabilizan como commits las capturas SELECT/SHOW. Residuos nuevos: **cinco filas**, una por users/roles/role_name_reservations/role_operation_receipts/auditorias, conservadas según contrato. No se forzaron las previsiones 293/47 ni se redujeron contadores.

Lectura final independiente con Run, **17:26:51 (-03:00)**, `estado-final-campania-v3.json`:

| Elemento | Inicial v3 | Final real |
| --- | --- | --- |
| Tablas / migraciones | 68 / 64 | **68 / 64**, esquema C y restricciones intactos. |
| Filas / revisión | 201 / 5 | **206 / 8**. |
| Fase | identidades_preparadas | Sin cambio. |
| Usuarios sintéticos históricos | 900156 y 900157 | Ambos preservados; nuevo 900158, los tres inactivos, token nulo, cero membresías/directos. |
| Rol propio | Ninguno nuevo | 77 retirado lógicamente; cero roles propios vigentes, conforme al terminal. |
| Canónicos | 10/34/35/36 | Identidades y vigencia intactas. |
| Originales | Baseline físico v2 201/5 | Hashes/conteos originales y DDL iguales en 68 tablas; ninguna tabla diferente, revisión controlada aparte. |
| Sesiones | Ninguna otra Run | Únicamente capturador 4723; 4717–4720 ausentes. |

AUTO_INCREMENT: users **900158→900159**; roles **77→78**; reservas **56→57**; auditorías **78→79**. No se reiniciaron. La igualdad de DDL excluye únicamente ese valor; las FK/CHECK/triggers, marcador, permisos y datos clínicos originales permanecen preservados. El terminal registra cero usuarios activos, membresías, directos y roles propios vigentes. La captura independiente revalida los usuarios y originales; los hashes de filas clínicas no exponen su contenido.

Procesos finales: `procesos-finales-campania-v3.json`, 17:28:31; permanecen sólo los tres PHP anteriores, sin arnés visible. El PID 1048 sigue sin comando visible; su inicio es anterior a B-M.3C y no hay otras sesiones Run. No se atribuye visibilidad global de conexiones que la cuenta no posee.

### 17.5 Comandos y archivos de esta campaña

Desde la raíz, con Windows PowerShell 5.1 y rutas/hash privados ya validados:

```powershell
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File scripts/Certificacion/Inspeccionar-ObjetosGrp.ps1 -EstadoEsquema C -EvidenciaAdministrativa $constatacionV3 -Sha256Evidencia $hashConstatacion -InventarioRoles $rolesC -Sha256Roles $hashRoles -VentanaSinDdlConfirmada -AutorizarInspeccion
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante replay -PreflightLectura -VentanaExclusiva -InspeccionAdministrativa $sobreV3 -Sha256Inspeccion $hashSobre
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/Capturar-Lectura-v3.ps1 -Etiqueta estado-inicial-campania-v3
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante replay -AutorizarCommits -VentanaExclusiva -InspeccionAdministrativa $sobreV3 -Sha256Inspeccion $hashSobre -AutorizacionPaquete $autorizacionV3 -Sha256Autorizacion $hashAutorizacion
& C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -File storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/Capturar-Lectura-v3.ps1 -Etiqueta estado-final-campania-v3
```

Inspector, preflight y capturas: salida **0**; ensayo físico: salida **20**. Sintaxis del auxiliar PHP con `C:\xampp\php\php.exe -n -l`: PASS. No hubo suites globales, regresiones físicas, build ni otra invocación del ensayo. La comprobación de procesos requirió lectura CIM fuera del sandbox; los comandos y credenciales no se guardaron. Las escrituras privadas necesitaron permiso de ejecución por su ACL existente; no se cambiaron ACL ni privilegios.

Archivos inspeccionados: instrucciones/metodología e informe; selector/lanzador/ejecutor y soporte Plan/Gestor/Conexion/Entorno/Ensayo/Operaciones/Procesos/Registro/Diario; Action CrearRolPersonalizado, servicios EstadoGestionRoles/AccesoCreacionRoles/ContextoCreacionRol y modelo Role; procedimiento Respaldo.Common/RespaldoCertificacion/Inspeccionar-ObjetosGrp; capturador histórico v2 y manifiestos/evidencias aplicables; recorrido nativo ManagesTransactions/DatabaseTransactionsManager. Sin inspeccionar docs/archivo/ ni reabrir fuentes congeladas.

Único archivo versionable actualizado: este informe. Nuevos archivos privados: declaración/autorización/referencia administrativa v3, auxiliares de lectura, estados inicial/final, proceso de preflight, directorio del único ensayo/JUnit/diarios/barreras/diagnósticos, ficha académica, procesos finales y manifiesto de cierre. No se modificaron fuentes protegidas, código funcional, migraciones, matriz ni JUnit previos. Se preservó el informe anterior en la evidencia de la sección 16. Git permanece en la rama/HEAD indicados, índice vacío con hash original y stash original; diff rastreado previo **48 archivos, +738/-563**, sin staging/commit/push ni limpieza. Comprobaciones finales de hashes, whitespace y preservación quedan ligadas a `cierre-campania-v3.json` y `manifiesto-campania-v3.json` del área privada.

### 17.6 Cobertura, reservas y propuesta para decisión

| Selección | Estado físico v3 |
| --- | --- |
| MDB-03/replay | **ERROR / FAIL**, único intento; retiro y preservación verificados. |
| MDB-03/creacion, /revocacion; MDB-04/renombrar, /permisos; MDB-05/asignacion-primero, /baja-primero; MDB-07/simultanea; MDB-08/orden-a, /orden-b | **NO EJECUTADAS** por detención; trece subensayos restantes. |
| Tres MDB-09 | **BLOQUEADAS**, sin autorización ni modificación de dependencias. |

Cobertura útil obtenida: transporte y propiedad de IDs, cadenas durables/commits de preparación-negocio-retiro, conexiones independientes, espera física/orden causal, creación A por Action real con integración afterCommit disponible, retiro funcional y preservación de originales. Las tres campañas juntas **no producen ningún PASS funcional concurrente completo**; el JUnit nuevo no se suma a las suites offline ni a B-M.3B.

Se propone, exclusivamente para evaluación del usuario, **cierre parcial con reservas explícitas de concurrencia**: conservar implementación/evidencia secuencial y offline ya acreditadas y estas observaciones físicas, declarar pendientes replay simultáneo y las otras nueve variantes, y mantener MDB-09 bloqueado. No equivaldría a concurrencia administrativa certificada, aceptación integral ni autorización productiva. Un eventual B-M.3D deberá conservar esas reservas y recibir autorización separada; no puede presentar pendientes físicos como PASS o como cubiertos por E2E/SQLite. El usuario decide si acepta ese cierre parcial y si continúa B-M.3D o requiere otra estrategia futura. No se diseñó ni implementó v4.

**B-M.3C — ÚLTIMO INTENTO FÍSICO DETENIDO; PROPUESTA DE CIERRE PARCIAL PENDIENTE DE DECISIÓN**

## 18. Cierre parcial definitivo de B-M.3C — Certificación de concurrencia

### 18.1 Decisión, alcance y fuentes

El **07/12/2026**, el usuario autorizó expresamente el cierre exclusivamente documental y **PARCIAL** de B-M.3C, después de las tres tentativas físicas controladas. Queda aceptado el cierre del subpaso con las reservas enumeradas aquí; **no queda certificada satisfactoriamente la concurrencia administrativa**. No se autoriza ni inicia B-M.3D. Tampoco se reabre la ejecución física, se corrige el arnés o se prepara v4.

Esta sección actualiza la decisión pendiente de 17.6 y es la referencia vigente de cierre. Las secciones 1–17 se conservan como trazabilidad histórica: sus propuestas, autorizaciones, estados y mensajes de pendiente describen sus momentos respectivos y no habilitan nuevas operaciones. Los JUnit, fichas, diarios, capturas y manifiestos anteriores no se sobrescriben ni regeneran.

Se crea el [informe académico independiente](../implementacion/gestion-roles-permisos/cierre-parcial-concurrencia-bm3c.md), en la carpeta existente de implementación GRP junto a la matriz V1.1. Incluye contexto, contratos/criterios, explicación de los tres intentos, alcance de evidencia, riesgos, condiciones futuras, referencias verificables y síntesis para defensa oral. Este documento conserva el detalle operativo.

Fuentes contrastadas: AGENTS.md, metodología V1.1, informe B-M.3B, matriz GRP V1.1, este informe, JUnit y registros existentes v1/v2/v3, correcciones offline y manifiestos finales. El código ya diagnosticado sólo sustenta la explicación de diario/gestor/visibilidad; no se hizo otra auditoría general ni se inspeccionó docs/archivo/.

### 18.2 Resultado consolidado de las tres tentativas

Todas ejecutaron exclusivamente `ConcurrenciaGrpMariaDbTest::test_mdb03_replay_simultaneo`, criterio CA-GRP-02-06. Cada JUnit contiene **1 caso, 1 aserción, 1 error, 0 fallos de aserción y 0 omitidos**. La única aserción alcanzada comprobó la selección del método. **Ninguna alcanzó las aserciones funcionales finales ni obtuvo PASS de replay concurrente.** No se contabilizan las tres tentativas del mismo escenario como tres garantías diferentes cubiertas.

| Paquete | Interrupción comprobada | Corrección posterior | Commits persistentes acreditados | Filas/revisión final |
| --- | --- | --- | --- | --- |
| v1, desde 199/1 | El recorrido DB::transaction llamó al commit PDO sin pasar por el override público commit; faltó el diario previo de preparación y los trabajadores recibieron IDs vacíos. Rechazo en RegistroFixtures.php:138. | Evento committing, diario durable, manifiesto ligado a preparación y control de incertidumbre; pruebas offline. | **2 identificados**: preparación y retiro. No hubo diario precommit exhaustivo; no se presenta como completo. | **200/3**, 13:57:31 (-03:00). |
| v2, desde 200/3 | Diario/IDs y contención funcionaron; afterCommit encontró la conexión sin Transactions Manager nativo. RuntimeException en ManagesTransactions.php:360. | Configuración nativa de DatabaseManager y db.transactions, sellado idempotente antes de callbacks; pruebas offline. | **2 solicitados y confirmados**: preparación y retiro. Negocio revertido. | **201/5**, 16:42:40 (-03:00). |
| v3, desde 201/5 | A creó y confirmó; B terminó con ModelNotFoundException, Builder.php:630. | **Ninguna**: campaña detenida, sin reintento ni v4. | **3 solicitados y confirmados**: preparación, creación A y retiro. B revertido; cero commits inciertos. | **206/8**, 17:26:51 (-03:00). |

Los siete commits con efectos persistentes acumulados están identificados con las distintas calidades de evidencia indicadas; no se afirman siete registros previos completos. Se conservan separadamente los resultados físicos y offline, sin sumar campañas solapadas.

La explicación de la interrupción v3 permanece **como hipótesis técnica respaldada, no causa raíz definitivamente reproducida**: las guardas realizan lecturas consistentes en el PDO antes del mutex; bajo REPEATABLE READ podrían fijar una vista anterior al commit de A, mientras el comprobante se consulta con FOR UPDATE y el rol mediante una lectura ordinaria. Están demostrados la excepción, el commit de A y el orden de contención; falta aislar experimentalmente esa relación. No se atribuye un defecto funcional confirmado del módulo ni se declara correcto el replay por haber detectado una posible interferencia del arnés.

### 18.3 Correcciones y cobertura efectivamente obtenida

Los JUnit existentes, releídos sin ejecutar pruebas nuevas, acreditan:

| Comprobación | Resultado exacto |
| --- | --- |
| Preparación inicial offline | **35 casos / 55 aserciones PASS**. |
| Corrección posterior a v1 y regresión offline | **214 / 441 PASS**. |
| Regresión focalizada posterior a v2 | **75 / 245 PASS**. |
| afterCommit focalizado final | **7 / 45 PASS**. |
| B-M.3B individuales y puerta, por separado | **24 / 664 PASS** en cada selección de los mismos casos. |

No se suman filas de esta tabla. El XML de regresión 75/245 contiene el grupo afterCommit de siete casos con **44** aserciones; el focalizado final contiene **45**. Son versiones solapadas, conservadas como tales. B-M.3B tampoco equivale a 48 casos distintos ni reemplaza las carreras pendientes.

Quedan acreditadas, en su alcance observado, conexiones independientes, barreras y contención real; diario previo y transporte de IDs en v2/v3; creación A confirmada en v3; correcciones offline del bypass y del gestor; retiro técnico y conservación de originales. A superó la excepción de gestor de afterCommit en v3, pero no hubo contador/timestamp independiente del callback ni aserción física final de invalidación en caché compartida. Las limitaciones de 17.3 permanecen vigentes.

### 18.4 Último estado físico comprobado y preservación

El cierre documental utiliza la lectura histórica del **07/12/2026 17:26:51 (-03:00)**; no realiza una constatación actual nueva de MariaDB:

- **68 tablas, 64 migraciones, 206 filas, revisión 8**, fase `identidades_preparadas`.
- Canónicos 10/34/35/36 preservados; datos y estructuras originales iguales en las 68 tablas, con revisión y AUTO_INCREMENT tratados separadamente.
- Usuarios sintéticos **900156, 900157 y 900158** inactivos, token nulo, sin membresías ni permisos directos propios. Rol **77 retirado lógicamente**; terminal con cero roles propios vigentes y asociaciones operativas retiradas.
- Las conexiones 4717–4720 estaban ausentes en la captura final; ninguna otra sesión Run visible. El control de procesos posterior no encontró arnés visible. La falta de visibilidad del comando del PHP antiguo 1048 y la ausencia de PROCESS global se conservan como límites, sin afirmar inspección total del equipo.
- Se conservaron **siete filas sintéticas históricas adicionales respecto de 199/1**: tres usuarios, un rol, una reserva, un comprobante y una auditoría. No se presenta la base como idéntica a su inventario inicial ni se eliminaron esas filas para aparentarlo.
- Sin reiniciar contadores, reducir revisión, restaurar respaldos, deshabilitar restricciones, alterar canónicos o modificar kinesiosoft_db.

### 18.5 Evidencias verificables y conservación histórica

Las rutas siguientes, relativas a este informe, permanecen en el área local privada ignorada; deben conservarse para una defensa en otro equipo. No se incorporan a Git por este cierre.

| Tentativa / propósito | Ubicaciones existentes |
| --- | --- |
| v1: JUnit y ficha | [JUnit](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/corrida-42443ab068a14b5285cda397f14d2678/junit.xml); ficha académica en **12.2** de este informe. |
| v1: retiro e integridad | [Retiro](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/corrida-42443ab068a14b5285cda397f14d2678/retiro-verificado-1298ffd1.json); [lectura final](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/incidencia-cierre.json). |
| v2: JUnit y ficha | [JUnit](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/corrida-fa53daa6379e4973ae1c9595ac985170/junit.xml); ficha en **14.2**. |
| v2: retiro e integridad | [Terminal del fallo](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/corrida-fa53daa6379e4973ae1c9595ac985170/orden-A/fallo-sanitizado.json); [lectura final](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/estado-final-campania-v2.json). |
| v3: JUnit y ficha | [JUnit](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/corrida-26a59a442d404499837c14141e279c54/junit.xml); [ficha independiente](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/ficha-academica-mdb03-replay-v3.json) y **17.2**. |
| v3: retiro e integridad | [Terminal del fallo](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/corrida-26a59a442d404499837c14141e279c54/orden-A/fallo-sanitizado.json); [lectura final](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/estado-final-campania-v3.json); [procesos](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/procesos-finales-campania-v3.json). |
| Correcciones offline | [35/55](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/offline-protocolo-verificado.xml); [214/441](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/correccion-verificada-final.xml); [75/245](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/aftercommit-regresion.xml); [7/45](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/aftercommit-verificado.xml). |
| Conservación de campaña | [Cierre v3](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/cierre-campania-v3.json); [manifiesto v3](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/manifiesto-campania-v3.json); manifiestos anteriores preservados. |

Los diarios y barreras siguen en `orden-A/` de cada ensayo. El [índice E01–E22 del informe académico](../implementacion/gestion-roles-permisos/cierre-parcial-concurrencia-bm3c.md) incluye referencias de B-M.3B, fichas y resultados offline. Los manifiestos anteriores fijan versiones históricas del informe: su hash cambiará por esta actualización documental legítima, sin alterar las evidencias que describen. No se regeneran para presentar como original el texto actualizado.

### 18.6 Garantías pendientes y condiciones de reanudación

No están certificadas las aserciones finales de **MDB-03/replay**. Continúan **NO EJECUTADAS** las nueve variantes MDB-03/creacion, MDB-03/revocacion, MDB-04/renombrar, MDB-04/permisos, MDB-05/asignacion-primero, MDB-05/baja-primero, MDB-07/simultanea, MDB-08/orden-a y MDB-08/orden-b: trece subensayos restantes.

**MDB-09/revocacion-primero, /operacion-primero y /fallo-cache siguen BLOQUEADAS** por fase/dependencias clínicas y recuperación de fixtures inmutables no delimitada. AT-10 permanece fuera de autorización. El retiro del último superadmin sintético no prueba la protección funcional pendiente de MDB-08.

Se detienen las tentativas bajo esta estrategia porque dos defectos concretos fueron corregidos y comprobados offline, pero el tercer ensayo requiere una investigación adicional. Repetir implicaría nueva modificación/validación del instrumento, paquete y autorización de efectos sobre una base permanente. El cierre parcial prioriza integridad, evidencia fiable y tiempo razonable del proyecto; no sustituye pruebas por hipótesis ni declara un defecto del dominio sin aislarlo.

Una eventual reanudación necesita decisión expresa, diagnóstico/corrección acotados y validados, paquete nuevo fijado por hash y autorización física específica. Debe renovar lectura del estado real, constatación y ventana, definir fixtures/commits/efectos/retiro y conservar toda la evidencia actual. El antecedente 206/8 no se presupone como estado futuro. No quedan autorizadas por este cierre nuevas bases, DDL, restauraciones, privilegios o un paquete v4.

B-M.3D deberá recibir una autorización propia y trasladar estas reservas sin convertirlas en PASS. B-M.3B conserva sus 24/664 en su alcance; SQLite o E2E no sustituyen automáticamente las garantías concurrentes del motor. No se declara aceptación integral ni autorización productiva.

### 18.7 Verificación documental y estado Git

Esta entrega sólo crea el informe académico y actualiza este informe. Se releen XML/JSON existentes, se contrastan cifras, estados y rutas y se verifican enlaces y SHA-256 de fuentes/evidencias controladas. Los nueve JUnit consultados se cuentan por nodos testcase para evitar duplicar totales anidados. `git diff --check` y whitespace de ambos Markdown, incluidos los no rastreados: PASS. No se ejecutan PHPUnit, suites offline, pruebas físicas, conexiones MariaDB, servicios ni build por un cambio documental.

Comprobación documental final: **52 enlaces locales válidos; 211 archivos controlados, 210 intactos** y sólo este informe con cambio previo autorizado. Al excluir la sección 18 y reponer el encabezado anterior se recupera exactamente el SHA-256 inicial `097e5ff07d3a3c60f6ef03b254ef222b1b92ccf4962a4ff2da2e4d66d70a94a1`: las secciones 1–17 están conservadas íntegramente. El informe académico nuevo no pertenece a ese inventario previo. Los JUnit, fichas, diarios y manifiestos históricos no cambiaron.

Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice vacío SHA-256 `5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b` y stash `514c8a890a1b51caa07795ea410e724336fffdef` preservados. El diff rastreado preexistente sigue en **48 archivos, +738/−563**; ambos documentos propios se encuentran en directorios sin seguimiento. Matriz congelada y archivos anteriores ajenos al informe operativo se preservan; sin staging, commit, push, limpieza ni cambio de rama.

**B-M.3C — CIERRE PARCIAL DOCUMENTADO. CONCURRENCIA FUNCIONAL NO CERTIFICADA. B-M.3D PENDIENTE DE AUTORIZACIÓN.**

## 19. Tarea 6 — Paquete físico v4 preparado offline el 9 de diciembre de 2026

El manifiesto canónico se guarda en `storage/framework/testing/grp-bm3c-v4-20261209/manifiesto-v4.json`. Es el JSON emitido por `PlanConcurrencia::paquete()` con `JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES`, sin BOM ni salto final. Su SHA-256 es `f0c73f34bc1b388c92ecd2db31cd0acfb08f5e34feafda862bd0dcc955318572`. El campo `fuentes_sha256` inventaría 157 archivos. El campo `programa` fija los métodos, órdenes, residuos y DML por tabla y subensayo conforme. `autorizacion-v4-pendiente.json` es una plantilla no operativa.

La revisión focalizada comprobó que el manifiesto incorpora el marcador con `LOCK IN SHARE MODE` cuando el PDO ya está en una transacción, la guarda previa a `role_module_state.id=1 FOR UPDATE`, el middleware real de inactivación, los callbacks nativos de Laravel y el diario durable. Quedan fijados el contraste de huellas mediante un PDO independiente y la recuperación que revalida commits confirmados y distingue resultados inciertos. La procedencia offline es el JUnit 5C de 92 casos y 632 aserciones, conservado íntegro.

### 19.1 Orden y presupuesto

| Orden | Selección | Método de `ConcurrenciaGrpMariaDbTest` | Subensayos | Commits previstos / techo | Filas conservadas por subensayo |
| --- | --- | --- | --- | --- | --- |
| 1 | MDB-03/replay | `test_mdb03_replay_simultaneo` | A | 4 / 4 | 5 |
| 2 | MDB-03/creacion | `test_mdb03_creacion_simultanea` | A, B | 8 / 8 | 6 |
| 3 | MDB-03/revocacion | `test_mdb03_revocacion_frente_confirmacion` | B | 4 / 4 | 3 |
| 4 | MDB-04/renombrar | `test_mdb04_renombrados_concurrentes` | A, B | 8 / 8 | 7 |
| 5 | MDB-04/permisos | `test_mdb04_configuraciones_concurrentes` | A, B | 8 / 8 | 6 |
| 6 | MDB-05/asignacion-primero | `test_mdb05_asignacion_precede_baja` | A | 4 / 4 | 9 |
| 7 | MDB-05/baja-primero | `test_mdb05_baja_precede_asignacion` | B | 4 / 4 | 9 |
| 8 | MDB-07/simultanea | `test_mdb07_sustituciones_simultaneas` | A, B | 8 / 8 | 11 |
| 9 | MDB-08/orden-a | `test_mdb08_inactivacion_orden_a` | A | 3 / 4 | 3 |
| 10 | MDB-08/orden-b | `test_mdb08_inactivacion_orden_b` | B | 3 / 4 | 3 |

Trece subensayos quedan detrás de la primera puerta. MDB-09/revocacion-primero, MDB-09/operacion-primero y MDB-09/fallo-cache siguen bloqueados.

La previsión completa es de **54 commits nativos**, con techo de **56**. En ambas variantes MDB-08 se prevé el rollback exterior del perdedor por la protección del último superadministrador. El escenario MDB-03/replay prevé cuatro commits, incluido el cierre de B sin efecto adicional. En los 14 subensayos se prevén 92 filas persistentes nuevas: 23 usuarios inactivos, 17 roles con baja lógica, 19 reservas, 11 comprobantes y 22 auditorías. La proyección histórica más campaña conforme es 298 filas y revisión 50. El presupuesto de revisión es +3 por subensayo conforme, con límite +4 por subensayo y techo acumulado en 64.

| Tabla | DML comprendido y filas afectadas |
| --- | --- |
| `users` | Alta de cuentas sintéticas del namespace propio y actualización de estado, token y fecha de actualización en el retiro. |
| `roles` | Alta, renombrado o baja lógica del rol no canónico propio, según variante. |
| `model_has_roles` | Alta y retiro de membresías de usuarios propios, incluida sustitución cuando corresponda. Las referencias a roles canónicos no autorizan tocar el rol. |
| `model_has_permissions` | Borrado acotado a usuarios propios en el retiro, con cero filas previstas. |
| `role_has_permissions` | Composición de roles propios con permisos Catálogos 34 y 35, y borrado de sus enlaces en el retiro. MDB-04/permisos inserta y retira una asociación en A y dos en B. |
| `role_name_reservations`, `role_operation_receipts`, `auditorias` | Altas propias, conservadas íntegramente. |
| `role_module_state` | Incremento monotónico de revisión sólo en `id=1`. |

Los IDs nuevos se conocen al ejecutar y se registran en el diario y manifiesto de fixtures. Las cuentas y el rol retirados del baseline no son fixtures de v4. El presupuesto expresa filas DML efectivas previstas en un resultado conforme, por encima de operaciones de control o sentencias que afectan cero filas. Se preservan las guardas de las nueve tablas, los límites de fixture del manifiesto, los originales y los efectos de AUTO_INCREMENT, que se registran sin reiniciarlos.

### 19.2 Primera ejecución futura y evidencia

El estado documentado de `127.0.0.1:3307/kinesiosoftcert` es de 68 tablas, 64 migraciones, 206 filas, revisión 8 y fase `identidades_preparadas`. El preflight de lectura vuelve a contrastar esos valores y las huellas de datos, DDL y AUTO_INCREMENT de las 68 tablas contra el estado final de v3. Comprueba los usuarios 900156, 900157 y 900158 retirados sin membresías ni permisos directos, y el rol 77 no canónico con baja lógica y sin vínculos. Verifica la identidad del servidor y cuenta Run, el marcador, los privilegios y el esquema C. Al abrir la ventana exclusiva, comprobar además que no queden procesos del lanzador ni sesiones Run de corridas anteriores. Toda divergencia requiere revisión antes del ensayo.

Desde la raíz, la verificación offline usa Windows PowerShell 5.1 y el lanzador cerrado.

```powershell
.\tests\Integration\Certificacion\Ejecutar-Concurrencia.ps1 -Caso MDB-03 -Variante replay -ValidarOffline
Get-FileHash -Algorithm SHA256 -LiteralPath .\storage\framework\testing\grp-bm3c-v4-20261209\manifiesto-v4.json
```

Los comandos siguientes quedan para una ejecución expresamente autorizada. `$inspeccion` y `$shaInspeccion` son la ruta y el SHA-256 de una constatación administrativa C vigente. `$autorizacion` y `$shaAutorizacion` identifican el JSON operativo y su SHA-256. El JSON operativo debe fijar el propósito `grp-bm3c-commits-v4`, el hash canónico, `seleccion=MDB-03/replay`, aceptación de commits, residuos inmutables, ventana exclusiva y origen expreso. La constatación se obtiene al abrir la futura ventana.

```powershell
$lanzador = '.\tests\Integration\Certificacion\Ejecutar-Concurrencia.ps1'
$control = @{
    Caso = 'MDB-03'
    Variante = 'replay'
    VentanaExclusiva = $true
    InspeccionAdministrativa = $inspeccion
    Sha256Inspeccion = $shaInspeccion
}
& $lanzador @control -PreflightLectura
# Revisar el resultado del preflight antes de efectuar la siguiente invocación.
& $lanzador @control -AutorizarCommits -AutorizacionPaquete $autorizacion -Sha256Autorizacion $shaAutorizacion
```

El criterio del replay es CA-GRP-02-06 (CA-02-06 en el selector). Para registrar PASS, conservar el JUnit individual con el método exacto, una selección y cero defectos, el manifiesto de fixtures, el resultado del proceso, el registro del mutex y su cronología, el resultado funcional y el contraste del retiro. A mantiene el mutex mientras el observador acredita que B ejecuta el `FOR UPDATE` en el servidor. Tras confirmarse A, B devuelve el mismo ID, con un único rol, reserva, comprobante y auditoría de creación. El diario acredita `COMMIT_SOLICITADO` durable seguido de `COMMIT_CONFIRMADO` nativo por cada uno de los cuatro cierres, incluido el retiro C. La lectura independiente contrasta las huellas, los originales y el cierre previsto de 211 filas y revisión 11. El conteo final y los diarios se revisan junto al JUnit antes de decidir la continuación.

Cada variante posterior usa una invocación individual con el par `-Caso/-Variante` de la tabla y autorización correspondiente. El lanzador exige los PASS precedentes de este mismo hash, valida su JUnit y resultado de proceso, y bloquea intentos incompletos o repetidos. Un PASS de replay sólo abre la evaluación de las otras variantes. Una denegación técnica, un 503, una huella divergente o un resultado incierto detienen la campaña.

### 19.3 Retiro y recuperación

El retiro técnico ordinario corre tras el cierre de los hijos, la ausencia de sus sesiones, la verificación funcional y de huellas y la acreditación de propiedad de los IDs. Retira privilegios y membresías de fixtures, inactiva cuentas propias y da de baja lógicamente los roles propios. La comprobación posterior contrasta todas las tablas contra sus originales, y acredita cero cuentas activas, membresías, permisos directos y roles vigentes propios. Se conservan auditorías, comprobantes, reservas, filas retiradas y evidencia anterior.

Si hay un episodio incompleto, se conserva el intento y se determina si procede una recuperación explícita autorizada para esa corrida y variante. Con el proceso original cerrado, constatación vigente y adquisición exclusiva, invocar el lanzador con el mismo `@control`, `-AutorizarCommits -AutorizacionPaquete $autorizacion -Sha256Autorizacion $shaAutorizacion -RetirarCorrida $corrida`. El procedimiento contrasta el diario con un PDO independiente, incluidas las operaciones confirmadas. Una huella compatible sin confirmación nativa se conserva como efecto observado o sin efecto distinguible. Si falta evidencia de propiedad, cierre, concordancia o presupuesto disponible, se detiene el retiro y se conserva la evidencia. Un retiro recuperado se registra como `RETIRADO_SIN_CERTIFICAR_ENSAYO`.

### 19.4 Verificación offline

PHPUnit focalizado del paquete en SQLite temporal y con PDO MySQL deshabilitado: **11 casos y 31 aserciones PASS**. El JUnit es `storage/framework/testing/grp-bm3c-v4-offline-20261209/paquete-v4-final.xml`. El mismo directorio contiene `preflight-offline.json` y `selecciones-v4.json`, con el resultado del selector en Windows PowerShell 5.1 para los diez métodos y los tres bloqueos MDB-09. Se verificaron sintaxis PHP y PowerShell, Pint acotado, SHA-256 de todas las fuentes y `git diff --check`. Se contrastaron las 523 rutas inventariadas en 5C: sólo cambiaron los cinco archivos del ejecutor/plan, dos pruebas focalizadas y esta sección. La matriz y las evidencias históricas se preservaron. Rama, HEAD, índice, stash y estado corto de Git coinciden con la captura inicial. La verificación no abrió conexiones MariaDB ni inició B-M.3D.

## 20. Primera ejecución física v4 — MDB-03/replay — 09/12/2026

**PASS físico limitado a MDB-03/replay, orden A.** Se ejecutó una sola vez `ConcurrenciaGrpMariaDbTest::test_mdb03_replay_simultaneo` (CA-GRP-02-06). PHPUnit registró **1 caso y 12 aserciones**, con cero errores, fallos u omisiones. El proceso concluyó a las 11:35:04 (UTC−03:00). El hash canónico v4 y sus 157 fuentes se cotejaron sin cambios.

La constatación administrativa aportada por el usuario corresponde a las 11:28:21 (UTC−03:00), con cobertura global y ausencia de eventos, procedimientos y funciones. La ventana exclusiva fue expresa. El inspector renovó el sobre C mediante la cuenta Mig y el ensayo usó `kscertrun`. Las dos lecturas de preflight verificaron 68 tablas, 64 migraciones, 206 filas, fase `identidades_preparadas` y revisión 8. Coincidieron los hashes de datos, DDL y los contadores con el cierre v3. Se verificó el retiro de los usuarios 900156, 900157 y 900158 y del rol 77. La lectura independiente observó cero sesiones Run adicionales.

| Control | Resultado físico |
| --- | --- |
| Sesiones | Coordinador de aplicación 5501, observador 5502, A 5503 y B 5504. |
| Mutex | A adquirió `role_module_state.id=1 FOR UPDATE`. El observador constató que B ejecutaba ese mismo SQL en el servidor mientras A controlaba la barrera. El coordinador liberó A y luego B adquirió el mutex. |
| Creación y replay | A creó el rol 78. B devolvió el mismo ID bajo `REPEATABLE READ`. Se registró un solo evento de creación y un solo comprobante. El recorrido físico completó las guardas transaccionales fijadas por v4, incluido el marcador con bloqueo compartido. |
| Diario | Cuatro secuencias durables `OPERACION_PREPARADA → COMMIT_SOLICITADO → COMMIT_CONFIRMADO`: preparación C, creación A, replay B y retiro C. Cero commits inciertos. |
| Huellas | La lectura independiente previa al retiro coincidió con el último commit de los trabajadores. B dejó la misma huella antes y después. La huella prevista del retiro coincidió con la captura de cierre. |
| Retiro | Usuario 900159 inactivo, rol 78 con baja lógica y cero cuentas activas, membresías, permisos directos o roles vigentes propios. Se conservaron reserva, comprobante y auditoría. |
| Integridad | 211 filas, revisión 11, 68 tablas y 64 migraciones. Los datos originales y el DDL coincidieron en las 68 tablas. Avanzaron los cuatro AUTO_INCREMENT previstos, sin reinicio. |

El directorio privado `storage/framework/testing/grp-bm3c-v4-20261209/` conserva `estado-inicial-replay-v4.json`, `estado-final-replay-v4.json`, `ficha-academica-mdb03-replay-v4.json` y el JUnit en `corrida-090c42cb6e004166a86bddd0c4083d09/junit.xml`. Su SHA-256 es `c20e204a90ef58e81a10efaa7da3d67e05f3ba7eae697f41c306ad32efa99268`. El marcador de intento, los registros del mutex, los 12 registros del diario y el resultado de retiro se retienen junto al JUnit.

La rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice y stash se preservaron. Este registro operativo es el único cambio fuera de los directorios de evidencias ignorados. Los otros trece subensayos quedan **NO EJECUTADOS** y requieren decisión y autorización específicas. MDB-09 continúa bloqueado. B-M.3D sigue pendiente.

## 21. Campaña física administrativa v4 — cierre del 09/12/2026

**PASS de las nueve variantes restantes y sus trece subensayos.** Se usó el mismo SHA-256 canónico de v4 y se verificaron sus 157 fuentes protegidas. El usuario aprobó el conjunto en una sola decisión. Se generaron nueve autorizaciones técnicas, una por selección, y nueve sobres C válidos derivados de la misma constatación administrativa de las 15:56:09 (UTC−03:00). La ventana exclusiva terminaba a las 17:45:00 y la última captura independiente se completó a las 16:08:29. El ensayo físico MDB-03/replay se conservó como antecedente conforme.

La primera inspección se detuvo antes de abrir un nuevo intento porque un auxiliar local serializó el inventario de roles con una estructura incorrecta en PowerShell 5.1. Se conservó el inventario observado, se corrigió la serialización fuera del paquete y se repitió la inspección de lectura. El contraste independiente inicial acreditó coincidencia exacta con el cierre de replay: 211 filas, revisión 11, 68 tablas, 64 migraciones, fase `identidades_preparadas`, usuario 900159 inactivo y rol 78 con baja lógica.

| Variante | Órdenes | Aserciones | Commits confirmados | Filas / revisión de cierre |
| --- | --- | ---: | ---: | ---: |
| MDB-03/creacion | A, B | 22 | 8 | 223 / 17 |
| MDB-03/revocacion | B | 12 | 4 | 226 / 20 |
| MDB-04/renombrar | A, B | 22 | 8 | 240 / 26 |
| MDB-04/permisos | A, B | 22 | 8 | 252 / 32 |
| MDB-05/asignacion-primero | A | 12 | 4 | 261 / 35 |
| MDB-05/baja-primero | B | 12 | 4 | 270 / 38 |
| MDB-07/simultanea | A, B | 22 | 8 | 292 / 44 |
| MDB-08/orden-a | A | 12 | 3 | 295 / 47 |
| MDB-08/orden-b | B | 12 | 3 | 298 / 50 |
| **Total de la continuación** | **13** | **148** | **50** | **298 / 50** |

Los nueve JUnit contienen un caso cada uno, con cero errores, fallos u omisiones. Cada orden acreditó conexiones independientes, contención real sobre el mutex funcional y un resultado causal conforme. Hubo **50 commits nativos**, dentro del techo de 52, **cero inciertos** y dos rollbacks esperados en la protección del último superadministrador, uno por orden de MDB-08. Cada variante cerró con el diario y el estado persistido concordantes. Se validó el encadenamiento de huellas entre órdenes y entre variantes, incluido el cierre de cada retiro.

El contraste acumulado confirmó originales y estructuras preservados en las 68 tablas y 64 migraciones. Los **87 residuos adicionales** son 22 usuarios inactivos, 16 roles con baja lógica, 18 reservas, 10 comprobantes y 21 auditorías. El retiro no dejó membresías ni permisos propios residuales. Se registraron los avances de AUTO_INCREMENT: usuarios 900160→900182, roles 79→95, reservas 58→76 y auditorías 80→101. La revisión quedó en 50 y se acreditaron cero procesos y sesiones propias pendientes.

El índice `storage/framework/testing/grp-bm3c-v4-20261209/cierre-campania-administrativa-v4.json` vincula cada JUnit, ficha académica, captura inicial y final, y sobre administrativo. La última lectura es `estado-cierre-mdb-08-orden-b-v4.json` en el mismo directorio privado. Los adjuntos locales de operación y evidencia quedaron en directorios ignorados. La rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice y stash se preservaron y `git diff --check` pasó.

El alcance administrativo v4 queda verificado físicamente en sus diez variantes y catorce subensayos, incluido el replay previo. Las tres variantes clínicas MDB-09 continúan bloqueadas y deberán figurar como reserva en B-M.3D. B-M.3D queda pendiente de autorización propia.
