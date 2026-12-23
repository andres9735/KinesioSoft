# Relevamiento y prototipos del listado y del detalle de roles

**Estado** Diseño aprobado y adaptado en Blade. **Alcance** GRP-01, UX-01 y el detalle de UX-02. El prototipo es un archivo HTML autónomo con datos ficticios. Abrilo directamente desde el sistema de archivos.

[Abrir los prototipos navegables](prototipo-listado-detalle.html)

## Relevamiento

| Pantalla | Observación de las capturas y de Blade | Decisión del prototipo |
| --- | --- | --- |
| Listado | Las dos acciones del encabezado tienen el mismo peso. Los filtros ocupan una tarjeta amplia y la explicación de protección se repite en la tabla. | Alta como acción principal, catálogo como acción secundaria y filtros compactos. La denominación y el tipo se leen juntos. La protección tiene una etiqueta textual y una explicación compartida. |
| Detalle | El encabezado, los enlaces de regreso y las acciones del rol están separados. Las protecciones y la procedencia de permisos se explican en distintos bloques. | El encabezado reúne denominación, tipo, condición y acciones disponibles. Los permisos aparecen primero y distinguen obligatorios de adicionales. Los usuarios visibles y las denominaciones reservadas tienen secciones propias. En móvil se apilan. |
| Estados y navegación | La consulta real conserva los filtros y la página al regresar. Los permisos o usuarios visibles pueden estar vacíos. La protección y la procedencia deben poder leerse sin depender del color. | Se mantiene el contexto al volver, con foco en el enlace del rol cuando sigue disponible. Los vacíos tienen mensajes distintos. Hay estados de consulta no disponible, de rol no disponible y de obligatoriedad clínica pendiente para revisar el contenido. |

La apariencia toma como referencia las capturas del usuario y el patrón de encabezados, formularios y tarjetas de KinesioSoft. Las referencias funcionales de GRP-01 se leen con DT-01, DT-02 y DT-03. [Diseño UX, UX-01 y UX-02](../../referencias/roles-permisos/KinesioSoft_Diseno_UX_Consolidado_UX01-UX07.md) · [Diseño técnico, DT-01 a DT-03](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md) · [Listado actual](../../../resources/views/roles/index.blade.php) · [Detalle actual](../../../resources/views/roles/show.blade.php) · [Consulta y alcance de los datos](../../../app/Services/RolesPermisos/ConsultarRolesService.php)

## Contratos que guían el diseño

- El recuento y la lista de usuarios corresponden al ámbito de consulta. Un cero indica que el actor ve cero asignaciones. La cuenta propia se presenta en modo consulta. [DT-01](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md#dt-01--ámbito-de-consulta-aprobado)
- Los cuatro roles canónicos conservan su denominación y protección. El rol personalizado ordinario muestra las acciones contextuales y la condición de baja sin asignaciones, incluidas las inactivas. Las denominaciones históricas se conservan como información de la identidad. [DT-02 y DT-03](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md#dt-02--denominaciones-históricas-aprobadas) · [Policy del rol](../../../app/Policies/RolPolicy.php)
- Los tres permisos clínicos obligatorios son exclusivos de `kinesiologo` y conservan su procedencia. Las concesiones directas provisionales quedan fuera de las asociaciones del rol. El texto informa las condiciones asistenciales junto a los permisos clínicos. [UX-02](../../referencias/roles-permisos/KinesioSoft_Diseno_UX_Consolidado_UX01-UX07.md)
- Alta, catálogo, renombrado, baja y configuración aparecen donde corresponde. En el prototipo abren una indicación de alcance. La autorización efectiva y las escrituras corresponden al servidor y quedan para una intervención posterior sobre Laravel.

## Matriz de revisión del prototipo

| ID y fuente | Dado / Cuando / Entonces | Aserción observable | Riesgo o dependencia | Evidencia prevista |
| --- | --- | --- | --- | --- |
| UX-01/P1 · CA-GRP-01-01/06 | Dados roles canónicos y personalizados, al abrir el listado se distinguen por clasificación, protección y alcance. | Etiquetas textuales, recuento de usuarios visibles y acceso explícito al detalle. | Interpretar el cero dentro del ámbito de consulta. | [Listado base](prototipo-listado-detalle.html) |
| UX-01/P2 · UX-01 | Dados filtros activos, al abrir un detalle y volver se recuperan su búsqueda, tipo y página. | Las entradas conservan sus valores. Limpiar filtros muestra el conjunto completo. El foco vuelve al enlace del rol cuando está disponible. | Coherencia de navegación y uso con teclado. | [Resultados en página 2](prototipo-listado-detalle.html#rol=210&tipo=personalizado&page=2&demo=volumen) |
| UX-01/P3 · UX-01 | Dada una consulta vacía o fallida, se muestra el estado que corresponde. | Se distingue entre cero coincidencias, ausencia de roles personalizados y falla de consulta. Una falla ofrece reintento y oculta resultados. | Un error de consulta puede confundirse con un catálogo vacío. | [Sin coincidencias](prototipo-listado-detalle.html#buscar=inexistente) · [Sin personalizados](prototipo-listado-detalle.html#tipo=personalizado&demo=solo-canonicos) · [Falla de consulta](prototipo-listado-detalle.html#demo=error) |
| UX-02/P1 · CA-GRP-01-02/03 | Dados los detalles de administrador, kinesiólogo y un personalizado, al consultarlos se entienden permisos, procedencia y restricciones. | Vacío explícito para administrador. Tres obligatorios diferenciados de adicionales para kinesiólogo. Los permisos de Catálogos muestran su dependencia cuando corresponde. | Distinguir asociación de una autorización asistencial concreta. | [Administrador](prototipo-listado-detalle.html#rol=1) · [Kinesiólogo](prototipo-listado-detalle.html#rol=2) · [Personalizado](prototipo-listado-detalle.html#rol=101) |
| UX-02/P2 · CA-GRP-01-05/06 | Dado un rol protegido, sin usuarios visibles, retirado o fuera de ámbito, al abrir el detalle se muestra la información pertinente. | En canónicos se omiten renombrado y baja. Cero usuarios visibles se explica por ámbito. Un rol no disponible permite volver al listado sin exponer datos. | Visibilidad de cuentas privilegiadas y acciones de gestión. | [Cero usuarios visibles](prototipo-listado-detalle.html#rol=4) · [No disponible](prototipo-listado-detalle.html#rol=999) |
| UX-02/P3 · UX-02 / AT-10 | Dado un ejemplo previo a AT-10, al consultar el rol clínico la herencia pendiente se muestra como tal. | Las tres definiciones se identifican como pendientes y el recuento no suma concesiones directas. | Una definición registrada no equivale a una asociación vigente. | [Ejemplo provisional](prototipo-listado-detalle.html#rol=2&demo=previo-at10) |
| UX-01/P4 · UX-01 y UX-02 | Dadas pantallas anchas y angostas, al navegar con teclado se mantienen las operaciones de consulta. | Etiquetas, encabezados, foco visible y acciones con nombres accesibles. Tabla en escritorio, filas en tarjetas y secciones del detalle apiladas en móvil. | Cumplimiento completo de accesibilidad sujeto a revisión humana. | Inspección del HTML y revisión visual pendiente. |

Los datos, estados de error y acciones mostrados pertenecen al prototipo. La matriz sirve como referencia para la adaptación de Blade. El usuario aprobó visualmente el prototipo antes de autorizar su implementación.

## Verificación

La revisión offline con `node -` pasó ocho escenarios sobre la navegación, los filtros, las paginaciones, los estados vacíos y de error, las protecciones y los permisos del prototipo. La ejecución usó un doble del DOM. También se verificaron los 21 enlaces locales, el formato UTF-8 y `git diff --check`. El navegador integrado bloqueó el esquema `file:`, por lo que la revisión visual en un navegador queda pendiente. El bloque se limitó a los dos archivos del prototipo y su relevamiento, en `feature/gestion-roles-permisos`, con HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`.

## Adaptación a Blade y verificación

**Diseño** Aprobado por el usuario en Chrome el 13/12/2026. **Implementación** Listado y detalle adaptados en Blade. Revisión visual del Blade integrado pendiente.

- El listado conserva los filtros GET, la paginación y los estados de consulta. El enlace al detalle lleva el contexto del listado y el regreso apunta al enlace del rol por su identificador. [Listado Blade](../../../resources/views/roles/index.blade.php)
- El detalle reúne identidad, protección y acciones. Los permisos clínicos obligatorios, los adicionales de Catálogos y las asociaciones sin clasificación se presentan por separado. Se conservan los avisos sobre definiciones ausentes, herencia pendiente y concesiones directas. La lista de usuarios usa el ámbito aplicado por el servidor. [Detalle Blade](../../../resources/views/roles/show.blade.php)
- Se contrastaron por SHA-256 las rutas, el controlador, el servicio de consulta, la Policy, los componentes compartidos y la matriz académica.

| Cobertura | Método | Resultado |
| --- | --- | --- |
| UX-01/P1–P4 y UX-02/P1–P3 | `ConsultarRolesTest.php`, con comprobaciones de retorno con filtros, página y ancla, y separación de obligatorios, adicionales e incidencias. Las comprobaciones de interacción visual siguen pendientes. | **32 casos, 221 aserciones PASS**. [JUnit de consulta](C:/Users/Asus/AppData/Local/Temp/ksgrp-blade-1797195287992-7a51f23c-php-final/consultar-roles.xml) |
| Regresión de acciones y protecciones | `GestionRolesPermisosTest.php`, sólo canónicos protegidos, permisos adicionales de kinesiólogo y configuración protegida. | **8 casos, 106 aserciones PASS**. [JUnit de regresión](C:/Users/Asus/AppData/Local/Temp/ksgrp-blade-1797195287992-7a51f23c-php-final/gestion-focalizada.xml) |
| Sintaxis, formato y compilación | `php -l` y Pint sobre la prueba modificada, `git diff --check` y build Vite con salida temporal. | **PASS**. CSS responsive y estilos de foco presentes en la compilación. Vite informó que la base local de Browserslist está desactualizada. |

PHP 8.2.12 con `-n`, PDO SQLite como único driver, `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`. El almacenamiento, las vistas compiladas y las cachés del ensayo quedaron en carpetas temporales. La primera corrida se detuvo al iniciar Laravel por el formato de las rutas de caché en Windows. Se corrigieron para la corrida definitiva.

La evidencia cubre HTTP en SQLite y compilación local. Las bases permanentes quedaron fuera del ensayo y MDB-11 sigue pendiente. Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice y stash preservados.
