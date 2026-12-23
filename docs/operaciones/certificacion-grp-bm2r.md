# GRP-01…06 — B-M.2R: regularización offline

Fecha: 05/12/2026. Rama: feature/gestion-roles-permisos. HEAD: bcd2c815684190f9bf4a9f6014c057bd2a18fcda.

**Preparación parcial verificable. Certificación MariaDB NO EJECUTADA.** No se habilitan migraciones, cambios de privilegios, conciliación, AT-10 ni pruebas con commits. Esta preparación no constituye autorización operativa.

## 1. Fuentes y baseline preservado

Se aplicaron AGENTS.md, la metodología vigente, [B-A](certificacion-grp-ba.md), la [matriz académica V1.1](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md), el [procedimiento de respaldo](respaldo-recuperacion-certificacion.md), las migraciones 000001/000002 y los servicios reales de conciliación, revisión, confirmación y permisos efectivos.

La matriz aprobada permanece inmutable: SHA-256 db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620. No se reescriben los PASS históricos de B-L, B-A, respaldos ni recuperaciones anteriores.

Se toma del último inventario B-M.2 autorizado, sin repetirlo: MariaDB 10.11.19, TCP 127.0.0.1:3307/kinesiosoftcert, marcador ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929; estado A, 65 tablas/62 migraciones, ambos incrementos GRP pendientes; kinesiologo ID 10, tres canónicos ausentes; diez usuarios, ocho sin rol; dos permisos clínicos y cuatro concesiones directas; seis triggers verificados. Es evidencia histórica, no constatación actual.

Política definitiva: sólo kinesiosoftcert para certificación y kinesiosoft_db para desarrollo. Desarrollo queda excluido. Las referencias históricas a otros destinos o campañas descartables no son instrucciones vigentes. Ningún lanzador de recuperación histórica en otro puerto sirve para esta intervención.

## 2. Inspección administrativa separada

El preflight ordinario conserva identidad, transporte TCP, cuenta kscertrun, marcador, versión, aislamiento, FK/CHECK, grants exactos, SQL permitido, esquema A/B/C elegido y hashes de las 64 migraciones locales.

El problema observado era la visibilidad de triggers: kscertrun ve nombres y tablas, pero cuerpo y DEFINER son NULL. No se interpretan como ausencia ni se exige ampliar sus grants.

Flujo preparado:

1. Con una autorización nueva de **lectura**, el operador aporta una constatación administrativa puntual de eventos, procedimientos y funciones. Se reutiliza el formato del respaldo: identidad root@localhost, destino, versión, datadir, marcador, nombres exactos de tablas/migraciones y seis triggers completos; observaciones exactas y ventana temporal máxima de dos horas. El agente no busca ni utiliza una credencial administradora. Los resultados históricos vencidos no se renuevan.
2. El inspector reutiliza exclusivamente kscertmig mediante el recibo/ACL/DPAPI existentes, en el destino fijo. SELECT/TRIGGER permiten inspeccionar metadatos; la constatación puntual cubre la falta de visibilidad EVENT/rutinas. No hay DML, DDL, dump ni snapshot de filas en esta inspección.
3. Inspeccionar-ObjetosGrp.php requiere inventario completo, etapa explícita y ventana sin DDL confirmada. Emite un sobre reducido, sin datos de usuarios ni credenciales, con seis definidores/hashes, listas de tablas/migraciones, cobertura y SHA-256 de procedencia.
4. El sobre dura como máximo 15 minutos y nunca supera el vencimiento de la constatación. Se guarda con CreateNew bajo storage/framework/testing/inspeccion-grp, en una carpeta nueva. Debe preservarse su ACL y transmitirse su hash por un canal confiable; el hash comprueba integridad, no es una firma digital.
5. El lanzador ordinario valida selección, raíz, reparse points, tamaño, UTF-8, hash, identidad, etapa, vigencia y cobertura **antes de importar la credencial de kscertrun**. ContextoCertificacion repite la validación antes de crear Laravel/PDO.
6. Sobre la conexión ordinaria se contrastan los nombres/tablas visibles. Si el motor expone un definidor o hash, también debe coincidir. Las definiciones completas se contrastan con el manifiesto histórico aprobado mediante el sobre administrativo. Cualquier ausencia de cobertura, cambio de objetos o vencimiento bloquea.

El operador mantiene una ventana exclusiva sin DDL desde la constatación hasta terminar el caso. Confirmar un switch o consultar PROCESSLIST no bloquea globalmente el servidor ni prueba que sean visibles todas las sesiones. Un cambio de etapa u objetos exige una nueva inspección autorizada.

Las expectativas de roles del inspector/respaldo siguen siendo exactamente kinesiologo ID 10 por defecto. Después de crear los tres canónicos se requiere un JSON de inventario revisado y su hash, con IDs reales explícitos; no se adopta automáticamente lo encontrado.

Comandos **propuestos, NO EJECUTADOS**, desde la raíz y sólo después de autorización:

~~~powershell
.\scripts\Certificacion\Inspeccionar-ObjetosGrp.ps1 -EstadoEsquema C -EvidenciaAdministrativa <archivo-aprobado> -Sha256Evidencia <hash-aprobado> -InventarioRoles <roles-aprobados> -Sha256Roles <hash-roles> -VentanaSinDdlConfirmada -AutorizarInspeccion
.\tests\Integration\Certificacion\Ejecutar-Certificacion.ps1 -Caso MDB-07 -Variante historia -EstadoEsquema C -InspeccionAdministrativa <objetos.json> -Sha256Inspeccion <hash-sobre> -VentanaSinDdlConfirmada -AutorizarEjecucion
~~~

Para MDB-06 se agrega -AutorizarRolCompartido; no habilita otros ensayos. No ejecutar PHPUnit físico directo. El catálogo no habilita modalidades concurrencia, commit-excepcional o ddl.

## 3. Matriz de operaciones y privilegios

Todo alcance de tabla siguiente pertenece únicamente a kinesiosoftcert. La matriz describe necesidades del SQL y del procedimiento futuro; **no aplica GRANT alguno**. Revalidar SHOW GRANTS e identidad antes de cada paquete operativo. Los privilegios ya presentes no se revocan por inferencia.

| Operación | Objetos y operaciones exactas previstas | Cuenta y privilegio requerido | Diferencia respecto de B-M.2 |
|---|---|---|---|
| Inspección administrativa | SELECT de tablas/migraciones/marcador/roles y metadatos; SHOW CREATE/TRIGGERS; constatación puntual de ausencia de eventos/rutinas | kscertmig: SELECT y TRIGGER en el esquema; inspección administrativa puntual por operador con visibilidad completa | SELECT/TRIGGER existentes. No conceder EVENT ni SELECT global/mysql.proc al ejecutor para resolver cobertura. |
| Migración 000001 | ALTER roles: canonical_code nullable UNIQUE, deleted_at, name utf8mb4_bin; CREATE role_name_reservations, role_module_state y role_operation_receipts, con índices/FK/CHECK; INSERT de su registro en migrations | kscertmig: ALTER roles; CREATE sobre las tres tablas; SELECT e INSERT migrations; lectura de metadatos. REFERENCES sobre roles/users/auditorias se conserva del perfil existente | ALTER/CREATE/REFERENCES e INSERT migrations ya inventariados. Los índices definidos dentro de CREATE/ALTER no justifican nuevos grants globales; INDEX existente no se amplía. No DROP ni DML clínico. |
| Tres canónicos faltantes | SELECT roles; exactamente tres INSERT roles para administrador, superadmin y paciente, guard web, sin asociaciones; conservar kinesiologo ID 10 | kscertmig: SELECT roles e INSERT roles | Falta INSERT roles. No crear usuarios, ni asignar roles a los ocho usuarios sin rol. |
| Conciliación | SELECT/locks roles, role_name_reservations, role_module_state; UPDATE roles.canonical_code; INSERT reservas faltantes; INSERT fila 1 si falta; UPDATE fase/revisión de fila 1 | kscertmig: SELECT en esas tres tablas; UPDATE roles; INSERT role_name_reservations; INSERT/UPDATE role_module_state | Faltan esos DML. No DELETE, pivotes, permisos, perfiles, auditorías ficticias ni AT-10; el servicio real no los escribe. |
| Migración 000002 | ALTER role_operation_receipts.auditoria_id a nullable; INSERT IGNORE de catalogos.consultar y catalogos.gestionar en permissions; INSERT registro migrations | kscertmig: ALTER role_operation_receipts; INSERT permissions e INSERT migrations; SELECT migrations/metadatos | Falta INSERT permissions; ALTER e INSERT migrations existentes. No autoriza insertar .abrir ni conceder permisos al canónico. |
| Respaldo | SELECT de todas las tablas, SHOW CREATE TABLE/TRIGGER, dump de datos/tablas/triggers, snapshot lógico estable | kscertmig: SELECT/TRIGGER esquema; snapshot sin escrituras; constatación completa de ausencia de otros objetos | Perfil actual viable sólo si se renueva esa cobertura y los objetos siguen siendo los revisados. No LOCK TABLES, RELOAD, PROCESS global, EVENT ni lectura global de rutinas por comodidad. |
| Recuperación excepcional | Retirar objetos del inventario aprobado y reproducir tablas/índices/FK/CHECK/datos/triggers; restaurar contadores y definidores exactos del paquete | No usar kscertrun. Evaluar kscertmig con autorización temporal: DROP/CREATE/ALTER sobre objetos concretos, INSERT en todas las tablas restauradas, TRIGGER y capacidad excepcional SET USER para reproducir DEFINER root@localhost | Faltan DROP, INSERT general y capacidad de definidores. SET USER en MariaDB es excepcional y de alcance global: no está concedido ni propuesto como grant permanente. Si la política no lo admite, el operador debe resolver la creación exacta de los dos triggers root mediante intervención puntual autorizada. Sin credencial alternativa automática. |
| Pruebas ordinarias | SELECT/DML de users, roles, permissions, tres pivotes, auditorias; INSERT reservas/recibos, UPDATE exclusivo de revisión; fixtures clínicos propios según MDB-06/07 | kscertrun: USAGE global + exactamente SELECT/INSERT/UPDATE/DELETE en kinesiosoftcert.*; guardas restringen las operaciones efectivas | Ya inventariados. No TRIGGER, EVENT, DDL, grants globales o delegación. Los triggers existentes actúan con sus definidores. |
| Ensayos especiales con commits | Conexiones independientes, barreras, escrituras funcionales sobre fixtures, evidencia de commits/esperas y compensación por IDs | Preferir kscertrun para DML dentro de un ejecutor especial aún pendiente; sin ampliar el ejecutor ordinario ni permitir sus commits exteriores | Bloqueados por protocolo/limpieza, no por falta de DDL. Tablas inmutables y triggers pueden impedir DELETE de fixtures confirmados; no conceder privilegios para desactivarlos. |

Los fixtures clínicos del perfil ordinario están cerrados a titulos_profesionales, especialidades_kinesiologia, jurisdicciones, colegios_emisores, kinesiologas, pacientes, matriculas_profesionales_kinesiologia, kinesiologa_especialidad, turnos, historias_clinicas, declaraciones_salud_paciente, items_declaracion_salud, versiones_datos_clinicos_base e items_datos_clinicos_base. Sólo INSERT con padres propios; no UPDATE/DELETE clínico. revisiones_enlace_asistencia_turno se consulta para preservación, pero no admite INSERT directo: lo producen los triggers reales.

Los privilegios de migración, conciliación y recuperación deben darse como paquetes separados con alcance y retiro definidos por el operador. No autorizar todo el cuadro como una única ampliación permanente. No se prueban privilegios intentando escrituras.

## 4. Respaldo y recuperación de la MISMA base

### Respaldo previo al primer cambio estructural

El archivo histórico de 134037 bytes con SHA-256 e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd sigue siendo histórico. B-M.2 no acreditó equivalencia íntegra de todos sus datos con el estado vivo. No es el punto de recuperación de la próxima migración.

Antes de autorizar 000001:

1. Detener por procedimiento del operador las escrituras sobre certificación y mantener ventana sin DDL. No se inicia ni modifica ningún servicio desde esta preparación.
2. Revalidar destino, versión, datadir, marcador, cuenta, privilegios, tablas y objetos completos, roles y migraciones. Resolver previamente cualquier objeto adicional; nunca omitirlo para superar el preflight.
3. Autorizar y crear un paquete NUEVO con Respaldar-Certificacion.ps1, EstadoEsquema A explícito, evidencia administrativa vigente y ventana confirmada. Mantener la salida privada fuera del repositorio bajo el directorio protegido ya establecido; sin sobrescribir archivos anteriores.
4. El lanzador conserva single-transaction, quick, hex-blob, triggers, complete-insert y un INSERT por fila; sin DROP, USE/CREATE DATABASE, locks globales, rutinas/eventos omitidos sin cobertura ni force. skip-events/skip-routines sólo son válidos tras acreditar su ausencia completa. Si aparecen objetos, detener y revisar el perfil de respaldo antes de migrar.
5. Conservar SQL, bytes/SHA-256, versión de herramienta, inventario previo/posterior, definiciones exactas, hashes lógicos/recuentos por tabla, marcador, migraciones/batches, roles y definidores. La comparación de snapshots previo/posterior debe ser exacta durante la ventana.
6. Verificar offline el SQL con el lexer existente y su correspondencia de definiciones/filas/marcador. Mantener el paquete con ACL privada, custodia y cifrado portable antes de cualquier transferencia autorizada. No imprimir ni anexar filas, credenciales o SQL de datos al repositorio.
7. Declarar RESPALDO VERIFICADO y RECUPERACIÓN PENDIENTE: ni hash ni lexer prueban que el motor pueda restaurarlo.

El mismo lanzador admite B/C explícitos para futuros respaldos autorizados, con inventario de roles aprobado después de su inicialización. Elegir etapa y roles no permite ignorar cambios de objetos.

### Recuperación excepcional sobre kinesiosoftcert

Procedimiento propuesto; **sin ejecutor de restauración automática habilitado y sin ensayo actual**:

1. Ante fallo DDL real, bloquear cualquier repetición. Registrar el estado parcial con lecturas autorizadas: migraciones registradas, columnas/tablas/índices y datos afectados. DDL puede haber confirmado parcialmente; no usar down(), fresh/reset/wipe.
2. Elegir expresamente el paquete preintervención y aprobar volver a ese punto, con pérdida de los cambios posteriores. Obtener autorización específica de recuperación destructiva sobre 127.0.0.1:3307/kinesiosoftcert, lista exacta de objetos/operaciones, cuenta, privilegios temporales, ventana exclusiva y responsable. No afectar desarrollo.
3. Capturar primero evidencia/respaldo del estado fallido cuando sea viable y autorizado; no confundirlo con el baseline recuperable. Comprobar hashes, ACL, espacio, herramientas, SQL completo, definidores y compatibilidad del motor. Los seis triggers originales deben conservarse: dos root@localhost y cuatro kscertmig@127.0.0.1.
4. Resolver la restauración de los definidores ANTES de retirar objetos. Sin capacidad autorizada para preservarlos, bloquear. No eliminar DEFINER ni sustituirlo por otra cuenta para conseguir importar.
5. Preparar un plan cerrado de retiro/recreación por dependencias sobre la misma base. La importación del dump sin DROP sobre tablas existentes no es recuperación. Los triggers de inmutabilidad impiden una limpieza DML genérica; DELETE no sustituye la recuperación estructural. Cualquier cambio de checks de sesión u orden de objetos debe revisarse y autorizarse en ese plan; no desactivar triggers ni checks por inferencia.
6. La ejecución será por etapas registradas, sin force, sin reintentos automáticos y sin nuevas bases/instancias. Un error detiene el procedimiento y preserva evidencia. La cuenta ordinaria de pruebas no participa.
7. Antes de reabrir certificación: comparar integralmente SHOW CREATE normalizado conservando el SQL original, tablas/columnas/índices/FK/CHECK, collations, formatos, seis cuerpos/definidores, ausencia acreditada de otros objetos, marcador, hashes y recuentos lógicos de TODAS las tablas, registros/batches de migrations, roles/permisos/concesiones, auditorías y AUTO_INCREMENT capturados. Una recuperación de A debe volver a 65/62 y ausencia de las estructuras GRP, aunque la falla haya ocurrido en B/C.
8. Registrar permisos temporales retirados, verificaciones y reservas. Sólo una recuperación efectivamente realizada y verificada acredita restaurabilidad de ese paquete; las recuperaciones históricas no la transfieren.

No se genera SQL destructivo ni se adapta el lanzador histórico a otro destino. La capacidad excepcional y el plan exacto por dependencias siguen siendo bloqueos operativos previos a la migración.

## 5. Orden definitivo confirmado en el código

**A → 000001 → verificar B → crear los tres canónicos → conciliar identidades → 000002 → verificar C.**

- 000001 sólo amplía estructura; no crea roles, reservas o fila coordinadora.
- Crear únicamente administrador, superadmin y paciente que falten tras inventario vigente. Conservar ID 10 y asociaciones. No ejecutar un seeder general.
- ConciliarIdentidadRolesService exige cuatro canónicos inequívocos, historial por ID expresamente revisado, guard web, ausencia de colisiones y fase preparacion/identidades_preparadas. Crea reservas y fila 1, actualiza canonical_code y revisión; no asigna usuarios, concede permisos ni activa herencia.
- El comando real es roles:preparar-identidades con --historial-conciliado y, cuando corresponda, --historial de origen aprobado. Su ejecución futura requiere un entorno administrativo protegido separado del ejecutor ordinario; no invocarlo con el .env de desarrollo.
- 000002 hace ALTER y DML de dos permisos de Catálogos. No crea historias-clinicas.abrir, no concede obligatorios, no modifica los cuatro directos y no ejecuta AT-10.
- C de esquema no acredita identidades conciliadas, composición clínica obligatoria ni herencia activa. Los métodos transaccionales exigen además EstadoGestionRoles::exigir/verificarReservas.
- MDB-11 certificará esta progresión real una sola vez. La variante parcial permanece bloqueada y sólo podrá describir una contingencia real; no se inducirán fallos DDL físicos. No se modificaron las migraciones.

## 6. Contratos físicos preparados y bloqueados

Los ocho métodos nuevos son integración real preparada por análisis, **NO EJECUTADA**. Comparten implementaciones en traits cerrados por clase; el selector verifica archivo de clase y origen permitido del método. No se aceptan rutas o traits arbitrarios. Los métodos de concurrencia que conservan markTestIncomplete siguen como pendiente-bm; no cuentan como implementados.

| ID/variante | Archivo físico / método | Objetivo y aserciones principales | Estado |
|---|---|---|---|
| MDB-02/unicode | IdentidadesRolesMariaDbTest / test_mdb02_equivalencia_unicode | Dos roles propios; RenombrarRolAction; equivalencia NFC/NFD, case folding y recorte exterior; espacios interiores distintos; reservas y consulta HTTP | Implementado offline; físico no ejecutado |
| MDB-02/clave-larga | IdentidadesRolesMariaDbTest / test_mdb02_indice_completo | Claves mayores de 191 bytes con mismo prefijo y sufijos diferentes; ambas persistidas; metadata real de índice UNIQUE completo, SUB_PART NULL | Implementado offline; físico no ejecutado |
| MDB-02/fk-restrict | IdentidadesRolesMariaDbTest / test_mdb02_fk_restrict | DELETE técnico de rol propio reservado; SQLSTATE 23000/native 1451 y conservación de rol/reserva; sin DDL | Implementado offline; físico no ejecutado |
| MDB-06/adicionales | ConfigurarPermisosMariaDbTest / test_mdb06_adicionales_clinicos | Administrador y superadmin; agregar/retirar los dos adicionales de Catálogos; tres obligatorios intactos; beneficiarios actual/futuro, consumidor HTTP y auditoría; sin directos propios | Implementado offline; físico no ejecutado |
| MDB-06/noop | ConfigurarPermisosMariaDbTest / test_mdb06_noop | Configurar el conjunto idéntico y repetir comprobante; modificado false, revisión intacta, un recibo con auditoria_id NULL y cero eventos ficticios | Implementado offline; físico no ejecutado |
| MDB-06/fallo-auditoria | ConfigurarPermisosMariaDbTest / test_mdb06_rollback_auditoria | Fallo sintético previo al INSERT de auditoría de la Action real; composición/revisión originales, sin recibo ni evento | Implementado offline; físico no ejecutado |
| MDB-07/historia | SustituirRolMariaDbTest / test_mdb07_historia_conservada | Sustituir/restaurar rol de profesional propio; perfil, matrícula, especialidad, paciente, turno, declaración/items y versión/items/autores intactos por hashes; rol único, consulta efectiva, acceso clínico denegado al perder rol y replay sin escritura duplicada | Implementado offline; físico no ejecutado |
| MDB-07/fallo-auditoria | SustituirRolMariaDbTest / test_mdb07_rollback_auditoria | Intentar cambio a paciente creando su perfil; fallo obligatorio de auditoría; rol/perfil/historia/revisión/recibo íntegros tras rollback anidado | Implementado offline; físico no ejecutado |

Fuentes/criterios exactos, datos, estados B/C, aserciones y modalidad se conservan en [casos-grp.json](../../tests/Integration/Certificacion/Support/casos-grp.json). Los traits ContratosIdentidades, ContratosComposicion y ContratosSustitucion contienen las aserciones. FixturesTransaccionalesGrp crea datos sintéticos independientes, nunca perfiles profesionales vacíos para aparentar elegibilidad.

MDB-06 conserva protección del rol compartido: capacidad limitada al canónico verificado y a los cinco IDs de permisos revisados, sólo pivotes. El registro no declara propio el rol permanente ni permite renombrarlo/borrarlo. Antes del fixture exige composición existente dentro de ese conjunto; ante un permiso no contemplado bloquea. Las adiciones obligatorias son fixture transaccional, no activación AT-10. Se comprueba después del rollback la composición inicial exacta.

MDB-07 conserva originales clínicos; las huellas se limitan a IDs propios y no publican contenidos. El trigger real puede crear revisiones de enlace propias. Se revierten con el exterior, sin DELETE compensatorio ni desactivar revision_enlace_no_eliminar.

Todos usan un único PDO, servicios/Actions reales y DatabaseTransactions. La conexión impide confirmar o sustituir la transacción exterior; registra automáticamente IDs, valida padres propios antes y después de callbacks y comprueba ausencia de filas/pivotes/estado después del rollback. AUTO_INCREMENT puede avanzar: ese efecto exige autorización posterior expresa. No se certifican todavía triggers, locks o limpieza real en MariaDB.

| Familia | Estado restante y motivo |
|---|---|
| MDB-01 | Tres alias de variantes MA01/MA04 ya preparados en B-A; no son casos nuevos. |
| MDB-02 | Tres métodos transaccionales nuevos descritos arriba. |
| MDB-03 | Creación, replay y revocación concurrentes pendientes: falta ejecutor de dos conexiones/barreras/commits y compensación segura. |
| MDB-04 | Renombrados/configuraciones concurrentes pendientes por el mismo protocolo; simular orden secuencial no prueba la carrera. |
| MDB-05 | Ambos órdenes asignación/baja pendientes de conexiones y commits independientes. |
| MDB-06 | Tres métodos preparados; ejecución requiere C, identidades conciliadas y autorización específica del rol compartido. |
| MDB-07 | Historia/fallo preparados; sustituciones simultáneas pendientes. La consulta efectiva incluida no acredita caché entre procesos. |
| MDB-08 | prepararParSuperadminsCert prepara dos usuarios propios superadmin A/B sólo si el censo efectivo no tiene activos ajenos; PlanEnsayosEspeciales prepara ambos órdenes. Verifica primera inactivación y rechazo del último como expectativa; no ejecuta todavía CambiarEstadoUsuarioAction concurrentemente. Falta ejecutor/limpieza y revalidación del censo bajo el protocolo real. Ambos métodos siguen bloqueados. |
| MDB-09 | Revocación en ambos órdenes y fallo postcommit de caché pendientes. El ejecutor ordinario no puede certificar visibilidad entre conexiones o callbacks postcommit. |
| MDB-10 | AT-10 separado y bloqueado; adaptar fixture requiere decisión específica, no ejecutar ni modificar universo real. |
| MDB-11 | Tres selecciones bloqueadas; seguimiento de progresión real A→B→C, sin fallos DDL deliberados ni repetición para simular certificación. |

El catálogo mantiene 46 selecciones: 27 implementadas (16 variantes anteriores + tres alias + ocho nuevas) y 19 pendientes. Implementación preparada no significa PASS físico.

### Propuesta MDB-10, sin alterar el inventario

El fixture histórico de quince directos no coincide con los cuatro directos inventariados. Agregar quince sobre los cuatro produciría diecinueve, no la condición aprobada. No borrar, trasladar o reinterpretar los cuatro existentes.

Propuesta pendiente: primero inventariar, con autorización, el universo exacto de AT-10 tras la preparación de C. Si sigue habiendo dos profesionales con dos concesiones cada uno, estudiar un fixture de cinco profesionales elegibles y tres obligatorios cada uno: conservar los cuatro directos, completar únicamente los dos .abrir y agregar nueve para tres profesionales sintéticos (once nuevas, quince totales). Deben verificarse elegibilidad, rol único, estado y otros permisos antes de aceptar esta adaptación. No asumir que todos los quince son revocables ni tocar cuentas existentes sin autorización explícita.

Si no se autoriza completar las dos concesiones existentes, reformular el criterio de universo mediante decisión académica/operativa, manteniendo el original intacto. No crear cinco más y declarar quince ignorando los cuatro existentes. Rollback del proceso principal no revierte commits de AT-10; falta plan de conservación/compensación y de falla posterior, sin repetir permanentemente la transición.

## 7. Verificación offline y evidencia

Área nueva aislada: storage/framework/testing/grp-bm2r-20261205-53673884, ignorada por Git. No se sobrescriben evidencias históricas.

PHP 8.2.12 con php.ini exclusivo; sólo PDO SQLite, sin PDO MySQL, sin archivos INI adicionales. PHPRC/PHP_INI_SCAN_DIR también quedan aislados para hijos. Bootstrap verifica configuración sin caché, SQLite :memory: real y exportaciones visuales deshabilitadas; no arranca Laravel. Guardas/selección usan metadatos sintéticos; componentes de conexión crean exclusivamente pequeñas tablas SQLite temporales, sin ejecutar migraciones del proyecto.

Comando de suite offline (ejecutado con el entorno anterior):

~~~powershell
& C:/xampp/php/php.exe -c "$area/php.ini" vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap "$area/bootstrap.php" --cache-directory "$area/cache/phpunit" --fail-on-empty-test-suite --fail-on-warning --fail-on-risky --log-junit "$area/junit/guardas-final.xml" tests/Unit/Certificacion
~~~

$area representa la ruta absoluta del área aislada anterior. Los métodos físicos no forman parte de esta suite: el selector sólo descubre su correspondencia, sin ejecutar setUp, crear Laravel ni obtener credenciales.

Nuevas pruebas de InspeccionAdministrativaTest cubren A/B/C, metadatos invisibles, vinculación del colector, TTL, hash, cobertura incompleta, etapa/destino/cuenta/marcador incorrectos, objetos presentes y cambios visibles. PerfilesTransaccionalesTest cubre capacidad MDB-06 acotada, rollback real SQLite, commit exterior prohibido, cierre de capacidad, SQL ajeno rechazado, perfil clínico optativo, captura de IDs y modificación maliciosa de bindings antes del driver; el plan MDB-08 valida ambos órdenes y bloquea censo ajeno.

Se preservan intentos fallidos en logs/guardas-01.log y logs/guardas-02.log; el primero no llegó a ejecutar casos por preflight de rutas, el segundo ejecutó 283 casos con cuatro errores y un warning de fixture. Se corrigieron las causas sin debilitar guardas. guardas-03.xml registró 283 casos/790 aserciones PASS antes de ampliar cobertura adicional. Los resultados definitivos y hashes se anexan al completar la verificación.

El procedimiento puro de respaldo Probar-Procedimiento.php pasó 28 comprobaciones con PHP -n, cero drivers PDO y cero conexiones. La sintaxis AST PowerShell se valida sin ejecutar lanzadores operativos. Los PASS offline no certifican motor, integridad de datos persistentes ni restaurabilidad.

## 8. Bloqueos y siguiente paquete mínimo

Antes de cualquier migración deben autorizarse y quedar concretamente revisados:

1. Revalidación de identidad/cuenta/esquema/objetos y constatación administrativa nueva; ventana exclusiva y alcance de lecturas.
2. Nuevo respaldo completo inmediatamente previo, custodia, verificación y punto exacto de retorno; decisión sobre capacidad de recuperación de definidores y plan cerrado de recuperación sobre la misma base.
3. Privilegios puntuales pendientes para canónicos, conciliación y permissions, con su cuenta/alcance/duración. Sin grants globales ordinarios ni credenciales alternativas.
4. Paquete DDL/DML exacto de 000001, comprobación B, tres INSERT canónicos por nombres e IDs controlados, historial/conciliación, 000002 y comprobación C. Falta aún un lanzador administrativo protegido para este paquete; el ordinario no lo ejecuta.
5. Cada corrida física seleccionada: caso/variante, estado, fixtures, efectos AUTO_INCREMENT, transacción y evidencia; autorización particular del rol compartido para MDB-06.

El siguiente paquete mínimo recomendado es **lectura administrativa vigente + revisión del respaldo/recuperación y privilegios**, sin DDL/DML. Después, resolver el lanzador de preparación estructural y el protocolo especial con commits. No iniciar la migración aprovechando una autorización de lectura.

Quedan pendientes la ejecución física de todos los contratos, el ejecutor de concurrencia/commits con limpieza de registros inmutables, la adaptación aprobada MDB-10 y la recuperación íntegra sobre la misma base. Estos pendientes impiden declarar lista la certificación integral. No se avanzó a operaciones persistentes, certificación MariaDB ni E2E.

## 9. Resultado definitivo y conservación

- Suite offline final: **PASS, 285 casos y 797 aserciones**, salida 0, sin errores, fallos, skips, warnings ni cero casos. Incluye las 248 pruebas previas de guardas y 37 casos nuevos; no se ejecutaron métodos físicos.
- JUnit: [guardas-final.xml](../../storage/framework/testing/grp-bm2r-20261205-53673884/junit/guardas-final.xml), SHA-256 9cf233b12ff646b9f9603404ddf7572a6bf17c82de83af9022bbb38cbb7ada2b.
- Ocho procesos de selección individual con PHP -n: VALIDADO_OFFLINE, salida 0 y stderr vacío para las ocho variantes nuevas. [Registro](../../storage/framework/testing/grp-bm2r-20261205-53673884/selecciones-individuales.json). Sólo validan selección, no ejecutan casos físicos.
- Probar-Procedimiento.php: PASS, 28 comprobaciones puras, cero drivers/conexiones; se guarda logs/respaldo-offline.log.
- Sintaxis: 22 PHP y tres AST PowerShell, todos correctos. Pint acotado: PASS. git diff --check: PASS. Además se comparó cada uno de los 30 archivos propios completos con su snapshot previo mediante git diff --no-index --check: sin diagnósticos. No se usó el diff de archivos rastreados como única evidencia de los no rastreados.
- Los 30 archivos propios son UTF-8 válido y se revisaron sin encontrar secretos. [Manifiesto completo con bytes/hashes](../../storage/framework/testing/grp-bm2r-20261205-53673884/archivos-finales.json). El análisis de patrones de secretos es una comprobación adicional; no sustituye la revisión del contenido sintético y la ausencia de acceso a credenciales.
- De 1067 archivos iniciales pertinentes, 1048 quedan idénticos; las 19 diferencias son exclusivamente las modificaciones autorizadas de infraestructura/documentación. Hay once archivos nuevos. Las 25 huellas B-L siguen exactas. De las 28 huellas B-A, 16 tienen cambios autorizados y documentados, doce siguen exactas; ningún cambio ajeno. Los originales previos están conservados en el área aislada.
- Rama y HEAD exactos. Índice vacío con SHA-256 5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b y stash 514c8a890a1b51caa07795ea410e724336fffdef intactos. El diff rastreado conserva los 48 archivos previos, +738/-563; no se agregó staging ni commit.
- Matriz académica y manifiesto baseline-grp.json sin cambios. No se modificó código funcional, pruebas Feature B-L, migraciones, .env, credenciales, grants, dependencias o servicios. No se inspeccionó docs/archivo/. No hubo conexión MariaDB, build, migración, conciliación, AT-10, respaldo, recuperación ni E2E.

Archivos propios (las rutas de la tabla son relativas a la raíz del repositorio):

| Archivo | Cambio |
|---|---|
| tests/Integration/Certificacion/Support/InspeccionAdministrativa.php | Nuevo |
| tests/Integration/Certificacion/Support/BaselineEsquema.php | Modificado dentro del alcance |
| scripts/Certificacion/RespaldoCertificacion.php | Modificado dentro del alcance |
| scripts/Certificacion/Respaldar-Certificacion.ps1 | Modificado dentro del alcance |
| scripts/Certificacion/Inspeccionar-ObjetosGrp.php | Nuevo |
| scripts/Certificacion/Inspeccionar-ObjetosGrp.ps1 | Nuevo |
| tests/Integration/Certificacion/Support/ContextoCertificacion.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/ejecutar.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Ejecutar-Certificacion.ps1 | Modificado dentro del alcance |
| tests/Integration/Certificacion/seleccionar.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/RegistroFixtures.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/GuardasCertificacion.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/ConexionCertificacion.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/FixturesTransaccionalesGrp.php | Nuevo |
| tests/Integration/Certificacion/Support/ContratosIdentidades.php | Nuevo |
| tests/Integration/Certificacion/Support/ContratosComposicion.php | Nuevo |
| tests/Integration/Certificacion/Support/ContratosSustitucion.php | Nuevo |
| tests/Integration/Certificacion/IdentidadesRolesMariaDbTest.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/ConfigurarPermisosMariaDbTest.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/SustituirRolMariaDbTest.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/MariaDbCertificacionTestCase.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/SeleccionCertificacion.php | Modificado dentro del alcance |
| tests/Integration/Certificacion/Support/casos-grp.json | Modificado dentro del alcance |
| tests/Unit/Certificacion/InspeccionAdministrativaTest.php | Nuevo |
| tests/Unit/Certificacion/PerfilesTransaccionalesTest.php | Nuevo |
| tests/Integration/Certificacion/Support/PlanEnsayosEspeciales.php | Nuevo |
| docs/operaciones/certificacion-grp-bm2r.md | Nuevo |
| tests/Integration/Certificacion/README.md | Modificado dentro del alcance |
| docs/operaciones/certificacion-grp-ba.md | Modificado dentro del alcance |
| docs/operaciones/respaldo-recuperacion-certificacion.md | Modificado dentro del alcance |

**B-M.2R AVANCE PARCIAL — BLOQUEOS IDENTIFICADOS**
