# GRP-01…06 — B-M.3D · Cierre de certificación MariaDB

**Fecha:** 09/12/2026, America/Buenos_Aires. **Fase:** 5, certificación focalizada. **Resultado:** cierre documental completado con reservas.

## 1. Resumen ejecutivo

Quedaron certificadas la **integración funcional transaccional MariaDB** de B-M.3B y la **concurrencia administrativa física** de B-M.3C v4, dentro de los contratos ejecutados. B-M.3B acreditó **24 casos distintos y 664 aserciones PASS**. La puerta conjunta repitió los mismos 24 y 664. B-M.3C acreditó **10 variantes, 14 subensayos, 160 aserciones y 54 commits nativos confirmados**, con cero commits inciertos. Las tres variantes clínicas MDB-09 continúan bloqueadas.

Se consolidó el cierre con las capturas y evidencias existentes. La última lectura independiente corresponde al **09/12/2026 a las 16:08:29 (UTC−03:00)**. El procedimiento permite verificar el cierre con esa evidencia, por lo que B-M.3D se limitó a comprobaciones documentales, sin renovar la constatación, conectar a MariaDB ni repetir PHPUnit.

La [matriz de cierre por contrato, método y evidencia](../implementacion/gestion-roles-permisos/matriz-cierre-certificacion-mariadb-bm3d.md) complementa la [matriz académica V1.1 congelada](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md). Las fuentes de trabajo fueron [AGENTS.md](../../AGENTS.md), la [metodología V1.1](../metodologia-desarrollo-codex.md), los informes [B-M.3B](certificacion-grp-bm3b.md) y [B-M.3C](certificacion-grp-bm3c.md), el [procedimiento de respaldos y recuperación](respaldo-recuperacion-certificacion.md) y las evidencias referenciadas.

## 2. Alcance y resultados consolidados

| Capa | Resultado acreditado | Evidencia y alcance |
| --- | --- | --- |
| Unitarias y arnés offline B-M.3B | **95/203 PASS** | Incluye diagnóstico aislado de SQL, pruebas con dobles y de componente con SQLite. No se agrega a la certificación física. [Registro](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/resultado-offline.json) |
| Integración funcional SQLite B-L | **246/1.430 PASS** en puerta | Evidencia histórica del módulo mediante HTTP, reglas, persistencia y auditoría local. El JUnit enumera métodos y datasets. Sus focalizados se conservan como detalle solapado. [JUnit](../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/puerta-grp-final.xml) · [Registro](../../storage/framework/testing/grp-bl-20261204-56d43d87/resultados-finales.json) |
| Integración funcional MariaDB B-M.3B | **24/664 PASS** individuales y los mismos **24/664 PASS** en puerta | Consulta autorizada, ámbitos y procedencia de permisos, creación atómica y replay secuencial, reservas Unicode y FK, composición de adicionales y no-op, reversión ante errores de auditoría, sustitución y conservación histórica secuenciales. Se mantuvieron PDO autorizado, rollback exterior y verificación de fixtures. [JUnit individuales](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-individuales.xml) · [Puerta](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-puerta.xml) · [Fichas](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/fichas-individuales.md) |
| Arnés de concurrencia offline 5C | **92/632 PASS** | O1, O2, O3, retiro, recuperación, afterCommit y barreras. SQLite temporal y PDO MySQL deshabilitado. [JUnit](../../storage/framework/testing/grp-bm3c-5c-offline-mxg68lb4/integral-5c.xml) · [Preflight](../../storage/framework/testing/grp-bm3c-5c-offline-mxg68lb4/preflight-offline.json) |
| Concurrencia administrativa MariaDB v4 | **10 variantes, 14 subensayos, 160 aserciones PASS** | Replay **1/12** y continuación **13/148**, con 4 y 50 commits confirmados respectivamente. Los resultados físicos incluyen los dos rollbacks esperados de MDB-08 como parte del contrato de protección. [JUnit replay](../../storage/framework/testing/grp-bm3c-v4-20261209/corrida-090c42cb6e004166a86bddd0c4083d09/junit.xml) · [Ficha replay](../../storage/framework/testing/grp-bm3c-v4-20261209/ficha-academica-mdb03-replay-v4.json) · [Índice de los otros nueve JUnit y fichas](../../storage/framework/testing/grp-bm3c-v4-20261209/cierre-campania-administrativa-v4.json) |

Cada JUnit conforme de las dos campañas físicas tiene cero errores, fallos y omisiones. Los tres alias MDB-01 se imputan a MA01 y MA04. Se preservaron los seis intentos anteriores fallidos de B-M.3B con sus capturas de rollback y preservación. No se incluyen en los PASS. [Registro de incidencias B-M.3B](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/intentos-fallidos.md).

La concurrencia administrativa quedó acreditada para conexiones independientes, contención real y orden causal bajo `REPEATABLE READ` en las variantes examinadas. Los resultados demostraron creación única frente a concurrencia, replay del mismo rol, rechazo tras revocación, conflictos de renombrado y configuración, los dos órdenes de asignación frente a baja, sustituciones simultáneas sin doble rol y protección del último superadministrador. Las huellas encadenadas, el observador independiente y el retiro acreditan los efectos persistidos de esos ensayos.

## 3. Trazabilidad de B-M.3C

| Intento | Hallazgo en el arnés y calidad de evidencia | Evidencia histórica |
| --- | --- | --- |
| v1 · ERROR | El recorrido nativo de `DB::transaction()` confirmó la preparación sin pasar por la sobreescritura de `commit()`. Faltó el diario previo y no se transportaron los IDs a los trabajadores. Se identificaron dos commits con efecto persistente por recorrido y estado observado, con registro precommit incompleto. | [JUnit](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/corrida-42443ab068a14b5285cda397f14d2678/junit.xml) · [Ficha en §12.2](certificacion-grp-bm3c.md) · [Lectura](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/incidencia-cierre.json) |
| v2 · ERROR | El gestor personalizado carecía del Transactions Manager nativo, que requiere `afterCommit()`. El diario acreditó los dos commits de preparación y retiro. El negocio se revirtió. | [JUnit](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/corrida-fa53daa6379e4973ae1c9595ac985170/junit.xml) · [Ficha en §14.2](certificacion-grp-bm3c.md) · [Lectura](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/estado-final-campania-v2.json) |
| v3 · ERROR | A confirmó y B falló al recuperar el rol. La lectura consistente del marcador sobre el PDO del trabajador antes del mutex explica el fallo con alta confianza. El instante de creación del snapshot no fue trazado de forma independiente. El diario acredita tres commits. | [JUnit](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/corrida-26a59a442d404499837c14141e279c54/junit.xml) · [Ficha](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/ficha-academica-mdb03-replay-v3.json) · [Lectura](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/estado-final-campania-v3.json) |

Las tres tentativas ejecutaron el mismo replay y alcanzaron sólo su aserción de selección. Los fallos del arnés se conservaron como evidencia histórica. La auditoría no acreditó un defecto funcional del módulo. Tras corregir el diario previo y conectar el gestor nativo de transacciones, se implementaron estas correcciones focalizadas:

| Tarea | Corrección verificada offline e incorporada en v4 |
| --- | --- |
| 4A | Preflight completo fuera de transacción, identidad del PDO fijada, marcador con `LOCK IN SHARE MODE` dentro de transacción y veto de lecturas de negocio y DML antes del mutex. |
| 4B | Inactivación a través del middleware administrativo real, con un único propietario de la transacción exterior, mutex previo a las lecturas y Policy/Gate del actor vigente. El 503 se distingue de una denegación funcional. |
| 4C | Huellas tomadas después de acreditar el mutex y contrastadas con observador independiente. Se preservaron el diario durable previo al commit y el sellado de la confirmación nativa antes de `afterCommit`. |
| 5A | Prueba de retiro autorizado separada del intento prohibido. Capturar el rechazo no rehabilita la transacción invalidada y sus cambios se revierten. |
| 5B | Recuperación explícita que vuelve a contrastar commits confirmados, conserva la distinción entre efecto observado y confirmación nativa y bloquea el retiro ante huellas incompatibles o incertidumbre sin resolver. |

El [JUnit integral 5C](../../storage/framework/testing/grp-bm3c-5c-offline-mxg68lb4/integral-5c.xml) selló **92/632 PASS** antes de la campaña v4. El éxito físico posterior confirma que el recorrido administrativo corregido funciona en las variantes probadas. El efecto de invalidación de una caché clínica compartida queda reservado.

## 4. Integridad final y residuos

La última lectura física se hizo en `127.0.0.1:3307/kinesiosoftcert` sobre MariaDB 10.11.19. Los ensayos y las lecturas de datos usaron `kscertrun`. El cierre registra **68 tablas InnoDB, 64 migraciones, 298 filas, revisión 50 y fase `identidades_preparadas`**, con cero sesiones Run adicionales y cero procesos de ensayo pendientes. Conservan identidad y vigencia los cuatro roles canónicos originales, kinesiologo **10**, superadmin **34**, administrador **35** y paciente **36**. [Lectura final independiente](../../storage/framework/testing/grp-bm3c-v4-20261209/estado-cierre-mdb-08-orden-b-v4.json).

| Cierre físico | Filas / revisión | Usuarios inactivos | Roles con baja lógica | Reservas | Comprobantes | Auditorías | Filas nuevas |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| B-M.3B · referencia de partida | 199 / 1 | 0 | 0 | 0 | 0 | 0 | 0 |
| B-M.3C v1 | 200 / 3 | 1 | 0 | 0 | 0 | 0 | 1 |
| B-M.3C v2 | 201 / 5 | 1 | 0 | 0 | 0 | 0 | 1 |
| B-M.3C v3 | 206 / 8 | 1 | 1 | 1 | 1 | 1 | 5 |
| B-M.3C v4 · replay | 211 / 11 | 1 | 1 | 1 | 1 | 1 | 5 |
| B-M.3C v4 · continuación | 298 / 50 | 22 | 16 | 18 | 10 | 21 | 87 |
| **Acumulado desde B-M.3B** | **298 / 50** | **26** | **18** | **20** | **12** | **23** | **99** |

Los incrementos documentados de filas y revisión se distinguen de las filas originales y del DDL. Se compararon los hashes y recuentos de las 68 tablas, normalizando la revisión controlada en los hashes de filas y separando los avances autorizados de `AUTO_INCREMENT`. El retiro de fixtures dejó cero cuentas activas, roles vigentes, membresías y permisos residuales propios. Las reservas, comprobantes y auditorías se conservaron como historial. Los contadores no se reiniciaron.

La revisión verificó 24 JUnit físicos individuales y sus 24 pares de puerta de B-M.3B, las capturas de preservación de esos casos y de los seis intentos fallidos, los diez JUnit y fichas v4, las huellas y los archivos de diario de la continuación, la continuidad de las capturas y los 157 archivos fijados por el manifiesto v4. Los historiales v1–v3 se contrastaron con sus lecturas y JUnit. Las huellas del último cierre son evidencia de integridad, con el alcance temporal de la lectura archivada.

Se verificaron también los archivos de evidencia dentro del directorio de cada campaña histórica contra sus manifiestos: 22 de B-M.3A, 99 de v1, 400 de v2 y 200 de v3, todos coincidentes. El informe operativo de B-M.3C siguió recibiendo secciones después de esos cierres y conserva su trazabilidad documentada. [B-M.3A](../../storage/framework/testing/grp-bm3a-20261205-3555eeca/manifiesto-evidencias.json) · [v1](../../storage/framework/testing/grp-bm3c-20261207-8a64e915/manifiesto-campania-interrumpida.json) · [v2](../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/manifiesto-cierre-campania-v2.json) · [v3](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/manifiesto-campania-v3.json).

| Evidencia | SHA-256 verificado |
| --- | --- |
| [Matriz académica V1.1](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md) | `db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620` |
| [Manifiesto canónico v4](../../storage/framework/testing/grp-bm3c-v4-20261209/manifiesto-v4.json) | `f0c73f34bc1b388c92ecd2db31cd0acfb08f5e34feafda862bd0dcc955318572` |
| [Lectura final de v3](../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/estado-final-campania-v3.json) | `592542a26db96f0e5f05045130d5e8aecb6872e39e6b9a90dd34175fbd46eb3a` |
| [JUnit integral 5C](../../storage/framework/testing/grp-bm3c-5c-offline-mxg68lb4/integral-5c.xml) | `1a38035f41f1f573adfd285b39ac6ccaaaf3d2a2bc8f4637ff23eff2febc3cbd` |
| [Índice del cierre de campaña v4](../../storage/framework/testing/grp-bm3c-v4-20261209/cierre-campania-administrativa-v4.json) | `aabef35feed93756b25b378f3db563b0708910c131bdde273091c40121d0058e` |
| [Lectura final de 298 filas](../../storage/framework/testing/grp-bm3c-v4-20261209/estado-cierre-mdb-08-orden-b-v4.json) | `89e324c3d895df30639633550374527b58191421d82eec195d0bc040ba067230` |

## 5. Reservas, riesgo residual y aceptación

| Reserva | Estado y consecuencia | Condición para una intervención futura |
| --- | --- | --- |
| MDB-09, tres variantes | **BLOQUEADAS.** Revocación primero, operación clínica primero y fallo de invalidación. Quedan sin demostrar la revalidación clínica concurrente con contexto previo y la denegación de la siguiente operación después del cambio consolidado. | Delimitar dependencias de fase, actores, paciente, turno, relación y fixtures clínicos inmutables. Aprobar un destino descartable, barreras y orden de locks, commits, conservación histórica y recuperación verificable. |
| MDB-10 / AT-10 | **PENDIENTE.** Aplicar, replay y fallo posterior de la transición de directos clínicos a herencia. La fase certificada continúa en `identidades_preparadas`. Las pruebas SQLite usan fases sintéticas. | Autorizar por separado inventario, herencia previa, retiros exactos, idempotencia, cierre, contingencia y efectos persistentes. Conservar la separación entre ensayo sintético y activación operativa. |
| MDB-11 | **PENDIENTE:** variantes de 000001, 000002 y DDL parcial. B-M.3A documenta la preparación A→B→C, incluidas migraciones y conciliación reales autorizadas, como evidencia operativa de esquema. | Autorizar por separado los ensayos de DDL en una copia descartable, con respaldo recuperable, inventario de restricciones y tratamiento explícito del estado parcial. [Evidencia B-M.3A](../../storage/framework/testing/grp-bm3a-20261205-3555eeca/informe-final.md) |
| Respaldo y recuperación | El ensayo histórico acreditó recuperación de un respaldo de **65 tablas, 62 migraciones y 186 filas** en una instancia separada. La recuperación del estado C final de 298 filas queda fuera de ese ensayo. Las capturas de hashes carecen de datos suficientes para restaurar una base. | Antes de una operación que requiera recuperación del estado actual, autorizar un respaldo y su verificación en un destino aislado, según el procedimiento existente. [Ensayo histórico](respaldo-recuperacion-certificacion.md) |
| Límites de la evidencia | La concurrencia se probó con los órdenes y cuentas fijados, en MariaDB 10.11.19. Quedan fuera otras topologías, carga sostenida, caché clínica compartida y denominaciones históricas no auditadas. | Mantener explícitos los límites y validar específicamente cualquier garantía necesaria para el entorno o fase siguientes. |
| Fase 6 y aceptación | **PENDIENTES:** E2E Playwright y aceptación humana de los flujos de interfaz. Las garantías funcionales y administrativas demostradas se pueden presentar ante la cátedra. La aceptación integral del módulo queda pendiente. | Aprobar por separado la preparación aislada del arnés E2E, los recorridos, la revisión humana y el tratamiento de las reservas antes de cualquier decisión de activación. |

## 6. Síntesis para la cátedra

> Probamos Gestión de Roles y Permisos en tres niveles. SQLite acreditó las reglas, la autorización y la persistencia local. En MariaDB, 24 casos funcionales demostraron los recorridos seleccionados con rollback, y 14 subensayos comprobaron qué ocurre cuando dos conexiones disputan el mutex administrativo. Verificamos los commits, retiramos los fixtures y comprobamos que los datos originales se conservaron. Quedaron pendientes la concurrencia clínica, la transición AT-10, los ensayos especiales de DDL y la aceptación de interfaz.

## 7. Verificación documental y Git

Se crearon este informe y su matriz complementaria. Se verificaron rutas, enlaces, codificación y whitespace de ambos documentos, los JUnit y hashes citados, y `git diff --check`. No se ejecutaron pruebas, conexiones, respaldos, restauraciones ni operaciones de datos. No se alteraron el código funcional, las migraciones, los privilegios, la matriz congelada, los manifiestos ni la evidencia previa.

Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice vacío con SHA-256 `5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b` y stash `514c8a890a1b51caa07795ea410e724336fffdef` preservados. Las 48 diferencias rastreadas preexistentes (+738/−563) se mantienen y los dos documentos nuevos quedan sin staging. Las operaciones siguientes requieren su alcance y autorización propios.

**B-M.3D — CIERRE DE CERTIFICACIÓN COMPLETADO CON RESERVAS DOCUMENTADAS.**
