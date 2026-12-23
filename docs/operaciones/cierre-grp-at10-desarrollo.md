# Gestión de Roles y Permisos — Cierre de AT-09 y AT-10 en desarrollo

**Cierre técnico** 11/12/2026. **Actualización operativa** 13/12/2026, America/Buenos_Aires. **Resultado** MDB-09 y MDB-10 certificados en MariaDB aislada. AT-10 aplicado y verificado en `kinesiosoft_db`. Validación HTTP y reanudación del Worker y del Scheduler en PASS.

Este informe actualiza el estado de las seis variantes consignadas como reservas en el cierre histórico B-M.3D. La matriz aprobada conserva sus criterios y los informes históricos conservan el estado de su fecha. [Cierre B-M.3D](certificacion-grp-bm3d.md) · [Matriz aprobada V1.1](../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md) · [Matriz de los ensayos aislados](../implementacion/gestion-roles-permisos/matriz-certificacion-aislada-at09-at10.md)

El [cierre final de Fase 7](#cierre-final-de-fase-7) consolida el estado vigente del refactor a partir de las evidencias de todas las etapas.

## Certificación aislada de MDB-09 y MDB-10

Se cotejaron la autorización de cada selector, el JUnit de `EnsayosAisladosTest::test_ensayo_fisico_expresamente_autorizado`, el resultado, los diarios y el cierre. Cada PASS corresponde a una instancia nueva de MariaDB 10.11.19 en `127.0.0.1:3318/kinesiosoft_grp_aislada`. Total de las corridas conformes: **6 casos, 36 aserciones, cero fallos, errores u omisiones**. Los seis cierres registran preflight conforme, puerto liberado y configuración y listeners permanentes preservados.

| Variante | Resultado y alcance | Evidencia privada |
| --- | --- | --- |
| MDB-09/revocacion-primero | **PASS 1/6**. La apertura esperó sobre `users`. La revocación confirmada bloqueó la apertura y la siguiente solicitud con contexto previo. Quedaron cero historias nuevas. | [JUnit](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-d78d6766147349b4b13543273e4c756a/junit.xml) · [Espera InnoDB](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-d78d6766147349b4b13543273e4c756a/evidencia/espera_innodb.json) |
| MDB-09/operacion-primero | **PASS 1/6**. La revocación esperó sobre `users`. Se conservó la apertura ya autorizada, con su versión y auditoría. La siguiente operación fue rechazada. | [JUnit](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-1dce5669e9894a8388d6c19b559d62a4/junit.xml) · [Espera InnoDB](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-1dce5669e9894a8388d6c19b559d62a4/evidencia/espera_innodb.json) |
| MDB-09/fallo-cache | **PASS 1/6**. Hubo espera física sobre `users`, revocación confirmada y fallo posterior de invalidación. El contexto previo siguió rechazado y quedaron cero historias nuevas. | [JUnit](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-769590da3a114fe8b12b9605a39cfac5/junit.xml) · [Espera InnoDB](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-769590da3a114fe8b12b9605a39cfac5/evidencia/espera_innodb.json) · [Resultado](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-769590da3a114fe8b12b9605a39cfac5/evidencia/resultado.json) |
| MDB-10/aplicar | **PASS 1/6**. Tres rollbacks controlados. Se acreditaron la aplicación, el bloqueo administrativo en revisión 2 y el cierre independiente en revisión 3 con el permiso ajeno preservado. | [JUnit](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-9e757f92b9db4b24816e3bbca3257f2b/junit.xml) · [Resultado](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-9e757f92b9db4b24816e3bbca3257f2b/evidencia/resultado.json) |
| MDB-10/replay | **PASS 1/6**. El observador independiente registró que B esperó a A sobre `role_module_state`. Quedó una sola transición de negocio y el replay devolvió el mismo resultado. Se comprobaron los rechazos por inventario obsoleto y huella incompatible, y el replay de la verificación sin DML adicional. | [JUnit](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-7f2e17f7dfa7466fb509931eb189dd5e/junit.xml) · [Espera InnoDB](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-7f2e17f7dfa7466fb509931eb189dd5e/evidencia/espera_innodb.json) · [Observador](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-7f2e17f7dfa7466fb509931eb189dd5e/evidencia/observacion_espera.json) |
| MDB-10/fallo-posterior | **PASS 1/6**. Falló la invalidación de caché después del commit nativo. Una conexión independiente constató el estado persistido y el resolvedor vio la herencia vigente con relaciones previamente cargadas. | [JUnit](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-ec03711d62b6401498a8bd919760023e/junit.xml) · [Resultado](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-ec03711d62b6401498a8bd919760023e/evidencia/resultado.json) |

El intento inicial de MDB-10/replay se conserva como **ERROR/INCONCLUSO**. Su JUnit registró un caso, cuatro aserciones y un fallo al esperar la evidencia de contención. El cierre registró revisión 1, quince concesiones clínicas directas, cero herencia y cero comprobantes de transición. Los 6 PASS excluyen ese intento. [JUnit histórico](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-4bd884d714c9458f800a48e254986b21/junit.xml) · [Cierre histórico](C:/Users/Asus/KinesioSoft-Recuperacion/ksgrp-aislada-4bd884d714c9458f800a48e254986b21/cierre.json)

## Transición verificada en `kinesiosoft_db`

| Etapa | Estado persistido | Evidencia privada |
| --- | --- | --- |
| Preflight | `127.0.0.1:3307/kinesiosoft_db`, MariaDB 10.11.19. `identidades_preparadas`, revisión 1. **67 tablas InnoDB, 64 migraciones, 339.232 filas y 15 concesiones directas**. Las 67 huellas de datos y las definiciones concordaron con el respaldo restaurado. | [Preflight](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/preflight.json) |
| Aplicación | Conexión **6386**, un commit nativo. Tres permisos asociados a `kinesiologo`, quince directos retirados, una auditoría y un comprobante. `herencia_pendiente_verificacion`, revisión 2, **339.221 filas**. Se invalidó la caché de permisos y se comprobó el callback `afterCommit`. La reducción de filas incluye una entrada de caché. | [Aplicación](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/aplicar-evidencia.json) · [Diario nativo](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/aplicar.ndjson) |
| Verificación independiente | Conexión **6387**, un commit nativo. Se contrastó el bloqueo de escrituras administrativas en la fase pendiente y se confirmó `herencia_activa`, revisión 3. El segundo comprobante y su auditoría dejaron **339.223 filas**. | [Verificación](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/verificar-evidencia.json) · [Diario nativo](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/verificar.ndjson) |
| Cierre de solo lectura | Conexión **6388**, cero commits. Se verificaron los dos comprobantes, las definiciones de las 67 tablas, 64 migraciones y la preservación de los datos ajenos a la transición. Cero concesiones clínicas directas. El resolvedor confirmó las tres capacidades clínicas para siete cuentas y las denegó para las otras 39: **21 decisiones permitidas y 117 denegadas**. | [Cierre](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/cierre-evidencia.json) |

**Punto de recuperación previo a AT-10.** El SQL de revisión 1 se restauró con PASS en `127.0.0.1:3317`. Concordaron las 67 tablas, las filas, las 64 migraciones y los cuatro triggers con sus definidores. El SHA-256 calculado de nuevo en este cierre es `e5f8f7618b6ea887e2ae80453c9d03badc047189e9f36595102639e0a2b73678`. El directorio privado conserva el SQL y el ensayo de recuperación. Cualquier decisión de recuperación debe considerar las escrituras legítimas ocurridas desde esa revisión. [Metadatos del respaldo](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-GRP-Restore-7eedfc25bc8248a1a6926c99fead5967/respaldo.json) · [Cierre de restauración](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-GRP-Restore-7eedfc25bc8248a1a6926c99fead5967/cierre.json)

## Validación HTTP y reanudación operativa

El 13/12/2026 se validó el listener existente de Laravel en `http://127.0.0.1:8000` con sesiones nuevas. La inspección local situó el listener en el checkout de KinesioSoft. Una conexión MariaDB de solo lectura confirmó `127.0.0.1:3307/kinesiosoft_db`, cuenta `kinesiosoft_app@127.0.0.1`, `herencia_activa`, revisión 3, los tres permisos del rol `kinesiologo` y cero concesiones directas. La auditoría registró los inicios de sesión de ambas clases de cuenta.

| Sesión | Comprobación HTTP | Resultado observado |
| --- | --- | --- |
| Invitada | `GET /up`, `GET /login` y `GET /roles` | Salud y login, **200**. Roles, **302** con redirección a `/login`. |
| Administrativa | `GET /roles` | El listado de roles canónicos se renderizó con acceso autorizado. |
| Administrativa | Fichas de permisos efectivos de un perfil profesional previsto y de un paciente | La ficha profesional mostró **Abrir historia clínica**, **Consultar historia clínica** y **Revisar declaración de salud**, con fuente `kinesiologo`. La ficha del paciente mostró un rol sin permisos funcionales heredados. |
| Kinesiólogo autenticado | `GET /roles` | **403 Forbidden**, denegación administrativa esperada. |

**Reanudación operativa PASS.** El primer intento de habilitar el Worker se detuvo por los permisos del ejecutor de Windows. El operador habilitó el Worker desde el Programador de tareas y la verificación continuó en el orden previsto.

| Orden | Control | Evidencia del cierre |
| --- | --- | --- |
| 1 · Worker | `KinesioSoft-Worker` con `queue:work database --queue=default` | Una sola instancia estable, PID **10532**, y una conexión establecida a MariaDB en `127.0.0.1:3307`. El Scheduler seguía deshabilitado en esta comprobación. |
| 2 · Scheduler | `KinesioSoft-Scheduler` con `schedule:run` y repetición de un minuto | La habilitación se realizó con elevación de Windows. Se observó el primer disparo automático del **13/12/2026 a las 17:20 (UTC−03:00)**. Windows registró salida **0** y Laravel registró **cero errores nuevos** durante el ciclo. [Evidencia del primer ciclo](C:/Users/Asus/KinesioSoft-Recuperacion/KinesioSoft-AT10-e4562430b05444939f9e597ebcfedf45/reanudacion-scheduler-20261213.json) · [Agenda del Scheduler](../../routes/console.php) |
| 3 · Lectura posterior | Estado operativo y cola | Ambas tareas quedaron habilitadas. El Worker conservó el mismo PID. Se comprobaron **0 trabajos pendientes, reservados o fallidos** y **0 lotes**. AT-10 seguía en `herencia_activa`, revisión **3**. El transporte de correo de desarrollo apuntaba a Mailpit local. |

El JSON del Scheduler se archivó en la carpeta privada con SHA-256 `a42ca3f864587047b68236639dc5c9e8853971ac3bad2609c12c55a07196011f`. La evidencia HTTP corresponde a las respuestas del cliente sin sesión y a las comprobaciones en dos sesiones de navegador. La verificación se cerró tras el primer ciclo.

## Reservas de certificación

| Control | Estado | Alcance |
| --- | --- | --- |
| MDB-11 | **PASS en las tres variantes.** | `000001`, `000002` y DDL parcial con recuperación quedaron verificados en MariaDB descartable. [000001](#mdb-11000001-con-el-migrador-para-las-fk--20122026) · [000002](#mdb-11000002-en-mariadb-descartable--20122026) · [DDL parcial y recuperación](#mdb-11ddl-parcial-y-recuperación--21122026) |
| E2E Playwright | **PASS en corridas separadas.** | E2E-01 a E2E-07 tienen PASS en herencia activa. E2E-05 tiene PASS en fase provisional. |
| Aceptación humana integral | **PASS · 18/12/2026** | Revisión visual y por teclado de GRP y del CRUD de permisos, incluida P12. [Cierre de Fase 6](#cierre-de-fase-6--18122026) |

La validación HTTP y el primer ciclo cierran la reanudación de desarrollo. La Fase 6 de GRP queda cerrada. La reserva de MDB-11 se cierra con la certificación de DDL y recuperación en MariaDB descartable. [Reservas históricas de B-M.3D](certificacion-grp-bm3d.md#5-reservas-riesgo-residual-y-aceptación)

## Verificación documental

La actualización del 13/12/2026 consolidó las evidencias obtenidas durante la reanudación y comprobó la huella de la copia privada del JSON. La actualización fue documental, sin nuevas pruebas, conexiones a MariaDB, solicitudes HTTP ni operaciones sobre las tareas. Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`. El informe queda sin staging.

## Preparación de Fase 6 — 16/12/2026

Se fijó Playwright **1.56.1** y se instaló Chromium **141.0.7390.37** (build **1194**) en `storage/framework/testing/grp-e2e-browsers`. Se comprobó el arranque de Chromium en `about:blank`, con el contexto offline. Los escenarios E2E-01 a E2E-07 y P12 siguen pendientes.

Desde la raíz del repositorio, el preflight se reproduce con PowerShell 7 y PHP 8.2 de XAMPP.

```powershell
./scripts/E2E/Preparar-Grp.ps1
```

La preparación crea una corrida nueva en `storage/framework/testing/grp-e2e/<id>`, clona la plantilla SQLite de la fase solicitada y copia el build de Vite. Los artefactos de origen se generan cuando falta la versión correspondiente. Laravel utiliza un archivo de entorno propio, una clave y una cookie por corrida, caché y correo en memoria, cola nula y almacenamiento separado. El proceso valida desde PHP que `PDO::getAvailableDrivers()` devuelva solo `sqlite` y que la ruta real de la conexión corresponda a su propio `grp.sqlite`. Luego sirve únicamente en loopback. El preflight comprueba la configuración efectiva desde la conexión web, el rechazo de solicitudes sin nonce, el formulario de login mediante GET y un asset del build. También valida que Playwright acepte ese mismo servidor. La ejecución de este comando deja el servidor detenido al terminar. [Script de preparación](../../scripts/E2E/Preparar-Grp.ps1) · [Entrada PHP aislada](../../tests/E2E/grp-servidor.php) · [Primer preflight](../../storage/framework/testing/grp-e2e/197ea177f49d4f3782d7e41f385e9baa/preflight.json)

La corrida validada usó `http://127.0.0.1:57648`, 65 migraciones SQLite y tres cuentas sintéticas en `herencia_activa`. Vite usó carga nativa y compilación sin minificación por la restricción de subprocesos del entorno. Se comprobó que el puerto dejó de escuchar. La preparación no requirió los servicios, credenciales ni bases permanentes de desarrollo o certificación.

Para una ejecución posterior autorizada, `-MantenerServidor` deja activo el proceso propio y muestra la ruta a `corrida.json`. En la consola de Playwright se deberá indicar ese archivo mediante `KS_GRP_E2E_DESCRIPTOR` y el caché anterior mediante `PLAYWRIGHT_BROWSERS_PATH`. La configuración `playwright.grp.config.mjs` exige ambos y revalida el servidor antes de ejecutar escenarios. Los `.spec.mjs` usan un fixture común para bloquear solicitudes a otros orígenes y abrir contextos de navegador con sesiones separadas. `corrida.json`, `fixtures.json` y los perfiles y trazas se conservan en almacenamiento ignorado por Git. La evidencia publicable de arranque es `preflight.json`. [Configuración Playwright](../../playwright.grp.config.mjs) · [Fixture base](../../tests/E2E/fixtures.mjs)

### Escenarios y fixtures implementados

| ID | Recorrido automatizado | Estado |
| --- | --- | --- |
| [E2E-01](../../tests/E2E/e2e-01-consulta.spec.mjs) | Filtros, paginación, detalle, reservas, catálogo y alcance por actor. | NO EJECUTADO |
| [E2E-02](../../tests/E2E/e2e-02-ciclo-rol.spec.mjs) | Alta vacía y cancelación, renombrado, reserva histórica y baja con o sin asignaciones. | NO EJECUTADO |
| [E2E-03](../../tests/E2E/e2e-03-configuracion.spec.mjs) | Dependencia de consulta, permisos clínicos fijos, impacto colectivo y revocación en otra sesión ya abierta. | NO EJECUTADO |
| [E2E-04](../../tests/E2E/e2e-04-asignacion.spec.mjs) | Sustitución del rol único desde Usuarios, edición básica separada y bloqueo del rol propio. | NO EJECUTADO |
| [E2E-05](../../tests/E2E/e2e-05-permisos-efectivos.spec.mjs) | Herencia, condiciones, incidencias y ámbito. La [variante provisional](../../tests/E2E/e2e-05-provisional.spec.mjs) se ejecutará en otra copia. | NO EJECUTADO |
| [E2E-06](../../tests/E2E/e2e-06-crud-permisos.spec.mjs) | Alta, edición, vínculo, acceso acotado, baja restringida y protección de definiciones del sistema. | NO EJECUTADO |
| [E2E-07](../../tests/E2E/e2e-07-guardas.spec.mjs) | Rutas protegidas y rechazo de propuestas obsoletas de roles y permisos con comprobación del resultado vigente. | NO EJECUTADO |

Los fixtures separan los roles que muta cada recorrido. La fase activa y la provisional se preparan en corridas distintas. Los dos preflights confirmaron 65 migraciones SQLite, 11 cuentas sintéticas, el rechazo sin nonce y la selección del destino propio desde Playwright. Una lectura de cada copia confirmó 25 roles y claves foráneas válidas. La fase activa tiene tres permisos clínicos heredados y la provisional tiene dos. Ambas incluyen un directo sintético para comprobar su presentación según la fase. Pasaron `node --check` sobre 11 archivos, sintaxis PHP, Pint acotado y `git diff --check`. P12 sigue pendiente de revisión humana. [Datos sintéticos](../../tests/E2E/datos-grp.php) · [Preflight de herencia activa](../../storage/framework/testing/grp-e2e/9d2f1eba0686471fb03f17f8567e95ff/preflight.json) · [Preflight de fase provisional](../../storage/framework/testing/grp-e2e/b8530f8320594f5e9cb4181c4b3677e7/preflight.json)

Para la próxima ejecución autorizada, preparar una copia nueva con `-MantenerServidor` y ejecutar la matriz activa con `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs`. Preparar la otra copia con `-Fase identidades_preparadas -MantenerServidor`, cambiar el descriptor y repetir el comando. La configuración seleccionará únicamente E2E-05 provisional en esa segunda copia. El informe de Playwright y JUnit quedarán en el subdirectorio `playwright` de cada corrida.

### Reutilización de plantillas y assets

`storage/framework/testing/grp-e2e-cache` conserva la plantilla de cada fase y el build común de Vite, identificados por huellas de las fuentes. Los cambios de migraciones, datos sintéticos, código y configuración del servidor, dependencias PHP o motor SQLite generan una clave nueva para la plantilla. Los cambios de recursos, configuración de Vite y Tailwind, dependencias o versión de Node generan una clave nueva para los assets. El build usa el entorno del arnés y las vistas fuente.

La caché verifica un inventario SHA-256 antes de reutilizar un artefacto. Las plantillas y los assets publicados quedan de solo lectura. Cada servidor apunta a una copia con su propio archivo SQLite y sistema de archivos. La plantilla guarda las identidades de los fixtures, y el arnés genera una contraseña nueva en la copia de cada corrida. El preflight registra qué artefactos se generaron o reutilizaron. Una entrada con integridad incorrecta detiene la preparación. [Gestión de caché](../../scripts/E2E/cache-grp.mjs)

| Preflight de la optimización | Plantilla SQLite | Build de Vite | Estado |
| --- | --- | --- | --- |
| [Herencia activa, primera corrida](../../storage/framework/testing/grp-e2e/a46d021f2c734d81b85b20d180a73cc0/preflight.json) | Generada | Generado | PASS |
| [Herencia activa, segunda corrida](../../storage/framework/testing/grp-e2e/e99c710c97eb4e2ba3e268b4d2317c0b/preflight.json) | Reutilizada | Reutilizado | PASS |
| [Fase provisional, primera corrida](../../storage/framework/testing/grp-e2e/cc4ed445c70640ff82a5b3c9b585c25e/preflight.json) | Generada | Reutilizado | PASS |
| [Fase provisional, segunda corrida](../../storage/framework/testing/grp-e2e/3718df04f50e430e9c5c7c71dff7100b/preflight.json) | Reutilizada | Reutilizado | PASS |

Se verificaron en solo lectura las huellas y los atributos de las dos plantillas y del build común. Las cuatro corridas generaron credenciales distintas. Las copias reutilizadas tenían 25 roles, claves foráneas válidas y cero comprobantes de operaciones. Los cuatro puertos quedaron cerrados. Pasaron sintaxis de Node, PowerShell y PHP, Pint acotado y `git diff --check`. E2E, P12 y MDB-11 siguen pendientes.

### Primera ejecución E2E — 16/12/2026

`./scripts/E2E/Preparar-Grp.ps1 -Fase herencia_activa -MantenerServidor` creó una copia limpia con la plantilla SQLite y el build de Vite verificados. El preflight pasó en `127.0.0.1:58638` con solo PDO SQLite, 65 migraciones, 11 cuentas sintéticas, sesión aislada, caché y correo en memoria y cola nula. Se comprobó el rechazo de solicitudes sin nonce, el acceso a login y a un asset, y el destino efectivo desde Playwright. [Preflight de la ejecución](../../storage/framework/testing/grp-e2e/aae3d898c4c24570b7f40c18f0669086/preflight.json)

Con el descriptor de esa copia y el Chromium del arnés se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1`. Playwright salió con código **1** en el primer fallo. El JUnit registra **7 casos seleccionados, 3 PASS, 1 FAIL y 3 sin ejecutar**. [JUnit](../../storage/framework/testing/grp-e2e/aae3d898c4c24570b7f40c18f0669086/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/aae3d898c4c24570b7f40c18f0669086/playwright/informe/index.html)

| Escenario | Resultado |
| --- | --- |
| E2E-01 · Consulta, filtros, paginación, detalle y catálogo | PASS |
| E2E-02 · Alta, renombrado, reserva y baja de rol | PASS |
| E2E-03 · Configuración y revocación de permisos | PASS |
| E2E-04 · Asignación de rol y edición básica de usuario | FAIL |
| E2E-05, E2E-06 y E2E-07 · Herencia activa | NO EJECUTADOS |
| E2E-05 · Fase provisional | NO EJECUTADO |

E2E-04 llegó al formulario de edición después de verificar la sustitución del rol. El selector del campo de correo agotó los 5 segundos de espera. La captura de accesibilidad del fallo muestra el campo `Email` con el valor sintético esperado. Queda pendiente confirmar por qué el selector no lo resolvió. [Aserción de E2E-04](../../tests/E2E/e2e-04-asignacion.spec.mjs#L32)

SHA-256 del JUnit `362a7ba593b50d352bc19123c113c57e1538ce01e428a22d1f8d014e8bc60781`. La traza y la captura quedaron en el subdirectorio `playwright/resultados` de esa corrida. Se cerró el servidor y se comprobó que el puerto dejó de escuchar. P12 y MDB-11 siguen pendientes. Las bases permanentes quedaron fuera de la ejecución.

### Repetición focalizada de E2E-04 — 16/12/2026

La traza de la primera corrida mostró el texto de la etiqueta como `\n    Email\n`. Playwright comparaba la expresión regular anclada de `getByLabel` con ese texto sin normalizar. El escenario ahora busca el cuadro de texto por su nombre accesible mediante `getByRole` y exige el mismo valor de correo. [Selector corregido](../../tests/E2E/e2e-04-asignacion.spec.mjs#L32)

El preflight pasó en una copia limpia de `herencia_activa` con solo PDO SQLite y 11 cuentas sintéticas en `127.0.0.1:59023`. Se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1 e2e-04-asignacion.spec.mjs`. Salida **0**, **1 PASS**, **0 fallos, errores u omisiones**. Se comprobó el cierre del servidor. [Preflight](../../storage/framework/testing/grp-e2e/0dbae08f5bcc4f9e9eb7bc77d19d959e/preflight.json) · [JUnit](../../storage/framework/testing/grp-e2e/0dbae08f5bcc4f9e9eb7bc77d19d959e/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/0dbae08f5bcc4f9e9eb7bc77d19d959e/playwright/informe/index.html)

SHA-256 del JUnit `8cf5c54ef5f37234205c4faa3129a46570c1443083d1d536b7fb2430b51d8d56`. Se conserva la evidencia del fallo anterior. Quedan pendientes los escenarios E2E que la primera corrida no alcanzó, además de P12 y MDB-11. Las bases permanentes quedaron fuera del ensayo.

### Continuación desde E2E-05 — 16/12/2026

El preflight pasó en una copia limpia de `herencia_activa` en `127.0.0.1:59165` con solo PDO SQLite, 65 migraciones y 11 cuentas sintéticas. Se reutilizaron la plantilla y el build de Vite verificados. [Preflight](../../storage/framework/testing/grp-e2e/b479cafef5954543af7f9e12631cfa85/preflight.json)

Se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1 e2e-05-permisos-efectivos.spec.mjs e2e-06-crud-permisos.spec.mjs e2e-07-guardas.spec.mjs`. La salida fue **1**, con **1 PASS, 1 FAIL y 1 caso no ejecutado**. [JUnit](../../storage/framework/testing/grp-e2e/b479cafef5954543af7f9e12631cfa85/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/b479cafef5954543af7f9e12631cfa85/playwright/informe/index.html)

| Escenario | Resultado |
| --- | --- |
| E2E-05 · Permisos efectivos en herencia activa | PASS |
| E2E-06 · CRUD de permisos | FAIL |
| E2E-07 · Guardas | NO EJECUTADO |
| E2E-05 · Fase provisional | NO EJECUTADO. Quedó pendiente su preflight. |

E2E-06 verificó que la cuenta con el permiso acotado podía consultar técnicas terapéuticas. En el paso siguiente, pidió `GET /catalogos/tecnicas-terapeuticas/crear` y recibió **404** cuando esperaba **403**. Laravel registra el formulario en `/catalogos/tecnicas-terapeuticas/create`. Quedó pendiente verificar la denegación contra esa ruta. [Aserción](../../tests/E2E/e2e-06-crud-permisos.spec.mjs#L34) · [Ruta registrada](../../routes/web.php#L674)

SHA-256 del JUnit `f3781f3a3e84fe020064a2ca1155f3bd83181585268d0c89d82f1837569f88fd`. La traza y las capturas quedaron en `playwright/resultados`. El servidor aislado se detuvo y su puerto quedó cerrado. La corrida terminó sin reintentos, cambios de código ni acceso a las bases permanentes. P12 y MDB-11 siguen pendientes.

### Repetición focalizada de E2E-06 — 16/12/2026

Se corrigió únicamente la ruta del formulario de técnicas terapéuticas a `/catalogos/tecnicas-terapeuticas/create` y se mantuvo el **HTTP 403** esperado. El preflight pasó en una copia limpia de `herencia_activa` con solo PDO SQLite, 65 migraciones y 11 cuentas sintéticas en `127.0.0.1:59444`. [Aserción corregida](../../tests/E2E/e2e-06-crud-permisos.spec.mjs#L34) · [Preflight](../../storage/framework/testing/grp-e2e/7a8ad3d2b4124025b7d9192e6423c27a/preflight.json)

Se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1 e2e-06-crud-permisos.spec.mjs`. Salida **0**, **1 PASS** y **0 fallos, errores u omisiones**. Pasó la comprobación del HTTP 403 y el resto del escenario. SHA-256 del JUnit `e0ac6afa3bc8cebf26026d0111b37add3cdd840b0892b60d7f48b40168a1c77c`. [JUnit](../../storage/framework/testing/grp-e2e/7a8ad3d2b4124025b7d9192e6423c27a/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/7a8ad3d2b4124025b7d9192e6423c27a/playwright/informe/index.html)

Se verificó la sintaxis del escenario y el cierre del servidor aislado. La evidencia del fallo anterior se conserva. Las bases permanentes quedaron fuera de la ejecución. E2E-07, E2E-05 provisional, P12 y MDB-11 siguen pendientes.

### Ejecución focalizada de E2E-07 — 16/12/2026

El preflight pasó en una copia limpia de `herencia_activa` en `127.0.0.1:59684` con solo PDO SQLite, 65 migraciones y 11 cuentas sintéticas. Se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1 e2e-07-guardas.spec.mjs`. Salida **1**, **1 FAIL**. [Preflight](../../storage/framework/testing/grp-e2e/05fa21762d38404faf20b8d1421f6768/preflight.json) · [JUnit](../../storage/framework/testing/grp-e2e/05fa21762d38404faf20b8d1421f6768/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/05fa21762d38404faf20b8d1421f6768/playwright/informe/index.html)

El escenario comprobó el **HTTP 409** y el aviso de rechazo al intentar confirmar un renombrado con una revisión obsoleta. Alcanzó el límite global de **90 segundos** mientras esperaba la carga de `/roles/11` y quedó pendiente la verificación del nombre vigente y el rechazo de la edición obsoleta del permiso. [Paso alcanzado](../../tests/E2E/e2e-07-guardas.spec.mjs#L34)

SHA-256 del JUnit `e8a9de1b9ffa011c390221ad2350628dde95d3116a237899f6ffa2c1080af418`. La traza y las capturas quedaron en `playwright/resultados`. Se cerró el servidor y se verificó que el puerto dejó de escuchar. La corrida provisional y su preflight quedaron pendientes. El ensayo terminó sin reintentos, cambios de código ni acceso a las bases permanentes. P12 y MDB-11 siguen pendientes.

### Repetición focalizada de E2E-07 — 16/12/2026

La traza anterior muestra que el aviso del rechazo se cerró y la navegación a `/roles/11` empezó a los **92,4 s** de la primera operación registrada. La solicitud recibió **HTTP 200** en **2,2 s**. La navegación terminó cuando Playwright cerró el contexto durante el cierre por tiempo límite. Las aserciones completadas hasta ese punto habían pasado. Se amplió el límite a **180 s** solo dentro de E2E-07, con las mismas aserciones. [Límite del escenario](../../tests/E2E/e2e-07-guardas.spec.mjs#L4)

El preflight pasó en una copia limpia de `herencia_activa` en `127.0.0.1:59848` con solo PDO SQLite, 65 migraciones y 11 cuentas sintéticas. Se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1 e2e-07-guardas.spec.mjs`. Salida **0**, **1 PASS** y **0 fallos, errores u omisiones**. El caso registró **120,603 s** y completó los controles de acceso y de revisiones obsoletas de rol y permiso, con la comprobación del resultado vigente. [Preflight](../../storage/framework/testing/grp-e2e/7665613fc83d4523b52d99d0a6a130f1/preflight.json) · [JUnit](../../storage/framework/testing/grp-e2e/7665613fc83d4523b52d99d0a6a130f1/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/7665613fc83d4523b52d99d0a6a130f1/playwright/informe/index.html)

SHA-256 del JUnit `85e61635519d66a54d7eca062063e5f75cd87eaaf276fa91a8a99b721d66807d`. Se verificó la sintaxis del escenario y el cierre del servidor aislado. Se conserva la evidencia del fallo anterior. Las bases permanentes quedaron fuera del ensayo. E2E-05 provisional, P12 y MDB-11 siguen pendientes.

### Preflight de E2E-05 provisional — 18/12/2026

`./scripts/E2E/Preparar-Grp.ps1 -Fase identidades_preparadas -MantenerServidor` creó la copia aislada `6600078413f4456cb2ab7708ed3f9704`, reutilizando la plantilla SQLite y el build de Vite. La primera solicitud a `GET /__grp_e2e/preflight` en `127.0.0.1:58189` excedió el límite HTTP de **3 s**. El script salió con código **1** antes de emitir `preflight.json` o el descriptor de Playwright. [Solicitud de preflight](../../scripts/E2E/Preparar-Grp.ps1#L87)

**Preflight FAIL. E2E-05 provisional NO EJECUTADO.** Playwright quedó sin iniciar y no se generó JUnit. Se preservó la carpeta de la corrida y se verificó que el puerto quedó cerrado. No hubo reintentos, acceso a las bases permanentes ni ejecución de P12 o MDB-11.

### Repetición focalizada de E2E-05 provisional — 18/12/2026

El registro anterior mostró que el servidor PHP inició en loopback y aceptó la conexión. El cliente agotó los **3 s** sin recibir una respuesta que pudiera validar. El registro del servidor no mostró errores de aplicación. Se amplió a **15 s** solo el plazo de la primera solicitud de identidad. La comprobación sin nonce y el resto de las validaciones conservaron sus límites. En la repetición no volvió a observarse la demora. [Ajuste del preflight](../../scripts/E2E/Preparar-Grp.ps1#L87)

`./scripts/E2E/Preparar-Grp.ps1 -Fase identidades_preparadas -MantenerServidor` creó otra copia limpia. El preflight confirmó en `127.0.0.1:58158` la fase `identidades_preparadas`, PDO SQLite exclusivo, 65 migraciones y 11 cuentas sintéticas. También pasaron el rechazo sin nonce, el servicio del formulario y su asset, y la verificación desde Playwright. [Preflight](../../storage/framework/testing/grp-e2e/b0bd2d41bdd34927a8353e6fa267a3f5/preflight.json)

Se ejecutó `node node_modules/playwright/cli.js test --config playwright.grp.config.mjs --max-failures=1 e2e-05-provisional.spec.mjs`. Salida **0**, **1 PASS**, **0 fallos, errores u omisiones**. El escenario verificó los dos permisos heredados y la sección separada de concesiones directas provisionales, sin incidencias. Duración del caso **28,767 s**. SHA-256 del JUnit `e1f6e2b323225651f3eebcb0b3db9db6f10824bdd4cacdbf1208c52ece5267af`. [JUnit](../../storage/framework/testing/grp-e2e/b0bd2d41bdd34927a8353e6fa267a3f5/playwright/junit.xml) · [Informe de Playwright](../../storage/framework/testing/grp-e2e/b0bd2d41bdd34927a8353e6fa267a3f5/playwright/informe/index.html)

Se verificaron la sintaxis PowerShell y el cierre del servidor aislado. Las bases permanentes quedaron fuera de la ejecución. P12 y MDB-11 siguen pendientes.

## Guía de aceptación visual y por teclado — Fase 6

Los siete escenarios en `herencia_activa` y E2E-05 en `identidades_preparadas` tienen PASS en corridas separadas. Esta guía se utilizó para comprobar la presentación y el uso del módulo en Laravel frente a los diseños aprobados. [Listado y detalle](../implementacion/gestion-roles-permisos/prototipo-listado-detalle.html) · [Operaciones de roles](../implementacion/gestion-roles-permisos/prototipos-vistas-restantes-roles.html) · [CRUD de permisos y P12](../implementacion/gestion-roles-permisos/crud-permisos-implementacion.md#matriz-ejecutada-y-reservas)

### Preparar la sesión cuando se autorice la revisión

1. Desde la raíz del repositorio, preparar una copia SQLite limpia con `./scripts/E2E/Preparar-Grp.ps1 -Fase herencia_activa -MantenerServidor`. Este comando prepara el servidor y su preflight. Los ensayos Playwright se lanzan con un comando aparte.
2. Esperar `Preflight PASS` y confirmar `herencia_activa`, `grp.sqlite` y PDO `sqlite` exclusivo en el `preflight.json` de esa corrida. Usar en Chrome solo la URL `http://127.0.0.1:<puerto>` que imprime el script. Si un control falla, detener la revisión.
3. Iniciar en `/login` como `administrador@grp-e2e.invalid`. La contraseña sintética de esa corrida está en el `fixtures.json` de la misma carpeta. Consultarla localmente y mantenerla fuera de comandos, capturas e informes. Usar sesiones de navegador separadas para `superadmin@grp-e2e.invalid`, `ordinario@grp-e2e.invalid` y la cuenta consumidora del CRUD cuando corresponda.
4. Revisar en escritorio y simular los anchos de tableta y móvil en DevTools de Chrome, por ejemplo 1440, 768 y 390 px. Para comprobar los permisos efectivos provisionales, detener la primera copia con `Ctrl+C` y preparar otra con `./scripts/E2E/Preparar-Grp.ps1 -Fase identidades_preparadas -MantenerServidor`. Verificar su preflight y usar su propio puerto y contraseña sintética. En esa copia solo se necesita consultar los permisos efectivos de la cuenta `clinico`.
5. Al terminar cada sesión, cerrar las ventanas de prueba, detener su servidor con `Ctrl+C` y comprobar que dejó de escuchar. Conservar `preflight.json` y la evidencia sin credenciales en la carpeta privada o ignorada de la corrida.

### Pantallas y recorridos

| Pantalla | Control de aceptación |
| --- | --- |
| `/roles` y detalle | Filtrar por `Muestra paginada E2E`, avanzar de página, abrir un detalle y comprobar el retorno con filtros. Ver las reservas, la procedencia de los permisos, el alcance de usuarios visibles y las acciones de un rol canónico protegido. |
| Crear rol | Revisar un nombre nuevo, volver, comprobar que el borrador se conserva y confirmar. El modal debe indicar que el rol empieza sin permisos ni usuarios. Probar una denominación reservada y ubicar el error. |
| Renombrar y dar de baja | Ver nombre actual y nuevo, y la reserva del anterior. Revisar una baja permitida en un rol de prueba vacío. Abrir `Baja con cuenta inactiva E2E` y comprobar el bloqueo y el aviso amarillo de que también cuentan las asignaciones inactivas. La baja permitida conserva el historial. |
| Configurar permisos | Usar `Configuración Catálogos E2E`. Comprobar ámbitos, la dependencia de consulta, permisos clínicos obligatorios y el resumen de altas, bajas, permanencias e impacto sobre usuarios. |
| `/usuarios` y Cambiar rol | Buscar `sustituir` y revisar los roles anterior y propuesto y sus diferencias de permisos. Confirmar sobre la cuenta sintética y verificar que tiene un solo rol, que los datos básicos se conservan y que el cambio del rol propio está bloqueado. |
| Permisos efectivos | Consultar `clinico` e `inconsistente` desde Usuarios. Distinguir permisos heredados y rol fuente, condiciones de uso e incidencias. En la copia provisional, comprobar que los dos heredados y las concesiones directas provisionales se muestran en bloques separados. |
| `/permisos` · Catálogo y detalle | Buscar por nombre o código y filtrar por estado y tipo. Distinguir definiciones del sistema, administrables y retiradas. Revisar **Qué habilita** y roles asociados. Como cuenta ordinaria, comprobar la denegación de las rutas administrativas. |
| `/permisos` · Alta, edición y baja (**P12**) | Crear una definición sintética para «Consultar técnicas terapéuticas». Ver la revisión y confirmar que parte sin roles. Asociarla a `Rol consumidor CRUD E2E` desde el detalle del rol, editar nombre y descripción y comprobar que el código, el alcance y el vínculo se conservan. Comprobar el bloqueo de baja mientras esté vinculada. Luego retirar ese vínculo, revisar la baja y buscar el permiso retirado en el catálogo. |

### Teclado, modales y evidencia de P12

- Recorrer sin ratón con `Tab` y `Shift+Tab`, activar con `Enter` o `Espacio` según el control y usar las flechas en los selectores. Debe verse el foco en cada paso, seguir un orden lógico y quedar dentro del modal mientras esté abierto. En las revisiones de baja el foco inicial debe quedar en «Volver».
- En alta, edición y baja de permisos, comprobar «Volver» y `Escape`. Deben cerrar la revisión, conservar el borrador cuando corresponda y devolver el foco al botón que abrió el modal. Al confirmar, revisar el mensaje de SweetAlert2 y comprobar que, al cerrarlo, el foco queda en un destino útil incluso si hubo redirección.
- Para comprobar un rechazo real, dejar abierta una revisión de edición como administrador. En otra sesión del mismo servidor, confirmar como superadministrador una edición del mismo permiso sintético. Al confirmar la propuesta anterior, comprobar que SweetAlert2 explica el rechazo, que permanece el cambio vigente y que el foco permite seguir. En móvil comprobar que los textos y botones de la revisión y del aviso pueden leerse y alcanzarse.
- Registrar por pantalla y estado `PASS`, `FALLÓ` o `PENDIENTE`, con fecha, navegador, ancho, cuenta sintética utilizada, paso, resultado observable y captura si ayuda. Si algo falla, registrar los pasos para reproducirlo y repetir el recorrido afectado después de la corrección. P12 requiere una decisión humana explícita.

## Cierre de Fase 6 — 18/12/2026

**Fase 6 cerrada, PASS.** El usuario confirmó la aceptación visual y por teclado de Gestión de Roles y Permisos, incluida CRUD-P12. La aceptación humana se registra por separado de los resultados automatizados de Playwright.

| Verificación | Resultado |
| --- | --- |
| E2E Playwright | **PASS** para E2E-01 a E2E-07 en `herencia_activa` y E2E-05 en `identidades_preparadas`, en corridas separadas con JUnit conservados en este informe. |
| Aceptación manual de GRP | **PASS confirmado por el usuario.** Listado, filtros, paginación, alta, renombrado, baja permitida y bloqueada, configuración, cambio de rol y permisos efectivos. Se comprobó el foco visible, el retorno desde los modales y la conservación de las propuestas al volver. |
| CRUD-P12 | **PASS confirmado por el usuario** en Chrome en escritorio y móvil a **390 px**. Catálogo, alta, edición, rechazo de una revisión obsoleta, bloqueo por rol vigente y baja permitida. Al editar se conservaron código, alcance y vínculo. Al rechazar una propuesta anterior se conservó la edición vigente. |

La copia de aceptación `herencia_activa` se preparó con SQLite exclusivo, 65 migraciones y 11 cuentas sintéticas, y se abrió en Chrome. Se cerró su sesión de servidor y se verificó que `127.0.0.1:58331` rechazara conexiones. Se conservaron la copia y su preflight. El cierre fue documental y no repitió pruebas ni accedió a las bases permanentes. MDB-11 sigue pendiente fuera de la Fase 6. [Preflight de aceptación](../../storage/framework/testing/grp-e2e/c11d7c0d79a6403dbb0449a4ff69577d/preflight.json) · [Matriz de CRUD-P12](../implementacion/gestion-roles-permisos/crud-permisos-implementacion.md#matriz-ejecutada-y-reservas)

## Preparación offline de MDB-11 — 20/12/2026

Se reutilizaron la provisión de P11, el contexto Laravel aislado de GRP02 y sus huellas. El lanzador nuevo restringe las variantes `000001`, `000002` y `parcial` a un selector por invocación. El modo físico queda sujeto a autorización específica y usa sólo el perfil descartable `127.0.0.1:3318/kinesiosoft_mdb11`. Los marcadores del lanzador histórico de certificación permanente siguen bloqueados. [Lanzador MDB-11](../../tests/Integration/Certificacion/Mdb11/Ejecutar-Mdb11.ps1) · [Provisión compartida](../../tests/Integration/Certificacion/Support/InstanciaDescartable.ps1) · [Preflight PHP](../../tests/Integration/Certificacion/Mdb11/Entorno.php)

| Variante | Controles preparados | Evidencia física prevista |
| --- | --- | --- |
| `000001` | Baseline sintético con 62 migraciones previas, IDs y pivotes preexistentes. Inventario antes y después, collation, índices, FK y `CHECK` con datos descartables. | Esquema, huellas, historial SQL y JUnit. |
| `000002` | Copia nueva con baseline posterior a `000001`. Preservación del comprobante previo y prueba de `NULL` y FK. Alta exclusiva de los dos permisos de Catálogos sin alterar pivotes. | Esquema, huellas, historial SQL y JUnit. |
| `parcial` | Colisión controlada al crear `role_module_state`. Se confirma el error específico, se verifica el efecto parcial desde otra conexión y se conserva la instancia fallida. La recuperación reconstruye las migraciones previas y los fixtures deterministas en una instancia nueva, comparando su huella con el punto de partida. | Estado previo y parcial, código de error y JUnit separado de recuperación. Detectar la colisión por sí solo deja el escenario pendiente de recuperar. |

Las tres variantes pasaron `./tests/Integration/Certificacion/Mdb11/Ejecutar-Mdb11.ps1 -Caso <variante> -ValidarOffline`. Laravel compiló 11 sentencias para `000001` y tres para `000002`. La colisión prevista corresponde a la octava sentencia de `000001`. El lanzador compartido rechazó una invocación MDB-11 sin autorización antes de provisionar. PHPUnit focalizado, incluida la regresión de aislamiento, pasó **22 casos y 55 aserciones** con PDO SQLite exclusivo. Pasaron sintaxis PHP y PowerShell, Pint y `git diff --check`. [Pruebas offline](../../tests/Unit/Certificacion/Mdb11OfflineTest.php) · [Comparaciones físicas implementadas](../../tests/Integration/Certificacion/Mdb11/Ensayo.php)

**Ensayos físicos no ejecutados.** Los resultados offline acreditan selección, guardas y compilación. La efectividad de las restricciones, la conservación física y el comportamiento real del DDL parcial quedan pendientes de la corrida autorizada. En esta preparación no se levantó MariaDB ni se accedió a las bases permanentes.

## Primer intento físico de MDB-11/000001 — 20/12/2026

Se autorizó y seleccionó únicamente `000001` con `Ejecutar-Mdb11.ps1 -Caso 000001 -AutorizarDdlDescartable`. El preflight de destino verificó MariaDB 10.11.19/InnoDB, `127.0.0.1:3318/kinesiosoft_mdb11`, PID **14224**, directorio de datos nuevo y ACL privada. Las cuentas temporales del migrador y del lector verificaron sus identidades, privilegios y marcador. El control del baseline sintético quedó sin completar. [Preflight Windows](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-bd32033ca01649318942becf97939ac5/evidencia/preflight-windows.json)

**ERROR de arnés.** El proceso salió con código **1**. El JUnit registró **1 caso, 1 error y 0 aserciones**. Al revisar el recorrido sin conexión se confirmó que la primera comprobación llama a `Ensayo::afirmar()`, método ausente de la clase. El datadir apagado sólo contenía los archivos del esquema y de `ksgrp_mdb11_guard`. No se alcanzó el baseline de 62 migraciones ni se aplicó `000001`. SHA-256 del JUnit `d28903d62ab18c7cb96ab0bed09557202fd99d951815073280de3b411ff65715`. [Primera comprobación](../../tests/Integration/Certificacion/Mdb11/Ensayo.php#L28) · [JUnit](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-bd32033ca01649318942becf97939ac5/evidencia/junit.xml)

El servidor descartable se apagó de forma nativa con salida **0** y se verificó que el puerto **3318** dejó de escuchar. La corrida y sus evidencias se preservaron. No hubo reintentos, cambios del arnés ni acceso a las bases permanentes. MDB-11/`000002` y MDB-11/parcial quedaron sin ejecutar. [Cierre de Windows](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-bd32033ca01649318942becf97939ac5/evidencia/cierre-windows.json)

## Repetición física de MDB-11/000001 — 20/12/2026

Se agregó únicamente `Ensayo::afirmar()` al arnés. En PHP sin drivers PDO se comprobó que el método cuenta la aserción, continúa si es verdadera y lanza el desvío previsto si es falsa. Pasaron la sintaxis PHP, Pint acotado y `Ejecutar-Mdb11.ps1 -Caso 000001 -ValidarOffline`, que verificó 62 migraciones previas, 11 sentencias compiladas y PDO MySQL deshabilitado. [Método corregido](../../tests/Integration/Certificacion/Mdb11/Ensayo.php#L103)

Se ejecutó una vez `Ejecutar-Mdb11.ps1 -Caso 000001 -AutorizarDdlDescartable`. El preflight verificó una instancia nueva de MariaDB 10.11.19/InnoDB en `127.0.0.1:3318/kinesiosoft_mdb11`, PID **26212**, directorio privado, sesiones distintas del migrador y del lector, y aislamiento `REPEATABLE READ`. El baseline sintético pasó con 64 tablas y 62 migraciones, excluido el marcador del arnés. El inventario posterior registró 67 tablas y 63 migraciones. Pasaron los controles de cambios permitidos, identidades, permisos previos, historial, columnas e índices únicos. [Preflight](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-210c911902d149d5bc21ba9c5269028d/evidencia/preflight-windows.json) · [Inventario previo](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-210c911902d149d5bc21ba9c5269028d/evidencia/antes.json) · [Inventario posterior](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-210c911902d149d5bc21ba9c5269028d/evidencia/despues.json)

**ERROR.** El JUnit registró **1 caso, 1 error y 14 aserciones alcanzadas**. La aserción 14 falló con `FK_INESPERADA` al validar `role_name_reservations.role_id → roles.id`. El `SHOW CREATE TABLE` capturado contiene esa FK. La consulta a `information_schema` no coincidió exactamente con la fila esperada y la evidencia no conserva la fila devuelta por esa consulta. Quedan pendientes las demás comprobaciones de FK y las pruebas negativas de restricciones. SHA-256 del JUnit `fed967cde1036a3fda45d96c0e303a10418c743ea16534d06358a682bfa82760`. [Comprobación de FK](../../tests/Integration/Certificacion/Mdb11/Ensayo.php#L214) · [JUnit](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-210c911902d149d5bc21ba9c5269028d/evidencia/junit.xml)

El apagado nativo devolvió **0** y se comprobó que el puerto **3318** quedó libre. Se conservó la evidencia de ambos intentos. La corrida terminó en el primer desvío, sin acceso a bases permanentes ni ejecución de `000002` o DDL parcial. [Cierre de Windows](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-210c911902d149d5bc21ba9c5269028d/evidencia/cierre-windows.json)

## MDB-11/000001 con el migrador para las FK — 20/12/2026

El arnés pasó el PDO del migrador existente a las consultas de FK de `000001` y `000002`. El lector siguió a cargo del inventario, las columnas y los índices. Se conservaron las consultas, las aserciones y los privilegios. MariaDB 10.11.19 filtra las filas de `REFERENTIAL_CONSTRAINTS` para la cuenta que sólo tiene `SELECT` en el esquema. [Arnés](../../tests/Integration/Certificacion/Mdb11/Ensayo.php#L155) · [Código de MariaDB](https://github.com/MariaDB/server/blob/mariadb-10.11.19/sql/sql_show.cc#L7912-L7928)

La verificación offline con dobles y sin drivers PDO confirmó el uso de cada conexión en los dos recorridos. PHPUnit focalizado pasó **13 casos y 34 aserciones** con PDO SQLite y sin PDO MySQL. Pasaron `Ejecutar-Mdb11.ps1 -Caso 000001 -ValidarOffline`, sintaxis PHP, Pint acotado y `git diff --check`.

Se ejecutó únicamente `Ejecutar-Mdb11.ps1 -Caso 000001 -AutorizarDdlDescartable`. El preflight verificó una instancia nueva de MariaDB 10.11.19/InnoDB en `127.0.0.1:3318/kinesiosoft_mdb11`, PID **21512**, directorio privado, lector y migrador con sesiones distintas, y comprobaciones FK y `CHECK` activas. El inventario pasó de **64 a 67 tablas** y de **62 a 63 migraciones**, sin contar la tabla marcadora del arnés. [Preflight](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-33c8556632284d5989ac9b7b3229089e/evidencia/preflight-windows.json) · [Inventario previo](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-33c8556632284d5989ac9b7b3229089e/evidencia/antes.json) · [Inventario posterior](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-33c8556632284d5989ac9b7b3229089e/evidencia/despues.json)

**PASS físico.** El proceso salió con código **0** y el JUnit registró **1 caso, 23 aserciones, 0 fallos, 0 errores y 0 omisiones**. Pasaron las tres FK, la restricción de borrado de un rol referenciado, las pruebas de unicidad y `CHECK`, la preservación de identidades y asignaciones, y la comprobación final de ausencia de residuos de las pruebas. SHA-256 del JUnit `28f039232cf85c32d8320985fb78a6e5d52b8902b46f8a9ef6eebbfda1ea30c2`. [JUnit](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-33c8556632284d5989ac9b7b3229089e/evidencia/junit.xml)

El apagado nativo devolvió **0** y el puerto **3318** quedó libre. Las bases permanentes quedaron fuera de la ejecución. La certificación de `000002` y DDL parcial sigue pendiente. [Cierre de Windows](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-33c8556632284d5989ac9b7b3229089e/evidencia/cierre-windows.json)

## MDB-11/000002 en MariaDB descartable — 20/12/2026

Pasó `Ejecutar-Mdb11.ps1 -Caso 000002 -ValidarOffline`, con PDO MySQL deshabilitado, 62 migraciones históricas y tres sentencias compiladas para `000002`. Se ejecutó una vez `Ejecutar-Mdb11.ps1 -Caso 000002 -AutorizarDdlDescartable` con el arnés existente. El preflight verificó MariaDB 10.11.19/InnoDB en una instancia nueva y privada en `127.0.0.1:3318/kinesiosoft_mdb11`, PID **10840**, con sesiones distintas del lector y migrador y comprobaciones FK y `CHECK` activas. La huella del baseline sintético coincidió con la de `000001`. [Preflight](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-fcff0daecddd404ea04cdbf32b400201/evidencia/preflight-windows.json)

**PASS físico.** Salida **0**. El JUnit registró **1 caso, 19 aserciones, 0 fallos, 0 errores y 0 omisiones**. Desde el baseline preparado con `000001` se conservaron las **67 tablas** inventariadas y el historial pasó de **63 a 64 migraciones**. `auditoria_id` aceptó `NULL` y mantuvo la clave foránea a `auditorias.id`. La referencia inexistente fue rechazada con **1452**. Se conservó el comprobante previo y se incorporaron exclusivamente `catalogos.consultar` y `catalogos.gestionar`, sin cambios en asignaciones. Las pruebas negativas no dejaron residuos. SHA-256 del JUnit `78d73d45e658ddabaeae1a35b1a2104a1bb91ce1ee4e081172048b353549eba2`. [JUnit](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-fcff0daecddd404ea04cdbf32b400201/evidencia/junit.xml) · [Inventario previo](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-fcff0daecddd404ea04cdbf32b400201/evidencia/antes.json) · [Inventario posterior](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-fcff0daecddd404ea04cdbf32b400201/evidencia/despues.json)

El apagado nativo devolvió **0** y el puerto **3318** quedó libre. Las bases permanentes quedaron fuera de la ejecución y sólo se actualizó este cierre. DDL parcial y su recuperación siguen pendientes. [Cierre de Windows](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-fcff0daecddd404ea04cdbf32b400201/evidencia/cierre-windows.json)

## MDB-11/DDL parcial y recuperación — 21/12/2026

La validación `Ejecutar-Mdb11.ps1 -Caso parcial -ValidarOffline` pasó con PDO MySQL deshabilitado. Se ejecutó una vez `Ejecutar-Mdb11.ps1 -Caso parcial -AutorizarDdlDescartable`. Ambos preflight verificaron instancias nuevas de MariaDB 10.11.19/InnoDB en `127.0.0.1:3318/kinesiosoft_mdb11`, con directorios privados distintos, sesiones separadas del lector y del migrador y comprobaciones FK y `CHECK` activas. Los PID fueron **11300** y **16820**. [Preflight del fallo](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-b1547263b9164d86885a93e9465966fe/evidencia/preflight-windows.json) · [Preflight de recuperación](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-612854794d7c41e7b6e34a79bdceb23c/evidencia/preflight-windows.json)

La primera instancia detectó el error previsto **1050 / SQLSTATE 42S01** por la tabla centinela `role_module_state`. El inventario pasó de **65 a 66 tablas** contando el centinela y excluyendo el marcador del arnés. Se conservaron el DDL aplicado en `roles` y la tabla de reservas vacía. `role_operation_receipts` quedó ausente y el historial se mantuvo en **62 migraciones**. El JUnit registra **12 aserciones**, cero errores y la marca `skipped` que el arnés usa para derivar el dictamen de recuperación a la segunda instancia. SHA-256 del JUnit `f1b59d5eb19589d86c6aaa286d30226a9e795f0a267acc955c61ac594bb5bbb3`. [Colisión](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-b1547263b9164d86885a93e9465966fe/evidencia/colision.json) · [Inventario parcial](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-b1547263b9164d86885a93e9465966fe/evidencia/despues.json) · [JUnit de DDL parcial](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-b1547263b9164d86885a93e9465966fe/evidencia/junit.xml)

**Recuperación PASS.** El arnés reconstruyó el esquema y los fixtures en una segunda instancia. El inventario de **64 tablas, 62 migraciones y cuatro triggers** coincidió con el baseline previo al fallo. La huella de ambos estados fue `58b06a0b4691d4e53a4b83a9bb82484b11185a5695ebe9dcf6e717f645f0df38`. El JUnit registró **1 caso, 6 aserciones, 0 fallos, 0 errores y 0 omisiones**. SHA-256 del JUnit `51fc733f63921a176a5bfaa576d800b2d300a1fae0d52325f0a373fcd83a34f3`. [Huella verificada](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-612854794d7c41e7b6e34a79bdceb23c/evidencia/recuperacion-verificada.json) · [JUnit de recuperación](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-612854794d7c41e7b6e34a79bdceb23c/evidencia/junit.xml)

**MDB-11 PASS.** Ambos apagados nativos devolvieron **0** y el puerto **3318** quedó libre. La copia con DDL parcial se conservó apagada para evidencia. Se verificó la recuperación por reconstrucción del baseline sintético bajo el fallo controlado aprobado. El arnés no se modificó y las bases permanentes quedaron fuera de la ejecución. [Cierre de la primera instancia](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-b1547263b9164d86885a93e9465966fe/evidencia/cierre-windows.json) · [Cierre de la segunda instancia](C:/Users/Asus/AppData/Local/Temp/ksgrp-mdb11-612854794d7c41e7b6e34a79bdceb23c/evidencia/cierre-windows.json)

## Cierre final de Fase 7

**21/12/2026 · Aceptación formal registrada.** El usuario aprobó el cierre final de Fase 7. El refactor de Gestión de Roles y Permisos, incluido el CRUD de permisos, queda **CERRADO** en el alcance aprobado de desarrollo y certificación controlada. [Metodología de Fase 7](../metodologia-desarrollo-codex.md#fase-7--documentar-revisar-y-cerrar)

### Resultados y trazabilidad

| Capa | Resultado | Alcance y evidencia |
| --- | --- | --- |
| Unitarias PHP del CRUD | **7 casos, 139 aserciones PASS**, sin drivers PDO. | CRUD-U01 a CRUD-U07. Funciones ofrecidas, vigencia, compatibilidad, alta, edición, baja y validación del contexto de confirmación. [Matriz y comando](../implementacion/gestion-roles-permisos/crud-permisos-implementacion.md#pruebas-unitarias-php-del-crud--21122026) · [JUnit](C:/Users/Asus/AppData/Local/Temp/ksgrp-crud-unitarias-a59ad6d271204b79ab7f42b75769f3c2/junit.xml) |
| Integración SQLite de GRP | **246 casos, 1.430 aserciones PASS** en la puerta histórica B-L. | Rutas, reglas, autorización, persistencia y auditoría. [JUnit](../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/puerta-grp-final.xml) · [Matriz de trazabilidad](../implementacion/gestion-roles-permisos/matriz-cierre-certificacion-mariadb-bm3d.md#2-integración-funcional-sqlite) |
| Integración SQLite del CRUD | **13 casos, 377 aserciones PASS** en P01–P10. La regresión focalizada de GRP registró **247 casos, 1.447 aserciones PASS** en otra invocación. | HTTP, autorización vigente, filtros, alta y baja lógica, preservación de vínculos, alcance, idempotencia, rollback y fallo de caché tras confirmar. [Matriz, configuración y comandos](../implementacion/gestion-roles-permisos/crud-permisos-implementacion.md#matriz-ejecutada-y-reservas) · [JUnit del CRUD](C:/Users/Asus/AppData/Local/Temp/kinesiosoft-crud-permisos-bbb2c10edf5646878a377a9dfe633289/crud.xml) · [JUnit de regresión](C:/Users/Asus/AppData/Local/Temp/kinesiosoft-crud-permisos-0c72ae26548143b7b411fc81bb766c96/regresion.xml) |
| Integración funcional MariaDB B-M.3B | **24 casos distintos, 664 aserciones PASS**. | Autorización, persistencia, reservas, restricciones, idempotencia secuencial e historia. La puerta conjunta repitió los mismos casos. [JUnit](../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-puerta.xml) · [Cierre de certificación](certificacion-grp-bm3d.md#2-alcance-y-resultados-consolidados) |
| Concurrencia administrativa MariaDB B-M.3C v4 | **10 variantes, 14 subensayos, 160 aserciones PASS y 54 commits nativos confirmados**, con cero commits inciertos. | Creación y replay, revocación frente a confirmación, renombrado, configuración, asignación frente a baja, sustitución y protección del último superadministrador. [JUnit de replay](../../storage/framework/testing/grp-bm3c-v4-20261209/corrida-090c42cb6e004166a86bddd0c4083d09/junit.xml) · [Índice de la continuación](../../storage/framework/testing/grp-bm3c-v4-20261209/cierre-campania-administrativa-v4.json) |
| MariaDB aislada MDB-09 y MDB-10 | **6 casos, 36 aserciones PASS**. | Revocación clínica en ambos órdenes y ante fallo de caché. Aplicación de la transición, replay y fallo posterior al commit. [Resultados, JUnit y observación de InnoDB](#certificación-aislada-de-mdb-09-y-mdb-10) |
| MariaDB descartable CRUD-P11 | **3 escenarios, 41 aserciones PASS** en las corridas conformes. | Doble alta, asignación primero y baja primero. Se comprobó la espera física, el desenlace nativo de cada transacción y la preservación de los vínculos previstos. [Resultados, comandos y JUnit](../implementacion/gestion-roles-permisos/crud-permisos-concurrencia-p11.md#tercera-corrida--baja-primero) |
| MariaDB descartable MDB-11 | **PASS en las tres variantes**. `000001` pasó con **23 aserciones** y `000002` con **19**. | El DDL parcial se detectó con **12 aserciones**, marcado `skipped` en el JUnit de detección porque el arnés registra el dictamen en la segunda instancia. La recuperación pasó con **6 aserciones** y la misma huella del baseline sintético. [000001](#mdb-11000001-con-el-migrador-para-las-fk--20122026) · [000002](#mdb-11000002-en-mariadb-descartable--20122026) · [DDL parcial y recuperación](#mdb-11ddl-parcial-y-recuperación--21122026) |
| Playwright en copias SQLite aisladas | **8 recorridos conformes en corridas separadas**. | E2E-01 a E2E-07 en `herencia_activa` y E2E-05 provisional en `identidades_preparadas`. [Cierre de Fase 6](#cierre-de-fase-6--18122026) · [JUnit del CRUD E2E-06](../../storage/framework/testing/grp-e2e/7a8ad3d2b4124025b7d9192e6423c27a/playwright/junit.xml) |
| Aceptación humana GRP y CRUD-P12 | **PASS confirmado por el usuario el 18/12/2026**. | Revisión visual y por teclado de los flujos de roles y permisos. Para P12 se verificaron catálogo, alta, edición, rechazo de revisión obsoleta, baja bloqueada y baja permitida en Chrome de escritorio y móvil a **390 px**. [Registro de aceptación](#cierre-de-fase-6--18122026) |

Los conteos se presentan por campaña o suite, porque varios conjuntos se solapan. Los JUnit fallidos, omitidos o inconclusos de intentos anteriores se conservan con su resultado original. La evidencia offline del arnés también se conserva por separado. [Historial B-M.3D](certificacion-grp-bm3d.md#3-trazabilidad-de-b-m3c) · [JUnit offline 5C](../../storage/framework/testing/grp-bm3c-5c-offline-mxg68lb4/integral-5c.xml)

### Estado en desarrollo y límites

- El cierre operativo acreditó AT-10 en `herencia_activa`, revisión **3**, con las **15** concesiones clínicas directas retiradas y la herencia clínica verificada. La aplicación posterior de la migración del CRUD se comprobó con **65 migraciones** y los vínculos previos preservados. La validación HTTP y el primer ciclo del Worker y el Scheduler tienen evidencia propia. Estos valores corresponden a los registros de cada intervención. [AT-10](#transición-verificada-en-kinesiosoft_db) · [HTTP y reanudación](#validación-http-y-reanudación-operativa) · [Migración del CRUD](../implementacion/gestion-roles-permisos/crud-permisos-implementacion.md#aplicación-en-desarrollo--15122026)
- Los ensayos documentan autorización en el servidor, revalidación bajo mutex, protección del último superadministrador, conservación de identidades y asignaciones, y rechazo de un contexto clínico revocado. La concurrencia queda acreditada para los órdenes, actores y entornos probados. Otras topologías, carga sostenida y caché clínica compartida quedan fuera de ese alcance. [Cierre histórico y límites](certificacion-grp-bm3d.md#5-reservas-riesgo-residual-y-aceptación) · [Certificación clínica posterior](#certificación-aislada-de-mdb-09-y-mdb-10)
- El respaldo previo a AT-10 en revisión 1 tiene una restauración aislada PASS. La restauración de ensayo del respaldo previo al CRUD en revisión 3 quedó diferida por decisión del usuario. MDB-11 acreditó la recuperación del baseline sintético ante DDL parcial. La restauración del estado C final de la base permanente de certificación queda fuera del ensayo histórico de respaldo. [Restauración previa a AT-10](#transición-verificada-en-kinesiosoft_db) · [Respaldo previo al CRUD](../implementacion/gestion-roles-permisos/crud-permisos-implementacion.md#aplicación-en-desarrollo--15122026) · [Respaldo histórico de certificación](certificacion-grp-bm3d.md#5-reservas-riesgo-residual-y-aceptación)

**Dictamen final.** La aceptación formal completa la Fase 7. La evidencia posterior de MDB-09, MDB-10, MDB-11, Playwright y la aceptación humana cierra las reservas de ejecución correspondientes del informe B-M.3D. Se conservan los límites documentados de la certificación y la restauración diferida del respaldo previo al CRUD.

**Verificación documental y Git.** Esta consolidación sólo actualizó este informe. Se cotejaron los resultados y los enlaces a la evidencia guardada, sin repetir ensayos ni acceder a bases. En `feature/gestion-roles-permisos` se preservaron HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice, stash y cambios locales previos. La publicación o el versionado requieren una decisión separada.
