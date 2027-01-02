# Respaldo y recuperación de kinesiosoftcert

Procedimiento focalizado preparado el 30/11/2026. No autoriza migraciones, conciliaciones,
pruebas funcionales ni nuevas instancias. No modifica el arnés GRP-01/02.

## Corrección autorizada: constatación administrativa de ausencia

El 30/11/2026 el usuario aportó resultados de phpMyAdmin en
`127.0.0.1:3307/kinesiosoftcert`: identidad `root@localhost`, privilegios globales
ALL y cero eventos, procedimientos y funciones. El agente no recibe ni utiliza
credenciales root. La constatación está registrada en
`evidencias/2026-11-30-ausencia-eventos-rutinas.json` con origen, alcance, consultas
y resultados declarados; no contiene contraseñas ni hashes de autenticación.

La fecha UTC registrada corresponde a la recepción de la evidencia; la hora exacta
de las consultas administrativas no fue informada. La aceptación tiene vigencia
máxima de dos horas desde el registro y se limita a la ejecución autorizada. No
prueba ausencia de objetos creados posteriormente ni sustituye los controles vivos.
El hash del archivo debe suministrarse expresamente; no hay selección automática.

El preflight valida destino TCP, cuenta DPAPI, versión, datadir y marcador contra
la constatación y el recibo existente. Compara los nombres de las 65 tablas,
las 62 migraciones y los seis triggers (nombre, tabla, definidor y hash del cuerpo)
con el inventario vinculado. Comprueba explícitamente cero vistas y rechaza
cualquier rutina/evento visible, cambio incompatible o evidencia vencida, alterada
o de otro destino. La constatación sólo resuelve la falta de visibilidad completa
de eventos/rutinas; SELECT/TRIGGER y las demás guardas siguen siendo obligatorios.

Para esta ejecución se invoca el lanzador existente con
`-EvidenciaAdministrativa .\docs\operaciones\evidencias\2026-11-30-ausencia-eventos-rutinas.json`
y `-Sha256Evidencia F0A119DF8DA3DE91FCA61D9D7302CA38C4AC724CB746894E7C03C729C8594400`,
además de `-VentanaSinDdlConfirmada`. No renovar la fecha ni repetir automáticamente
ante un fallo; futuras ejecuciones requieren una constatación y autorización nuevas.

El dump usa `--skip-events --skip-routines` explícitos porque su ausencia está
acreditada, y conserva `--triggers` y la captura completa de tablas/datos. No se
omite ningún objeto detectado para superar permisos. Cada snapshot revalida la
misma evidencia; se conserva su copia exacta y SHA-256 dentro del paquete, además
del vínculo en los inventarios y el manifiesto. No se modifica el SQL de triggers.

Las comprobaciones de esta corrección se limitan a inspección, análisis sintáctico
y al respaldo/verificación autorizados. No se ejecutan las pruebas locales ni
funcionales, conforme a la restricción de esta solicitud. Los resultados de pruebas
del apartado histórico siguiente pertenecen únicamente a la preparación anterior.
La recuperación de ensayo permanece pendiente; no se restauran ni crean instancias.

### Resultado de la ejecución autorizada con constatación administrativa

**RESPALDO GENERADO: SÍ. RESPALDO VERIFICADO: SÍ. RECUPERACIÓN VERIFICADA: NO.**

Se ejecutó una sola generación, el 30/11/2026. Preflight PASS: destino y cuenta
esperados, 65 tablas, 62 migraciones, cero vistas y seis triggers completos. La
limitación EVENT/1044 del usuario de certificación quedó registrada y cubierta por
la constatación aportada; no se conectó root ni se modificaron privilegios.

Paquete local protegido:
`C:\Users\Asus\KinesioSoft-Respaldos\certificacion\cert-20261130T164232Z-ab10d9bb4f3b439ab91b7e25e4cb74ae`.
Archivo: `kinesiosoftcert.sql`. Tamaño: **134037 bytes**. SHA-256:
`e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd`.
Manifiesto registrado a `2026-11-30T16:42:34.0528348Z`. Dump y lanzador terminaron
con salida 0; stdout y stderr del dump vacíos. No hubo reintentos ni sobrescrituras.

El archivo incluye las 65 tablas, 186 filas, índices/restricciones, 62 registros de
migrations, auditorias, marcador y las definiciones originales de seis triggers.
No se detectaron vistas. La ausencia de eventos/procedimientos/funciones se sustenta
en la evidencia administrativa declarada, con los límites temporales indicados;
no se omitieron objetos visibles. Dos triggers conservan `root@localhost` como
DEFINER y cuatro `kscertmig@127.0.0.1`; no se transformó ninguna definición.

Snapshots antes/después: 65 tablas y 186 filas en ambos, hashes lógicos por tabla,
estructura y marcador iguales. GRP-02 sigue ausente de migrations. La verificación
local independiente del paquete pasó sin conexión MariaDB: tamaño/hash, inventario,
definiciones, recuentos y marcador coincidentes. El paquete conserva copia exacta
de la evidencia, inventarios y resultados sanitizados. El hash de esa evidencia es
`f0a119df8da3de91fca61d9d7302ca38c4ac724cb746894e7c03c729c8594400`.

ACL sin herencia, restringida al usuario actual, SYSTEM y Administradores. No
quedaron directorios temporales `.cred-*`; el archivo de opciones con contraseña
se retiró. El SQL permanece sin cifrar y no debe transferirse fuera de esta
protección sin resolver cifrado portable y custodia. No se publicaron registros.

No se ejecutaron pruebas, migraciones, conciliaciones ni restauraciones. La
inspección/verificación del SQL no demuestra recuperabilidad: quedan pendientes
destino independiente autorizado, restauración de ensayo, comparación integral y
resolución de permisos/contextos de los definidores históricos.

## Antecedente: preparación anterior, detenida por cobertura

**RESPALDO NO GENERADO — PREFLIGHT BLOQUEADO. RESTAURACIÓN PENDIENTE.**

Se revalidaron TCP `127.0.0.1:3307/kinesiosoftcert`, MariaDB 10.11.19, cuentas efectivas
`kscertmig@127.0.0.1` y `kscertrun@127.0.0.1`, marcador
`CERTIFICACION_SINTETICA` / `ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929`, 65 tablas
InnoDB/Dynamic, 62 migraciones, seis triggers y el único rol `kinesiologo`, ID 10.
GRP-02 continúa pendiente. No se leyeron registros clínicos/personales.

`SHOW EVENTS FROM kinesiosoftcert` fue rechazado con SQLSTATE `42000`, error `1044`
en ambas cuentas. Ninguna tiene EVENT. Los resultados vacíos de EVENTS/ROUTINES
con visibilidad limitada no demuestran ausencia de objetos. Tampoco se acredita
visibilidad completa de rutinas: MariaDB 10.11 filtra por propietario/privilegios;
los grants actuales no incluyen SELECT sobre `mysql.proc`. No se consultó esa tabla.

Por ello no se inició mariadb-dump, no se creó una carpeta/archivo de respaldo ni
un archivo temporal con contraseña. No hay nombre, tamaño ni SHA-256 de un dump real.
No se trata de un volcado parcial ni de una restauración fallida: no se intentaron.

La inspección local identificó sólo un proceso servidor MariaDB con escucha en
`127.0.0.1:3307` y el servicio MariaDBKinesioSoft. No hay un destino independiente
positivamente identificado y autorizado. No se conectó ningún otro puerto ni se
inició/detuvo/registró un servicio. El disco C tenía aproximadamente 47 GB libres.

## Archivos y uso

- `scripts/Certificacion/Respaldar-Certificacion.ps1`: preflight y generación cerrada.
- `scripts/Certificacion/Respaldo.Common.ps1`: DPAPI, ACL, procesos y temporales.
- `scripts/Certificacion/RespaldoCertificacion.php`: inventario, snapshots de lectura
  y verificación local. No carga Laravel, `.env` ni autoload.
- `scripts/Certificacion/Verificar-Respaldo.ps1`: relee un paquete sin conexión SQL.
- `scripts/Certificacion/Probar-Procedimiento.{ps1,php}`: pruebas con datos ficticios,
  PHP sin configuración ni drivers PDO; no son pruebas MariaDB.

Desde la raíz, sólo bajo una autorización de lectura vigente:

```powershell
powershell.exe -NoProfile -File .\scripts\Certificacion\Respaldar-Certificacion.ps1 -SoloPreflight
```

Con los permisos actuales devuelve bloqueo, salida **20**, sin ejecutar el dump.
Una falla de identidad/lectura aborta; no cambia de cuenta ni de destino.
No usar este comando repetidamente para intentar superar un bloqueo.

Después de resolver y revisar los pendientes, con una nueva autorización de respaldo:

```powershell
powershell.exe -NoProfile -File .\scripts\Certificacion\Respaldar-Certificacion.ps1 -VentanaSinDdlConfirmada
```

El switch es la confirmación operativa de una ventana sin DDL conocido; no detecta
ni bloquea otras sesiones por sí mismo. PROCESSLIST está limitado por los permisos
del usuario. No se solicitan PROCESS, locks globales ni cambios de servicio.

Este perfil sólo exporta tablas InnoDB y triggers. Si descubre vistas, rutinas o
eventos, se detiene **antes del volcado**: requiere revisar su captura completa,
sus dependencias, seguridad y validación. Nunca omite esos objetos silenciosamente.
El baseline 65/62/6 y el inventario de roles están fijados en el código; una futura
migración exige revisión explícita de ese baseline, no adaptación automática.

## Permisos y cobertura

El único exportador es `kscertmig`, importado de su archivo DPAPI existente después
de validar recibo y carpeta privada. SELECT sobre el esquema permite leer tablas;
TRIGGER permite capturar definiciones. `kscertrun` no es una alternativa exportadora.
Los permisos de migración no sustituyen los permisos de inventario de otros objetos.

El código comprueba cobertura de EVENT y visibilidad completa de rutinas; no concede
permisos ni consulta directamente tablas del sistema. Para desbloquearlo hace falta
una decisión independiente: obtener un inventario completo acreditado y revisar un
mecanismo de exportación compatible con las restricciones. No basta declarar que
los objetos no existen ni activar un bypass. No se propone un GRANT global ni usar
root. Si se optara por otro mecanismo de inventario acreditado, requiere revisión
explícita del control, sin desactivar la exigencia de cobertura completa.

Referencias: [SHOW EVENTS](https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/show/show-events),
[mariadb-dump](https://mariadb.com/docs/server/clients-and-utilities/backup-restore-and-import-clients/mariadb-dump),
[implementación de ROUTINES en MariaDB 10.11](https://github.com/MariaDB/server/blob/10.11/sql/sql_show.cc).

## Captura y protección del paquete

Herramienta fijada: `C:\Program Files\MariaDB 10.11\bin\mariadb-dump.exe`, versión
10.11.19. `--defaults-file` va primero y contiene sólo la conexión fija; los hijos
no heredan variables MYSQL/MARIADB ni configuración PHP externa. No se ejecuta
`--print-defaults`. La contraseña no figura en argumentos ni resultados.

Opciones de captura: TCP/host/puerto/usuario fijos, utf8mb4, single-transaction,
quick, hex-blob, triggers, no-tablespaces, skip-lock-tables, skip-add-locks,
skip-add-drop-table, skip-disable-keys, skip-comments, skip-extended-insert y
complete-insert. Un INSERT por fila facilita la comprobación sin mostrar valores.
No se usan all-databases, cambios de binlog, locks globales, force ni restauración.
Se conserva el DEFINER original. El dump no contiene CREATE DATABASE ni USE.

Raíz fija fuera del repositorio y del datadir:
`C:\Users\Asus\KinesioSoft-Respaldos\certificacion`.
Cada ejecución tiene nombre UTC y GUID y crea un directorio nuevo. No sobrescribe.
Se rechazan reparse points, rutas bajo repositorio/datadir/PUBLIC/OneDrive conocido
y ACL ajenas. Antes de exportar se exige al menos 1 GiB o diez veces el tamaño
estimado. Revisar además cualquier sincronizador personalizado no detectable por
esas variables. Directorios: ACL sin herencia para usuario actual, SYSTEM y
Administradores. Un administrador local conserva capacidad de acceso.

El archivo de opciones temporal se crea en otro directorio protegido, fuera del
paquete. Se retira en finally, sobrescribiendo y eliminando únicamente ese archivo;
un fallo de limpieza cambia la salida a **22** y se informa. No puede prometerse
borrado forense en SSD, journal, copias de volumen o memoria administrada. No se
conserva texto plano de credenciales como material del respaldo.

El SQL contiene datos potencialmente sensibles y queda protegido mediante ACL;
**no está cifrado por este procedimiento**. Para conservarlo fuera del equipo,
autorizar cifrado portable con una clave de recuperación guardada por separado y
comprobar descifrado. No copiarlo a ubicaciones públicas/sincronizadas ni usar DPAPI
como única vía de recuperación. El SQL no depende de DPAPI para restaurar: se
importará con credenciales propias del destino. Proteger igualmente inventarios,
manifiestos y cualquier copia externa; registrar custodia y política de retención.

## Verificación y límites

Se exige exit code 0 y stdout/stderr vacíos del dump. Los diagnósticos crudos nunca
se publican ni persisten; se registra código y presencia de errores. Un fallo
conserva el paquete parcial marcado FALLIDO, sin manifestarlo como verificado y sin
reintento ni limpieza automática del respaldo.

Los snapshots leen cada tabla en una transacción de sólo lectura, calculan recuentos
y hashes por fila ordenados sin publicar valores, y conservan SHOW CREATE y triggers.
Se comparan contenido lógico, estructura y marcador antes/después. Cada snapshot
es consistente por conexión; la captura ocurre en otra conexión. La igualdad no
demuestra ausencia de cambios intermedios revertidos: se requiere la ventana
operativa confirmada, sin escritores ni DDL concurrente durante todo el proceso.

El verificador lee todos los bytes (perfil limitado a 128 MiB), valida UTF-8 y
SHA-256, exige inventario de tablas, definiciones originales únicas, triggers,
recuentos INSERT, migrations, auditorias y marcador; examina referencias calificadas
y comentarios ejecutables. No imprime registros. El hash protege contra cambios
posteriores respecto del manifiesto; no es una firma contra un atacante que pueda
modificar a la vez SQL y manifiesto.

Esta inspección **no es un parser SQL universal ni una autorización para importar**.
No demuestra por sí sola equivalencia semántica de cada valor exportado, ausencia
de toda instrucción peligrosa imaginable ni recuperación. La revisión del SQL antes
de restaurar y el ensayo aislado con comparación integral siguen siendo obligatorios.

Paquete exitoso: SQL, inventario-antes/despues, proceso.json, git-antes y manifiesto
con UTC, destino, versiones, cantidades, tamaño, hashes, resultados y advertencias.
No incluye credenciales. El manifiesto siempre inicia con recuperación no verificada.

Reverificación local, sin MariaDB:

```powershell
powershell.exe -NoProfile -File .\scripts\Certificacion\Verificar-Respaldo.ps1 -Paquete 'RUTA_DEL_PAQUETE_PROTEGIDO'
```

## Restauración de ensayo: procedimiento preparado, no ejecutado

### Lanzador de ensayo autorizado del 30/11/2026

`scripts/Certificacion/Ensayar-Recuperacion.ps1` y su soporte independiente
`RecuperacionCertificacion.php` implementan el recorrido siguiente para **este
respaldo y este hash**, sin cargar Laravel ni usar credenciales de origen:

```powershell
powershell.exe -NoProfile -File .\scripts\Certificacion\Ensayar-Recuperacion.ps1
```

No ejecutar por iniciativa propia ni reintentar una importación fallida. Cada uso
requiere autorización; no acepta destinos, SQL ni credenciales arbitrarios.
Inicializa una instancia nueva con `mariadb-install-db.exe` 10.11.19, sin `--service`
ni contraseña en argumentos; usa template propio y datadir inicialmente vacío.
Inicia `mysqld.exe --defaults-file=... --init-file=...` como proceso oculto propio,
con bind `127.0.0.1:3310`, datos/logs/tmp independientes y ACL restringida bajo
`C:\Users\Asus\KinesioSoft-Recuperacion\ensayo-UTC-GUID`.

El archivo protegido de inicio establece contraseñas nuevas y un administrador
`restorecert@127.0.0.1` exclusivo de ese proceso. El usuario administrativo y los
grants globales sólo pertenecen a la instancia descartable. Antes de escribir por
PDO se comprueban puerto, versión, datadir, server_id, pid_file, PID real, cuenta y
bind. Antes de importar se exige instancia recién inicializada sin bases ajenas,
se crea su esquema vacío y una cuenta local nueva `kscertmig@127.0.0.1` bloqueada
para login con los grants de ámbito certificación necesarios para los definidores.
No copia secretos DPAPI ni usuarios del servidor original.

La auditoría del archivo exige el hash fijado, inventario completo, definiciones
exactas, ausencia de USE/CREATE DATABASE o referencias a otros esquemas; revisa
instrucciones fuera de los DDL/triggers originales sin mostrar valores de datos.
El cliente usa opciones propias, TCP fijo, binary-mode, local-infile deshabilitado,
sin reconnect ni force. Se importa una sola vez y se rechazan errores/advertencias.
Se comparan hashes de las 65 tablas y SHOW CREATE completos, incluidos contadores,
restricciones, collations, pivotes, auditorias, marcador, migraciones y triggers.

Finalmente ejecuta SHUTDOWN sólo tras revalidar la identidad temporal y espera el
cierre del PID propio. Un cierre forzado, si fuera necesario sobre ese mismo PID,
se informa como fallo. Confirma que 3310 quedó sin listener y que servicio/PID,
configuración y listener del 3307 permanecen iguales. No conecta a ninguna base
del 3307, por lo que esta preservación acredita ausencia de acciones del ensayo y
continuidad del servicio, no una auditoría de cambios hechos por terceros.
Conserva datos/logs/informes en la carpeta privada, sin eliminaciones recursivas;
retira sólo los archivos temporales de secretos identificados. No inicia un servicio
ni modifica instalación, configuración global, `.env`, arnés o respaldo original.

Método oficial: [inicialización Windows de MariaDB](https://mariadb.com/docs/server/server-management/install-and-upgrade-mariadb/installing-mariadb/installing-system-tables-mariadb-install-db/mariadb-install-db-exe).

### Resultado del ensayo de preparación del 30/11/2026

**RECUPERACIÓN NO EJECUTADA por detención de seguridad del lanzador antes de importar.**
El respaldo sigue GENERADO y VERIFICADO; no se acredita recuperación.

- Instancia nueva: MariaDB 10.11.19, `127.0.0.1:3310`, PID **20688**, sin servicio.
- Datadir exclusivo:
  `C:\Users\Asus\KinesioSoft-Recuperacion\ensayo-20261130T165653Z-934cc014d4b442bfac917fca8cfb3bda\data`.
  Logs, temporales y configuración quedan bajo esa misma raíz privada.
- Inicializador oficial: salida **0**, stderr vacío, sin opción de servicio. El log
  registra socket en loopback/3310 y `ready for connections` a las 13:56:56 locales.
  Hay advertencias sobre entradas de hostname iniciales ignoradas por skip-name-resolve;
  no se transformaron definidores ni se restauró ningún objeto.
- El lanzador terminó con salida **1**, fase ARRANQUE y diagnóstico sanitizado
  `FALLO_RETENIDO_POR_SEGURIDAD`, antes de preparar el esquema o invocar el cliente
  de importación. **Cero intentos de restauración**; no existe importacion.json.
  No hay un código de importación ni una comparación posterior de tablas que informar.
- El código de espera usaba ReadAllText sobre el log de un escritor activo. Una
  reproducción local con archivo ficticio confirmó que esa apertura falla en Windows
  y que FileShare.ReadWrite permite leerlo. La excepción original fue sanitizada sin
  conservar su tipo, por lo que esta atribución se basa en el código y la reproducción,
  no en un detalle de excepción original registrado. Se corrigió la lectura y se
  añadió registro de tipo/HResult para futuros diagnósticos, sin ejecutar de nuevo
  el servidor. Se verificó sintaxis; esa corrección no está certificada por otro arranque.
- El finally revalidó la identidad temporal y ejecutó SHUTDOWN con la cuenta nueva
  restorecert. El log confirma cierre normal y `Shutdown complete` a las 13:56:56.
  Puerto 3310 sin listener; PID temporal cerrado. No se relanzó ni reinicializó.
- bootstrap.sql y cliente.cnf ausentes al finalizar. Se conservan datadir, logs y
  evidencia con ACL restringida; no hubo borrados recursivos ni limpieza de instancias.
- Servicio original MariaDBKinesioSoft: Running, PID **5488**, listener 127.0.0.1:3307
  y configuración sin cambios. **Cero conexiones** del ensayo al servidor original.
- Respaldo original conserva tamaño **134037 bytes** y SHA-256
  `e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd`.

Evidencia privada conservada: inicializacion.json, auditoria-sql.json,
origen-servicio-antes.json, FALLIDO.json, resultado.json y logs/server.err dentro de
la raíz del ensayo. resultado.json fue registrado a `2026-11-30T16:56:57.1859015Z`.
La ausencia de modificaciones en 3307 se sustenta en el aislamiento y continuidad
operativa observados; no se abrió una conexión para recalcular sus datos.

Quedan pendientes **todas** las comparaciones de recuperación: 65 tablas/186 filas,
62 migraciones, seis triggers/definidores, índices/FK/CHECK/collations, pivotes Spatie,
auditorias y marcador. La auditoría local del archivo sí pasó, pero no sustituye
esas comprobaciones sobre un destino restaurado. No se declara recuperación fallida
del SQL: la importación nunca comenzó.

Para continuar hace falta una autorización nueva que delimite el siguiente ensayo
y el tratamiento de esta carpeta retenida. No reutilizarla, borrarla o crear otra
instancia por iniciativa propia. No se ejecutaron GRP-02, migraciones, conciliaciones,
seeders ni pruebas funcionales y no se inició GRP-03.

### Segundo ensayo autorizado: RECUPERACIÓN VERIFICADA

El 30/11/2026 se autorizó y ejecutó un único nuevo ensayo con el lanzador ya
corregido, **sin cambios adicionales en el código**. Antes de arrancar pasaron
cuatro casos locales sobre el bloque real de lectura del log: ausencia, contenido
incompleto, escritor activo compatible y error IOException identificable. Sintaxis
PowerShell/PHP PASS. Se mantuvieron las comprobaciones de PID/listener, identidad
efectiva por PDO, plazos y cierre controlado; no se ocultaron fallos de MariaDB.

Instancia nueva: MariaDB 10.11.19, `127.0.0.1:3310`, PID **11712**, server_id
**180450136**, cuenta temporal `restorecert@127.0.0.1`. Datadir:
`C:\Users\Asus\KinesioSoft-Recuperacion\ensayo-20261130T170642Z-6c47564e5e4f4a1e99b36bc4e16fa025\data`.
Se verificaron datadir, pid_file, PID, puerto, bind y cuenta antes de crear el
esquema vacío. No se reutilizó ni modificó el datadir anterior. Inicialización
oficial sin servicio Windows: código 0 y stderr vacío; arranque disponible.

**Importación: un intento, código 0, stdout/stderr vacíos, sin force ni reconnect.**
No se transformó el SQL ni los definidores. El hash del original antes/después fue
`e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd`.

Comparación integral PASS, cero diferencias:

- 65 tablas InnoDB y **186 filas**, huellas de contenido de las 65 tablas iguales.
- SHOW CREATE de las 65 tablas coincidente: tipos, collations, índices, contadores
  AUTO_INCREMENT, **65 PK, 68 UNIQUE, 81 FK y 14 CHECK**.
- **62 migraciones**, marcador idéntico, auditorias y las cinco tablas de roles,
  permisos y asociaciones Spatie con contenido idéntico al inventario del respaldo.
- **Seis triggers**, nombres/cuerpos/definiciones iguales. Los dos del marcador
  conservan `root@localhost`; los cuatro de revisión/asistencia conservan
  `kscertmig@127.0.0.1`. Sus cuentas en la instancia temporal son propias y no copian
  secretos de origen. No se ejecutaron pruebas funcionales adicionales de triggers.
- Cero vistas, rutinas y eventos en el esquema restaurado; no hay objetos extra.

No hubo errores del servidor. Aparecieron dos advertencias de arranque sobre
entradas iniciales de hostname ignoradas por skip-name-resolve, sin impacto en la
cuenta TCP usada ni en la importación. No hubo advertencias de importación. No se
compararon archivos físicos/páginas InnoDB: se comparó estructura SQL y contenido
lógico, sin diferencias que justificar.

El proceso temporal cerró normalmente; puerto 3310 sin listener. Servicio original
MariaDBKinesioSoft Running, mismo PID 5488, configuración y listener del 3307 sin
cambios; **cero conexiones del ensayo a la instancia original**. Respaldo original
intacto y evidencia anterior conservada (hashes de sus cuatro registros/logs iguales).
bootstrap.sql y cliente.cnf retirados. Se conservan datos/logs y resultados de ambos
ensayos bajo ACL restringida, sin eliminación recursiva.

Evidencia de éxito, en la raíz del nuevo ensayo: destino-antes.json,
inicializacion.json, importacion.json, comparacion.json, resultado.json,
auditoria-sql.json y logs/server.err. resultado.json registra
`RECUPERACION_VERIFICADA` a `2026-11-30T17:06:50.2602949Z`; lanzador salida 0.
El manifiesto original del volcado conserva su estado histórico de captura; esta
certificación se documenta en la evidencia nueva, sin sobrescribir el paquete.

Sólo se actualizó este documento del repositorio. Se preservaron scripts,
`.env`, AGENTS.md, arnés, GRP-01/02, documentos anteriores, índice y stash; sin
staging, commits ni push. No se generó otro respaldo ni se ejecutaron migraciones,
conciliaciones, seeders o pruebas GRP-02. No se inicia la migración de GRP-02.

1. Autorizar e identificar una instancia descartable independiente: puerto distinto
   de 3307, datadir propio comprobado y distinto de desarrollo/certificación,
   credenciales propias, sin bases protegidas y con espacio suficiente. Inventariar
   su contenido antes de cualquier modificación. No crearla ni iniciar servicios
   automáticamente. No reutilizar cuentas de origen fuera de su alcance.
2. Verificar el paquete, hash anclado a una copia de confianza, ausencia de FALLIDO,
   inventarios y versión compatible del cliente/servidor. Mantener intacto el SQL
   original. Revisar instrucciones y comentarios ejecutables, referencias de esquema,
   dependencias, SET, FK y orden de restauración. No ejecutar directamente un archivo
   sólo porque el verificador local diga PASS.
3. Resolver explícitamente los seis triggers y sus definidores. Dos de marcador son
   `root@localhost`; cuatro son `kscertmig@127.0.0.1`. Restaurar definidores distintos
   del importador requiere privilegios adicionales (SET USER, según MariaDB).
   Ninguna cuenta actual acredita recuperación exacta; el migrador tampoco tiene
   INSERT general ni DROP. No dar permisos especiales a las cuentas de certificación.
4. Preferir una instancia vacía autorizada y una restauración exacta con identidad
   de seguridad aprobada. Si se propone adaptar definidores en una copia, obtener
   autorización previa, registrar cada objeto/cambio, hashes antes/después y efecto
   sobre permisos. No sustituir cadenas globalmente ni omitir triggers. Una adaptación
   se informa como tal; no acredita identidad de seguridad con el origen.
5. Preparar y revisar un lanzador de importación específico para ese destino, sin
   aceptar puerto 3307, con prueba positiva de datadir/identidad/aislamiento y secreto
   temporal protegido. La selección de base del cliente no es un sandbox: el SQL debe
   estar revisado para impedir selección/escritura en otros esquemas. No usar force,
   restauración encadenada, limpieza de objetos preexistentes ni reintentos.
6. Importar sólo el respaldo aprobado. Registrar salida y errores sanitizados.
   Cualquier error detiene el ensayo; inspeccionar el destino parcial sin repararlo
   ni borrar datos ajenos. No tocar la instancia de origen.
7. Comparar las tablas y cada fila mediante hashes/recuentos, SHOW CREATE, índices,
   UNIQUE, FK, CHECK, charset/collation, valores de AUTO_INCREMENT, seis triggers y
   sus contextos (definidor, SQL_MODE, charset/collation), marcador y 62 migraciones.
   Usar snapshots sin activar lógica de aplicación. Cualquier divergencia esencial
   impide declarar recuperación verificada.
8. Conservar evidencia del destino, comandos revisados, resultados, diferencias y
   aprobación. Registrar RECUPERACIÓN VERIFICADA sólo tras comparación satisfactoria.
   No migrar GRP-02 ni conciliar después por iniciativa propia.

No existe un lanzador de restauración genérico que acepte destinos arbitrarios:
falta identificar y autorizar el destino. Este documento define el procedimiento
de ensayo; no otorga autorización para escribir en ninguna instancia existente.

## Validación local y conservación de Git

```powershell
powershell.exe -NoProfile -File .\scripts\Certificacion\Probar-Procedimiento.ps1
```

Comprueba sintaxis y casos ficticios: permisos insuficientes, visibilidad filtrada,
credenciales globales rechazadas, lexer/comentarios ejecutables, preservación de
DEFINER, inventario, recuentos y referencias ajenas. No usa el arnés MariaDB ni carga
Laravel. El fixture efímero sólo contiene tres tablas ficticias y se elimina al final.

Se preservan `.env`, `AGENTS.md`, código y arnés existentes, documentos previos,
PersistenciaRevisionDeclaracionTest.php, índice y stash. Sólo se añaden los archivos
de este procedimiento y este documento; no hay staging, commits ni push.

Resultados locales definitivos: **28 comprobaciones PASS**, sintaxis de cuatro
PowerShell y dos PHP PASS, Pint acotado PASS y `git diff --check` PASS. Se ejecutó
también el nuevo lanzador con `-SoloPreflight`: confirmó destino, cuenta, herramienta,
65/62/6 y se detuvo por EVENTOS/RUTINAS no acreditados, antes de crear un paquete.
No se ejecutó el modo de generación, snapshots de filas ni verificación de un dump
real. El trayecto completo de exportación queda pendiente de validación tras resolver
la cobertura; las pruebas ficticias no lo certifican.

Rama `feature/gestion-roles-permisos`, HEAD
`c89b820f7aa916470d15855f687a547e7a49b843`; índice vacío y stash
`514c8a890a1b51caa07795ea410e724336fffdef` conservados. El manifiesto de los
1024 archivos preexistentes verificados, excluyendo archivo histórico/fuentes
protegidas no inspeccionadas e incluyendo `.env` e índice, conserva SHA-256
`3467B11F220536CF798D1EEDA0915D78541322CCFD6D41E8C70A3700A00EF9BC`.
No se atribuye una comparación global de filas a esta ejecución: el preflight sólo
leyó metadatos, marcador, migraciones y denominaciones de roles, sin escrituras SQL.


## Actualización operativa B-M.2R — 05/12/2026

La preparación vigente y la política de dos bases se documentan en [certificacion-grp-bm2r.md](certificacion-grp-bm2r.md). Este apartado conserva íntegros los resultados e instrucciones históricos anteriores como procedencia; no los reactiva. La separación de inspección administrativa/ejecutor, los ocho contratos transaccionales nuevos, los permisos pendientes y el procedimiento excepcional de recuperación sobre la misma kinesiosoftcert no autorizan operaciones persistentes. No se ejecutaron conexiones, migraciones, respaldos ni restauraciones durante B-M.2R. El arnés ordinario sigue bloqueando concurrencia, commits y DDL.
