# CRUD de permisos en Gestión de Roles y Permisos

**15/12/2026 · Implementado y verificado offline.** La aprobación del prototipo y del plan amplía el alcance anterior de D-01.2 y D-04.2 para definiciones administrables vinculadas a funciones implementadas. GRP-04 conserva su función de asignar y revocar permisos desde el rol. Se mantienen DT-03, la autorización vigente de AT-09 y la exclusividad de los tres permisos clínicos. [Prototipo aprobado](prototipo-crud-permisos.html) · [Diseño técnico de referencia](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md)

## Alcance implementado

- `/permisos` permite filtrar por nombre o código, estado y tipo. El alta pide nombre visible, descripción y **Qué habilita**. Administrador y superadministrador activos y verificados pueden operar sobre definiciones administrables. La revisión se calcula en el servidor. Blade presenta el modal y SweetAlert2 comunica el resultado. [Controlador HTTP](../../../app/Http/Controllers/GestionPermisoController.php) · [Formulario y revisión](../../../resources/views/roles/permiso-formulario.blade.php)
- El selector ofrece consulta y gestión de Colegios emisores, Especialidades de Kinesiología y Técnicas terapéuticas. El middleware, las Policies y la entrada a Catálogos aplican el ámbito. Gestionar requiere consulta compatible. Dejar de ofrecer una opción en el alta conserva la definición vigente y sus asociaciones mientras la función siga disponible. [Catálogo funcional](../../../app/Services/RolesPermisos/CatalogoPermisosFuncionales.php) · [Resolvedor](../../../app/Services/RolesPermisos/ResolverPermisosEfectivos.php)
- La migración agrega cuatro campos a `permissions` y un índice para buscar funciones vigentes. Los IDs, códigos, pivotes y cinco definiciones del sistema se conservan. El alta queda sin roles. La edición solo cambia nombre visible y descripción. La baja lógica requiere cero roles vigentes, incluye el caso de roles vacíos o con usuarios inactivos y conserva código y asociaciones históricas. [Migración](../../../database/migrations/2026_12_15_000001_add_managed_permission_definitions.php) · [Action](../../../app/Actions/RolesPermisos/GestionarDefinicionPermisoAction.php)
- El contexto de revisión se vincula al actor y a la sesión. La confirmación relee bajo el mutex de GRP y guarda la definición, auditoría, comprobante y revisión en una transacción. Al repetir la misma confirmación se devuelve el comprobante existente. El guardado evita el hook inmediato de Spatie y usa la invalidación `afterCommit` existente. [Confirmación compartida](../../../app/Services/RolesPermisos/ConfirmarGestionRolesService.php)

## Matriz ejecutada y reservas

El archivo [CrudPermisosTest.php](../../../tests/Feature/RolesPermisos/CrudPermisosTest.php) identifica cada método por el número de la matriz aprobada.

| ID | Fuente | Dado, cuando y entonces | Tipo | Aserción y riesgo | Resultado |
| --- | --- | --- | --- | --- | --- |
| CRUD-P01 | Prototipo, AT-03, CA-GRP-T-01 | Dada una cuenta, al consultar, revisar o confirmar se exige autoridad vigente. Si pierde actividad entre revisión y confirmación, se rechaza la escritura. | Feature | Acceso administrativo, rechazo por ruta directa y cero efectos del intento. | PASS |
| CRUD-P02 | Prototipo, UX común | Dado un catálogo mixto, al filtrar y consultar se distinguen alcance, tipo y vigencia. | Feature | Estado y filtros, protección y respuesta privada. | PASS |
| CRUD-P03 | Prototipo, D-04.1 | Dada una función ofrecida, al revisar y confirmar se crea una definición sin roles. Las opciones ajenas o duplicadas se rechazan. | Feature | HTTP, escape de etiquetas, fila `web` y pivotes vacíos. | PASS |
| CRUD-P04 | Prototipo, AT-08 | Dado un permiso en uso, al editar sus textos se mantiene el acceso. Si los textos son idénticos, la revisión global permanece. | Feature | ID, código, función, pivote, autorización real y auditoría sin duplicados. | PASS |
| CRUD-P05 | AT-04 y CA-GRP-T-08 | Dadas las cinco definiciones protegidas, al intentar editar o retirar se rechaza la operación. | Feature | Protección por rutas directas, auditoría de rechazos y comprobantes sin cambios. | PASS |
| CRUD-P06 | Prototipo, AT-09 | Dado un permiso con roles vigentes, se bloquea la baja. Con asociaciones exclusivamente históricas se permite y se conserva la historia. | Feature | Conflicto sobrevenido, roles sin usuarios activos, pivote histórico y código reservado. | PASS |
| CRUD-P07 | Decisión sobre «Qué habilita» | Dada una opción excluida del alta, el permiso ya existente sigue vigente mientras se soporta su función. | Feature | Alta manipulada rechazada, detalle y edición accesibles, pivote y autorización HTTP conservados. | PASS |
| CRUD-P08 | AT-04, DT-03, CA-GRP-04-03/05/06 | Dado un rol compatible, al configurar sus permisos se conserva la herencia por rol único y se rechazan asignaciones protegidas. | Feature | Configuración real, consulta efectiva, rol propio y permisos clínicos obligatorios. | PASS |
| CRUD-P09 | D-04.4, AT-09 | Dadas concesiones acotadas, al consultar y gestionar se autoriza el ámbito correspondiente. Una consulta general satisface la dependencia de una gestión acotada. | Feature, tres datos | Rutas reales, alta, detalle e inactivación, cruces de ámbito rechazados y persistencia. | PASS |
| CRUD-P10 | AT-08/09, CA-GRP-T-05/06 | Dadas confirmaciones repetidas, vencidas o alteradas, y fallos de auditoría o caché, el servidor conserva el resultado transaccional correcto. | Feature | Idempotencia, vencimiento, rollback, fallo posterior al commit y rechazo de delegación retirada. | PASS |
| CRUD-P11 | AT-09, metodología Fase 5 | Dadas conexiones independientes, una doble alta o una baja frente a una asignación debe serializarse por el mutex. | MariaDB descartable | Espera, commits, unicidad vigente e integridad física. | PASS. Doble alta, asignación primero y baja primero conformes. [Evidencia física](crud-permisos-concurrencia-p11.md). |
| CRUD-P12 | Prototipo, UX común | Dada una operación revisada, al volver, confirmar o recibir un rechazo el modal conserva el contexto y devuelve el foco. | Aceptación humana | Catálogo, alta, edición, rechazo de revisión obsoleta y baja permitida o bloqueada. Revisión visual y por teclado en Chrome, escritorio y móvil a 390 px. | **PASS confirmado por el usuario el 18/12/2026.** [Cierre de Fase 6](../../operaciones/cierre-grp-at10-desarrollo.md#cierre-de-fase-6--18122026) |

## Evidencia

| Verificación | Resultado |
| --- | --- |
| PHPUnit 11.5.55, PHP 8.2.12, CRUD-P01 a CRUD-P10 | **13 pruebas, 377 aserciones, PASS**. JUnit local en `%TEMP%/kinesiosoft-crud-permisos-bbb2c10edf5646878a377a9dfe633289/crud.xml`. |
| Regresión focalizada GRP | **247 pruebas, 1.447 aserciones, PASS**. JUnit local en `%TEMP%/kinesiosoft-crud-permisos-0c72ae26548143b7b411fc81bb766c96/regresion.xml`. La prueba histórica del POST directo a `/permisos` ahora verifica el rechazo 422 sin contexto y la ausencia de escrituras, ya que la ruta forma parte del CRUD aprobado. |
| Interacción JavaScript | **2 comprobaciones PASS** con dobles del DOM. Se verificaron apertura, foco, retorno al disparador y texto del aviso SweetAlert2. |
| Formato y frontend | Sintaxis PHP, Pint acotado, `git diff --check` y Vite 7.3.1 PASS. Build en salida temporal, 99 módulos transformados. Browserslist informó una advertencia por antigüedad de sus datos. |

Para reproducir PHPUnit se usó `php -n` con `extension_dir=C:\xampp\php\ext` y las extensiones `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo` e `intl`. Se exigió que `PDO::getAvailableDrivers()` devolviera exclusivamente `['sqlite']`. La configuración de prueba usó `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, URL de BD vacía, caché y sesión en memoria, correo aislado, clave de prueba y rutas temporales para cachés de configuración, rutas, eventos y vistas. Se ejecutó `vendor/bin/phpunit` sobre `CrudPermisosTest.php` y, en una invocación aparte, sobre `ConsultarRolesTest.php`, `GestionRolesPermisosTest.php`, `CrearRolPersonalizadoTest.php` y `TransicionPermisosClinicosTest.php`, todos bajo `tests/Feature/RolesPermisos`. El build usó `node node_modules/vite/bin/vite.js build --configLoader runner --outDir <destino temporal>`.

## Aplicación en desarrollo · 15/12/2026

**PASS.** Se confirmó el destino `127.0.0.1:3307/kinesiosoft_db` en MariaDB 10.11.19. `migrate:status` identificó una única migración pendiente y `migrate --pretend --path` devolvió los cinco `ALTER TABLE permissions` previstos. La lectura previa se cerró sin commits.

Se ejecutó mediante Artisan `migrate --path=database/migrations/2026_12_15_000001_add_managed_permission_definitions.php` con `kinesiosoft_migrador@127.0.0.1`, conexión 7249. La migración quedó registrada en el lote 32 y el total pasó de 64 a 65. La versión aplicada tiene SHA-256 `d250904408ef4f13500fe1f52592e6cf0efde46553cfaf6f0ca55171697d8a3a`.

La verificación de solo lectura con `kinesiosoft_app@127.0.0.1`, conexión 7252, confirmó las cuatro columnas anulables, el índice `permissions_capability_state_index` y los cinco permisos originales con sus nuevos campos en `NULL`. Se conservaron los tres vínculos con el rol `kinesiologo`, los índices anteriores, las cero concesiones directas y `herencia_activa`, revisión 3. Los valores previos de los permisos y el conjunto de vínculos se compararon antes y después de aplicar.

El respaldo previo de revisión 3 conservó el SHA-256 `60f9bdc550b4666f2047bc4294d6d47db14f52decb503d26a28a67de863d262f`. Su restauración de ensayo se difirió por decisión del usuario.

La verificación offline se ejecutó en SQLite en memoria. El [resultado físico PASS de P11](crud-permisos-concurrencia-p11.md) se registra por separado. Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, con los cambios locales, el índice y el stash preservados.

## Aceptación de Fase 6 · 18/12/2026

**PASS.** El usuario confirmó CRUD-P12 en una copia aislada de `herencia_activa`. La Fase 6 queda cerrada con los resultados E2E y la aceptación humana documentados. MDB-11 conserva su reserva de certificación de DDL. [Cierre de Fase 6](../../operaciones/cierre-grp-at10-desarrollo.md#cierre-de-fase-6--18122026)

## Pruebas unitarias PHP del CRUD · 21/12/2026

La matriz complementaria aprobada pasó con **7 pruebas, 139 aserciones, 0 fallos, 0 errores y 0 omisiones** en PHPUnit 11.5.55 y PHP 8.2.12. La comprobación en el mismo proceso confirmó `PDO::getAvailableDrivers() === []`. Se usaron modelos con atributos en memoria y el validador aislado. [JUnit](C:/Users/Asus/AppData/Local/Temp/ksgrp-crud-unitarias-a59ad6d271204b79ab7f42b75769f3c2/junit.xml)

| ID | Criterio unitario | Aserciones y evidencia |
| --- | --- | --- |
| CRUD-U01 | Seis funciones aprobadas de alta. Una clave vacía, de ámbito ajeno o con una acción desconocida se rechaza. | **13 PASS** · [Catálogo](../../../tests/Unit/Services/RolesPermisos/CatalogoPermisosFuncionalesTest.php#L26) |
| CRUD-U02 | Definiciones vigentes, retiradas e inconsistentes. Incluye código histórico con sufijo, guard ajeno y metadatos ausentes. | **35 PASS** · [Definición](../../../tests/Unit/Services/RolesPermisos/CatalogoPermisosFuncionalesTest.php#L51) |
| CRUD-U03 | Excluir una opción del alta conserva la función, el ámbito y la delegación del permiso vigente. | **5 PASS** · [Disponibilidad para alta](../../../tests/Unit/Services/RolesPermisos/CatalogoPermisosFuncionalesTest.php#L84) |
| CRUD-U04 | Compatibilidad por rol y clasificación de las definiciones clínicas, ordinarias, retiradas y desconocidas. | **56 PASS** · [Compatibilidad](../../../tests/Unit/Services/RolesPermisos/CatalogoPermisosFuncionalesTest.php#L107) |
| CRUD-U05 | Campos requeridos, tipos y límites de longitud de la revisión de alta. | **11 PASS** · [Alta](../../../tests/Unit/Http/Requests/GestionPermisoRequestTest.php#L17) |
| CRUD-U06 | La revisión de edición valida nombre y descripción. La revisión de baja carece de campos editables. | **4 PASS** · [Edición y baja](../../../tests/Unit/Http/Requests/GestionPermisoRequestTest.php#L39) |
| CRUD-U07 | Las tres confirmaciones exigen sólo el contexto de texto y aplican el máximo de 8192 caracteres. | **15 PASS** · [Confirmación](../../../tests/Unit/Http/Requests/GestionPermisoRequestTest.php#L52) |

El siguiente comando reproduce la corrida desde la raíz del repositorio y guarda el JUnit en una ruta temporal.

```powershell
$verificarPdo = 'if (PDO::getAvailableDrivers() !== []) { exit(2); } require "vendor/phpunit/phpunit/phpunit";'
$junit = Join-Path ([IO.Path]::GetTempPath()) ('ksgrp-crud-unitarias-' + [Guid]::NewGuid().ToString('N') + '.xml')
& 'C:/xampp/php/php.exe' -n -d 'extension_dir=C:/xampp/php/ext' -d extension=mbstring -r $verificarPdo -- --no-configuration --bootstrap vendor/autoload.php --do-not-cache-result --log-junit $junit tests/Unit/Services/RolesPermisos/CatalogoPermisosFuncionalesTest.php tests/Unit/Http/Requests/GestionPermisoRequestTest.php
```

La salida final fue **0**. SHA-256 del JUnit `ffba050c0ae1a5907bde5d21969e79730b23c2bb7e13a0d7134715059159e3d5`. La primera corrida dejó dos errores de inicialización de fixtures de Spatie. Se corrigió la construcción de los modelos dentro de la prueba y se conservó ese JUnit. Pasaron sintaxis PHP, Pint acotado y `git diff --check`. Las pruebas de integración, MariaDB y E2E conservan su evidencia anterior. El código funcional y las bases permanentes quedaron fuera de la intervención. [JUnit del primer intento](C:/Users/Asus/AppData/Local/Temp/ksgrp-crud-unitarias-86e13c7304634cb1bfb25c57256fb87a/junit.xml)
