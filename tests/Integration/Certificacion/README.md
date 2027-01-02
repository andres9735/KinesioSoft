# Certificación GRP-01…06 — B-M.3B (07/12/2026)

Bloque transaccional completado: 24 casos / 664 aserciones PASS individualmente y 24 / 664 en la puerta conjunta de procesos aislados. No son casos distintos adicionales. Se conservaron seis intentos físicos fallidos de arnés/fixtures y sus correcciones. Estado C y 199 filas preservados; AUTO_INCREMENT registrado por separado.

Resultados, fichas por variante, comandos exactos, JUnit, archivos, reservas y condiciones posteriores: [informe B-M.3B](../../../docs/operaciones/certificacion-grp-bm3b.md). No se certifican concurrencia, commits independientes, AT-10 o E2E. No se autoriza repetir corridas ni continuar B-M.3C. Mantener el selector cerrado y sus precondiciones.

<details>
<summary>Antecedente íntegro B-M.2R y anteriores; sus estados describen aquellas fechas</summary>

# Certificación GRP-01…06 — estado vigente B-M.2R (05/12/2026)

Preparación offline parcial. **Ninguna conexión MariaDB, migración, respaldo, restauración ni prueba física se ejecutó en B-M.2R.**

La especificación operativa vigente y sus bloqueos están en [B-M.2R](../../../docs/operaciones/certificacion-grp-bm2r.md). Se conservan como antecedentes [B-A](../../../docs/operaciones/certificacion-grp-ba.md) y la [matriz académica V1.1 inmutable](../../../docs/implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md).

- Destino único de certificación: TCP 127.0.0.1:3307/kinesiosoftcert. kinesiosoft_db queda excluida. No se proponen otras bases, esquemas o instancias.
- Elegir A (65/62), B (68/63) o C (68/64) explícitamente; no adoptar el estado vivo ni migrar automáticamente.
- La inspección administrativa de objetos usa kscertmig y constatación puntual vigente de eventos/rutinas. El ejecutor ordinario conserva exactamente sus grants DML y exige un sobre administrativo íntegro, vigente y de la misma etapa, antes de DPAPI/PDO.
- Selección cerrada de 46 entradas: 27 implementadas (incluye tres alias, ocho contratos nuevos) y 19 pendientes. XML y catálogo no autorizan ejecución. Los métodos pendientes siguen bloqueados.
- Nuevos contratos transaccionales MDB-02 (tres), MDB-06 (tres) y MDB-07 (dos), preparados sin ejecución física. Concurrencia, AT-10 y DDL continúan bloqueados.
- MDB-06 exige autorización adicional del único rol canónico compartido; capacidad limitada a sus pivotes de cinco permisos, exterior no confirmable y comprobación exacta tras rollback.
- MDB-08 prepara dos superadmins sintéticos y ambos órdenes, condicionado al censo efectivo; su ejecutor con commits sigue pendiente. MDB-10 requiere adaptar el universo con decisión expresa. MDB-11 observará A→B→C una vez, sin fallos DDL deliberados.
- Datos/IDs propios, guardas antes y después de callbacks, rollback y comprobación de ausencia. AUTO_INCREMENT no revierte. No se desactivan triggers ni se eliminan originales clínicos.

Validación de selección sin credenciales ni conexión (no ejecuta el caso):

~~~powershell
powershell.exe -NoProfile -File .\tests\Integration\Certificacion\Ejecutar-Certificacion.ps1 -Caso MDB-07 -Variante historia -EstadoEsquema C -ValidarOffline
~~~

No usar PHPUnit físico directo. La forma AutorizarEjecucion requiere autorización nueva, inspección administrativa/hash y ventana sin DDL. Ver parámetros y precondiciones completos en B-M.2R.

Las pruebas Unit/SQLite usan PHP sin PDO MySQL, bootstrap independiente y SQLite :memory:, sin migraciones del proyecto. Sus resultados no son certificación MariaDB. Los antecedentes siguientes no habilitan destinos, grupos ni operaciones históricas.
<details>
<summary>README histórico anterior a B-A — sólo procedencia, no instrucciones vigentes ni autorización</summary>

Las menciones siguientes a XML exclusivo GRP-01, ausencia de GRP-03…06, grupos y baseline fijo 65/62 describen el arnés anterior. El estado vigente lo definen el encabezado anterior y el documento B-M.2R.

# Certificación MariaDB — GRP-01

Arnés independiente de la suite SQLite. Preparado el 29/11/2026; su preparación no autoriza ni acredita una ejecución MariaDB.

## Ejecución posterior, con autorización independiente

Desde la raíz del proyecto, únicamente para el piloto:

```powershell
powershell.exe -NoProfile -File .\tests\Integration\Certificacion\Ejecutar-Certificacion.ps1 -Grupo Piloto
```

El grupo `Piloto` selecciona exclusivamente `test_piloto_consulta_autorizada_del_listado`. `-Grupo GRP01` selecciona los nueve casos preparados (siete métodos, dos proveedores de dos variantes). Este segundo comando tampoco está autorizado por la preparación.

No ejecutar directamente `vendor/bin/phpunit -c phpunit.cert.xml`: el bootstrap rechaza la ausencia del contexto protegido antes de descubrir las pruebas. El lanzador no acepta archivos, filtros ni argumentos PHPUnit arbitrarios. El XML sólo descubre el archivo de GRP-01 y se valida antes de inicializar el contexto.

## Identidad y credenciales

Destino único: TCP `127.0.0.1:3307/kinesiosoftcert`, MariaDB `10.11.19`, cuenta `kscertrun@127.0.0.1`, marcador `ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929`, propósito `CERTIFICACION_SINTETICA`.

El lanzador comprueba el recibo histórico de creación, la ACL de la carpeta privada e importa únicamente `kscertrun.clixml` mediante DPAPI del usuario de Windows. No usa el migrador ni busca credenciales alternativas. La contraseña viaja por stdin UTF-8, permanece en memoria y no se escribe en configuración, argumentos, logs o evidencias. Las excepciones del lanzador se sanitizan y su salida filtra cualquier aparición literal accidental del secreto.

El contexto utiliza un directorio nuevo por ejecución bajo `storage/framework/testing/certificacion-grp01/`, ignorado por Git. No carga el `.env` de desarrollo. Cache, sesiones y correo son `array`; cola simulada con `Queue::fake`, correo y notificaciones con sus fakes, HTTP sin solicitudes no simuladas, logs con `NullHandler`. Todos los discos, vistas y cachés de bootstrap quedan en el directorio exclusivo. No se modifican servicios ni variables globales del servidor.

## Preflight y límites de la conexión

Antes de registrar los providers de aplicación y de iniciar `DatabaseTransactions`, se verifica la conexión nativa con SELECT/SHOW: `DATABASE()`, puerto, versión, `USER()`, `CURRENT_USER()`, rol activo, TCP efectivo, aislamiento, InnoDB, FK/CHECK, autocommit, marcador, grants exactos, 65 tablas y las 62 migraciones locales/registradas. Un upgrade o cambio del baseline requiere revisión explícita; no se adapta automáticamente ni migra.

Sólo se admite `USAGE ON *.*` y `SELECT, INSERT, UPDATE, DELETE ON kinesiosoftcert.*`, sin roles, DDL, delegación ni patrones de esquema. No se prueban privilegios escribiendo ni intentando leer desarrollo. Las consultas a `information_schema` del preflight se restringen a certificación.

El manager sólo entrega `cert`; bloquea conexiones dinámicas, secundarias, reconexiones y sustitución de PDO. Cada consulta Laravel vuelve a comprobar configuración e identidad. Una lista conservadora admite SELECT y DML limitado a `users`, `roles`, `permissions`, sus tres pivotes y `auditorias`. Bloquea DDL, SQL múltiple, comentarios, comandos de sesión/transacción por SQL, otros esquemas, escrituras sobre marcador/migraciones y UPDATE/DELETE sin WHERE. No hay reconstrucción ni limpieza global.

Esta protección está diseñada para los recorridos ORM revisados de GRP-01; no es un sandbox para PHP hostil. No incorporar código con `new PDO`, escrituras mediante PDO crudo, `DB::build`, otro proceso o worker. El PDO crudo dentro del arnés sólo hace comprobaciones de lectura y el rollback de emergencia.

## Fixtures, transacción y preservación

Cada caso abre una transacción exterior en `cert`. Eloquent, Spatie y `AuditoriaService` resuelven ese mismo PDO. No se utilizan los traits de migración/truncamiento. Los commits exteriores y reemplazar la transacción están prohibidos; las Actions pueden usar transacciones anidadas sin confirmar el exterior.

Los fixtures usan nombres aleatorios por caso y correos `example.invalid`. Los roles canónicos y permisos clínicos existentes se reutilizan sin modificarlos; sólo se crean los ausentes, dentro de la transacción. Los demás roles, permisos, usuarios y asociaciones son propios del caso. No se emplean `User::all()`, `Permission::all()`, inventarios de filas históricas ni cantidades globales para las aserciones funcionales.

La caché Spatie se vacía antes/después. `DatabaseTransactions` revierte al finalizar incluso cuando falla el test. Un finally adicional revierte cualquier transacción que siga pendiente. Tras el rollback se comprueba, por los IDs creados por ese caso, que no sobreviven sus fixtures ni asociaciones. Estas comprobaciones no sustituyen una comparación exhaustiva de cada fila histórica; la preservación depende de mantener toda escritura dentro del único PDO transaccional.

El piloto crea un usuario administrativo sintético, el rol `administrador` si falta, un rol personalizado y la asignación del usuario a su rol canónico. Realiza consultas HTTP de listado y verificaciones de asociaciones. Al terminar revierte esos INSERT; no necesita UPDATE, DELETE ni auditoría funcional.

La suite completa agrega permisos, usuarios, asignaciones directas/heredadas, un UPDATE del estado de un usuario propio y una auditoría sintética mediante el servicio existente. Todo pertenece a la misma transacción. El error de listado se simula con `beforeExecuting` sobre su SELECT COUNT y una `QueryException`; nunca renombra ni altera tablas.

**El rollback no restaura los contadores AUTO_INCREMENT ni los efectos externos.** Puede dejar huecos en las secuencias aunque ninguna fila persista. La ejecución posterior debe autorizar estos efectos. No reiniciar secuencias para disimularlos. DDL, migraciones, commits reales y concurrencia requieren un entorno descartable y una autorización distinta; la transacción principal no protege otra conexión o proceso.

## Verificación sin MariaDB

`tests/Unit/Certificacion/GuardasCertificacionTest.php` valida los destinos, identidades, grants y SQL rechazados sin conectarse. Las pruebas de la conexión usan únicamente SQLite en memoria para comprobar bloqueo de commits/DDL, transacciones anidadas y rollback. La suite SQLite original permanece intacta.

Durante la preparación sólo se permite sintaxis, validación XML/PowerShell, Pint y estas pruebas unitarias/SQLite con PDO MySQL deshabilitado. No ejecutar el lanzador, siquiera como supuesto preflight: su finalidad es iniciar la suite con escritura una vez autorizada.

## GRP-02 preparado, sin ejecución MariaDB

`CrearRolesMariaDbTest.php` prepara siete variantes: alta por cada perfil administrativo, identidad/reserva/comprobante/auditoría/repetición, revisión sin creación y rechazo de tres identidades incompatibles, contexto obsoleto/alterado y reserva histórica, y rollback ante fallo obligatorio de auditoría. Reutiliza la clase base y su PDO exterior. Los IDs de los roles, reservas, comprobantes UUID y auditorías propios se verifican después del rollback. Las comparaciones globales independientes antes/después siguen siendo necesarias en la futura ejecución autorizada.

El archivo **no está descubierto por `phpunit.cert.xml`**. No hay grupo GRP02 en el lanzador. Se conserva el bloqueo de PHPUnit directo. No intentar ejecutarlo con comandos alternativos. La autorización actual se limita a prepararlo.

Las guardas incorporan tres plantillas exactas, con parámetros vinculados: INSERT de reserva, INSERT de comprobante y UPDATE de la revisión de la fila 1. No permiten modificar/borrar reservas o comprobantes ni cambiar la fase. Se comprueban normalización, versión, identidad, huella y estructura del resultado. Las fechas aceptan tanto el DateTime original de Laravel como su representación vinculada. `GuardasGrp02Test` comprueba también el SQL real del Query Builder sin enviarlo a MariaDB. El perfil ordinario y las 121 pruebas anteriores se conservan.

### Esquema, conciliación y activación pendientes

La migración aditiva `2026_11_30_000001_add_role_identity_and_name_reservations.php` conserva IDs y pivotes, añade `roles.canonical_code` UNIQUE nullable y `deleted_at`, alinea `roles.name` a `utf8mb4_bin` en MariaDB y crea:

- `role_name_reservations`: FK RESTRICT a roles, denominación, clave VARBINARY(1600) UNIQUE completa, versión y fecha. No se emplea un hash como equivalencia.
- `role_module_state`: fila 1 protegida por CHECK, fase y revisión no negativa. La migración no inicializa datos.
- `role_operation_receipts`: UUID único, actor FK RESTRICT, operación, huella, resultado y auditoría FK RESTRICT.

Normalizador v1: NFC y recorte exterior Unicode para presentación; case folding Unicode, NFD, retirada de marcas y NFC para equivalencia. Conserva signos y espacios interiores. Máximo técnico 100 caracteres visibles y 1600 bytes de clave; rechaza controles y exceso, sin truncar. Se reservan códigos canónicos y la denominación oficial superadministrador. Requiere intl/mbstring. La clave única de 1600 bytes está por debajo de los 3072 bytes habituales de InnoDB; se debe confirmar el formato efectivo de las tablas y límites durante la revisión física.

Procedimiento posterior **no ejecutado**:

1. Revisar backup, versión, tablas, índices, FKs, collation y grants efectivos, sin asumir que el baseline histórico siga vigente. No usar desarrollo como banco de pruebas.
2. Revisar el SQL y los requisitos de ALTER/CREATE/INDEX/REFERENCES del migrador. `kscertmig` tenía DDL limitado y no DML general: no se certificaron ahora sus privilegios y no se asume que pueda ejecutar todos los ALTER. La migración sólo prepara estructura; la conciliación DML es una operación separada. MariaDB puede confirmar DDL por etapas: ante un fallo inspeccionar el estado, sin repetir ni reparar automáticamente. `down()` se bloquea para no destruir reservas históricas.
3. Autorizar separadamente la actualización de `kinesiosoftcert`, ejecutar sólo la migración aprobada y verificar estructura e integridad. No reconstruir ni migrar automáticamente otros pendientes.
4. Conciliar el inventario e historial recuperable por ID. Deben existir los cuatro canónicos inequívocos; una ausencia o colisión exige decisión explícita, sin seeders automáticos. No se inventan antecedentes desconocidos. Tras aprobación, `roles:preparar-identidades --historial-conciliado` admite opcionalmente `--historial=ruta.json` (objeto de ID estable a lista de denominaciones históricas). La operación transaccional identifica canónicos sin cambiar IDs, reserva nombres y avanza revisión sólo si cambia algo; repetir es idempotente. No toca usuarios, membresías ni permisos y **no ejecuta AT-10**.
5. Verificar la preparación y actualizar bajo otra autorización el baseline exacto del preflight y la selección cerrada XML/lanzador para GRP02 con stop-on-defect. **No se cambiaron las 65 tablas / 62 migraciones exigidas por el preflight actual.** La nueva migración local ya hace que el control de igualdad de migraciones impida reutilizar inadvertidamente el baseline anterior: requiere revisión deliberada, incluso para volver a certificar GRP01.
6. Autorizar la ejecución focalizada una sola vez, con fixtures propios, snapshots de lectura antes/después y rollback individual. Sólo se acepta el avance previsto de AUTO_INCREMENT como efecto persistente en la base.
7. Certificar separadamente carreras por nombre equivalente, repetición simultánea y revocación frente a confirmación con procesos/commits independientes en un entorno descartable autorizado. SQLite no certifica bloqueos físicos, REPEATABLE READ, deadlocks ni DDL MariaDB. Completar después la aceptación manual en un esquema actualizado.

### Compatibilidad operativa

GRP-01 y Gestión de Usuarios usan el modelo propio compatible con Spatie sin exigir columnas nuevas en esquemas antiguos. El alcance de vigencia comprueba las columnas de roles sin almacenar una decisión entre conexiones. GRP02 exige estructuras y preparación; no se degrada a una creación sin reservas. La conciliación se hace antes de la entrada en servicio y cualquier rol pendiente de reservas detiene nuevas creaciones.

La cuenta histórica con administrador + superadmin no se regulariza: conserva la excepción de consulta de GRP01 y se rechaza para crear. Las revisiones cifradas vinculan actor, sesión, propuesta exacta, UUID y revisión global; duran 15 minutos. Una repetición reconocida revalida primero autoridad y recupera el comprobante antes de exigir una nueva revisión vigente. No repite auditoría. El cambio y su auditoría se confirman juntos; la invalidación posterior de caché no repite la modificación si falla.

La incorporación de POST /roles actualiza exclusivamente la antigua expectativa SQLite de que esa ruta no existiera: ahora se comprueba el rechazo de la creación directa sin revisión. Se conservan los bloqueos de renombrado, baja y edición del catálogo. No se implementaron GRP03–06 ni la transición clínica.

</details>

</details>
