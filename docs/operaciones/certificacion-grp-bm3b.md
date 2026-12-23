# GRP-01…06 — B-M.3B: integración funcional MariaDB

Fecha: 07/12/2026, America/Buenos_Aires. Rama: feature/gestion-roles-permisos. HEAD: bcd2c815684190f9bf4a9f6014c057bd2a18fcda.

**Bloque transaccional completado.** Selección individual: **24 casos / 664 aserciones PASS**. Puerta conjunta: **24 casos / 664 aserciones PASS**, en una campaña nueva. No son 48 casos diferentes. Los tres alias MDB-01 tampoco agregan casos. Concurrencia, commits independientes, AT-10 y E2E permanecen pendientes; este cierre no certifica integralmente el módulo.

## A. Fuentes, reanudación y estado físico

Fuentes: AGENTS.md, metodología vigente, [matriz académica V1.1](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md), [B-A](certificacion-grp-ba.md), [B-M.2R](certificacion-grp-bm2r.md), informe y manifiesto de B-M.3A, README del arnés, catálogo cerrado, guardas, contratos, fixtures, modelos y servicios reales pertinentes. La matriz permanece inmutable, SHA-256 db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620.

Antes de la interrupción sólo hubo lecturas; no existían corridas ni un directorio nuevo B-M.3B. Apache apagado no fue un fallo de prueba y no se requirió iniciarlo. Los procesos PHP anteriores al bloque no se modificaron.

La constatación del usuario en phpMyAdmin del 07/12/2026 10:17:16 (-03:00) acreditó root@localhost con ALL PRIVILEGES ON *.*, destino/versión correctos y cero eventos, procedimientos y funciones. Se conservó su fecha original, vigencia máxima de dos horas y procedencia; no se usó root desde Codex. La ventana exclusiva sin escritores, pruebas ni DDL fue confirmada expresamente. La inspección separada reutilizó kscertmig; las pruebas y capturas de preservación utilizaron exclusivamente kscertrun. Los sobres derivados se renovaron dentro de su vigencia máxima de quince minutos, sin prolongar la constatación original.

Estado inicial y final verificado: TCP 127.0.0.1:3307/kinesiosoftcert, MariaDB 10.11.19, marcador ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929, **C: 68 tablas / 64 migraciones**, incluidas 000001 y 000002. Canónicos web: kinesiologo ID 10, superadmin 34, administrador 35 y paciente 36; cinco reservas, fase identidades_preparadas y revisión 1. **199 filas en ambos extremos**, cero comprobantes y cero pivotes role_has_permissions permanentes; cuatro directos preexistentes conservados. AT-10 no fue activado.

## B. Inventario y alcance ejecutado

| Clasificación | Inventario al iniciar | Resultado B-M.3B |
|---|---|---|
| A — preparados para validación física | 27 selectores implementados, equivalentes a 24 casos distintos / 19 métodos | Los 24 casos ejecutados individualmente y en puerta |
| B — parcialmente preparados ordinarios | Ningún selector transaccional pendiente adicional; se detectaron omisiones de arnés/fixtures durante la validación | Correcciones acotadas completadas; sin nuevas reglas funcionales |
| C — B-M.3C | 13 variantes de concurrencia | NO EJECUTADAS |
| D — operaciones especiales | 3 variantes MDB-10 y 3 MDB-11 | NO EJECUTADAS; evidencia de preparación C de B-M.3A conservada |

Etapa A: GRP-01/02, **16 casos / 363 aserciones**. Etapa B: MDB-02/06/07, **8 casos / 301 aserciones**. Etapa C: campaña cerrada de los mismos 24 casos, cada uno en un proceso nuevo con su propia transacción exterior. No se utilizó PHPUnit físico directo ni una suite global que pudiera descubrir métodos pendientes.

Los casos GRP-03 cubren identidad, renombrado y RESTRICT técnico; el DELETE técnico no acredita por sí solo la baja lógica funcional. MDB-07 cubre conservación histórica y consulta efectiva secuenciales; no acredita una autorización clínica previa del fixture ni revocación entre procesos.

## C. Correcciones y archivos

Se completaron los fixtures de dos métodos MDB-07 ya preparados; no se añadieron métodos funcionales MariaDB ni se modificó código de aplicación, Actions, Policies, servicios, migraciones o contratos congelados.

Archivos existentes intervenidos:

- [Inspeccionar-ObjetosGrp.ps1](../../scripts/Certificacion/Inspeccionar-ObjetosGrp.ps1): enumeración explícita de roles al serializar en Windows PowerShell 5.1.
- [GuardasCertificacion.php](../../tests/Integration/Certificacion/Support/GuardasCertificacion.php): adaptación de las plantillas exactas hasTable de Laravel para role_module_state y role_name_reservations, con esquema/tabla vinculados y lista cerrada.
- [RegistroFixtures.php](../../tests/Integration/Certificacion/Support/RegistroFixtures.php): DELETE calificado real de Spatie sobre un usuario propio, y normalización exacta del DELETE de permisos hacia las comprobaciones existentes de propiedad/capacidad. No admite recursos ajenos ni commits exteriores.
- [ConexionCertificacion.php](../../tests/Integration/Certificacion/Support/ConexionCertificacion.php) y [ContextoCertificacion.php](../../tests/Integration/Certificacion/Support/ContextoCertificacion.php): diagnóstico de errores SQL limitado a SQLSTATE, código nativo y SHA-256 de plantilla; sin mensajes, bindings o argumentos.
- [FixturesTransaccionalesGrp.php](../../tests/Integration/Certificacion/Support/FixturesTransaccionalesGrp.php): campos NOT NULL de la declaración sintética; carga explícita de versión/items mediante forceFill y save, conservando validaciones, eventos, FK y guardas SQL. No amplía la introspección clínica.
- [README del arnés](../../tests/Integration/Certificacion/README.md): seguimiento actual y enlace a este informe, conservando íntegro el antecedente anterior.

Nuevos:

- [DiagnosticoCertificacionTest.php](../../tests/Unit/Certificacion/DiagnosticoCertificacionTest.php).
- [ExistenciaEsquemaCertificacionTest.php](../../tests/Unit/Certificacion/ExistenciaEsquemaCertificacionTest.php).
- [DesasociacionPropiaCertificacionTest.php](../../tests/Unit/Certificacion/DesasociacionPropiaCertificacionTest.php).
- El presente informe.

Los tres archivos nuevos contienen siete métodos de guardas, **21 casos / 47 aserciones**. Con la regresión offline afectada, la selección final suma **95 casos / 203 aserciones PASS**: diagnóstico 1/5, existencia 12/25, desasociación 8/17, conexión 8/15, columnas 49/113 y pertenencia 17/28. No se repitieron B-L ni las guardas históricas completas. SQLite :memory:, único driver PDO sqlite, sin PDO MySQL, bootstrap independiente y rutas/cache privadas. Sintaxis y selección offline de MDB-07 fueron validaciones estructurales; no se presentan como ejecución SQLite de la historia clínica completa.

## D. Resultados individuales exactos

Cada celda expresa casos/aserciones. Los números corresponden a JUnit real, sin ceros, omisiones, errores o fallos en la selección válida final.

| Caso / variante | Criterio | Método / dataset | Individual | Puerta |
|---|---|---|---|---|
| MC01/unica | CA-GRP-01-01/06; CA-GRP-T-01 | test_piloto_consulta_autorizada_del_listado / sin dataset | PASS 1/21 | PASS 1/21 |
| MC02/unica | CA-GRP-01-04 | test_catalogo_autorizado_interseca_definiciones_y_conserva_incidencias / sin dataset | PASS 1/21 | PASS 1/21 |
| MC03/unica | CA-GRP-01-02/06 | test_detalle_muestra_permisos_y_miembros_del_rol_propio / sin dataset | PASS 1/21 | PASS 1/21 |
| MC04/paciente | CA-GRP-01-06; CA-GRP-T-01 | test_actor_ordinario_no_accede_a_los_tres_recorridos / #0 | PASS 1/19 | PASS 1/19 |
| MC04/kinesiologo | CA-GRP-01-06; CA-GRP-T-01 | test_actor_ordinario_no_accede_a_los_tres_recorridos / #1 | PASS 1/19 | PASS 1/19 |
| MC05/administrador | CA-GRP-01-06; DT-01 | test_visibilidad_de_beneficiarios_segun_el_actor / #0 | PASS 1/20 | PASS 1/20 |
| MC05/superadmin | CA-GRP-01-06; DT-01 | test_visibilidad_de_beneficiarios_segun_el_actor / #1 | PASS 1/20 | PASS 1/20 |
| MC06/unica | CA-GRP-01-02; CA-GRP-T-02/05 (integridad Spatie, no cardinalidad de negocio) | test_asociaciones_spatie_son_integras_idempotentes_y_distinguen_directos / sin dataset | PASS 1/26 | PASS 1/26 |
| MC07/unica | GRP-01: excepción de consulta; UX-02 | test_fallo_de_consulta_se_simula_sin_ddl / sin dataset | PASS 1/21 | PASS 1/21 |
| MA01/administrador | CA-GRP-02-01/02/06 | test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion / #0 | PASS 1/32 | PASS 1/32 |
| MA01/superadmin | CA-GRP-02-01/02/06 | test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion / #1 | PASS 1/32 | PASS 1/32 |
| MA02/doble | CA-GRP-02-01/05; CA-GRP-T-01/04 | test_actor_incompatible_y_revision_sin_escritura_funcional / #0 | PASS 1/21 | PASS 1/21 |
| MA02/paciente | CA-GRP-02-01/05; CA-GRP-T-01/04 | test_actor_incompatible_y_revision_sin_escritura_funcional / #1 | PASS 1/21 | PASS 1/21 |
| MA02/kinesiologo | CA-GRP-02-01/05; CA-GRP-T-01/04 | test_actor_incompatible_y_revision_sin_escritura_funcional / #2 | PASS 1/21 | PASS 1/21 |
| MA03/unica | CA-GRP-02-03/04/05 | test_contexto_obsoleto_historico_y_reserva_protegida / sin dataset | PASS 1/25 | PASS 1/25 |
| MA04/unica | CA-GRP-02-06; CA-GRP-T-05 | test_fallo_de_auditoria_revierte_creacion_reserva_revision_y_comprobante / sin dataset | PASS 1/23 | PASS 1/23 |
| MDB-02/unicode | DT-02; CA-02-03/04, CA-03-02/07 | test_mdb02_equivalencia_unicode / sin dataset | PASS 1/26 | PASS 1/26 |
| MDB-02/clave-larga | DT-02; CA-02-04 | test_mdb02_indice_completo / sin dataset | PASS 1/28 | PASS 1/28 |
| MDB-02/fk-restrict | CA-03-07 | test_mdb02_fk_restrict / sin dataset | PASS 1/19 | PASS 1/19 |
| MDB-06/adicionales | CA-04-04/07/08; T-05 | test_mdb06_adicionales_clinicos / sin dataset | PASS 1/93 | PASS 1/93 |
| MDB-06/noop | CA-04-08; T-05 | test_mdb06_noop / sin dataset | PASS 1/26 | PASS 1/26 |
| MDB-06/fallo-auditoria | CA-04-07; T-05 | test_mdb06_rollback_auditoria / sin dataset | PASS 1/24 | PASS 1/24 |
| MDB-07/historia | CA-05-01/07/08 | test_mdb07_historia_conservada / sin dataset | PASS 1/48 | PASS 1/48 |
| MDB-07/fallo-auditoria | CA-05-08; T-05 | test_mdb07_rollback_auditoria / sin dataset | PASS 1/37 | PASS 1/37 |

MDB-01/administrador y /superadmin son alias de MA01; MDB-01/fallo-auditoria es alias de MA04. No se ejecutaron de nuevo como pruebas distintas.

## E. Puerta conjunta

Comando real desde la raíz, bajo la autorización de este bloque:

~~~powershell
powershell.exe -NoProfile -File storage/framework/testing/grp-bm3b-20261207-d9808f63/Campania.ps1 -Etapa puerta
~~~

El coordinador exige previamente PASS individual de cada entrada; cada hijo usa el selector cerrado y verifica exactamente un testcase y aserciones positivas. Se interrumpe ante fallo, captura incompleta o diferencia de preservación. El agregado JUnit reúne los procesos; no afirma que existió un único proceso PHPUnit con los 24 casos.

Resultado: **24/664, cero fallos, errores u omisiones**. El [JUnit conjunto](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-puerta.xml) tiene SHA-256 b526ff25957b580bd232f6019cd9099d840b0f851400febb35cc4aabc4c88b97. El [JUnit individual consolidado](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-individuales.xml) tiene SHA-256 32f3e5ce508b6b2d764c58f989083b5b00f3e55ac22bf9e4d24b861cea82688e.

## F. Fichas, comandos y evidencia

Área nueva, privada e ignorada: storage/framework/testing/grp-bm3b-20261207-d9808f63/. Cada proceso físico conserva su JUnit y resultado bajo un directorio nuevo en storage/framework/testing/certificacion-grp01/. Se conservaron salida/código de proceso, selección, sobre/hash, preflight, limpieza, captura posterior y comparación contra antes.json.

- [24 fichas académicas](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/fichas-individuales.md): GRP, criterio, ID, archivo/clase/método/dataset, datos, operación, aserciones, comando exacto usado, fecha, entorno, resultado, JUnit, rollback y límites de cada variante.
- [Resultado físico consolidado](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/resultado-final.json).
- [Resultados offline finales](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/resultado-offline.json).
- [Verificación estática](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/verificacion-estatica.json).
- [Intentos físicos fallidos conservados](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/intentos-fallidos.md).

Los comandos de fichas registran el sobre realmente usado. Una repetición futura requiere autorización, constatación y sobre vigentes; un hash o un PASS histórico no habilitan nuevas corridas. El selector -ValidarOffline comprueba estructura sin credenciales/PDO MySQL y no ejecuta el método.

## G. Rollback y conservación

Un único PDO autorizado por método, exterior no confirmable, savepoints interiores y bloqueo de reconexiones, DDL y escrituras fuera de transacción. Mail/Notification/Queue simulados, HTTP externo bloqueado, array para caché/sesión/correo, logs nulos, storage/vistas exclusivos y exportaciones visuales deshabilitadas. No se cargó el .env de desarrollo.

La clase base verificó ausencia de IDs, pivotes y revisiones de turno propios, estado del módulo y composición compartida tras rollback. Además, después de **cada uno de los 54 intentos físicos**, incluidos los seis fallidos, se compararon recuentos, hashes de todas las filas y DDL normalizado de las **68 tablas** con la captura inicial: iguales. Las capturas sólo contienen hashes/recuentos; no guardan filas y no constituyen un respaldo recuperable.

MDB-06 mantuvo la capacidad exclusivamente sobre el canónico verificado y cinco permisos revisados; los tres obligatorios añadidos como fixture se revirtieron. MDB-07 conservó las FK e inmutabilidad clínicas y el trigger real de revisión del turno propio; no desactivó triggers ni compensó mediante DELETE.

AUTO_INCREMENT avanzó en 19 tablas. Es el efecto persistente autorizado, separado de datos y definiciones; no se reinicializó:

| Tabla | Antes | Después |
|---|---|---|
| auditorias | 37 | 77 |
| colegios_emisores | 12 | 21 |
| declaraciones_salud_paciente | 900033 | 900038 |
| especialidades_kinesiologia | 900013 | 900022 |
| historias_clinicas | 900015 | 900020 |
| items_datos_clinicos_base | 900004 | 900008 |
| items_declaracion_salud | 900027 | 900032 |
| jurisdicciones | 12 | 21 |
| kinesiologa_especialidad | 12 | 21 |
| kinesiologas | 900013 | 900022 |
| matriculas_profesionales_kinesiologia | 12 | 21 |
| pacientes | 900029 | 900037 |
| permissions | 36 | 53 |
| role_name_reservations | 6 | 54 |
| roles | 37 | 75 |
| titulos_profesionales | 12 | 21 |
| turnos | 900016 | 900021 |
| users | 900063 | 900156 |
| versiones_datos_clinicos_base | 900015 | 900019 |

## H. Incidencias y reservas

Se conservaron **seis intentos físicos fallidos**, excluidos de los PASS finales: MC03 dos veces (hasTable fuera de plantilla), MA02/paciente (detach calificado del usuario), MDB-06/adicionales (detach calificado del rol compartido) y MDB-07/historia dos veces (NOT NULL faltantes y descubrimiento de columnas clínicas no permitido). Cada intento verificó rollback y preservación completa. Tras las correcciones, sus selecciones individuales y de puerta pasaron. No se acreditó un defecto funcional que exigiera modificar la aplicación.

El primer inspector se bloqueó por la serialización de roles en PowerShell 5.1, antes de fixtures; no fue una prueba ejecutada. También se conservó el JUnit del primer doble offline de compilación, corregido porque pretend interpola su registro y requería quote en el mock PDO. No se cuentan esas tentativas como PASS ni se eliminan.

Permanecen las reservas anteriores sobre historia de denominaciones no auditada y recuperación física no ensayada. No se reconstruyó historia ni se restauró la base. Esta campaña no acredita locks entre conexiones, carreras, caché entre procesos, callbacks tras commit exterior, rendimiento, E2E ni aceptación humana.

## I. Pruebas pendientes y siguiente bloque

**B-M.3C: 13 variantes NO EJECUTADAS:** MDB-03 creación/replay/revocación; MDB-04 renombrar/permisos; MDB-05 asignación-primero/baja-primero; MDB-07 simultánea; MDB-08 orden-a/orden-b; MDB-09 revocación-primero/operación-primero/fallo-cache.

**Fuera de B-M.3B:** MDB-10 aplicar/replay/fallo-posterior y MDB-11 000001/000002/parcial, seis selectores no ejecutados aquí. Se conserva la evidencia de migraciones y conciliación de B-M.3A; no se repitieron para obtener otro resultado. AT-10 requiere su decisión/autorización específica y E2E continúa pendiente.

## J. Git y evidencias previas

Rama y HEAD coincidentes; índice vacío, SHA-256 5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b; stash 514c8a890a1b51caa07795ea410e724336fffdef conservado. Las 48 diferencias rastreadas preexistentes (+738/-563) no fueron alteradas. Se preservaron los demás archivos sin seguimiento; el cambio propio se determina por huellas y diferencias completas contra originales, además de git diff --check.

Se conservaron 1080 huellas iniciales. Se revisaron archivos completos nuevos/modificados, UTF-8, enlaces, secretos y whitespace, incluidos los no rastreados. Sintaxis de ocho PHP del arnés/tests, AST de PowerShell y Pint acotado: PASS. Frontend sin cambios; build no aplica.

Las 22 evidencias listadas en el manifiesto B-M.3A conservaron sus hashes. El SQL del respaldo B-M.2S conserva e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd. No se sobrescribieron evidencias B-L/B-A/B-M.2R/B-M.2S/B-M.3A ni se generaron nuevos respaldos. No se inspeccionó docs/archivo/. Tampoco se utilizó root, se conectó a desarrollo ni se cambiaron cuentas/privilegios, servicios o entorno persistente. Sin staging, commit, push, merge, reset, clean o stash.

## K. Condiciones para continuar

B-M.3C requiere autorización nueva por casos/operaciones, destino permanente y efectos de commits; ventana exclusiva y constatación administrativa vigentes; ejecutor cerrado de conexiones independientes con barreras y preflight de cada hijo; fixtures propios y limpieza/recuperación explícitamente revisadas frente a FK e inmutabilidad. No se presume que rollback exterior proteja DDL, AUTO_INCREMENT u otra conexión. No se propone otra base ni se habilita una restauración automática.

El presente cierre termina B-M.3B. No inicia B-M.3C ni B-M.3D y no declara certificación integral de GRP-01 a GRP-06.

**B-M.3B PRUEBAS DE INTEGRACIÓN FUNCIONAL MARIADB COMPLETADAS — B-M.3C PENDIENTE**
