# Conservación documental del AGENTS.md anterior

Fecha de reorganización: **03/12/2026**. Alcance autorizado: sólo documentación. Este documento conserva procedencia, destinos y textos complementarios; no certifica nuevamente ejecuciones ni identifica un incremento funcional activo. Las instrucciones operativas actuales están en el AGENTS.md raíz y la metodología adoptada.

## 1. Procedencia verificable

Original: `AGENTS.md`, **151.933 bytes**, 1.610 líneas, SHA-256 `BF4E0FB23B887E77335123E379E335CC258C007B5E25A006F35819888B6A291D`. Coincide con el original auditado; no hubo modificaciones nuevas que conciliar.

Versión íntegra en Git: commit `c89b820f7aa916470d15855f687a547e7a49b843`, blob `08d78ec9220179191b0244822799516ba8f398ae`, ruta `AGENTS.md`. La identidad del objeto Git es inmutable; su disponibilidad depende de conservar objetos y referencias accesibles. El original fue comprobado localmente. No pertenece a la ascendencia de main y su disponibilidad en otros clones debe verificarse antes de depender de él. Se puede consultar, sin restaurar ni modificar archivos:

```powershell
git show c89b820f7aa916470d15855f687a547e7a49b843:AGENTS.md
```

Las líneas indicadas abajo pertenecen a ese original. No se copia el archivo completo: los contratos y cierres existentes siguen en sus fuentes originales. La referencia Git preserva además la redacción completa de cada sección, incluidas sus ramas, fechas, excepciones y reservas históricas. Ningún resumen de esta matriz sustituye esas fuentes.

## 2. Matriz de conservación por sección

| ID | Líneas originales | Sección / alcance | Destino documental y tratamiento |
| --- | --- | --- | --- |
| M00 | 1–2 | Título y separación | AGENTS.md raíz; original íntegro en el blob indicado. |
| M01 | 3–8 | Propósito | AGENTS.md §1; metodología §§1–2. |
| M02 | 9–25 | Proyecto | AGENTS.md §3; stack conservado. |
| M03 | 26–128 | Incremento activo — Asignación automática de turnos | docs/asignacion-automatica-turnos/decisiones-funcionales.md, casos-de-uso.md, matriz-criterios-aceptacion-dependencias.md y plan-implementacion.md; docs/implementacion/asignacion-automatica-turnos-05-emision.md a 09-cierre.md; complemento A literal. |
| M04 | 129–293 | Antecedente cerrado en alcance local con reservas — Agenda Diaria Automática | docs/agenda-diaria-automatica/6.40-cierre-provisional.md, etapa-7-decision-cierre-local.md y etapa-7-matriz-trazabilidad.md; certificados docs/implementacion/turnos-agenda-diaria-*.md; excepción URL en turnos-agenda-diaria-decision-transversal-uc28-uc27-sobre-cifrado.md. |
| M05 | 294–562 | Antecedente cerrado — UC–06 Gestionar Mis turnos | docs/implementacion/turnos-gestionar-mis-turnos-618-cierre.md y certificados 613–617 vinculados; seis fuentes docs/_codex_sources/turnos/uc06/; complemento B literal. |
| M06 | 563–647 | Antecedente cerrado — UC–07 Solicitar turno V2 | docs/implementacion/turnos-solicitar-turno-cierre.md y turnos-solicitar-turno-planificacion.md; fuentes V2 vinculadas por README de Turnos. |
| M07 | 648–669 | Preflight técnico certificado para UC–07 | Complemento C literal: snapshot técnico histórico, sin atribuirle vigencia actual. |
| M08 | 670–704 | Fuente de verdad para UC–07 Solicitar turno | docs/_codex_sources/turnos/README_Codex_sources.md; jerarquía en DECISIONES_UC07_DISENO_TECNICO_V2.0.md; AGENTS.md §4 mantiene la excepción incremental de descripcion. |
| M09 | 705–891 | Decisiones funcionales congeladas de UC–07 | docs/_codex_sources/turnos/DECISIONES_UC07_DISENO_TECNICO_V2.0.md, D-01…D-16; UC-07_Solicitar_turno.txt y DECISIONES_UC07_DISENO_UX_V2.0.md para su ámbito; cierre V2. |
| M10 | 892–1109 | Diseño técnico/físico congelado de UC–07 V2 | docs/_codex_sources/turnos/DECISIONES_UC07_DISENO_TECNICO_V2.0.md, DT-01…DT-07; cierre V2 para implementación, compensación, revisión web e historia. |
| M11 | 1110–1144 | Forma obligatoria de trabajo | AGENTS.md §§1, 4–7 y 10; metodología §§4–9. Alcances cerrados permanecen en sus certificados y referencia Git exacta. |
| M12 | 1145–1182 | Arquitectura a respetar | AGENTS.md §§3 y 6; diseños específicos para Services y protocolos. |
| M13 | 1183–1230 | Contratos existentes de Agenda consumidos por UC–07 y preservados en UC–06 | Complemento D literal; docs/implementacion/turnos-configurar-agenda-diseno-tecnico.md y cierre de Agenda para su ámbito. |
| M14 | 1231–1336 | Reglas específicas de módulos ya implementados | Complemento D literal, apartado Catálogos; docs/implementacion/paso-7-planificacion-catalogos-maestros.md sólo para el alcance de ese documento. |
| M15 | 1337–1350 | Auditoría | AGENTS.md §8; contratos de auditoría específicos de UC–07 conservados en el diseño técnico V2. |
| M16 | 1351–1388 | Base de datos y migraciones | AGENTS.md §§2 y 6; fuentes/cierre UC–07 para el esquema histórico y migración de descripcion. Prohibiciones de anticipación conservan su ámbito histórico, no se globalizan contra Adelantos. |
| M17 | 1389–1415 | Archivos y configuración protegidos | AGENTS.md §§2 y 9; exclusiones originales sin modificar. |
| M18 | 1416–1448 | Pruebas | AGENTS.md §7 y metodología §§5–9; resultados históricos remitidos a sus certificados. |
| M19 | 1449–1472 | Frontend | AGENTS.md §8; contrato FormData/adjuntos y UX V2 conservados; prototipo Stitch es referencia subordinada. |
| M20 | 1473–1508 | Git | AGENTS.md §9 y metodología §8; índice y stash protegidos, sin autorización implícita de versionado. |
| M21 | 1509–1529 | Seguridad operacional | AGENTS.md §§1–2 y metodología §8; decisiones congeladas, credenciales, entorno y alcance conservados. |
| M22 | 1530–1566 | Alcance histórico del incremento cerrado UC–07 | Fuentes y cierre de UC–07 V2; AGENTS.md §§1, 4 y 6 impiden interpretar su lista histórica como prohibiciones globales de otros CU. |
| M23 | 1567–1594 | Prototipos y diseño UX de UC–07 — Antecedente cerrado | docs/_codex_sources/turnos/prototipo_stitch_uc07/README.md; diseño UX V2 y cierre; AGENTS.md §8. |
| M24 | 1595–1610 | Formato de cierre de cada subpaso | AGENTS.md §10 y metodología §5 fase 7: contenido obligatorio del informe y detención al finalizar. |

Los destinos se interpretan relativos a la raíz del repositorio. Los nombres abreviados o rangos de informes en una fila pertenecen a la carpeta expresamente indicada; el índice del AGENTS.md y los propios cierres enumeran las fuentes. No se alteraron esas fuentes.

La revisión separa reglas permanentes de datos de ejecución: baselines, ramas esperadas, commits y pendientes antiguos no se convierten en instrucciones vigentes. Se conservan sin reescritura; sólo una autorización y fuentes actuales determinan el trabajo de cada conversación. Las fuentes locales congeladas continúan excluidas de Git.

## 3. Complementos literales

Los siguientes pasajes se mantienen por información de seguimiento, contexto técnico o restricciones particulares que no tenían una equivalencia documental suficientemente comprobada. Se incluyen los párrafos contiguos necesarios para evitar descontextualizarlos. Conservarlos no atribuye un nuevo PASS ni una nueva autorización. Se respeta el texto original, sin actualizar retrospectivamente sus pendientes.

### Complemento A — Registro inicial del incremento de Adelantos

Origen: líneas **53–69**. Primeros cuatro subpasos, sus resultados y reservas; los subpasos 5–9 ya tienen informes específicos. En particular se conserva la regresión 508/3211 del subpaso 4.

SHA-256 del fragmento UTF-8: `7d4864b3bf3a08f066d4e3259138b3df0765011a61a7e7f0a7fe139f18db020e`.

````markdown
**1. Base e integración — COMPLETADO EN SOLO LECTURA.** Informe registrado en la conversación y cierre documental autorizado por el usuario. Se verificaron el commit base, los canales UC–06/UC–28 y la intención durable única por auditoría de cancelación; estado previo, tipo y canal se recuperan de esa auditoría y `liberado_at` deriva de `ocurrido_at`, con precisión persistida de segundos. Se identificaron las consultas reutilizables de Agenda, el cruce del paciente faltante y las entradas de disponibilidad y cambios de agenda que integrarán la reserva. Cancelación profesional, consumidor, evaluación efectiva y ofertas siguen pendientes; no se atribuye cumplimiento integral de CA-G01/02 ni concurrencia nueva. Sin cambios de código ni pruebas durante aquel subpaso.

**2. Validación del destino — COMPLETADO Y VERIFICADO LOCALMENTE.** `ValidarDestinoAdelantoService` implementa la comprobación de solo lectura de CA-G06/G07 y prepara la revalidación de CA-R06: candidato de Primera consulta con la misma kinesióloga, inicio exacto del cupo, duración registrada positiva e íntegra, encaje en el cupo y en una franja vigente, bloqueos y cruces de profesional y paciente. `AgendaQueryService::turnosDePacienteAfectadosPorIntervalo()` consulta todos los tipos y profesionales con los estados ocupantes canónicos; el validador excluye al propio candidato de ambos cruces. Admite contigüidad, inicio fuera de la grilla y cupos de ambos tipos. Configuración ausente/anulada no habilita destino y la ambigua produce error de integridad. La API recibe la programación vigente del candidato; la futura aceptación deberá releerla y coordinar estas consultas en su transacción. No implementa consumidor, prioridad, ofertas, reservas ni traslado.

Verificación focalizada definitiva del 16/11/2026: **136 pruebas / 303 aserciones PASS**, 0 errores/fallos/omisiones, salida **0**, PHP 8.2.12 / PHPUnit 11.5.55, 9,114 segundos. Corpus: `ValidarDestinoAdelantoServiceTest` (**58/115**, incluido en el total), `AgendaQueryServiceTest`, `DisponibilidadPrimeraConsultaTest` y `ValidadorMatrizAgendaTest`. Preflight confirmó `testing`, SQLite `:memory:` efectivo por PDO/PRAGMA sin archivo, único driver sqlite y PDO MySQL deshabilitado también en hijos; correo/cache/sesión array, cola sync, NullHandler y storage/vistas/cachés exclusivos. Evidencia ignorada: `storage/framework/testing/asignacion-destino-20261116-02/global.junit.xml`; conserva por separado la primera corrida **135/300**, anterior al refuerzo de identidad profesional, sin sumar cantidades. Sintaxis PHP y Pint `--test` de los tres PHP y `git diff --check`: PASS, salidas 0. Documentos aprobados conservados por SHA-256. Sin base persistente, migraciones operativas, servidores, regresión global ni certificación MariaDB; las migraciones internas de las pruebas sólo alcanzaron SQLite en memoria. CA-R06 queda preparado, no integrado ni certificado como aceptación concurrente.

**3. Selección de candidatos — COMPLETADO Y VERIFICADO LOCALMENTE.** `SeleccionarCandidatoAdelantoService` implementa CA-G04/G05/G10 en solo lectura: Primera consulta Pendiente/Confirmado con la misma kinesióloga, inicio estrictamente posterior al del cupo y hasta siete días corridos (168 horas) desde ese instante, inclusive, sin corte de semana calendario. Orden: inicio descendente, registro ascendente e ID ascendente. Reutiliza el predicado de formato de correo de Turnos y `ValidarDestinoAdelantoService` para CA-G06/G07; continúa ante correo o destino incompatibles hasta hallar un candidato o devolver `null`. Las exclusiones se reciben como IDs de pacientes ya ofertados para esa cancelación y excluyen todos sus turnos; no se persisten aquí. El llamador aporta la profesional y el intervalo del cupo, independientemente de que provenga de Primera consulta o Seguimiento. La selección no consume intenciones, reserva, activa ofertas, reprograma ni envía correo; su resultado exige revalidación en los flujos posteriores.

Verificación focalizada del 16/11/2026: **96 pruebas / 187 aserciones PASS**, 0 errores/fallos/omisiones, salida **0**, PHP 8.2.12 / PHPUnit 11.5.55, 8,636 segundos. Corpus: `SeleccionarCandidatoAdelantoServiceTest` (**38/72**) y `ValidarDestinoAdelantoServiceTest` (**58/115**), incluidos en ese total y sin sumar la corrida del subpaso 2. Comprueba estados/tipos/profesional, límites temporales y cruce de semana, prioridad y ambos desempates, correo, exclusión por paciente con varios turnos, continuación por incompatibilidad y ausencia de escrituras. Preflight SQLite `:memory:` efectivo, PDO MySQL deshabilitado también en hijos, correo/cache/sesión array, cola sync, NullHandler y storage/vistas/cachés exclusivos. Evidencia ignorada: `storage/framework/testing/asignacion-seleccion-20261116-03/focalizadas.junit.xml`. Sintaxis PHP y Pint `--test` de los dos PHP nuevos y `git diff --check`: PASS, salidas 0. Los tres PHP previos y los cuatro documentos aprobados conservaron sus SHA-256. No se certifican CA-P02, concurrencia MariaDB ni reserva efectiva; sin base persistente, servidores, migraciones operativas ni regresión global.

**4. Oferta y reserva temporal — COMPLETADO Y VERIFICADO LOCALMENTE.** CA-G03/G11/G16 implementados en su alcance funcional local. `OfertaAdelanto` conserva la intención, el cupo completo reservado, el candidato y ambos horarios; la migration aditiva protege sus referencias históricas y la unicidad por cancelación/paciente. `ActivarOfertaAdelantoAction` reutiliza `TransaccionTurnoService` (Kinesióloga → Paciente → Turno), relee intención, configuración, franjas y ocupaciones con locks y usa el reloj posterior a las lecturas. Revalida el destino con el servicio del subpaso 2, comprueba disponibilidad del cupo completo y reservas incompatibles y exige al menos cuatro horas para activar. Persiste activación, vencimiento a dos horas corridas y auditoría atómicamente, sin mover ni cambiar el estado del candidato ni consumir la intención. La repetición vigente conserva identidad y plazo; la restricción por paciente impide otra oferta para esa cancelación con otro turno.

Disponibilidad individual y agregada y alta de Primera consulta respetan todo el intervalo del cupo reservado, con cruces semiabiertos y contigüidad. El alta relee reservas dentro de su transacción, aunque se haya mostrado libre antes. La vigencia efectiva exige `ahora < vence_at`: desde el instante exacto del vencimiento la fila no bloquea, aunque su cierre persistido automático pertenece al subpaso 6. `RevalidarOfertasPorCambioAgendaService` participa de la misma transacción y mutex de las cuatro operaciones de configuración y del registro de bloqueos: cierra y libera ofertas invalidadas, o conserva las compatibles sin renovar el vencimiento ni recalcular duración. La anulación de un bloqueo sólo relaja restricciones y no revive ofertas cerradas. Se preservan las advertencias y el tratamiento habitual de turnos existentes afectados, sin cancelarlos ni moverlos automáticamente.

Verificación definitiva del 16/11/2026: focalizadas **47 pruebas / 179 aserciones PASS**, 5,721 segundos; regresión pertinente **508 pruebas / 3211 aserciones PASS**, 271,520 segundos, incluyendo esas 47/179 sin sumar corridas. Cero errores/fallos/omisiones, salidas **0**, PHP 8.2.12 / PHPUnit 11.5.55. Corpus: `OfertaAdelantoTest`, selector, validador de destino, disponibilidad individual/agregada, alta, Actions de Agenda, `AgendaQueryServiceTest`, controladores de escritura de Agenda, HTTP e integración de Primera consulta y `AtomicidadPrimeraConsultaTest`. Comprueba umbrales exactos, vencimiento con microsegundos, cupo completo y fuera de grilla, cruces parciales y contigüidad, bloqueo/configuración compatibles e invalidantes, rollback conjunto, conservación del original y construcción de lecturas bloqueantes. Preflight SQLite `:memory:` efectivo sin archivo; único driver sqlite y PDO MySQL deshabilitado también en hijos; correo/cache/sesión array, cola sync, NullHandler y storage/vistas/cachés exclusivos. Evidencia ignorada: `storage/framework/testing/asignacion-oferta-20261116-04/{focalizadas,regresion}.junit.xml`. Sintaxis y Pint `--test` de los 14 PHP afectados y `git diff --check`: PASS, salidas 0. Cuatro documentos aprobados conservados por SHA-256; `docs/archivo/` sin inspección ni modificación.

Pendiente de MariaDB aislada: DDL efectivo, precisión temporal y restricciones de la nueva tabla, serialización de activaciones del mismo cupo y de cupos superpuestos, activación frente a alta/bloqueo/configuración, visibilidad con REPEATABLE READ, esperas, deadlocks y rollback real. La compilación de SQL con `FOR UPDATE` en SQLite no certifica concurrencia física. CA-R11 requiere la aceptación transaccional posterior y ambos órdenes de carrera. Sin base persistente, migraciones operativas, servidores, regresión global ni certificación de rendimiento; las migraciones internas sólo alcanzaron SQLite en memoria. No hay consumidor, primera emisión/correo, cierre automático por vencimiento, respuestas ni traslado implementados por este subpaso.
````

### Complemento B — Verificaciones intermedias de UC–06

Origen: líneas **362–480**. Baseline 6.03 y verificaciones 6.04–6.12 con resultados, salidas y límites que no deben sustituirse por los totales posteriores del cierre 6.18.

SHA-256 del fragmento UTF-8: `8e234527ba01e8b0894ae1febbed16dcc7c9d7aa4b933811998740275aa13429`.

````markdown
### UC–06 — Baseline inicial certificado (6.03)

**Estado: CERTIFICADO.** Referencia técnica previa al cierre documental: `f59ca2b4f8f081576032d646ef7f7a73f830fbbd`, sin modificaciones funcionales.

- PHPUnit, `php artisan test`: **2231 tests / 14391 assertions PASS**.
- JavaScript: **155 tests PASS**, correspondientes a **150 del wizard** y **5 de bloqueo-form**.
- Verificaciones de sintaxis JavaScript del wizard y su archivo de pruebas: **PASS**.
- `npm run build`: **PASS, 94 módulos**.
- MariaDB, `php vendor/bin/phpunit -c phpunit.mysql.xml`: **30 tests / 1219 assertions PASS**.
- MariaDB: base aislada **`kinesiosoft_uc07_test`**, preflight satisfactorio y autorización explícita del usuario para su reinicialización.
- **No se detectaron regresiones en las suites ejecutadas**; Git sin modificaciones funcionales. Este cierre modifica únicamente `AGENTS.md`.

La certificación MariaDB, incluido el preflight y la autorización para reinicialización, se registra conforme al resultado satisfactorio informado por el usuario al autorizar este cierre. En este cierre documental no se reejecutan pruebas, builds ni migraciones.

Este es el baseline inicial certificado de UC–06. Los resultados de UC–07 conservados abajo permanecen como antecedentes históricos independientes.

### UC–06 — Verificación y cierre de 6.04

- Pruebas focalizadas: **274 tests / 1401 assertions PASS**.
- Regresión completa, `php artisan test`: **2239 tests / 14414 assertions PASS**.
- Sintaxis PHP y Pint sobre los diez archivos PHP modificados: **PASS**.
- `git diff --check`: **PASS**.
- La revisión de cierre conserva el mismo código certificado, sin modificaciones posteriores a las pruebas; durante este cierre sólo se actualiza `AGENTS.md` antes del commit.
- JavaScript (**155 PASS**), sintaxis JavaScript, build (**PASS, 94 módulos**) y MariaDB (**30 tests / 1219 assertions PASS**) conservan sus resultados históricos de 6.03; **no se repitieron durante 6.04** y no constituyen una recertificación de esos alcances para el cambio actual.

### UC–06 — Verificación y cierre de 6.05

- Pruebas focalizadas: **348 tests / 2497 assertions PASS**.
- Regresión completa, `php artisan test`: **2279 tests / 14693 assertions PASS**, con SQLite `:memory:`.
- Sintaxis PHP, Pint acotado en modo `--test` y `git diff --check`: **PASS**.
- El código revisado coincide con el certificado; no se modificó después de las pruebas ni se repitieron durante este cierre.
- JavaScript, sintaxis JavaScript, build y MariaDB conservan la certificación histórica de 6.03 indicada arriba; **no se repitieron durante 6.05**.

### UC–06 — Verificación y cierre de 6.06

- Mis turnos, rutas y accesibilidad: **141 tests / 1195 assertions PASS**.
- Focalizadas ampliadas: **393 tests / 2815 assertions PASS**.
- Regresión completa, `php artisan test`: **2324 tests / 15019 assertions PASS**, con SQLite `:memory:`.
- Sintaxis PHP, Pint acotado en modo `--test` y `git diff --check`: **PASS**.
- `npm run build`: **PASS, 94 módulos**.
- Los seis archivos revisados coinciden con el código certificado; no se modificaron después de las pruebas ni se repitieron pruebas o build durante este cierre.
- JavaScript, sintaxis JavaScript y MariaDB conservan la certificación histórica de 6.03 indicada arriba; **no se repitieron durante 6.06**.

### UC–06 — Verificación y cierre de 6.07

- `TurnoPolicyTest`: **60 tests / 276 assertions PASS**.
- Focalizadas ampliadas: **544 tests / 3467 assertions PASS**.
- Regresión completa, `php artisan test`: **2384 tests / 15295 assertions PASS**, con SQLite `:memory:`.
- Sintaxis PHP, Pint acotado en modo `--test` y `git diff --check`: **PASS**.
- Los dos archivos revisados coinciden con el código certificado, sin modificaciones posteriores a las pruebas; no se repitieron pruebas durante este cierre.
- JavaScript y MariaDB conservan sus resultados históricos de 6.03; build conserva su resultado de 6.06 (**PASS, 94 módulos**). **No se repitieron durante 6.07**.

### UC–06 — Verificación y cierre de 6.08

- Política documental, descarga privada y detalle de Mis turnos: **233 tests / 1680 assertions PASS**.
- Focalizadas de UC–06, UC–07 y Agenda: **334 tests / 2307 assertions PASS**.
- Regresión completa, `php artisan test`: **2453 tests / 15907 assertions PASS**, con SQLite `:memory:`, PDO SQLite y configuración sin caché.
- Corrección **D-09/R4 CERTIFICADA**: la autorización documental del paciente revalida propiedad, origen permitido y asociación persistida con Primera consulta del mismo paciente; los rechazos por URL directa se verificaron mediante HTTP antes de abrir storage, preservando los accesos legítimos de la profesional asignada y los permisos administrativos existentes.
- Sintaxis PHP, Pint acotado en modo `--test` y `git diff --check`: **PASS**; verificaciones finales con código de salida 0.
- Último `npm run build`: **PASS, 94 módulos**, durante la implementación de 6.08 antes de la corrección documental. No se repitió después de esa corrección, que no afectó recursos frontend, ni durante este cierre.
- Los trece archivos revisados coinciden por hashes con el código certificado, sin modificaciones posteriores a las pruebas; durante este cierre sólo se actualiza `AGENTS.md`, sin repetir pruebas.
- JavaScript, sintaxis JavaScript y MariaDB conservan sus resultados históricos de 6.03; **no se repitieron durante 6.08**.
- **Dependencia C-02 / DT-03 PENDIENTE:** integración clínica de datos reales de planes y sesiones de Seguimiento todavía sin infraestructura externa disponible ni certificación. El detalle muestra únicamente los datos administrativos reales y el estado vacío correspondiente; no declara completada esa integración.

### UC–06 — Verificación y cierre de 6.09

- Pruebas específicas de infraestructura: **23 tests / 230 assertions PASS**.
- Focalizadas de UC–06, UC–07 y Agenda: **616 tests / 4313 assertions PASS**.
- Regresión completa, `php artisan test`: **2476 tests / 16137 assertions PASS**, con SQLite `:memory:`, PDO SQLite y configuración sin caché.
- Sintaxis PHP, Pint acotado en modo `--test` y `git diff --check`: **PASS**, con código de salida 0.
- Infraestructura sin transiciones ni efectos funcionales propios: mutex y relectura en orden kinesióloga → paciente → turno, rechazo de recursos reasignados y callback transaccional sin reintentos automáticos. El consumidor debe autorizar y revalidar sus reglas dentro del callback.
- Los tres archivos coinciden por hashes con el código certificado, sin modificaciones posteriores a las pruebas; durante este cierre sólo se actualiza `AGENTS.md`, sin repetir pruebas.
- JavaScript y sintaxis JavaScript conservan los resultados históricos de 6.03; build conserva su último **PASS, 94 módulos** de 6.08; MariaDB conserva su certificación histórica de 6.03. **No se repitieron durante 6.09**.
- **Concurrencia real MariaDB PENDIENTE de 6.13:** SQLite verifica el contrato de solicitudes de locks, relectura y rollback; no certifica concurrencia real, esperas por bloqueos ni ausencia de deadlocks en MariaDB.
- **Dependencia C-02 / DT-03 PENDIENTE:** la integración clínica externa de planes y sesiones reales de Seguimiento continúa sin infraestructura disponible ni certificación.

### UC–06 — Verificación y cierre de 6.10

- Pruebas específicas de Confirmar asistencia: **58 tests / 389 assertions PASS**.
- Focalizadas de autorización, transacciones, UC–07 y Agenda: **629 tests / 4225 assertions PASS**.
- Regresión completa, `php artisan test`: **2534 tests / 16526 assertions PASS**, con SQLite `:memory:`, PDO SQLite y configuración sin caché.
- Sintaxis PHP, Pint acotado en modo `--test`, `git diff --check` y verificación de whitespace de los archivos nuevos: **PASS**, con código de salida 0 en las verificaciones finales.
- **Idempotencia y auditoría verificadas en el alcance de 6.10:** primera confirmación Pendiente → Confirmado sólo con inicio estrictamente futuro, sin anticipación mínima; replay autorizado sin nuevas escrituras ni auditorías, incluso después del inicio, sin reactivar estados posteriores. Programación y ocupación de agenda preservadas.
- Autorización y revalidación sobre el turno releído dentro de la transacción compartida, con locks kinesióloga → paciente → turno. Transición y auditoría obligatoria atómicas; los fallos impiden efectos parciales.
- Los seis archivos coinciden por hashes con el código certificado, sin modificaciones posteriores a las pruebas; durante este cierre sólo se actualiza `AGENTS.md`, sin repetir pruebas.
- JavaScript y sintaxis JavaScript conservan los resultados históricos de 6.03; build conserva su último **PASS, 94 módulos** de 6.08; MariaDB conserva su certificación histórica de 6.03. **No se repitieron durante 6.10**.
- **Concurrencia real MariaDB PENDIENTE de 6.13:** las pruebas SQLite no certifican carreras, esperas por bloqueos ni ausencia de deadlocks en MariaDB.
- **Dependencia C-02 / DT-03 PENDIENTE:** integración clínica externa de planes y sesiones reales de Seguimiento todavía sin infraestructura disponible ni certificación.
- **Enlaces seguros y comunicaciones externas PENDIENTES:** el contexto de canal no valida enlaces ni implementa su resolución o envío de comunicaciones; su autorización específica corresponde al canal antes de invocar la Action compartida.

### UC–06 — Verificación y cierre de 6.11

- Pruebas específicas de intención durable: **46 tests / 435 assertions PASS**.
- Focalizadas de UC–06, UC–07, Agenda y auditoría: **703 tests / 4842 assertions PASS**.
- Regresión completa, `php artisan test`: **2580 tests / 16961 assertions PASS**, con SQLite `:memory:`, PDO SQLite y configuración sin caché.
- Sintaxis PHP, Pint acotado en modo `--test`, `git diff --check` y verificación de whitespace de los archivos nuevos: **PASS**, con código de salida 0 en las verificaciones finales.
- Infraestructura persistente implementada: intención vinculada a la auditoría de cancelación mediante `auditoria_cancelacion_id` con `UNIQUE`, claves foráneas restrictivas y contexto mínimo del horario liberado, sin contenido clínico. Cancelaciones distintas pueden compartir profesional y horario.
- Registro idempotente dentro de una transacción activa en la misma conexión; rollback conjunto con la auditoría verificado. El replay no duplica ni reabre intenciones. `procesado_at` nulo identifica pendiente y una fecha identifica procesamiento efectivo futuro, sin implementar un consumidor.
- Los cuatro archivos coinciden por hashes con el código certificado, sin modificaciones posteriores a las pruebas; durante este cierre sólo se actualiza `AGENTS.md`, sin repetir pruebas.
- Migración aditiva preparada para una única tabla InnoDB; esquema y restricciones verificados en SQLite y DDL compilado para MariaDB 10.4.32 mediante `pretend`, **sin conexión al servidor ni ejecución real de la migración sobre MariaDB**.
- **Certificación real MariaDB PENDIENTE de 6.13:** la compilación del DDL y las pruebas SQLite no certifican ejecución, carreras, esperas por bloqueos ni deadlocks en MariaDB.
- **Integración funcional con cancelación PENDIENTE de 6.12:** esta infraestructura no cancela turnos ni modifica su ocupación. Procesos externos de evaluación, candidatos, ofertas y comunicaciones permanecen pendientes y no fueron implementados.
- **Dependencia C-02 / DT-03 PENDIENTE:** la integración clínica externa de planes y sesiones reales de Seguimiento continúa sin infraestructura disponible ni certificación.
- JavaScript y sintaxis JavaScript conservan los resultados históricos de 6.03; build conserva su último **PASS, 94 módulos** de 6.08; MariaDB conserva su certificación histórica de 6.03. **No se repitieron durante 6.11**.

### UC–06 — Verificación y cierre de 6.12

- Pruebas específicas de cancelación: **72 tests / 799 assertions PASS**.
- Focalizadas de UC–06, UC–07, Agenda y auditoría: **775 tests / 5641 assertions PASS**.
- Regresión completa, `php artisan test`: **2652 tests / 17760 assertions PASS**, con SQLite `:memory:`, PDO SQLite y configuración sin caché.
- Sintaxis PHP, Pint acotado en modo `--test`, diff y whitespace de los archivos nuevos: **PASS**. `git diff --check` y `git diff --cached --check` se verifican en este cierre.
- Cancelación transaccional e idempotente implementada para Primera consulta y Seguimiento: Pendiente/Confirmado → Cancelado, con límite inclusivo de **12 horas corridas** revalidado después de los locks kinesióloga → paciente → turno y autorización sobre el turno persistido.
- Estado, auditoría obligatoria e intención durable vinculada a la auditoría se registran atómicamente en la misma conexión y transacción. Los fallos revierten los tres efectos y preservan la ocupación previa; no se ejecutan procesos externos.
- Replay autorizado sin nuevas escrituras, auditorías, liberaciones ni intenciones, incluso después del inicio; no reactiva otros estados. Se preservan programación, motivo original y documentos; el motivo administrativo es opcional y se conserva únicamente en la auditoría de la cancelación efectiva.
- Los cuatro archivos coinciden por hashes con el código certificado, sin modificaciones posteriores a las pruebas; durante este cierre sólo se actualiza `AGENTS.md`, sin repetir pruebas.
- **Certificación de concurrencia real MariaDB PENDIENTE de 6.13:** SQLite verifica contratos de locks, relectura y rollback, pero no certifica carreras, esperas por bloqueos ni ausencia de deadlocks en MariaDB.
- **Dependencia C-02 / DT-03 PENDIENTE:** no se inventan planes ni sesiones reales de Seguimiento, no se consumen prestaciones ni se modifican otros turnos; la integración clínica externa continúa sin infraestructura disponible ni certificación.
- **Integraciones externas, enlaces seguros y comunicaciones PENDIENTES:** la intención durable no implementa evaluación efectiva, candidatos, ofertas ni notificaciones; el contexto de canal requiere validación específica previa y no implementa enlaces. La interfaz de autogestión permanece pendiente de sus subpasos posteriores.
- JavaScript y sintaxis JavaScript conservan los resultados históricos de 6.03; build conserva su último **PASS, 94 módulos** de 6.08; MariaDB conserva su certificación histórica de 6.03. **No se repitieron durante 6.12**.
````

### Complemento C — Preflight técnico histórico de UC–07

Origen: líneas **648–669**. Snapshot previo a V1; no es descripción de la base, motor, servidor o configuración actuales.

SHA-256 del fragmento UTF-8: `ac08ab90b5f33be5b423ae5a533a78ad792e2e12f7308e092d8d028009a028f8`.

````markdown
## Preflight técnico certificado para UC–07

Estado histórico del entorno verificado antes de comenzar UC–07:

- MariaDB: `10.4.32-MariaDB`.
- Driver Laravel: `mysql`.
- Base de desarrollo observada: `kinesiosoft_db`.
- 43 migraciones versionadas aplicadas; ninguna pendiente al momento del preflight.
- Tablas relevantes de Agenda/Turnos: InnoDB.
- Isolation level observado: `REPEATABLE-READ`.
- `sql_mode`: `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`.
- `explicit_defaults_for_timestamp`: OFF.
- PHP CLI observado: 8.2.12.
- `upload_max_filesize`: 40M.
- `post_max_size`: 40M.
- `max_file_uploads`: 20.
- `memory_limit`: 512M.
- extensión `fileinfo`: disponible.
- Apache/XAMPP apunta a `C:/xampp/php` mediante `PHPINIDir` y no se detectó un `LimitRequestBody` restrictivo en la configuración inspeccionada.

Estos datos corresponden al preflight histórico previo a V1, no a una comprobación actual. La limitación inicial de verificación del SAPI web se resolvió en V1 y se recertificó para V2 en 7.50 mediante Apache/PHP real. El cierre registra los resultados, sin repetir operaciones de entorno.

````

### Complemento D — Contratos complementarios de Agenda y Catálogos

Origen: líneas **1183–1336**. Reglas compartidas y dominios particulares preservados literalmente. Las prohibiciones y excepciones conservan su ámbito; no se extrapolan a otros CU.

SHA-256 del fragmento UTF-8: `74e2675aac7f56d671f7da49ef002929f8a4a646a16df47fc66d32c14cce21f8`.

````markdown
## Contratos existentes de Agenda consumidos por UC–07 y preservados en UC–06

Las reglas de Agenda ya implementadas son infraestructura compartida y no deben reescribirse desde cero. Las armonizaciones de UC–06 se limitan a su planificación y subpasos autorizados.

### Configuraciones de agenda

- Una kinesióloga puede tener múltiples configuraciones históricas a lo largo del tiempo.
- La vigencia se representa con `vigencia_desde` y `vigencia_hasta`.
- `vigencia_hasta` puede ser `NULL`.
- Las configuraciones anuladas permanecen para trazabilidad y no participan de disponibilidad efectiva.
- No persistir estados derivados de “vigente/futura/histórica” como columnas sólo para facilitar UI.
- La configuración aplicable se resuelve respecto de la fecha objetivo consultada.

### Franjas horarias

- Las franjas pertenecen a una configuración.
- Puede haber múltiples franjas por día.
- `hora_fin > hora_inicio`.
- No puede haber solapamientos dentro del mismo día/configuración.
- Se admiten franjas contiguas.
- Cada franja debe poder contener al menos un turno de la duración estándar.

### Duración estándar

- Pertenece a cada configuración.
- Entero entre 15 y 180 minutos.
- Múltiplo de 5.
- 45 minutos es una sugerencia histórica, no una constante universal.
- Cambios futuros de duración no reescriben turnos ya otorgados.

### Bloqueos

- Pertenecen directamente a la kinesióloga.
- Pueden atravesar períodos de configuraciones distintas.
- Pueden superponerse entre sí y se conservan como registros independientes.
- Un intervalo está bloqueado mientras exista al menos un bloqueo no anulado que lo intersecte.
- No editar/eliminar físicamente un bloqueo persistido como flujo ordinario; anular y crear otro cuando corresponda.
- Intervalos conceptualmente semiabiertos `[inicio_at, fin_at)`.
- No hardcodear timezone.

### Turnos y disponibilidad

- Los cambios de agenda o bloqueos no modifican automáticamente turnos ya otorgados.
- `turnos` conserva sus propios `inicio_at` y `fin_at`.
- No agregar FK desde `turnos` a `configuraciones_agenda` sólo para recordar el origen del slot.
- No persistir slots/cupos/disponibilidades.
- Disponibilidad = configuración aplicable + franjas + bloqueos efectivos + turnos ocupantes + restricciones temporales.

## Reglas específicas de módulos ya implementados

Las reglas siguientes documentan comportamientos existentes de Catálogos Maestros y Catálogos Clínicos. Se conservan como referencia y no deben trasladarse automáticamente a UC–07.

### Estado de catálogos

- Un registro nuevo nace Activo.
- `create/store` no permite elegir estado.
- `edit/update` no cambia estado lógico.
- Activo: Consultar / Editar / Inactivar.
- Inactivo: Consultar / Editar / Reactivar.
- Inactivar/Reactivar son operaciones explícitas.
- El cambio de estado usa estado objetivo; no invertir ciegamente con `!$activo`.
- Repetir una operación ya satisfecha es idempotente y no genera auditoría ficticia.
- No existe `destroy` como operación ordinaria de catálogos.
- No realizar eliminación física para implementar baja lógica.
- Preservar referencias históricas.

No aplicar estas reglas mediante reemplazos globales a módulos ajenos al UC. En particular, no modificar por este motivo:

- `UserController::toggleActivo`.
- `UserPolicy::toggleActivo`.
- cambio de estado de Matrículas Profesionales.

### Diagnósticos clínicos

- Tabla: `diagnosticos_clinicos`.
- Model: `DiagnosticoClinico`.
- No utilizar `diagnosticos_funcionales`.
- `sistema_origen`: `CIE-10`, `CIF`, `SNOMED`, `INTERNO`.
- UK: `(sistema_origen, codigo)`.

### Pruebas funcionales

- `sistema_origen`: `INTERNO`, `SNOMED`, `LOINC`.
- `unidad_medida` opcional.
- UK: `(sistema_origen, codigo)`.

### Técnicas terapéuticas

- `sistema_origen`: `INTERNO`, `SNOMED`.
- Los parámetros concretos de dosificación/aplicación no pertenecen al catálogo.
- UK: `(sistema_origen, codigo)`.

### Categorías clínicas

Tipos:

- `ANATOMICA`.
- `FUNCIONAL`.
- `TERAPEUTICA`.
- `EQUIPAMIENTO`.

Reglas:

- Una hija debe tener el mismo tipo que su padre.
- No autorreferencia.
- No ciclos.
- Una categoría activa no puede depender de padre inactivo.
- La inactivación es restrictiva si deja dependencias maestras activas inválidas.

### Ejercicios domiciliarios

- No existe `grupo_muscular_zona`.
- `codigo` obligatorio y único.
- `dificultad_base`: `BAJA`, `MEDIA`, `ALTA`.
- `frecuencia_periodo_base`: `DIARIA` o `SEMANAL` cuando se informa frecuencia.
- `frecuencia_cantidad_base` y `frecuencia_periodo_base` se informan conjuntamente.
- Un ejercicio activo requiere al menos una categoría activa `ANATOMICA`.
- Puede asociarse a `ANATOMICA`, `FUNCIONAL` o `TERAPEUTICA`.
- Nunca puede asociarse a `EQUIPAMIENTO`.

### Recursos de ejercicio

Campos relevantes:

- `ejercicio_id`.
- `tipo`.
- `origen`.
- `ruta_storage`.
- `url_externa`.
- `titulo`.
- `orden`.
- `activo`.

Dominios:

- `tipo`: `IMAGEN`, `VIDEO`, `DOCUMENTO`.
- `origen`: `LOCAL`, `EXTERNO`.

Reglas:

- LOCAL: `ruta_storage` obligatoria y `url_externa = NULL`.
- EXTERNO: `url_externa` obligatoria y `ruta_storage = NULL`.
- `ruta_storage` nunca se acepta como valor controlado por cliente.
- Un recurso persistido se identifica por `id`.
- Omitir un recurso persistido del request no significa borrarlo.
- Recurso persistido: inactivar/reactivar; no eliminar físicamente como flujo normal.
- Recurso nuevo no persistido: puede quitarse del formulario.
- Si se almacena un archivo nuevo y luego falla la transacción DB, limpiar el archivo nuevo.
- Si se reemplaza un archivo existente, no borrar el viejo antes de confirmar la transacción.

### Tipos de equipo terapéutico

- `categoria_clinica_id` debe apuntar a una categoría activa de tipo `EQUIPAMIENTO` para crear, cambiar asociación o reactivar.

````

## 4. Verificación de la adopción y límites

El inventario inicial, hashes y comprobaciones de esta operación se guardan ignorados en `storage/framework/testing/metodologia-adopcion-20261203/`. Incluyen fuentes congeladas, documentos originales, código, pruebas, migraciones, manifiestos de dependencias, .env, índice, stash y propuestas externas. No contienen contraseñas ni contenido de .env. `docs/archivo/` no se inspeccionó ni modificó y queda fuera del inventario.

Esta reorganización no ejecuta PHPUnit, Playwright, builds, migraciones, seeders, servicios ni conexiones MariaDB. Las comparaciones son documentales. La carga efectiva de las instrucciones por Codex requiere el diagnóstico posterior en una conversación nueva, previsto en la metodología; no se declara verificada aquí.

### Resultado documental del 03/12/2026

| Comprobación | Resultado y alcance |
| --- | --- |
| Original anterior a editar | SHA-256 idéntico al de la auditoría; sin diferencias nuevas que sobrescribir. |
| Tamaño de la raíz | 151.933 → 18.414 bytes (17,98 KiB), dentro del objetivo de 12–18 KiB y por debajo de 24 KiB. No se aumentó la configuración global. |
| Estructura | 11 secciones raíz y siete fases metodológicas. Restricciones críticas al principio. |
| Conservación | Matriz M00–M24 cubre 1.610 líneas sin huecos; cuatro complementos comparados literalmente por hash. Original íntegro disponible en la referencia Git anterior. |
| Inventario previo | 1.130 archivos inventariados: 1.129 idénticos y sólo AGENTS.md modificado de forma autorizada. Incluye código, pruebas, migraciones, manifiestos, .env y documentos previos. |
| Fuentes protegidas | 64 archivos de docs/_codex_sources/ sin variación de SHA-256; propuestas externas y configuración global también intactas. |
| Referencias | 19 rutas documentales literales existentes comprobadas; plantillas de documentos futuros identificadas como tales. Los cierres y fuentes referidos por la matriz se preservaron. |
| Git | Misma rama/HEAD, índice y stash; sin staging, commits ni push. Los únicos archivos documentales nuevos son la metodología y este anexo. |
| Calidad documental | git diff --check satisfactorio; espacios finales y estructura revisados en los tres documentos. Revisión de coherencia entre metodología y raíz, sin decisiones funcionales nuevas. |
| Pendiente deliberado | Diagnóstico en conversación nueva para observar reconocimiento y lectura de instrucciones; no realizado ni atribuido como PASS. |

Evidencia de detalle: `storage/framework/testing/metodologia-adopcion-20261203/verificacion-final.json`, inventario y registro Git en la misma área ignorada. Estos resultados no recertifican ningún caso de uso ni autorizan el siguiente bloque.
