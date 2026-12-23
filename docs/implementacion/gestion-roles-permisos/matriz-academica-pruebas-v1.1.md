# Matriz académica de pruebas GRP V1.1

- **Documento:** Matriz académica de pruebas GRP V1.1.
- **Fecha de origen:** 04/12/2026.
- **Origen:** auditoría y planificación de Fase 3.
- **Estado:** especificación base aprobada para regularización local; certificaciones pendientes.
- **Referencia Git al elaborarse:** rama `feature/gestion-roles-permisos`; HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, con cambios locales preexistentes.
- **Aclaración:** los PASS históricos no equivalen a nuevas ejecuciones ni a certificación MariaDB.

Se conserva íntegro a continuación el informe original de Fase 3, incluidos sus estados y decisiones al elaborarse. La autorización actual se limita a su incorporación documental y no autoriza iniciar B-L ni ejecutar pruebas.

## A. Resumen ejecutivo

**La matriz académica queda preparada para revisión.** No se modificaron archivos ni se ejecutaron pruebas, builds, servicios o conexiones a bases de datos.

La comprobación del código y del JUnit permite corregir una premisa del pedido:

| Archivo principal | Métodos distintos | Casos ejecutados, incluidos datasets | Aserciones históricas |
|---|---:|---:|---:|
| `ConsultarRolesTest.php` | 27 | 29 | 190 |
| `CrearRolPersonalizadoTest.php` | 25 | 41 | 248 |
| `GestionRolesPermisosTest.php` | 26 | 38 | 177 |
| `TransicionPermisosClinicosTest.php` | 4 | 4 | 31 |
| **Total GRP** | **82** | **112** | **646** |

Los **112 casos están incluidos en las 708 pruebas y 5.216 aserciones** de la regresión definitiva; no se suman nuevamente.

Los cuatro archivos actuales coinciden con sus SHA-256 históricos. El JUnit registra cero errores, fallos y omisiones. Esto conserva un **PASS histórico verificable**, pero no constituye una ejecución del estado actual.

La regularización propuesta comprende:

- Correcciones concretas de textos, presentación, selector y accesibilidad.
- Ampliaciones focalizadas sobre conservación histórica, composición, consulta efectiva, revocación y rechazos.
- Certificación MariaDB y E2E futuras, separadas de la implementación local.
- Un bloque local conjunto; no seis reimplementaciones ni seis regresiones globales.

### Fuentes y precedencia

Se utilizaron las siguientes fuentes reales:

| Fuente | Versión y tratamiento |
|---|---|
| [AGENTS.md](../../../AGENTS.md) | Restricciones del repositorio. |
| [Metodología](../../metodologia-desarrollo-codex.md) | V1.1, adoptada documentalmente el 03/12/2026; Fase 3. |
| Decisiones funcionales, identificadas debajo | KS-RBAC-DF-01, V1.0, 25/11/2026. Leídas mediante OOXML. |
| Seis casos extendidos, identificados debajo | 41 CA específicos y ocho transversales. Leídos mediante OOXML. |
| [Diseño técnico consolidado](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md) | V1.2; DT-01/02/03, AT-01…10 y sección 8. |
| [Diseño UX consolidado](../../referencias/roles-permisos/KinesioSoft_Diseno_UX_Consolidado_UX01-UX07.md) | V1.2; UX-01…07 y convenciones comunes. |
| [Política histórica de cambios de rol](../../arquitectura/cambios-de-rol.md) | Su advertencia inicial conserva las matrices objetivo como referencia; no habilita promociones, degradaciones ni requisitos futuros por inferencia. |
| Chat **«Auditar GRP-01 a GRP-06»**, 04/12/2026 | Recuperado como antecedente; hallazgos pertinentes contrastados con código y evidencia. |
| Código, PHPUnit, configuración y arneses citados en el informe | Estado observado, no autoridad para sustituir requisitos. |

Fuentes Word:

[Decisiones funcionales D-01 a D-10](../../referencias/roles-permisos/KinesioSoft_Decisiones_Funcionales_Gestion_Roles_Permisos_D01-D10.docx)

[Seis casos de uso extendidos de Roles y Permisos](../../referencias/roles-permisos/KinesioSoft_Seis_Casos_De_Uso_Extendidos_Roles_y_Permisos.docx)

**DT-03 sustituye la multiplicidad anterior.** Se conserva un único rol vigente, canónico o personalizado compatible. No se planifican complementarios, unión válida de varios roles ni retirada aislada que deje una cuenta operativa sin rol.

Las referencias antiguas al catálogo exclusivamente clínico se leen junto con la ampliación implementada: `catalogos.consultar` y `catalogos.gestionar`, con dependencia gestionar → consultar.

---

## B. Matriz 1 — Los 49 criterios de aceptación

### Convenciones

Los identificadores `C`, `A`, `G` y `T` remiten a métodos exactos del catálogo de la sección C:

- **C:** ConsultarRolesTest.
- **A:** CrearRolPersonalizadoTest.
- **G:** GestionRolesPermisosTest.
- **T:** TransicionPermisosClinicosTest.

En las tablas:

- **Completa local:** las aserciones existentes demuestran el comportamiento indicado en SQLite. No incluye certificación física MariaDB ni aceptación visual.
- **Parcial:** existe evidencia útil, pero falta alguna dimensión requerida.
- **Ausente:** no se encontró una prueba suficiente del comportamiento.
- **H:** PASS histórico verificable; sin ejecución actual.
- Los IDs `01-01`, por ejemplo, abrevian exclusivamente **`GRP-V11-01-01`**.
- `MDB` y `E2E` remiten a las campañas futuras de la sección D.

### GRP-01 — Consultar roles y permisos

| CA exacto | Requisito y escenarios | Métodos existentes | Cobertura / evidencia | Adición y tipo | Justificación y resultado esperado |
|---|---|---|---|---|---|
| CA-GRP-01-01 | Principal: distinguir canónicos protegidos y personalizados ordinarios; listado, filtros y páginas. | C01, C09, C10, C27 | Completa local / H | E2E-01 | Comprueban etiquetas, totales, contenido de páginas y conservación de filtros. |
| CA-GRP-01-02 | Principal/alternativo: permisos asociados, procedencia y restricciones; información histórica UX-02. | C12–C17 | Parcial / H | 02-01, SQLite; E2E-01 | Se verifica procedencia real y ausencia de herencia ficticia. Falta mostrar reservas históricas. |
| CA-GRP-01-03 | Alternativo: rol sin permisos con explicación explícita. | C12, C14 | Completa local / H | E2E-01 | Se exige el mensaje de vacío; no basta una colección vacía. |
| CA-GRP-01-04 | Principal/excepción: catálogo real; definiciones desconocidas como incidencias. | C16, C17; G09, G26 como consumidores | Completa local / H | MDB: consulta existente | Interseca definiciones reconocidas y demuestra utilidad real de Catálogos sin inventar capacidades. |
| CA-GRP-01-05 | Seguridad: consultar no confiere autoridad de escritura. | C12, C22; G04 | Parcial / H | 03-03, 09-01, SQLite | C22 también depende de preparación/revisión; completar rechazos directos con estado preparado. |
| CA-GRP-01-06 | Seguridad/consulta: ámbito autorizado y ausencia de alteraciones. | C18–C21, C08 | Completa local / H | 02-01; E2E-01 | Compara siete tablas y verifica miembros/recuentos visibles sin cuentas privilegiadas ajenas. |

### GRP-02 — Crear rol personalizado

| CA exacto | Requisito y escenarios | Métodos existentes | Cobertura / evidencia | Adición y tipo | Justificación y resultado esperado |
|---|---|---|---|---|---|
| CA-GRP-02-01 | Principal: actor autorizado crea personalizado vacío mediante revisión y confirmación. | A01, A25 | Completa local / H | 01-01, SQLite; E2E-02 | Persistencia sin permisos/usuarios; nueva prueba corrige fidelidad de mensajes. |
| CA-GRP-02-02 | Principal: no autoasignar ni asignar a terceros. | A01 | Completa local / H | Sin duplicación | Comprueba cero usuarios y ausencia del rol en el creador. |
| CA-GRP-02-03 | Excepción: nombres canónicos, oficiales, ocupados, históricos o de baja indisponibles para otra identidad. | A02, A03, A17 | Completa local / H | MDB-01/02 | Reservas y rechazo comprobados; unicidad/collation físicas pendientes. |
| CA-GRP-02-04 | Excepción: equivalencia de caso, espacios exteriores, tildes y Unicode. | A02, A04–A06 | Completa local / H | MDB-02 | Contrasta variantes equivalentes y conserva diferencias interiores permitidas. |
| CA-GRP-02-05 | Seguridad/conflicto: sin autoridad, contexto inválido, vencido u obsoleto no hay alta. | A07, A09–A11, A15–A17 | Completa local / H | 08-02; MDB-03 | Respuestas y ausencia de comprobantes/roles; carrera entre conexiones aún pendiente. |
| CA-GRP-02-06 | Principal/excepción: creación, reserva, revisión, comprobante y auditoría atómicos; replay sin duplicación. | A01, A13, A14, A18 | Completa local / H | MDB-01/03 | Compara inventarios y falla obligatoriamente si la auditoría deja residuos. |

### GRP-03 — Renombrar y dar de baja

| CA exacto | Requisito y escenarios | Métodos existentes | Cobertura / evidencia | Adición y tipo | Justificación y resultado esperado |
|---|---|---|---|---|---|
| CA-GRP-03-01 | Principal: renombrar conservando identidad y asociaciones. | G01, G13 | Completa local / H | 03-01/02 | Verifica mismo ID, miembro, permiso y reservas; completar límites/errores visibles. |
| CA-GRP-03-02 | Seguridad/excepción: canónicos protegidos y nombres ajenos reservados no apropiables. | G04; apoyo A02/03 | Parcial / H | 02-02, 03-03, 09-01 | G04 cubre formularios; falta rechazo específico del renombrado hacia reserva ajena y confirmaciones. |
| CA-GRP-03-03 | Principal: cambiar nombre no cambia permisos. | G01 | Completa local / H | Sin duplicación | El usuario sigue resolviendo el permiso a través de la misma identidad. |
| CA-GRP-03-04 | Principal/alternativo: renombrado y baja separados; conservar asociaciones históricas. | G01, G02, G19 | Parcial / H | 05-04/06 | Persistencia histórica cubierta; ampliar rollback de baja y cancelación comparativa. |
| CA-GRP-03-05 | Excepción: cualquier asignación, incluso inactiva, impide baja. | G03 | Completa local secuencial / H | MDB-05 | La asignación sobrevenida provoca 409 y no baja; falta carrera física. |
| CA-GRP-03-06 | Conflicto: no sobrescribir cambios ni auditar modificación inexistente. | G16, G22 | Parcial / H | 05-03; MDB-04 | G16 sólo exige tipo de excepción; ampliar preservación y dos transacciones reales. |
| CA-GRP-03-07 | Principal/excepción: baja conserva identidad/evidencia y no libera nombres. | G02; A03 | Parcial / H | 02-01/02; MDB-02/05 | Conservación persistida demostrada; exposición histórica y rechazo desde renombrado incompletos. |

### GRP-04 — Configurar permisos

| CA exacto | Requisito y escenarios | Métodos existentes | Cobertura / evidencia | Adición y tipo | Justificación y resultado esperado |
|---|---|---|---|---|---|
| CA-GRP-04-01 | Principal/seguridad: sólo catálogo implementado compatible; sin CRUD arbitrario. | C16, C22; G09, G23, G26 | Completa local / H | 05-01; E2E-03 | Rechaza desconocidos y demuestra consumidores; ampliar presentación del conjunto. |
| CA-GRP-04-02 | Principal/seguridad: clasificación y facultades del actor. | C13/C16; G10/G23 | Parcial / H | 04-01, 05-05, 09-01 | Hay ordinarios/sensibles y rechazos; falta matriz positiva/negativa específica de ambos actores. |
| CA-GRP-04-03 | Seguridad: tres clínicos obligatorios y exclusivos de kinesiologo. | G10; C13/C17; T01 | Parcial / H | 04-01/02, 05-05 | Rechazo básico cubierto; completar solicitudes mixtas y preservación al gestionar adicionales. |
| CA-GRP-04-04 | Principal: administrador y superadmin gestionan adicionales compatibles de kinesiologo. | No hay positivo completo específico | Ausente | 04-01, SQLite; MDB-06 | Debe añadir/retirar Catálogos sin alterar los tres obligatorios. |
| CA-GRP-04-05 | Seguridad: no configurar rol propio ni delegar facultades reservadas. | G10/G23, cobertura indirecta | Parcial / H | 05-05, 09-01 | Falta recorrer explícitamente formulario/revisión/confirmación y ambos actores. |
| CA-GRP-04-06 | Principal: impacto colectivo actual/futuro comprensible antes de confirmar. | G17 | Parcial / H | 05-01, SQLite; E2E-03 | G17 muestra un beneficiario; no exige altas/bajas/permanencias ni prueba miembro futuro. |
| CA-GRP-04-07 | Excepción: incompatibilidad, obsolescencia o auditoría fallida rechazan todo. | G09/G10/G23; soporte G15/G16 | Parcial / H | 05-03/04; MDB-04/06 | Los rollback de otros recorridos no sustituyen uno específico de composición. |
| CA-GRP-04-08 | Alternativo: estado ya satisfecho sin duplicación ni auditoría ficticia. | G05 sólo renombrado | Ausente en composición | 05-02, SQLite; MDB-06 | Confirmar conjunto idéntico conserva pivotes/revisión y genera comprobante sin evento de cambio. |

### GRP-05 — Gestionar rol del usuario

| CA exacto | Requisito vigente y escenarios | Métodos existentes | Cobertura / evidencia | Adición y tipo | Justificación y resultado esperado |
|---|---|---|---|---|---|
| CA-GRP-05-01 | Principal: exactamente un rol vigente, canónico o personalizado compatible. | G06, G17, G18 | Completa local secuencial / H | MDB-07 | Comprueba cardinalidad uno y personalizado único; falta garantía física concurrente. |
| CA-GRP-05-02 | Excepción: cero/múltiples roles inválidos; personalizado único sin perfil protegido. | G11, G18, G20 | Parcial / H | 06-02/03 | Falta cero roles en recorrido específico y ausencia de normalización automática. |
| CA-GRP-05-03 | Principal/seguridad: integración en Usuarios sin atajo menos restrictivo. | G07, G17, G18 | Completa local / H | 06-04; E2E-04 | Edición básica no cambia rol; vía antigua manipulada rechazada. |
| CA-GRP-05-04 | Seguridad: ámbito privilegiado y asignaciones propias protegidos. | G20; auxiliares U01/U02 | Parcial / H | 06-04, 09-01 | Ampliar la ruta nueva y objetivos privilegiados ajenos. |
| CA-GRP-05-05 | Seguridad: protección de superadmin y último activo. | U02–U04 | Parcial / H | 06-04; MDB-08 | Evidencia secuencial; U02 prueba autoedición antigua, no toda sustitución específica. |
| CA-GRP-05-06 | Principal/excepción: datos básicos conservan rol; sustitución inválida conserva anterior. | G07, G20, G24 | Parcial / H | 06-02/03, 05-03 | Faltan destinos retirados, otro guard, composición incompatible y obsolescencia específica. |
| CA-GRP-05-07 | Principal/seguridad: conservar perfiles, turnos, historias, matrículas y autorías sin habilitación implícita. | G06; U05 y clínicas auxiliares | Parcial / H | 06-01; MDB-07/09 | G06 sólo contiene perfil profesional; no acredita historia integral. |
| CA-GRP-05-08 | Principal/excepción: sustitución/auditoría completas, replay coherente. | G06, G24 | Parcial / H | 05-02/03, 06-01/04; MDB-07 | Replay efectivo y rollback presentes; faltan no-op y matrices específicas de conflicto. |

### GRP-06 — Consultar permisos efectivos

| CA exacto | Requisito vigente y escenarios | Métodos existentes | Cobertura / evidencia | Adición y tipo | Justificación y resultado esperado |
|---|---|---|---|---|---|
| CA-GRP-06-01 | Principal: único rol y permisos con identidad de procedencia. | G12 | Parcial / H | 07-01/03/04 | Comprueba una etiqueta/fuente; faltan clasificación, fases y variación del rol. |
| CA-GRP-06-02 | Alternativo/excepción: sin duplicados, sin acumulación anterior; multiplicidad es incidencia. | G11 fuera de esta pantalla | Parcial / H | 07-02/04 | Se debe inspeccionar el resultado de GRP-06, no inferirlo del dashboard. |
| CA-GRP-06-03 | Principal: permiso separado de condiciones para ejercerlo. | G12 sin aserción específica | Parcial | 07-01; E2E-05 | Exigir condiciones conocidas y contexto clínico no evaluado. |
| CA-GRP-06-04 | Seguridad: consultar autorizaciones no concede acceso clínico administrativo. | H01/H02 | Parcial / H | 07-01/04 | Vincular consulta con posterior rechazo clínico y ausencia de exposición. |
| CA-GRP-06-05 | Seguridad: cuentas fuera de ámbito no revelan roles/permisos. | G12/G23 | Parcial / H | 07-01/02 | Hay 404; ampliar ambos actores, cuerpos sin identidad restringida y cuenta propia. |
| CA-GRP-06-06 | Consulta/excepción: estado vigente sin alterar datos ni conceder permisos. | G12 | Parcial / H | 07-03/04/05 | Cero auditorías no demuestra igualdad del resto de tablas. |

### Ocho criterios transversales

| CA exacto | Aplicación a GRP | Métodos asociados | Cobertura / evidencia | Ampliaciones y tipo | Resultado demostrable |
|---|---|---|---|---|---|
| CA-GRP-T-01 | 01–06: autorización servidor; 02–05: confirmación posterior | C02–C08/C26; A07/A09–A11/A15/A16; G20–G23; G12 | Parcial / H | 03-03, 06-04, 08-02; MDB-03/09 | Ninguna pantalla, sesión o comprobante preserva autoridad revocada. |
| CA-GRP-T-02 | 01/06 muestran fuentes; 02 crea vacío; 04/05 conceden por rol | A01; C14/C16/C22; G09/G17/G18; T01–T04 | Parcial / H | 07-03; MDB-10 | Sin concesión directa cotidiana ni definiciones arbitrarias; excepción AT-10 separada. |
| CA-GRP-T-03 | 01 informa; 02 reserva; 03 impide renombrado/baja; 04/05 preservan identidad | A02; C01/C13; G04 | Parcial / H | 03-03, 05-05, 09-01 | Rechazo también en escrituras directas preparadas, para ambos actores. |
| CA-GRP-T-04 | 01/06 no legitiman incidencias; 02–05 no autoescalan ni acumulan roles | C07/C08; A09; G10/G11/G20/G23 | Parcial / H | 05-05, 06-02/03/04, 09-01 | Rechazo sin normalización silenciosa ni delegación reservada. |
| CA-GRP-T-05 | Escrituras 02–05 y AT-10; consultas 01/06 permanecen sin escritura funcional | A18; G15/G24; T03; C21 | Parcial / H | 05-04, 06-01, 09-02; MDB-01/06/07/10 | Estado, auditoría y comprobante indivisibles; denegaciones diferenciadas. |
| CA-GRP-T-06 | 01/06 reflejan vigencia; 04/05 producen revocaciones; 02/03 revalidan actor | C05/C06/C26; A07/A10; G08/G21; H03 | Parcial / H | 07-04, 08-01/02; MDB-09 | Siguiente operación denegada aun con sesión/relaciones/caché antiguas; sin cierre forzado por revocar sólo permiso. |
| CA-GRP-T-07 | 01/06 explican; 04/05 no conceden habilitación; integración UC-14 | C13; G18; H01–H04 | Parcial / H | 06-01, 07-01/04, 08-01; MDB-09 | Permiso no sustituye profesión, habilitación, turno, relación ni paciente. |
| CA-GRP-T-08 | 01 informa; 02 vacío; 04 protege; 05 no crea perfil; 06 distingue procedencia; AT-10 migra | C13–C17; A01; G10/G18; T01–T04 | Parcial / H | 04-01/02, 07-03; MDB-10 | Exclusividad y obligatorios preservados; transición física y contexto nuevo pendientes. |

**Control de integridad de la matriz:** 6 + 6 + 7 + 8 + 8 + 6 = **41 específicos**, más **ocho transversales**. Se mantienen los 49 identificadores, sin agregar un CA ficticio para concurrencia, caché o AT-10.

---

## C. Matriz 2 — Catálogo individual de pruebas existentes

### Campos comunes de las fichas

Para evitar repetir 82 veces la preparación, cada ficha se compone de:

1. ID y método exacto de su fila.
2. Archivo/clase del encabezado.
3. GRP/CA indicados.
4. Datos, operación, resultado y aserciones de la fila.
5. Aislamiento, evidencia, limitaciones y comando definidos aquí.

**Clasificación común:** los 82 métodos son **integración Laravel/SQLite**. Aunque A05 prueba el normalizador, su clase inicia Laravel y utiliza `RefreshDatabase`; ese método existente no es una unitaria aislada.

**Aislamiento:**

- `RefreshDatabase` sobre SQLite `:memory:` exclusivamente.
- Migraciones y fixtures dentro del entorno de prueba, nunca sobre una base permanente.
- Aplicación recreada por método; rollback de la transacción de prueba y desconexión al finalizar.
- Bootstrap histórico con storage/vistas/cachés propios; correo, caché y sesión `array`; cola `sync`; logs nulos.
- PDO disponible exclusivamente SQLite.
- Exportaciones visuales opcionales deben permanecer desactivadas.
- Los triggers temporales de G15, G24 y T03 se eliminan en `finally`.
- La carpeta o `--filter` por sí solos no garantizan este aislamiento.

**Evidencia común:** cada método y sus datasets aparecen en el JUnit definitivo; los cuatro archivos coinciden con sus huellas. Estado de todas estas fichas: **IMPLEMENTADA / PASS HISTÓRICO / SIN EJECUCIÓN ACTUAL**.

**Fallo detectable:** en cada fila, el test falla si no se cumple la aserción señalada: respuesta incorrecta, dato ausente/presente indebidamente, excepción no producida, inventario diferente o conteo distinto. Esto no implica que detecte efectos que no compara.

**Comando individual:** `S(archivo, método)` corresponde exactamente a la función reproducible definida después del catálogo. El archivo queda determinado por el grupo y el método por la primera columna de su ficha; no requiere reconstruir qué prueba seleccionar.

### C01–C27 — ConsultarRolesTest

Archivo: [ConsultarRolesTest.php](../../../tests/Feature/RolesPermisos/ConsultarRolesTest.php).

Clase: `Tests\Feature\RolesPermisos\ConsultarRolesTest`.

Preparación común: cuatro roles canónicos y tres definiciones clínicas; sin conciliación administrativa del módulo. `withoutVite()` y limpieza del registrador Spatie.

| ID / método exacto | GRP / CA | Datos y operación | Resultado y aserciones reales; límite particular |
|---|---|---|---|
| **C01** `test_administradores_consultan_los_tres_recorridos` | 01-01/02/04; T-01 | Actor administrador o superadmin; GET listado, detalle paciente y catálogo. | 200, vistas exactas y textos Roles/Canónico/Protegido. No verifica toda la composición. |
| **C02** `test_usuarios_ordinarios_no_acceden_por_ruta_directa` | 01-06; T-01 | Paciente o kinesiologo; omite middleware de perfil para aislar autorización; GET tres rutas. | Cada respuesta 403. No demuestra middleware de perfil, deliberadamente desactivado. |
| **C03** `test_invitado_no_accede` | T-01 | Sin sesión; GET tres rutas. | Redirección al login. No compara tablas. |
| **C04** `test_cuenta_no_verificada_no_accede` | T-01 | Administrador con verificación nula; GET listado. | Redirección a aviso de verificación. |
| **C05** `test_revalida_rol_aunque_guard_y_relaciones_conserven_el_anterior` | T-01/06 | Actor precargado; elimina membresía por SQL; GET tres rutas. | 403 en las tres; detecta autorización basada en relación antigua. |
| **C06** `test_revalida_habilitacion_de_cuenta_sin_confiar_en_el_guard` | T-01/06 | Administrador autenticado; actualiza `activo=false` directamente; GET listado. | 403. “Habilitación” aquí es cuenta activa, no matrícula profesional. |
| **C07** `test_una_composicion_administrativa_con_perfil_clinico_se_rechaza` | T-01/04 | Administrador más kinesiologo; GET listado. | 403. Fixture inconsistente deliberado; no modelo válido de complementarios. |
| **C08** `test_dos_roles_administrativos_se_rechazan_sin_normalizar_asignaciones` | 01-06; T-01/04 | Administrador más superadmin; inventario siete tablas; GET dashboard/listado/catálogo. | Ambos helpers administrativos falsos, 403, inventario idéntico y dos roles conservados. |
| **C09** `test_listado_filtra_diferencia_personalizados_y_conserva_paginacion` | 01-01 | Crea 14 personalizados; busca, filtra y abre página 2; consulta canónicos. | Total 14, aparece 12 y no 00, etiquetas y query string; total cuatro canónicos. |
| **C10** `test_vacios_distinguen_personalizados_y_busqueda_sin_coincidencias` | 01-01/03 | Sin personalizados; luego búsqueda inexistente. | Dos mensajes de vacío diferentes y 200. |
| **C11** `test_filtros_invalidos_son_rechazados` | 01, excepción filtros | Tipo arbitrario, búsqueda array y página cero mediante JSON. | 422 y errores de `tipo`, `buscar`, `page`. |
| **C12** `test_detalle_vacio_es_explicito_y_no_ofrece_escrituras` | 01-02/03/05 | Personalizado Asistencia vacío; GET detalle. | Mensaje sin permisos, clasificación y advertencia sobre inactivos; ausencia de un `action` concreto. No prueba ausencia general de acciones de gestión. |
| **C13** `test_detalle_muestra_permisos_asociados_y_sus_restricciones` | 01-02; T-07/08 | Asocia los tres clínicos a kinesiologo; GET superadmin. | Tres permisos, obligatorio/sensible/fuente/no revocables/habilitación; ausencia de pendiente de herencia. |
| **C14** `test_concesion_directa_no_se_presenta_como_herencia_del_rol` | 01-02/03; T-02/08 | Profesional con tres directos y rol sin asociaciones; GET detalle del rol. | Aviso provisional, pendiente de herencia, cero permisos del rol, tres directos y cero pivotes rol-permiso. |
| **C15** `test_asociaciones_por_rol_no_ocultan_directos_residuales` | 01-02; T-02/08 | Asocia permisos al rol y también directamente al usuario. | Aparece aviso provisional. No certifica una fase AT-10 activa. |
| **C16** `test_catalogo_interseca_definiciones_reales_y_no_inventa_reservados` | 01-04; 04-01/02 | Elimina abrir; agrega desconocido web y otro guard; GET catálogo. | Cuatro reconocidos, incidencia desconocida, exclusión de ausente/api, sin reservados inventados y Catálogos delegables. |
| **C17** `test_definicion_obligatoria_ausente_es_incidencia_no_herencia` | 01-02/04; T-08 | Elimina definición abrir; GET kinesiologo. | Mensaje de definición obligatoria ausente. |
| **C18** `test_dt01_admin_ve_ordinarios_y_su_cuenta_sin_filtrar_identidades_privilegiadas` | 01-06; T-01 | Actor, administrativos ajenos, paciente, profesional inactivo y cuenta mixta; agrega rol compartido. | Sólo dos miembros ordinarios visibles con IDs exactos; recuento dos; propia visible, administrativos ajenos ocultos. |
| **C19** `test_dt01_superadmin_consulta_cuentas_privilegiadas_con_paginacion` | 01-06 | Superadmin y 11 administradores; página 2 de miembros. | Total 11, contenido de página correcto, filtros conservados y propia cuenta visible. |
| **C20** `test_recursos_ajenos_al_guard_o_inexistentes_no_exponen_datos` | 01-06 | Rol api, ID inexistente y segmento no numérico. | 404 y ausencia del nombre api. |
| **C21** `test_get_head_no_cambian_asociaciones_usuarios_ni_auditoria` | 01-06; T-05 | Inventario de roles, permisos, tres pivotes, usuarios y auditorías; GET/HEAD tres rutas. | 200, GET con `no-store, private`, inventario idéntico. No inventaría tablas clínicas. |
| **C22** `test_no_se_habilitan_otras_modificaciones_ni_creacion_directa_sin_revision` | 01-05; 04-01; T-02/03 | Superadmin, módulo no conciliado; POST alta sin revisión, PUT/DELETE paciente, POST permisos. | 403 y 405 del CRUD de permisos. Preparación ausente limita atribuir cada rechazo a una única regla. |
| **C23** `test_fallo_de_consulta_no_muestra_sql_ni_resultados_parciales` | 01, excepción consulta | Renombra tabla roles sólo en SQLite aislada; GET listado. | 503, mensaje sin resultado parcial, ausencia de SQLSTATE y nombre técnico. No aplicable como técnica MariaDB. |
| **C24** `test_interfaz_escapa_denominaciones_y_tiene_navegacion_responsive` | 01; UX común | Nombre con script; GET listado/detalle. | Nombre escapado, no HTML crudo, encabezados/aria y navegación responsive presentes. No mide viewport real. |
| **C25** `test_formulario_conserva_filtros_con_etiquetas_y_errores_accesibles` | 01; UX común | Filtros válidos; luego tipo inválido, búsqueda array y página cero. | XPath de label/input/opción, errores, autofocus, aria-invalid y enlaces. No acredita foco efectivo del navegador. |
| **C26** `test_concesion_que_colisiona_con_gate_no_sustituye_autorizacion_vigente` | T-01/06 | Permiso con nombre de facultad Gate; precarga y elimina rol del actor. | GET listado 403; detecta bypass por permiso nominal. |
| **C27** `test_paginacion_local_espanola_en_listado_y_beneficiarios` | 01-01/06; UX | 13 personalizados y 11 profesionales; GET listado/detalle/catálogo. | Textos españoles, página 1/2, aria, filtros y página de miembros; sin claves inglesas. Exportación opcional desactivada. |

### A01–A25 — CrearRolPersonalizadoTest

Archivo: [CrearRolPersonalizadoTest.php](../../../tests/Feature/RolesPermisos/CrearRolPersonalizadoTest.php).

Clase: `Tests\Feature\RolesPermisos\CrearRolPersonalizadoTest`.

Preparación común: cuatro canónicos y conciliación sintética de identidades. Los helpers realizan POST de revisión, fijan cookie de sesión y confirman con el contexto recibido.

| ID / método exacto | GRP / CA | Datos y operación | Resultado y aserciones reales; límite particular |
|---|---|---|---|
| **A01** `test_ca01_ca02_recorrido_crea_identidad_vacia_y_ca06_audita` | 02-01/02/06; T-02/05 | Administrador o superadmin; nombre con espacios exteriores; listado → crear → revisar → confirmar → detalle. | Revisión no crea; nombre recortado, guard web, no canónico/baja, cero permisos/usuarios, creador no asignado, reserva/auditoría/comprobante y revisión +1. |
| **A02** `test_ca03_ca04_rechaza_nombres_invalidos_o_canonicos` | 02-03/04 | Once entradas inválidas/canónicas; POST JSON revisión. | 422, error denominación, cuatro roles y cero comprobantes. No comprueba igualdad de todas las tablas. |
| **A03** `test_ca03_historial_y_baja_no_liberan_nombre` | 02-03; 03-07 | Identidad con nombre actual y antiguo conciliado; baja por SQL; intenta ambos equivalentes. | 422, rol fuera de consulta vigente y reserva antigua persistida. |
| **A04** `test_ca04_unicode_compuesto_descompuesto_y_tildes_son_equivalentes` | 02-04 | Crea COORDINACIÓN; intenta descompuesto, sin tilde y variante de caso. | Tres rechazos 422; total cinco roles. |
| **A05** `test_normalizador_conserva_espacios_interiores_y_signos_y_casefold` | 02-04; AT-02 | Normaliza signos, espacios dobles, Straße/STRASSE y 100 é. | Igualdades/diferencias exactas y nombre de longitud máxima conservado. Clase de integración, no unitaria pura. |
| **A06** `test_espacios_interiores_distintos_persisten_y_la_sesion_no_se_transfiere` | 02-04/05 | Crea tres nombres diferenciados por espacios/signo; revisa otro y cambia cookie. | Tres persistencias distintas; confirmación de otra sesión 422 y rol ausente. |
| **A07** `test_repeticion_reconocida_tampoco_conserva_autoridad_revocada` | 02-05/06; T-01/06 | Confirma, elimina membresía del actor y repite contexto. | 403; sigue existiendo un comprobante. |
| **A08** `test_preflight_efectivo_solo_sqlite_en_memoria` | Arnés / metodología §7 | Inspecciona PDO, PRAGMA y configuración efectiva. | Sólo SQLite, archivos PRAGMA vacíos, mail/cache/sesión array, sync y configuración no cacheada. No es una guarda anterior a todo bootstrap. |
| **A09** `test_ca05_identidad_incompatible_no_accede_a_ninguna_etapa` | 02-05; T-01/04 | Seis identidades inválidas; GET formulario, POST revisión y confirmación. | 403 en cada etapa; cero comprobantes. Perfil middleware omitido para aislar facultad administrativa. |
| **A10** `test_ca05_revalida_actor_aunque_relaciones_esten_cargadas` | 02-05; T-01/06 | Revisa, precarga y elimina rol del actor. | Confirmación 403; cero comprobantes. |
| **A11** `test_cuenta_inactiva_y_no_verificada_no_crean` | 02-05; T-01 | Inactiva actor tras revisión; luego lo reactiva sin verificación. | Confirmación redirige, formulario va a verificación y cero comprobantes. |
| **A12** `test_revision_y_cancelacion_no_escriben` | 02, alternativa cancelar | Inventario antes; revisión y regreso al listado. | Ocho tablas de autorización/auditoría idénticas. No simula un botón en navegador. |
| **A13** `test_ca06_repeticion_incluso_con_revision_avanzada_recupera_resultado` | 02-06 | Confirma, toma inventario, avanza 16 minutos y repite. | Mismo destino e inventario idéntico; replay reconocido supera vencimiento de una operación nueva. |
| **A14** `test_comprobante_reutilizado_con_otra_propuesta_es_conflicto` | 02-06 | Confirma; recompone contexto sintético con otro nombre y mismo comprobante. | 409 y un comprobante. No imprime contexto. |
| **A15** `test_ca05_revision_obsoleta_y_limite_de_vencimiento` | 02-05 | Incrementa revisión; luego contexto nuevo y viaje de 15 minutos. | Ambos 409; cero comprobantes. Secuencial, no concurrencia física. |
| **A16** `test_contexto_alterado_actor_distinto_y_campos_extra_no_crean` | 02-05 | Contexto ilegible, campo extra y contexto usado por otro actor. | 422 en las tres variantes y cero comprobantes. |
| **A17** `test_nombre_ocupado_despues_de_revisar_se_revalida` | 02-03/05 | Reserva sobrevenida; ajusta revisión del contexto de prueba para aislar disponibilidad. | 422 y rol propuesto ausente. Intervención interna deliberada, no carrera real. |
| **A18** `test_ca06_fallo_obligatorio_de_auditoria_revierte_todo` | 02-06; T-05 | Intercepta INSERT auditoría con fallo sintético de una sola vez. | 503 sin SQLSTATE, interceptor alcanzado e inventario completo idéntico. |
| **A19** `test_conciliacion_idempotente_y_colision_no_se_repara` | AT-02 / DT-02 | Repite conciliación; crea APOYO/apoyo y vuelve a conciliar. | Primera ejecución sin cambios; LogicException ante colisión e inventario preservado. No certifica conciliación permanente. |
| **A20** `test_esquema_antiguo_conserva_grp01_y_bloquea_grp02` | 01/02; compatibilidad | Retira columnas nuevas sólo en SQLite; GET consulta, formulario y POST revisión. | Consulta 200 sin crear; creación/revisión 503; cero comprobantes. |
| **A21** `test_clave_completa_unica_y_referencia_historica_restringida` | 02-03; AT-02 | Duplica una reserva existente. | Espera `UniqueConstraintViolationException`. No prueba FK; esa parte la cubre A22. |
| **A22** `test_fk_impide_borrado_fisico_de_identidad_reservada` | 03-07; AT-02 | Comprueba FK activas e intenta DELETE físico de paciente reservado. | PRAGMA=1 y `QueryException`. Sólo comportamiento SQLite. |
| **A23** `test_fila_coordinadora_unica_en_persistencia` | AT-02/09 | Inserta fila de estado ID 2. | `QueryException`. No comprueba revisión negativa. |
| **A24** `test_migracion_aditiva_concilia_ids_preexistentes_y_no_activa_automaticamente` | AT-02 | Reconstruye estructuras nuevas en memoria; llama `up()`; concilia después. | IDs iguales antes/después; migración deja reservas/estado vacíos; conciliación prepara fase y canónico. No ejecuta DDL MariaDB. |
| **A25** `test_ux_controles_etiquetas_revisiones_y_exportacion_aislada` | 02-01; UX-03 | GET crear, POST revisión válida y envío vacío con retorno. | Label, input requerido/max100/aria, CSRF, confirmar/cancelar, cero usuarios anunciados y alerta enlazada. No detecta los textos obsoletos actuales. |

### G01–G26 — GestionRolesPermisosTest

Archivo: [GestionRolesPermisosTest.php](../../../tests/Feature/RolesPermisos/GestionRolesPermisosTest.php).

Clase: `Tests\Feature\RolesPermisos\GestionRolesPermisosTest`.

Preparación común: cuatro canónicos, personalizado Recepción, conciliación y administrador autenticado. `contexto()` prepara revisión y emite contexto para sesión sintética `prueba`; no todos los tests recorren HTTP.

| ID / método exacto | GRP / CA | Datos y operación | Resultado y aserciones reales; límite particular |
|---|---|---|---|
| **G01** `test_renombrar_preserva_identidad_permisos_usuarios_y_reserva_ambos_nombres` | 03-01/03/07 | Miembro y consultar Catálogos; Action Recepción→Coordinación; replay y retorno a nombre propio. | Mismo resultado/ID/permiso, un comprobante/auditoría, ambas reservas y recuperación de nombre propio. |
| **G02** `test_baja_logica_repetible_conserva_permisos_reservas_y_no_borra_identidad` | 03-04/07 | Personalizado sin usuarios pero con permiso; Action baja y replay. | No aparece como vigente; fila, pivote y reserva permanecen; una auditoría. |
| **G03** `test_asignacion_sobrevenida_incluso_inactiva_impide_baja` | 03-05/06 | Revisa baja; agrega miembro inactivo; confirma Action. | 409, rol vigente, evento rechazo y ausencia de evento baja. |
| **G04** `test_canonicos_no_se_renombran_ni_se_dan_baja` | 03-02; T-03 | Cuatro canónicos; GET formularios renombrado/baja. | 403 y fila original vigente. No llega a confirmaciones ni parametriza actor. |
| **G05** `test_noop_tiene_comprobante_sin_auditoria_ficticia` | 03 alternativa sin cambios; T-05 | Renombrado al nombre actual. | `modificado=false`, cero auditorías y comprobante con auditoría nula. No cubre composición/asignación. |
| **G06** `test_cambio_de_rol_atomico_preserva_originales_y_es_repetible` | 05-01/07/08 | Kinesiologo con perfil; cambia a Recepción y repite. | Un rol destino, deja de ser kinesiologo, perfil conservado y una auditoría. No crea turnos/historia/matrículas. |
| **G07** `test_datos_basicos_no_modifican_rol_y_entrada_antigua_no_evade_revision` | 05-03/06 | Personalizado; PUT datos básicos y luego campo `rol` antiguo. | Primer envío sin errores; segundo 422; rol igual en ambos. |
| **G08** `test_herencia_revocada_con_sesion_y_relaciones_precargadas` | T-06; 04/05 | Usuario con consultar, relaciones precargadas; usa dashboard/Catálogos; Action retira permiso. | Antes consulta 200 y escrituras/Usuarios/Roles 403; después consulta 403 y dashboard vacío 200. No fuerza fallo de invalidación. |
| **G09** `test_gestionar_catalogos_exige_consultar_y_habilita_operacion_real` | 04-01/07 | Primero sólo gestionar; luego gestionar+consultar; usuario crea jurisdicción. | Error `permisos` por dependencia; formulario 200, POST válido y fila persistida. |
| **G10** `test_clinicos_no_delegables_y_obligatorios_no_revocables` | 04-03/05; T-08 | Propone tres clínicos a personalizado; luego los fija en kinesiologo y propone vacío. | Error en permisos y `ValidationException`. No demuestra adicional positivo ni snapshot integral tras ambos rechazos. |
| **G11** `test_cuenta_con_varios_roles_no_obtiene_herencia_ni_se_normaliza` | 05-02; T-04 | Personalizado más administrador. | Roles/dashboard 403, resolvedor false y dos asociaciones conservadas. No prueba presentación de GRP-06. |
| **G12** `test_consulta_efectiva_respeta_ambito_y_no_escribe` | 06-01/05/06 | Personalizado con consultar; cuenta propia y superadmin ajeno. | Etiqueta/fuente, propia 200, ajena 404, email oculto en Usuarios y cero auditorías. No compara todas las tablas. |
| **G13** `test_recorrido_http_revision_y_confirmacion_no_acepta_mutacion_directa` | 03-01; T-01 | POST revisión renombrado, PUT directo y PUT con contexto de sesión. | Revisión no escribe, directo 422 y confirmación correcta con nombre persistido. |
| **G14** `test_contexto_no_se_transfiere_a_otra_sesion` | T-01 | Contexto de baja para `prueba`; Action con otra sesión. | `ValidationException`. No compara estado posterior. |
| **G15** `test_fallo_de_auditoria_revierte_nombre_reserva_y_comprobante` | 03; T-05 | Trigger temporal aborta auditoría durante renombrado. | Excepción sintética, nombre anterior, reserva nueva ausente y cero comprobantes. No compara revisión explícitamente. |
| **G16** `test_revision_obsoleta_no_sobrescribe_cambios` | 03-06; T-01 | Incrementa revisión global tras preparar renombrado. | Espera `HttpException`; no exige código 409 ni compara nombre/auditorías. |
| **G17** `test_recorrido_http_permisos_impacto_y_asignacion_unica` | 04-06; 05-01/03 | HTTP configura consultar con miembro visible; después sustituye rol de otro kinesiologo. | Texto del miembro, confirmaciones sin errores, revisión conserva rol anterior, resultado con un rol y Catálogos accesible. |
| **G18** `test_alta_administrativa_admite_un_personalizado_como_unico_rol` | 05-01/02; T-07 | Alta administrativa con Recepción. | Un rol exacto y ningún perfil paciente/profesional. No verifica toda navegación. |
| **G19** `test_get_head_de_formularios_no_modifican_estado` | 03/04; T-05 | GET/HEAD de renombrado, baja y permisos. | 200, cero auditorías/comprobantes y revisión igual. No inventaría roles/pivotes. |
| **G20** `test_rechaza_asignacion_multiple_y_autoasignacion` | 05-02/04; T-04 | Array de dos destinos y cambio sobre actor. | 422, 403 y cardinalidad uno en ambas cuentas. |
| **G21** `test_actor_revocado_no_recupera_un_comprobante_como_autorizacion` | T-01/06 | Renombra; precarga actor; lo inactiva; repite. | `AuthorizationException`. No comprueba inventario del replay rechazado. |
| **G22** `test_vencimiento_exacto_no_confirma_una_operacion_nueva` | 03-06; T-01 | Renombrado preparado; avanza 15 minutos. | 409, nombre anterior, rechazo auditado y ningún `rol_renombrado`. |
| **G23** `test_desconocidos_y_definiciones_incompatibles_no_se_delegan` | 04-01/07; 06-05 | Propone permiso desconocido; crea cuenta administrativa múltiple. | 422, cero pivotes; editar cuenta 403 y permisos efectivos 404. Combina dos comportamientos distintos. |
| **G24** `test_rollback_de_cambio_revierte_rol_y_perfil_creado` | 05-06/08; T-05 | Personalizado→paciente; trigger aborta auditoría tras creación del perfil. | Excepción sintética, rol original, paciente inexistente y cero comprobantes. |
| **G25** `test_auditoria_no_revela_actores_objetivos_o_beneficiarios_privilegiados` | DT-01; T-05 | Cuatro auditorías: visible, actor, objetivo o beneficiario restringido. | Query devuelve sólo evento visible; listado no contiene los otros. No verifica exportación en este método. |
| **G26** `test_consulta_delegada_alcanza_catalogos_sin_habilitar_escrituras` | 04-01; T-01 | Diez catálogos; personalizado sólo con consultar. | Listado 200 sin enlace crear; GET crear y POST store 403. |

### T01–T04 — TransicionPermisosClinicosTest

Archivo: [TransicionPermisosClinicosTest.php](../../../tests/Feature/RolesPermisos/TransicionPermisosClinicosTest.php).

Clase: `Tests\Feature\RolesPermisos\TransicionPermisosClinicosTest`.

Preparación común: superadmin sintético, cinco profesionales sintéticos con rol kinesiologo y 15 concesiones clínicas directas.

| ID / método exacto | Requisito | Datos y operación | Resultado y aserciones reales; límite particular |
|---|---|---|---|
| **T01** `test_preflight_sin_escrituras_y_transicion_con_verificacion_separada` | D-07; AT-10; T-02/08 | Inventaría, serializa JSON, aplica/repite y verifica/repite; después introduce directos residuales sintéticos. | Inventario conserva 15 directos/0 heredados/0 auditorías; aplicación deja 0/3/1 y fase pendiente; cinco miembros heredan; verificación activa con dos auditorías/comprobantes; directos no sustituyen herencia válida. Todo ocurre en un proceso SQLite. |
| **T02** `test_inventario_desactualizado_no_retira_concesiones` | D-07.2; AT-10 | Agrega directo ordinario después de inventariar. | 409, 16 directos, cero heredados/auditorías. No inventaría todos los datos ajenos. |
| **T03** `test_fallo_auditoria_revierte_transicion_completa` | D-07.12; T-05 | Trigger aborta auditoría al aplicar. | Excepción, 15 directos, cero heredados/comprobantes y fase preparada. |
| **T04** `test_verificacion_fallida_no_activa_y_no_restaura_directos` | D-07.8/12; AT-10 | Aplica y agrega un residual antes de verificar. | 409, fase pendiente y un directo residual; no activa ni repone los 15. |

### Variantes que completan los 112 casos

Los IDs siguientes identifican datasets, no métodos adicionales:

| Método | Datasets históricos exactos, por índice |
|---|---|
| C01 | `#0` administrador; `#1` superadmin. |
| C02 | `#0` paciente; `#1` kinesiologo. |
| A01 | `#0` administrador; `#1` superadmin. |
| A02 | `#0` vacío; `#1` espacios; `#2` espacios Unicode; `#3` ADMINISTRADOR; `#4` variante acentuada de kinesiologo; `#5` SUPERADMIN; `#6` paciente; `#7` Superadministrador; `#8` 101 caracteres; `#9` carácter invisible; `#10` salto de línea interior. |
| A09 | `#0` paciente; `#1` kinesiologo; `#2` doble administrativo; `#3` sin rol; `#4` administrador más personalizado; `#5` guard api. |
| G04 | `#0` paciente; `#1` kinesiologo; `#2` administrador; `#3` superadmin. |
| G26 | `#0` jurisdicciones; `#1` titulos; `#2` colegios; `#3` especialidades; `#4` diagnosticos; `#5` pruebas; `#6` tecnicas; `#7` categorias; `#8` ejercicios; `#9` tipos-equipo. |

Así quedan identificados **82 métodos y sus 112 ejecuciones históricas**, sin inventar 30 métodos inexistentes.

### Ejecución individual SQLite y Unit: procedimiento futuro

Se inspeccionaron:

- [Bootstrap aislado](../../../storage/framework/testing/gestion-roles-20261130/bootstrap.php).
- [PHP INI aislado](../../../storage/framework/testing/gestion-roles-20261130/php.ini).
- [Configuración PHPUnit ordinaria](../../../phpunit.xml).
- [TestCase](../../../tests/TestCase.php).
- [Scripts Composer](../../../composer.json).

El INI carga PDO SQLite sin PDO MySQL; el bootstrap fija entorno, conexión, rutas y servicios. El directorio `scan` existe y la ruta de caché de configuración histórica no contiene `config.php` al inspeccionarla.

La siguiente función es una **especificación de comando futuro, no ejecutada en esta fase**. Se utilizaría desde la raíz del repositorio, después de autorizar la ejecución local y comprobar nuevamente el arnés:

```powershell
function Invoke-GrpMetodo {
    param(
        [ValidateSet('C','A','G','T','U')]
        [string] $Archivo,
        [ValidatePattern('^test_[a-zA-Z0-9_]+$')]
        [string] $Metodo,
        [int] $Dataset = -1
    )

    $grpRaiz = 'C:\xampp\htdocs\Proyecto2026\KinesioSoft'
    $grpArea = Join-Path $grpRaiz 'storage\framework\testing\gestion-roles-20261130'
    $grpArchivos = @{
        C = 'tests\Feature\RolesPermisos\ConsultarRolesTest.php'
        A = 'tests\Feature\RolesPermisos\CrearRolPersonalizadoTest.php'
        G = 'tests\Feature\RolesPermisos\GestionRolesPermisosTest.php'
        T = 'tests\Feature\RolesPermisos\TransicionPermisosClinicosTest.php'
        U = 'tests\Unit\Certificacion\GuardasCertificacionTest.php'
    }

    $grpFiltro = '::' + [regex]::Escape($Metodo)
    if ($Dataset -ge 0) {
        $grpFiltro += ' with data set #' + $Dataset + '$'
    } else {
        $grpFiltro += '(?: with data set #\d+)?$'
    }

    $grpScanAnterior = $env:PHP_INI_SCAN_DIR
    try {
        $env:PHP_INI_SCAN_DIR = Join-Path $grpArea 'scan'
        & 'C:\xampp\php\php.exe' `
            -c (Join-Path $grpArea 'php.ini') `
            (Join-Path $grpRaiz 'vendor\phpunit\phpunit\phpunit') `
            --no-configuration `
            --bootstrap (Join-Path $grpArea 'bootstrap.php') `
            --do-not-cache-result `
            --filter $grpFiltro `
            (Join-Path $grpRaiz $grpArchivos[$Archivo])
    } finally {
        $env:PHP_INI_SCAN_DIR = $grpScanAnterior
    }
}
```

Para **cada fila del catálogo**, su comando individual es:

```text
S(archivo, método) =
Invoke-GrpMetodo -Archivo archivo -Metodo 'nombre exacto de la fila'
```

Ejemplos concretos:

```powershell
Invoke-GrpMetodo -Archivo G -Metodo 'test_renombrar_preserva_identidad_permisos_usuarios_y_reserva_ambos_nombres'

Invoke-GrpMetodo -Archivo A -Metodo 'test_ca01_ca02_recorrido_crea_identidad_vacia_y_ca06_audita' -Dataset 0
```

Sin `-Dataset`, un método parametrizado ejecuta todas sus variantes. Con `-Dataset`, se selecciona sólo el caso histórico indicado.

Condiciones de seguridad:

1. Comprobar conexión efectiva SQLite `:memory:` y PDO exclusivamente SQLite **antes de permitir migraciones del test**.
2. Mantener `PHP_INI_SCAN_DIR` aislado también para hijos; el bootstrap fija `PHPRC`.
3. Verificar storage, vistas y cachés exclusivos y servicios simulados; no invocar scripts Composer de setup/dev/test.
4. Mantener `GRP01_EXPORTAR_VISUAL` y `GRP02_EXPORTAR_VISUAL` desactivados.
5. No usar `php artisan test` global ni PHPUnit con configuración de certificación.
6. Incorporar a la corrida futura un JUnit en el área ignorada autorizada. Registrar filtro, exit code, tests, aserciones y fallos; no interpretar una selección vacía como éxito.

No se encontró dependencia funcional intencionada entre los métodos: cada uno prepara sus fixtures. Sí comparten convenciones y mecanismos del arnés, caché Spatie y estado de migraciones en memoria. La ejecución individual futura comprobará esa independencia; no se atribuye una validación nueva por inspección estática.

### Pruebas auxiliares relevantes

#### Integración SQLite de otros módulos

| ID | Archivo y método exacto | Aporte y límite |
|---|---|---|
| **U01** | [UserControllerTest.php](../../../tests/Feature/UserControllerTest.php): `test_admin_cannot_assign_admin_role_to_regular_user` | Rechazo por edición antigua; conserva paciente. No reemplaza prueba de la ruta específica nueva. |
| **U02** | Mismo archivo: `test_superadmin_cannot_change_role_of_superadmin` | Autoedición antigua hacia paciente produce 403. No prueba otro superadmin como objetivo en la ruta nueva. |
| **U03** | Mismo archivo: `test_cannot_deactivate_only_active_superadmin` | Warning y cuenta activa conservada. Secuencial. |
| **U04** | Mismo archivo: `test_superadmin_can_deactivate_one_superadmin_if_there_is_another_active_superadmin` | Inactiva uno cuando existe otro. No certifica doble inactivación concurrente. |
| **U05** | Mismo archivo: `test_admin_can_change_role_from_kinesiologo_to_paciente_and_create_paciente_profile_if_missing` | Revisión/confirmación, perfil paciente creado y cero historias clínicas automáticas. |
| **U06** | [ActualizarUsuarioActionTest.php](../../../tests/Feature/Actions/Usuarios/ActualizarUsuarioActionTest.php): `test_updates_basic_data_without_changing_role_and_audits_changes` | Datos básicos, rol conservado y snapshot de auditoría. |
| **U07** | Mismo archivo: `test_changes_role_to_paciente_creates_profile_and_audits_role_change` | Rol cambiado, perfil y evento semántico. |
| **U08** | Mismo archivo: `test_rolls_back_update_and_audit_when_role_change_fails` | Preservación de datos/rol y ausencia de perfil/auditoría al fallar. |
| **H01** | [AccesoDesdeAgendaTest.php](../../../tests/Feature/HistoriaClinica/AccesoDesdeAgendaTest.php): `test_un_rol_no_profesional_no_obtiene_acceso_aunque_tenga_permiso` | Paciente, administrador y superadmin con permiso: 403 sin nombre del paciente. |
| **H02** | Mismo archivo: `test_otra_profesional_con_permiso_no_accede_y_la_reasignacion_revoca_el_acceso` | Permiso no sustituye asignación del turno; reasignación revoca. |
| **H03** | [ConfirmarRevisionDeclaracionTest.php](../../../tests/Feature/HistoriaClinica/ConfirmarRevisionDeclaracionTest.php): `test_permisos_por_rol_se_releen_aunque_el_cache_conserve_la_concesion` | Retira pivotes por SQL tras preparar; confirmación 403 y cero incorporaciones. No inyecta fallo del callback de invalidación. |
| **H04** | Mismo archivo: `test_asignacion_habilitacion_y_paciente_se_revalidan` | Otra profesional, paciente cambiado, turno reasignado y matrícula inactiva bloquean confirmación. |
| **R01** | [RegistrationTest.php](../../../tests/Feature/Auth/RegistrationTest.php): `test_new_users_can_register` | Registro público conserva paciente y perfil sin historia clínica automática. |

Estos métodos pertenecen al corpus histórico de regresión; no son pruebas adicionales a las 708. Cuando se amplíe su alcance o se modifique código relacionado, necesitarán evidencia nueva.

#### Guardas: Unit no equivale siempre a prueba aislada

Archivos:

- [GuardasCertificacionTest.php](../../../tests/Unit/Certificacion/GuardasCertificacionTest.php).
- [GuardasGrp02Test.php](../../../tests/Unit/Certificacion/GuardasGrp02Test.php).

Clasificación basada en su código:

| Clase de escenario | Métodos relevantes | Tipo real |
|---|---|---|
| Configuración/identidad/privilegios controlados | `test_perfil_exacto_se_valida_sin_abrir_conexiones`, `test_rechaza_redirecciones_antes_de_conectar`, `test_rechaza_entorno_cache_y_conexiones_secundarias`, `test_rechaza_identidad_efectiva_distinta`, `test_rechaza_marcador_incorrecto_o_ambiguo`, `test_rechaza_transporte_no_tcp`, `test_rechaza_permisos_globales_comodines_ddl_y_roles` | Unitarias de validación: entradas sintéticas, sin conexión. |
| SQL permitido/prohibido y sanitización | `test_bloquea_sql_peligroso_sin_ejecutarlo`, `test_admite_lecturas_y_dml_acotado_del_orm`, `test_no_expone_material_de_autenticacion_al_rechazar_un_grant` | Unitarias de guardas, sin SQL ejecutado. |
| Conexión transaccional protegida | `test_conexion_impide_commit_exterior_y_revierte_dml_sqlite_en_memoria`, `test_transaccion_anidada_no_confirma_los_cambios_del_test`, `test_commit_prematuro_dentro_de_action_no_puede_confirmar_el_exterior`, `test_ddl_se_rechaza_en_la_conexion_antes_de_llegar_al_driver`, `test_escritura_sin_transaccion_se_rechaza_antes_del_driver` | Integración de componentes con PDO SQLite real. |
| Adaptación SQL Laravel | `test_schema_builder_real_llega_a_la_consulta_validada_sin_ejecutar_sql`, `test_adapta_solo_las_plantillas_reales_a_esquema_y_tabla_vinculados`, `test_binding_alterado_por_callback_se_rechaza_antes_de_pdo` | Integración de gramática/Schema Builder/guardas, con PDO controlado; no MariaDB. |
| GRP-02, plantillas y desvíos | `test_plantillas_preparadas_son_limitadas_y_transaccionales`, `test_rechaza_desviaciones_sin_abrir_conexion` | Unitarias de guardas. |
| GRP-02, Query Builder | `test_sql_real_del_query_builder_y_fecha_carbon_sin_mariadb` | Integración Query Builder/guardas con SQLite; intercepta SQL antes de enviarlo a PDO. |

La auditoría anterior conserva evidencia independiente de 121/196 y 16/21 casos/aserciones de guardas. Aquí se inspeccionó el código, pero no se reejecutaron ni se recertificaron esas cantidades.

#### MariaDB ya preparado

Archivos:

- [ConsultarRolesMariaDbTest.php](../../../tests/Integration/Certificacion/ConsultarRolesMariaDbTest.php).
- [CrearRolesMariaDbTest.php](../../../tests/Integration/Certificacion/CrearRolesMariaDbTest.php).

| ID | Método exacto | Datos, operación y aserciones principales | Estado |
|---|---|---|---|
| **MC01** | `test_piloto_consulta_autorizada_del_listado` | Actor administrador y rol propios; GET filtrado; 200, vista, ID exacto, texto y pivote en `cert`. | Implementado; ejecución actual pendiente. |
| **MC02** | `test_catalogo_autorizado_interseca_definiciones_y_conserva_incidencias` | Desconocido propio más tres clínicos; GET; incidencia y tres reconocidos. | Igual. |
| **MC03** | `test_detalle_muestra_permisos_y_miembros_del_rol_propio` | Rol/permiso/beneficiario propios; GET; IDs exactos. Usa multiplicidad sintética para ámbito, no asignación válida. | Igual. |
| **MC04** | `test_actor_ordinario_no_accede_a_los_tres_recorridos` | Paciente/kinesiologo; tres GET 403. | Dos datasets. |
| **MC05** | `test_visibilidad_de_beneficiarios_segun_el_actor` | Administrador/superadmin, ordinarios, privilegiados y mixto; IDs visibles y recuentos exactos. | Dos datasets. |
| **MC06** | `test_asociaciones_spatie_son_integras_idempotentes_y_distinguen_directos` | Pivotes propios, asignación repetida y auditoría sintética; conteo uno, tres tipos de asociación y mismo PDO. | No certifica cardinalidad de negocio uno: prueba Spatie con inconsistencia deliberada. |
| **MC07** | `test_fallo_de_consulta_se_simula_sin_ddl` | Intercepta SELECT COUNT; 503, simulación alcanzada y error sanitizado. | No usa ALTER/RENAME. |
| **MA01** | `test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion` | Alta por administrador/superadmin; vacío, mismo PDO, replay y nombre equivalente rechazado. | Dos datasets; no descubierto por XML actual. |
| **MA02** | `test_actor_incompatible_y_revision_sin_escritura_funcional` | Revisión sin alta; actor doble/paciente/kinesiologo; tres etapas 403. | Tres datasets; no habilitado. |
| **MA03** | `test_contexto_obsoleto_historico_y_reserva_protegida` | Alta propia, contexto viejo/alterado y reserva histórica; 409/422 y rechazo canónico. | No habilitado. |
| **MA04** | `test_fallo_de_auditoria_revierte_creacion_reserva_revision_y_comprobante` | Interceptor auditoría; 503, nombre/reserva/comprobante ausentes y revisión igual. | No habilitado. |

Son **siete métodos/nueve casos** de consulta y **cuatro métodos/siete casos** de creación. No se encontró fundamento para asignarles un PASS funcional MariaDB actual.

El [README del arnés](../../../tests/Integration/Certificacion/README.md) contiene estados históricos ya superados —por ejemplo, ausencia de GRP-03…06 y una excepción de multiplicidad—. No gobiernan sobre DT-03, la sección 8 técnica y el código actual.

---

## D. Matriz 3 — Pruebas nuevas y ampliaciones

### Contrato común de las propuestas locales

Todos los escenarios siguientes están **ESPECIFICADOS / NO IMPLEMENTADOS / NO EJECUTADOS**, salvo que se indique ampliación de un método existente.

- **Entorno:** Laravel/SQLite `:memory:`, PDO MySQL deshabilitado, arnés anterior validado, servicios aislados.
- **Datos:** sintéticos; actores administrador/superadmin; personalizados Recepción/Coordinación; cuentas `example.test`; permisos reales de Catálogos y tres clínicos cuando corresponda.
- **Preparación:** cada método crea sus propios datos y concilia sólo el esquema en memoria.
- **Aislamiento:** `RefreshDatabase`; fallos inyectados controlados; restauración de dobles/interceptores en el ciclo del test.
- **Éxito:** todas las aserciones concretas de la fila y ninguna escritura ajena. Un rechazo puede producir la evidencia sanitizada exigida, pero nunca una modificación exitosa.
- **Evidencia futura:** ID → archivo/método/dataset → comando → JUnit/exit code → aserciones. No se adjudica el PASS histórico a estas ampliaciones.
- **Riesgo común:** estas pruebas secuenciales no certifican locks, esperas, deadlocks ni aislamiento MariaDB.

Los archivos C/A/G/T corresponden a los cuatro archivos existentes enlazados. Se prefiere ampliarlos antes de crear estructuras paralelas.

### GRP-V11-01 — Mensajes, rol único y catálogo real

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-01-01** | GRP-02; CA-02-01; DT-03.3; UX-03. `RolController`, crear/revisión; ampliar A25. | **Dado** catálogo con ambos permisos reales, o sin delegables registrados, **cuando** se abre crear y se revisa “Coordinación”, **entonces** se informa personalizado único compatible, creación vacía y disponibilidad fiel. Parametrizar ambos estados. Exigir ausencia de “complementario”; no afirmar catálogo vacío cuando existe; cero altas/pivotes antes de confirmar; texto claro cuando no hay delegables. | A25 comprueba controles, no fidelidad de textos. No agrega permisos ni los concede al crear. |

### GRP-V11-02 — Reservas históricas y denominaciones

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-02-01** | GRP-01/03; CA-01-02/06, CA-03-07; DT-02; UX-02. `ConsultarRolesService`, detalle; ampliar C. | **Dado** rol vigente renombrado con reserva inicial/actual y otra identidad ajena, **cuando** administrador/superadmin consulta el detalle, **entonces** ve sólo las denominaciones de esa identidad y su condición reservada. Comparar reservas, roles, pivotes, usuarios/auditorías antes/después; escapar etiquetas. Variante de esquema antiguo: consulta continúa sin consultar una tabla inexistente. | La vista actual sólo muestra una regla general. No propone una ruta nueva para consultar roles de baja ni altera reservas. |
| **GRP-V11-02-02** | GRP-03; CA-03-02/06/07; DT-02; AT-02/05. Normalizador/disponibilidad/revisión; ampliar G. | **Dado** rol A con nombre histórico “Coordinación” y rol B modificable, **cuando** B intenta renombrarse con variantes de caso/tildes/NFD/espacios o nombre de identidad de baja, **entonces** error de denominación y estado de B intacto. Variante: reserva aparece tras revisión; confirmar rechaza sin apropiación. Control positivo: volver al nombre histórico propio, ya cubierto por G01, se conserva sin duplicarlo. | A03 prueba creación; no demuestra este recorrido de renombrado. La variante sobrevenida es secuencial; MDB-02/04 cubren física. |

### GRP-V11-03 — Validaciones y accesibilidad

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-03-01** | GRP-03; CA-03-01/02; UX-04/común; normalizador MAXIMO. Request/formulario; ampliar G. | **Dado** personalizado, **cuando** se revisan nombres de 100 y 101 caracteres, vacío, espacios Unicode y control interior, **entonces** el válido llega a revisión y los inválidos no escriben. Exigir `maxlength=100`, error asociado, propuesta conservada y mismo límite efectivo. Usar provider; no separar cada carácter en un método. | A02/A05 cubren creación/normalizador, no coherencia de renombrado. |
| **GRP-V11-03-02** | GRP-03/04/05; UX común. Formularios compartidos y rol de usuario; ampliar G. | **Dado** error de denominación, permisos o destino, **cuando** se vuelve al formulario, **entonces** hay resumen enfocable, enlaces a IDs reales, etiquetas, `aria-invalid`, ayuda/error asociados y valores seguros conservados. XPath verifica correspondencias y ausencia de HTML crudo. | C25/A25 cubren otras pantallas. DOM no acredita foco real: completar E2E-02/04. |
| **GRP-V11-03-03** | GRP-03/04/05; T-01/03/04; AT-05/09. Requests/contexto/confirmación; ampliar G13/G14/G22. | **Dado** contexto válido propio, **cuando** se cambia actor, sesión, propósito, objetivo, contexto, campos adicionales o se alcanza vencimiento exacto, **entonces** 422/403/409 según la causa y sin modificación/recibo de éxito. Parametrizar operaciones aplicables; comparar estado, no sólo excepción. Para canónicos, solicitud directa no elude protección. | Generaliza controles que hoy están probados sólo en ciertos recorridos. No altera semántica de los tests existentes. |

### GRP-V11-04 — Adicionales de kinesiologo

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-04-01** | GRP-04; CA-04-02/03/04; T-08. Revisión/Action; ampliar G. | **Dado** kinesiologo con tres clínicos asociados y miembros sintéticos, **cuando** administrador y superadmin agregan consultar, luego gestionar con su dependencia, y retiran adicionales mediante revisiones nuevas, **entonces** sólo cambia el delta ordinario. Exigir tres clínicos exactos conservados, herencia de miembro actual y futuro, uso real autorizado de Catálogos y auditoría de beneficiarios/delta sin duplicación. | Positivo completo ausente. Ambos actores son datasets; no se conceden clínicos desde el formulario. |
| **GRP-V11-04-02** | GRP-04; CA-04-03/07; AT-10; G. | **Dado** kinesiologo provisional sin alguno de los obligatorios asociados, **cuando** se abre formulario y se intenta configurar adicionales, **entonces** se informa dependencia AT-10 y se bloquea la modificación; no se completan clínicos automáticamente. Comparar asociaciones, fase y comprobantes. | G10 cubre retiro, no preparación pendiente. Depende sólo de fixtures sintéticos de fase. |

### GRP-V11-05 — Composición, no-op, conflictos y rollback

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-05-01** | GRP-04/05; CA-04-06, DT-03.5; UX-05/06. Revisión compartida; ampliar G17. | **Dado** conjuntos reales válidos, **cuando** se revisan configuración y sustitución, **entonces** altas=`nuevo−anterior`, bajas=`anterior−nuevo`, permanencias=`intersección`, sin duplicados. Usar casos legales: vacío→consultar; consultar+gestionar→consultar; clínicos+consultar→clínicos+consultar+gestionar. Verificar miembros visibles, texto de futuras asignaciones y estado intacto antes de confirmar. | No inventa un tercer permiso para fabricar deltas. G17 no exige diferencias explícitas. |
| **GRP-V11-05-02** | GRP-04/05; CA-04-08, DT-03.8, CA-05-08. Confirmación; ampliar G. | **Dado** conjunto de permisos ya satisfecho o mismo rol destino, **cuando** se confirma y repite, **entonces** `modificado=false`, pivotes y revisión iguales, un comprobante con auditoría nula y cero eventos de cambio. Parametrizar permisos/asignar. | G05 demuestra sólo renombrado. |
| **GRP-V11-05-03** | GRP-03/04/05; CA-03-06, CA-04-07, CA-05-06/08; AT-09. Revisión/snapshot; ampliar G16. | **Dado** propuesta revisada, **cuando** cambia por fixture controlado nombre, permisos, miembros, rol actual o estado relevante del usuario antes de confirmar, **entonces** 409 y conservación del cambio intervenido. Exigir ningún evento de éxito ni comprobante nuevo; distinguir incremento global de discrepancia de snapshot manteniendo revisión. | G16 sólo espera HttpException; no demuestra preservación ni cada dato decisivo. |
| **GRP-V11-05-04** | GRP-03/04; CA-03-04, CA-04-07; T-05. Baja/composición; ampliar G. | **Dado** cambio efectivo válido, **cuando** falla auditoría durante baja o sync de permisos, **entonces** se revierten rol/pivotes, reservas, revisión y comprobante. Parametrizar dos operaciones; comprobar que el fallo fue alcanzado y que filas ajenas siguen iguales. | G15/G24 no cubren esos callbacks de modificación. |
| **GRP-V11-05-05** | GRP-04; CA-04-03/05; T-03/04/08. Policy/revisión/Action; ampliar G10. | **Dado** administrador/superadmin, **cuando** intenta configurar su rol, composición administrativa protegida o conceder clínicos a personalizado, o retirar obligatorio junto con un adicional válido, **entonces** rechazo integral. Exigir cero delta, sin evento exitoso y evidencia D-08.8 sólo cuando corresponda. | Completa actores y propuestas mixtas. No presupone facultades de superadmin fuera de la matriz. |
| **GRP-V11-05-06** | GRP-03/04/05; alternativas de cancelación; UX-04/05/06. HTTP; ampliar G19. | **Dado** propuesta válida de renombrado/baja/permisos/asignación, **cuando** se revisa y se vuelve sin confirmar, **entonces** roles, reservas, pivotes, perfiles, revisión, comprobantes y auditorías siguen iguales. | A12 ya cubre creación; no duplicarla. GET/HEAD de G19 no equivalen a POST de revisión. |

### GRP-V11-06 — Rol del usuario e historia

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-06-01** | GRP-05; CA-05-07/08; DT-03.7; T-07. Action/Usuarios; ampliar G06. | **Dado** cuenta con perfiles históricos pertinentes, matrícula/especialidades, turnos, historia, declaración/versiones y autorías sintéticas, **cuando** cambia legítimamente a personalizado y vuelve mediante revisión nueva, **entonces** conserva IDs, FK, contenido y autorías, sin duplicar perfiles. Comparar filas históricas por ID; autorizar sólo delta rol/auditoría/comprobante/revisión. El perfil retenido no concede acceso clínico mientras el rol no corresponde. | G06 sólo prueba una fila profesional. Reutilizar fixtures clínicos existentes; no crear otro dominio clínico. |
| **GRP-V11-06-02** | GRP-05; CA-05-02/06; UX-06. Selector/Request/revisión; ampliar G. | **Dado** usuario ordinario válido, **cuando** recibe destino omitido, cero, array, inexistente, de baja, api o con permisos incompatibles, **entonces** validación/no disponibilidad/conflicto según capa, rol previo intacto y ningún perfil creado. Selector ofrece sólo destinos vigentes compatibles con clasificación. | G20 cubre array; añadir sólo variantes faltantes y conservar esa prueba. |
| **GRP-V11-06-03** | GRP-05; CA-05-01/02/06; DT-03.2. Controlador/revisión; ampliar G11. | **Dado** cuenta operativa con cero o dos roles, **cuando** se intenta abrir/revisar sustitución, **entonces** se informa incidencia y no se elige primero ni normaliza. Exigir asociaciones originales exactamente iguales y ausencia de modificación. No aplicar al registro público incompleto. | La cardinalidad se prueba hoy principalmente como autoridad del actor, no como objetivo de la sustitución. |
| **GRP-V11-06-04** | GRP-05; CA-05-03/04/05/08; DT-01/03. Ruta específica; ampliar G/U. | **Dado** administrador y superadmin con objetivos propios, ordinarios y privilegiados, **cuando** se intenta autoasignación, promoción no habilitada o sustitución de superadmin ajeno, **entonces** denegación sin revelar objetivo fuera de ámbito ni cambiar su rol. Control positivo: transición ordinaria expresamente permitida. Exigir que edición antigua no evite revisión. | U02 no demuestra el nuevo recorrido ni un superadmin objetivo distinto del actor. |

### GRP-V11-07 — Consulta efectiva

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-07-01** | GRP-06; CA-06-01/03/04/05; UX-07. Controller/vista; ampliar G12. | **Dado** cuenta propia/ordinaria/privilegiada autorizada, canónico/personalizado, activa/inactiva y perfil conocido completo/incompleto, **cuando** se consulta, **entonces** identidad, clasificación, estado y condiciones conocidas correctos. Fuera de ámbito: respuesta sin datos. No consultar expedientes, declaraciones ni pacientes para calcular acceso clínico global. | Faltan clasificación y condiciones específicas. No utilizar indiscriminadamente `perfilCompleto()` si obliga a consultar declaración clínica. |
| **GRP-V11-07-02** | GRP-06; CA-06-01/02; DT-03.9. Resolvedor/consulta; ampliar G. | **Dado** cero/múltiples roles, rol retirado o guard no válido, **cuando** se consulta, **entonces** incidencia, sin unión heredada válida y sin reparar asociaciones. Caso válido con dos permisos: cada uno aparece una vez con mismo rol fuente. | G11 no inspecciona esta pantalla. |
| **GRP-V11-07-03** | GRP-06; CA-06-01/06; AT-07/10; T-02/08. Controller/resolvedor; ampliar G. | **Dado** directo clínico provisional o residual en fase pendiente/activa, **cuando** se consulta, **entonces** se distingue directo de heredado. Antes de transición no rotularlo herencia; en fases heredadas no usarlo como fuente válida. Verificar herencia real por pivote y snapshots iguales. | C14/T01 no comprueban todos estos mensajes de GRP-06. Fases se preparan como fixture, sin ejecutar AT-10 real. |
| **GRP-V11-07-04** | GRP-06; CA-06-02/04/06; T-06/07. Consulta tras sustitución; ampliar G. | **Dado** rol anterior con gestionar+consultar y destino con consultar o vacío, **cuando** se sustituye y luego consulta con relaciones antiguas precargadas, **entonces** sólo aparece herencia nueva, sin duplicados ni acumulación. Tomar snapshot después de la sustitución y antes de consultar; la consulta no cambia nada. Probar rechazo clínico administrativo donde aplica. | G12 verifica cero auditorías, no vigencia tras sustitución ni conservación integral. |
| **GRP-V11-07-05** | GRP-06; excepción 3.c; CA-06-06; UX-07. Consulta/error; ampliar G. | **Dado** fallo sintético en lectura de roles/permisos, **cuando** se solicita la pantalla, **entonces** respuesta de error sin permisos parciales presentados como vigentes, sin SQL ni datos restringidos y con retorno/reintento comprensible. Comparar persistencia; no imponer un código distinto sin justificarlo en implementación. | No hay prueba específica de indisponibilidad de este recorrido. No se declara un FAIL actual sin ejecución. |

### GRP-V11-08 — Revocación e invalidación

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-08-01** | GRP-04/05; T-06/07; AT-09. Confirmación/callback/resolvedor; ampliar G08. | **Dado** sesión y relaciones/cache precargadas, **cuando** se revoca permiso o sustituye rol y falla específicamente la invalidación posterior, **entonces** modificación sigue confirmada una sola vez, advertencia técnica sanitizada y siguiente operación protegida denegada. Exigir callback alcanzado, auditoría/comprobante únicos, permiso restante utilizable, sesión autenticada cuando corresponde e historia intacta. | Inyectar el fallo después de la modificación, sin hacer fallar primero hooks de Spatie. Laravel de testing ejecuta callbacks al cerrar la transacción interna; esto prueba callback lógico, no commit físico entre procesos. |
| **GRP-V11-08-02** | GRP-02…05; T-01/06; D-09.4/8/11. Confirmaciones; ampliar A10/G21. | **Dado** revisión o comprobante ya confirmado, **cuando** actor pierde membresía válida, actividad o verificación antes de confirmar/repetir, **entonces** denegación actual y ningún nuevo cambio. Parametrizar operaciones pertinentes; preservar resultado histórico previo. | Extiende casos existentes sin convertir replay en autoridad. Carreras reales en MDB-03/09. |

### GRP-V11-09 — Rechazos D-08.8

| ID | Fuente / componente / destino | Dado / Cuando / Entonces, datos y aserciones | Necesidad y diferencia |
|---|---|---|---|
| **GRP-V11-09-01** | D-08.8/9/12; AT-08; GRP-02…05. Requests/Policies/revisión/confirmación; ampliar G/A. | **Dado** intento identificable de autoescalamiento, delegación reservada, alteración de canónico o modificación fuera de ámbito, **cuando** se rechaza en la primera capa aplicable, **entonces** queda un evento diferenciado sanitizado con actor persistido, operación, categoría, resultado y objetivo seguro; cero cambios exitosos. Probar rutas directas y confirmación con autoridad cambiada. | Actualmente el registro se concentra en `ConfirmarGestionRolesService`; creación no comparte ese registrador. No exige registrar toda validación. |
| **GRP-V11-09-02** | D-08.13; T-01/05. Registrador/denegación; ampliar G. | **Dado** intento prohibido, **cuando** falla la auditoría del rechazo, **entonces** la operación continúa denegada, no modifica dominio ni genera comprobante de éxito y no filtra excepción/credenciales. | Falta demostración explícita de “fallar al auditar nunca concede”. |
| **GRP-V11-09-03** | D-08.7/9/12; DT-01. Auditoría y HTTP; ampliar G25. | **Dado** intento rechazado y campos sintéticos sensibles marcados, **cuando** se registra/consulta evidencia, **entonces** no persisten contexto cifrado, token, contraseña, contenido clínico o payload completo; una solicitud no duplica eventos. Controles negativos: GET ordinario, formulario incompleto, no-op y conflicto simple no se registran como modificación exitosa ni se clasifican automáticamente como ataque. | Valida minimización, clasificación y alcance del registro, no sólo existencia de una fila. |

### MariaDB: especificación futura

El arnés actual no admite seleccionar individualmente todos sus métodos:

- El lanzador sólo acepta `Piloto` o `GRP01`.
- `Piloto` selecciona MC01.
- No admite filtros, archivos ni argumentos PHPUnit arbitrarios.
- El XML sólo descubre consulta.
- El preflight exige 65 tablas y 62 migraciones; el repositorio contiene 64 migraciones.
- La clase base limita clases admitidas, tablas y transacciones.
- Las pruebas transaccionales no pueden acreditar commit exterior, callbacks físicos ni otras conexiones.

Por tanto, **no existe todavía un comando seguro certificado para ejecutar individualmente cualquier prueba MariaDB**. Es un déficit del arnés que debe resolverse antes de certificarlas.

Contrato obligatorio de preparación futura:

1. Selector cerrado por ID de caso y variante, validado antes de acceder a credenciales.
2. Correspondencia revisable ID → clase → método → dataset.
3. Rechazo de IDs desconocidos; nunca aceptar opciones PHPUnit libres.
4. Destino/cuenta/esquema autorizados para esa corrida; preflight independiente de preparación DDL.
5. Fixtures por método y namespace, sin dependencia del orden.
6. Transacción y rollback para casos ordinarios; verificación de IDs/pivotes después.
7. Campaña distinta para DDL y conexiones con commits.
8. Evidencia por método: comando exacto finalmente implementado, identidad sanitizada, preparación, aserciones, salida y limpieza.

La forma propuesta `-Caso MDB-xx -Variante ...` es **un contrato futuro**, no un parámetro existente ni un comando autorizado actualmente.

| ID futuro / fuentes | Preparación y operación individual | Aserciones físicas y aislamiento | Dependencia / diferencia |
|---|---|---|---|
| **MDB-01** — CA-02-06, T-05 | Actor/rol propios; crear, repetir y fallar auditoría, mediante variantes separadas de MA01/MA04. | Reserva/rol/auditoría/comprobante/revisión atómicos; mismo PDO; rollback y ausencia de IDs propios. | Actualizar baseline/selección; no repetirlo como SQLite. |
| **MDB-02** — DT-02, CA-02-03/04, CA-03-02/07 | Dos identidades sintéticas, variantes Unicode y claves largas; comprobar índice completo y FK. | Igualdad por normalizador, diferencias interiores preservadas, unicidad binaria y RESTRICT reales; sin truncamiento. | DDL ya preparado fuera del test. Ensayo de estructura preferentemente descartable. |
| **MDB-03** — CA-02-05/06, T-01/06 | Dos conexiones/procesos: misma creación/replay y revocación de actor frente a confirmación; barreras explícitas. | Una creación/auditoría por solicitud reconocida; sin autoridad si revocación consolidó primero. | Destino descartable y commits autorizados; no usar transacción exterior ordinaria. |
| **MDB-04** — CA-03-06, CA-04-07 | Dos revisiones y conexiones sobre mismo rol: renombrados, reservas equivalentes o configuraciones. Cada variante prepara datos propios. | Un resultado válido y conflicto de la otra propuesta; sin sobrescritura silenciosa; auditorías sólo de cambios reales. Verificar desde conexión nueva. | Ambos órdenes forzados; no inferir concurrencia de un incremento manual de revisión. |
| **MDB-05** — CA-03-05/07, D-09.10 | Conexión A asigna; B da baja. Repetir con orden inverso sobre fixtures nuevos. | Si asignación gana, baja rechazada; si baja gana, asignación rechazada. Ninguna referencia operativa inválida. | Limpieza por namespace tras finalizar conexiones; historial del fixture preservado hasta verificar. |
| **MDB-06** — CA-04-04/07/08, T-05 | Configurar adicionales de kinesiologo, no-op y fallo de auditoría con fixtures propios. | Obligatorios intactos, delta exacto, beneficiarios históricos, comprobante nullable y rollback real. | Actualizar guardas de composición; no modificar miembros reales del canónico permanente por inferencia. |
| **MDB-07** — CA-05-01/07/08 | Sustitución con historia sintética y dos sustituciones simultáneas sobre la misma cuenta. | Un rol final, historia/autorías iguales, conflicto sin acumulación; fallo de auditoría revierte perfil/pivote. | Variante ordinaria transaccional y variante concurrente separadas. |
| **MDB-08** — CA-05-05 | Dos superadmins sintéticos; dos inactivaciones independientes, con actores/objetivos definidos por reglas actuales. | Nunca quedan cero activos por la carrera; operación perdedora rechazada; auditoría coherente. | Destino descartable; ambos órdenes; no ejecutar contra cuentas administrativas permanentes. |
| **MDB-09** — T-06/07, AT-09 | Conexión clínica con contexto/relaciones antiguas frente a revocación o sustitución administrativa. Incluir fallo de invalidación posterior. | Revocación antes del punto decisivo → denegación; operación protegida primero → puede terminar y siguiente denegada. Historia válida no se revierte retrospectivamente. | REPEATABLE READ, lecturas bloqueantes actuales, procesos independientes y locks clínicos conservados. |
| **MDB-10** — D-07, AT-10, T-02/05/08 | Cinco profesionales sintéticos, 15 directos y miembros adicionales; inventariar/aplicar/verificar en procesos nuevos. | Herencia antes de retirar; exactamente 15 retirados, cero residuales, ajenos iguales; fase pendiente hasta verificación; replay y fallo posterior sin restauración automática. | Operación excepcional, commit físico y autorización propia; no activación real. |
| **MDB-11** — AT-02, migraciones 000001/000002 | Copia descartable con IDs/pivotes preexistentes; revisar y aplicar únicamente DDL autorizado; conciliar en etapa distinta. | IDs/FK/pivotes conservados, índices/collation/CHECK efectivos, comprobantes nullable, definiciones reales; DDL parcial detectado. | Preparación de esquema separada de pruebas funcionales; no rollback prometido para DDL. |

Archivos futuros propuestos, sujetos a aprobación: ampliar los dos existentes y añadir suites focalizadas de gestión, revocación y transición bajo `tests/Integration/Certificacion/`. No se crearon.

### E2E y aceptación futuras

Infraestructura única, pendiente de preparación autorizada: servidor de pruebas, base descartable compartida con el servidor —por ejemplo SQLite en archivo temporal—, navegador, cookies/storage/cache aislados y servicios simulados.

| ID | GRP / fuente | Recorrido y datos | Comprobaciones / evidencia |
|---|---|---|---|
| **E2E-01** | 01; UX-01/02 | Administrador/superadmin, listado→filtros→página→detalle con reservas→catálogo. | Clasificación, fuentes, vacíos, ámbito, retorno, teclado y móvil. Capturas más aserciones, sin datos reales. |
| **E2E-02** | 02/03; UX-03/04 | Crear vacío; nombre inválido; renombrar; cancelar; baja sin miembros y rechazo con inactivo. | Textos DT-03/catálogo, foco/errores, confirmación servidor y nombres reservados. |
| **E2E-03** | 04; UX-05 | Configurar Catálogos sobre rol con miembros; revisar delta; confirmar; usar capacidad y revocarla. | Altas/bajas/permanencias, impacto autorizado, obligatorios fijos y siguiente operación denegada. |
| **E2E-04** | 05; UX-06 | Desde Usuarios, seleccionar destino único clasificado, revisar sustitución y confirmar; intento propio prohibido. | Conservación de datos, selector compatible, ausencia de acumulación y errores accesibles. |
| **E2E-05** | 06; UX-07 | Consultas propia/ordinaria/privilegiada; vacío/incidencia; procedencia por fase. | Clasificación/condiciones/fuentes, sin actuar como usuario ni enlaces a expedientes; responsive. |

Aceptación humana: revisión breve de esos recorridos, claridad del impacto, teclado y mobile. Estado separado del resultado automatizado: **PENDIENTE**.

---

## E. Matriz 4 — Demostraciones ante la cátedra

Todos los comandos siguientes son **futuros y condicionados al arnés seguro de C**. No se ejecutaron ahora.

### DEM-01 — GRP-01: consulta sin modificaciones

**Identificación:** CA-GRP-01-06; C21, `test_get_head_no_cambian_asociaciones_usuarios_ni_auditoria`.

**Objetivo:** demostrar que consultar roles/permisos no cambia la estructura de autorización ni genera auditoría de modificación.

**Preparación:** administrador sintético, profesional con directos; snapshot ordenado de siete tablas.

**Ejecución:** GET y HEAD de listado, detalle de paciente y catálogo.

**Aserciones:** respuestas 200; GET con `Cache-Control` privado/no-store; igualdad exacta de inventarios.

**Resultado esperado:** ninguna diferencia en esas tablas.

**Fallo detectable:** una consulta que sincronice permisos, normalice membresías o registre un cambio administrativo.

**Aislamiento:** `RefreshDatabase`, PDO SQLite y rollback. El snapshot no incluye toda la historia clínica; no atribuirle ese alcance.

**Comando:**

```powershell
Invoke-GrpMetodo -Archivo C -Metodo 'test_get_head_no_cambian_asociaciones_usuarios_ni_auditoria'
```

**Explicación oral:** «Guardo el estado de las tablas de autorización, hago consultas normales y HEAD, y comparo el estado final. Un HTTP 200 no basta: la igualdad prueba que estas consultas no modificaron esas tablas».

### DEM-02 — GRP-02: creación vacía y auditada

**Identificación:** CA-GRP-02-01/02/06; A01.

**Objetivo:** demostrar creación autorizada sin asignaciones implícitas y con trazabilidad atómica.

**Preparación:** canónicos conciliados, administrador y denominación con espacios exteriores.

**Ejecución:** listado, formulario, POST de revisión y POST de confirmación con cookie/contexto; luego detalle.

**Aserciones:** revisión sin alta; nombre normalizado, guard web, personalizado vigente, cero permisos/usuarios; creador no asignado; reserva, auditoría, un comprobante y revisión +1.

**Resultado esperado:** una identidad nueva vacía.

**Fallo detectable:** crear durante revisión, autoasignar, omitir reserva/auditoría o duplicar resultado.

**Aislamiento:** fixtures y esquema exclusivamente en memoria.

**Comando para administrador:**

```powershell
Invoke-GrpMetodo -Archivo A -Metodo 'test_ca01_ca02_recorrido_crea_identidad_vacia_y_ca06_audita' -Dataset 0
```

**Explicación oral:** «La revisión sólo presenta la propuesta. La confirmación crea el rol y su evidencia juntos. Verifico explícitamente que crear una definición no conceda permisos ni asigne usuarios».

### DEM-03 — GRP-03: identidad histórica al renombrar

**Identificación:** CA-GRP-03-01/03/07; G01.

**Objetivo:** distinguir renombrar una identidad de crear otro rol.

**Preparación:** Recepción, usuario asignado y permiso real consultar Catálogos.

**Ejecución:** preparar contexto, renombrar a Coordinación, repetir el mismo contexto y volver al nombre histórico propio con revisión nueva.

**Aserciones:** resultado repetido igual, ID de rol del usuario conservado, permiso vigente, una auditoría/comprobante para la primera operación, ambas reservas y retorno permitido a Recepción.

**Resultado esperado:** misma identidad y asociaciones, con etiquetas históricas protegidas.

**Fallo detectable:** crear un rol nuevo, perder permiso/membresía, duplicar replay o prohibir recuperar un nombre propio.

**Aislamiento:** Action real sobre SQLite transaccional.

**Comando:**

```powershell
Invoke-GrpMetodo -Archivo G -Metodo 'test_renombrar_preserva_identidad_permisos_usuarios_y_reserva_ambos_nombres'
```

**Explicación oral:** «El nombre cambia, pero las relaciones siguen apuntando al mismo ID. Las reservas impiden que otra identidad se apropie del nombre anterior; la propia identidad sí puede recuperarlo».

### DEM-04 — GRP-04: dependencia y consumidor real

**Identificación:** CA-GRP-04-01/07; G09.

**Objetivo:** demostrar que un permiso delegable representa una operación real y respeta dependencias.

**Preparación:** personalizado vacío y administrador; IDs de consultar/gestionar Catálogos.

**Ejecución:** intenta revisar gestionar solo; luego configura ambos; autentica beneficiario, abre formulario y crea jurisdicción sintética.

**Aserciones:** error `permisos` ante dependencia ausente; formulario 200, POST sin errores y jurisdicción persistida con nombre previsto.

**Resultado esperado:** gestionar requiere consultar y permite la operación implementada.

**Fallo detectable:** aceptar composición incompleta o mostrar un permiso que no habilita su consumidor.

**Aislamiento:** creación de catálogo exclusivamente en memoria y rollback.

**Comando:**

```powershell
Invoke-GrpMetodo -Archivo G -Metodo 'test_gestionar_catalogos_exige_consultar_y_habilita_operacion_real'
```

**Explicación oral:** «Primero pruebo una combinación inválida. Después configuro la combinación válida y uso la funcionalidad protegida; así demuestro que el catálogo no contiene una capacidad decorativa».

### DEM-05 — GRP-05: rollback de sustitución y perfil

**Identificación:** CA-GRP-05-06/08; T-05; G24.

**Objetivo:** demostrar que una falla tardía no deja rol ni perfil parcialmente modificados.

**Preparación:** cuenta con personalizado y sin paciente; propuesta hacia paciente; trigger temporal que aborta auditoría.

**Ejecución:** Action de sustitución real; captura la excepción y elimina trigger en `finally`.

**Aserciones:** excepción sintética prevista, rol original único, perfil paciente ausente y cero comprobantes.

**Resultado esperado:** operación rechazada con estado anterior.

**Fallo detectable:** `syncRoles` o perfil fuera de transacción, o comprobante de una operación fallida.

**Aislamiento:** trigger exclusivamente SQLite en memoria. No copiar esta técnica a la base permanente MariaDB.

**Comando:**

```powershell
Invoke-GrpMetodo -Archivo G -Metodo 'test_rollback_de_cambio_revierte_rol_y_perfil_creado'
```

**Explicación oral:** «Provoco un fallo después de iniciar el cambio. Compruebo que la transacción deshace tanto la sustitución como el perfil recién creado y que no queda un comprobante de éxito».

### DEM-06 — GRP-06: fuente y ámbito de consulta

**Identificación:** CA-GRP-06-01/05; G12.

**Objetivo:** demostrar consulta informativa y protección de cuenta privilegiada ajena.

**Preparación:** administrador, usuario Recepción con consultar y superadmin ajeno.

**Ejecución:** consulta usuario ordinario, propia cuenta, superadmin ajeno y listado Usuarios.

**Aserciones:** etiqueta Consultar catálogos y Fuente Recepción; propia 200; ajena 404; correo ajeno no visible y cero auditorías.

**Resultado esperado:** información permitida con procedencia, sin exposición privilegiada.

**Fallo detectable:** conceder consulta fuera de ámbito, fuente incorrecta o auditar la consulta como modificación.

**Aislamiento:** datos sintéticos y rollback.

**Límite didáctico:** explicar que este test todavía no demuestra igualdad de todas las tablas; GRP-V11-07 amplía esa garantía.

**Comando:**

```powershell
Invoke-GrpMetodo -Archivo G -Metodo 'test_consulta_efectiva_respeta_ambito_y_no_escribe'
```

**Explicación oral:** «Compruebo de dónde viene el permiso y a quién puedo consultar. El 404 del objetivo privilegiado evita revelar su información. La ausencia de auditorías es una aserción concreta, no una prueba completa de inmutabilidad».

### DEM-07 — Unitaria auténtica: rechazo previo a conexión

**Identificación:** guarda operacional; `GuardasCertificacionTest::test_rechaza_redirecciones_antes_de_conectar`.

**Objetivo:** validar que una configuración insegura sea rechazada sin abrir base.

**Preparación:** arrays sintéticos de conexión; provider cambia una condición cada vez.

**Ejecución:** invoca directamente la guarda estática de configuración.

**Aserción:** `RuntimeException` esperada.

**Resultado esperado:** la guarda rechaza destino/puerto/usuario/driver u overrides no admitidos.

**Fallo detectable:** aceptar una redirección insegura.

**Aislamiento:** no crea aplicación ni PDO ni datos; entradas controladas.

**Comando, seleccionando el método y sus variantes:**

```powershell
Invoke-GrpMetodo -Archivo U -Metodo 'test_rechaza_redirecciones_antes_de_conectar'
```

**Explicación oral:** «Esta sí es unitaria: entrego datos al validador sin conectar. No demuestra que MariaDB funcione; demuestra que una configuración fuera del contrato se bloquea antes».

### DEM-08 — Integración MariaDB futura

**Identificación:** MC01 como demostración inicial; posteriormente MDB-02 o MDB-05 para garantías del motor.

**Objetivo inicial:** demostrar HTTP, ORM y asociaciones sobre MariaDB autorizado.

**Preparación:** preflight, cuenta runner prevista y fixtures propios dentro de transacción exterior.

**Ejecución:** GET filtrado del listado y consulta de la asociación en conexión `cert`.

**Aserciones:** 200, vista/ID/contenido exactos y pivote persistido en esa transacción; después, ausencia de fixtures al revertir.

**Resultado esperado:** datos visibles dentro de la transacción y ninguna fila propia después del rollback.

**Fallo detectable:** conexión distinta, asociación ausente o fixture superviviente.

**Aislamiento:** arnés protegido, rollback y comprobaciones por IDs; AUTO_INCREMENT puede avanzar.

**Comando:** existe el piloto cerrado del README, pero **no se presenta aquí como seguro ni ejecutable sobre el estado actual**. Primero deben actualizarse baseline, guardas y autorización de la corrida. Para cualquier otro método, implementar selector individual cerrado.

**Explicación oral:** «Aquí el motor sí es MariaDB. El rollback elimina las filas de prueba, pero no restaura contadores ni protege otra conexión. Una prueba de locks requiere otra campaña con conexiones independientes».

---

## F. Regularización funcional mínima

| Corrección | Fuente / defecto observado | Ubicación y cambio mínimo propuesto | Tests / aceptación | Riesgo y dependencia |
|---|---|---|---|---|
| **RF-01 — Reservas visibles** | UX-02, DT-02: detalle sólo explica regla general. | [ConsultarRolesService](../../../app/Services/RolesPermisos/ConsultarRolesService.php) y [detalle](../../../resources/views/roles/show.blade.php): recuperar reservas propias cuando exista estructura; mostrarlas escapadas e informativas. | 02-01; C13–C21. Nombres de esa identidad visibles y consultas sin escritura. | Compatibilidad de esquema antiguo; no abrir acceso general a roles retirados. |
| **RF-02 — Textos DT-03 y catálogo** | Crear dice “complementario”; crear/revisión afirman catálogo delegable vacío. | [Crear](../../../resources/views/roles/create.blade.php), [revisión](../../../resources/views/roles/review.blade.php) y datos de `RolController`: mensajes derivados del catálogo real reconocido/registrado. | 01-01; A01/A25. Alta sigue vacía aunque haya delegables. | Evitar contar definiciones desconocidas o conceder automáticamente. |
| **RF-03 — Límite y errores** | UX común/04: input y Request renombrado permiten 255; normalizador admite 100; errores sin enlaces/foco/aria. | [GestionRolesRequest](../../../app/Http/Requests/GestionRolesRequest.php), [operación](../../../resources/views/roles/operacion.blade.php), [rol usuario](../../../resources/views/usuarios/rol.blade.php): alinear validación sin introducir otra normalización; completar asociaciones accesibles. | 03-01/02/03; G13/G19/G20/G22. | Longitud Unicode normalizada y valor conservado; no usar truncamiento. |
| **RF-04 — Delta explícito** | UX-05/06, DT-03.5: comparación actual muestra dos conjuntos, sin altas/bajas/permanencias. | [RevisarGestionRolesService](../../../app/Services/RolesPermisos/RevisarGestionRolesService.php), [revisión compartida](../../../resources/views/roles/revision-operacion.blade.php): calcular diferencias en servidor y presentarlas con etiquetas y vacíos. | 05-01/02; G17. Igualdad con conjuntos autoritativos y miembros visibles. | No recalcular desde cliente ni modificar snapshot/comprobante sin necesidad. |
| **RF-05 — Adicionales kinesiologo** | CA-04-04: flujo positivo no cubierto; código permite catálogo aplicable. | [ConfigurarPermisosRolAction](../../../app/Actions/RolesPermisos/ConfigurarPermisosRolAction.php), revisión/catálogo: primero ampliar pruebas; modificar dominio sólo si evidencian defecto. | 04-01/02, 05-04/05. | No usar administración ordinaria para completar AT-10. |
| **RF-06 — Selector compatible y clasificado** | UX-06: opciones por nombre no explican clasificación ni filtran toda composición antes de ofrecer. | [RolesUsuarioController](../../../app/Http/Controllers/RolesUsuarioController.php), [RolesAsignablesService](../../../app/Services/RolesPermisos/RolesAsignablesService.php), vista rol: reutilizar compatibilidad vigente para opciones y validación final. | 06-02/03/04; G17/G18/G20. | No crear segundo motor de reglas ni habilitar nuevas promociones. |
| **RF-07 — Impacto y conservación** | DT-03.5/7; CA-05-07: impacto incompleto y prueba histórica limitada. | Vista compartida y [CambiarRolUsuarioAction](../../../app/Actions/RolesPermisos/CambiarRolUsuarioAction.php): completar presentación; ampliar fixtures/aserciones antes de tocar Action. | 05-01/02, 06-01. | Perfiles conservados no acreditan permisos clínicos. |
| **RF-08 — Consulta efectiva completa** | UX-07: falta clasificación y condiciones conocidas específicas. | [Controller](../../../app/Http/Controllers/PermisosEfectivosUsuarioController.php), [vista](../../../resources/views/usuarios/permisos-efectivos.blade.php), resolvedor: datos administrativos mínimos y procedencia correcta. | 07-01…05. | No leer contenido clínico para construir “autorización global”; no presentar estado incompleto como vigente. |
| **RF-09 — Rechazos diferenciados** | D-08.8/13: registro concentrado en confirmación; etapas anteriores y creación quedan fuera. | [RegistrarRechazoGestionRoles](../../../app/Services/RolesPermisos/RegistrarRechazoGestionRoles.php), Requests, puntos de Policy/revisión y confirmaciones. Reutilizar `AuditoriaService`; clasificar una vez en el punto de rechazo efectivo. | 09-01…03; G03/G22/G25. | Sin payloads completos, duplicación por capas ni log indiscriminado; fallo del registro conserva denegación. |
| **RF-10 — Revocación ante caché fallida** | AT-09; falta cobertura específica, no defecto actual demostrado. | [ConfirmarGestionRolesService](../../../app/Services/RolesPermisos/ConfirmarGestionRolesService.php), [ResolverPermisosEfectivos](../../../app/Services/RolesPermisos/ResolverPermisosEfectivos.php): prueba focalizada; corregir sólo si falla. | 08-01/02; G08/G21; H03. | Diferenciar callback lógico SQLite de commit físico y procesos persistentes. |

### Alcance exacto de D-08.8

La obligación comprende intentos rechazados de:

1. Autoescalamiento.
2. Delegación reservada.
3. Alteración de roles protegidos.
4. Modificación fuera del ámbito autorizado.

No exige convertir automáticamente en esos eventos:

- Una consulta ordinaria.
- Un campo obligatorio vacío.
- Cualquier 422.
- Un no-op.
- Todo conflicto de revisión.
- Una definición desconocida, sin contexto adicional que la identifique como intento protegido.

El registro actual guarda operación, objetivo solicitado y código, pero no diferencia explícitamente las cuatro categorías. La regularización debe añadir esa distinción y cubrir rechazos anteriores a confirmar, sin copiar propuestas, contextos ni información clínica.

No se propone cambiar decisiones congeladas.

---

## G. Bloques de implementación

### Secuencia mínima razonable

| Bloque | Objetivo / GRP | Cambios y responsabilidades | Pruebas | Dependencias / cierre | Autorización futura exacta |
|---|---|---|---|---|---|
| **B-L — Regularización local conjunta** | Los seis GRP | RF-01…10; cambios acotados en componentes enumerados, ampliación PHPUnit y seguimiento existente. | GRP-V11-01…09; métodos focalizados y regresión H. | Matriz aprobada, arnés SQLite validado. Cierre con JUnit nuevo, sintaxis/Pint acotados, diff y build pertinente. | Código/vistas/Requests/servicios necesarios, tests y documentación; ejecución local aislada. Sin MariaDB ni infraestructura. |
| **B-A — Preparación de certificación** | Transversal | Actualizar baseline deliberadamente, selección individual cerrada, guardas/XML/lanzador y suites futuras. | Guardas Unit/componentes, SQL compilado y pruebas offline. | Diseño operativo revisable; documentar límites de cada tipo de ensayo. | Edición y verificación offline de arneses; sin credenciales ni conexiones. |
| **B-M — Campaña física descartable** | Persistencia/concurrencia | MDB-01…11 por dependencias; esquema separado de tests; conexiones/commits especiales separados de transaccionales. | Casos individuales reproducibles y ambas órdenes de carreras. | Destino, cuentas, DDL, arranque, fixtures/limpieza y efectos aprobados. | Operación específica del destino descartable; no bases permanentes. |
| **B-E — E2E y aceptación** | Los seis GRP | Una infraestructura compartida; cinco recorridos E2E y aceptación humana. | E2E-01…05. | Recorridos locales estables; entorno aislado autorizado. | Dependencias/navegador, servidor y base descartable; no inferidos de esta matriz. |

Dentro de B-L pueden organizarse tres etapas técnicas sin pedir una autorización por test:

1. Presentación, validación, selector y consulta.
2. Ampliaciones de dominio/seguridad, con corrección sólo donde resulte necesaria.
3. Regresión proporcionada, documentación y revisión.

### Operaciones que permanecen separadas

No quedan absorbidas por esos bloques:

- Actualización persistente de esquema mediante 000001/000002.
- Conciliación administrativa.
- Corrida específica sobre `kinesiosoftcert`.
- Inventario/aplicación/verificación de AT-10 permanente.
- Aplicación posterior sobre `kinesiosoft_db`.
- Staging, commit y push.

Cada operación conserva destino, corrida y efectos propios. La aprobación de la matriz no los autoriza.

---

## H. Matriz de regresiones

| Cambio/bloque | Métodos individuales prioritarios | Archivo/grupo posterior | Contratos afectados | Evidencia conservada y ampliación |
|---|---|---|---|---|
| B-L: reservas y mensajes | C13/C14/C16/C20/C21; A01/A03/A04/A20/A25; G01/G02 | C y A cuando cambien sus vistas/servicios compartidos. | Consulta, esquema antiguo, catálogo real, nombres, creación vacía. | PASS histórico conservado; modificaciones nuevas exigen resultados nuevos. |
| B-L: errores/contextos | C25, A25; G13/G14/G19/G20/G22 | G y pruebas de Request afectadas. | HTTP, accesibilidad estructural, sesión/contexto y rechazo de campos. | Ampliar a navegador sólo en B-E; DOM no certifica foco. |
| B-L: composición y delta | G08/G09/G10/G17/G23/G26 | G; consumidores de Catálogos afectados si cambia autorización compartida. | Dependencias, clínicos, beneficiarios, no-op, rollback y revocación. | Si sólo cambia presentación, no repetir automáticamente diez suites de controladores. |
| B-L: sustitución/selector | G06/G07/G18/G20/G24; U01…U08; R01 | G, `UserControllerTest`, `ActualizarUsuarioActionTest` y creación/estado de Usuarios si se tocan. | Rol único, perfiles, registro público y privilegiados. | Puerta más amplia sólo si se modifica capacidad compartida de asignación/alta. |
| B-L: consulta efectiva | G12/G23; C18/C19; H01 | G y consultas administrativas relacionadas. | Ámbito, procedencia, lectura sin efectos y separación clínica. | No ejecutar historias completas por cambiar sólo textos; sí si se toca resolvedor. |
| B-L: resolvedor/caché | G08/G11/G21; H01–H04; T01/T04 | Cuatro archivos GRP más archivos clínicos de autorización afectados. | Revocación, cardinalidad, provisionalidad, permisos clínicos. | Es el disparador principal para ampliar regresión clínica. |
| B-L: auditoría rechazos | G03/G15/G22/G24/G25; A18 | G/A y consulta/exportación de auditoría si cambia su filtrado/snapshot. | Atomicidad, sanitización, ámbito y no duplicación. | No repetir exportación si no cambia su contrato, pero verificarla si se agregan campos que alteren exposición. |
| B-A | Guardas de configuración/SQL/conexión y selección por ID | Ambas clases de guardas y pruebas offline nuevas. | Bloqueo previo a conexión, baseline, allowlists y aislamiento. | No atribuir PASS MariaDB al SQL compilado ni a un PDO SQLite. |
| B-M | Método/caso físico correspondiente, individual | Grupo focalizado de motor según dependencia. | DDL/FK/collation/locks/REPEATABLE READ/commits. | No ejecutar toda campaña por una variación de texto. |
| B-E | Escenario afectado | Cinco recorridos al cierre del módulo. | Navegación, teclado, responsive, confirmaciones y comprensión. | Aceptación humana separada del verde automatizado. |

**Puerta local propuesta de cierre de B-L:**

- Escenarios nuevos/ampliados ejecutados individualmente durante desarrollo.
- Los cuatro archivos GRP como verificación conjunta final.
- Usuarios/registro y autorización clínica sólo en el alcance que efectivamente afecten los cambios compartidos.
- Auditoría/Catálogos según impacto descrito.
- Sintaxis, Pint focalizado y `git diff --check`.
- Build frontend si se modifican recursos o la puerta aprobada lo exige.

No se propone repetir automáticamente las 708 pruebas. Una regresión más amplia corresponde si aparecen impactos fuera de esa selección, fallos compartidos o cambios en infraestructura central; esa ampliación debe concretarse antes de ejecutarla.

---

## I. Decisiones pendientes

No se identificó una decisión funcional imprescindible que obligue a restaurar el modelo anterior o cambiar una regla congelada para preparar esta matriz.

Quedan para decisión del usuario:

1. **Aprobar o ajustar esta matriz**, incluidos los escenarios parametrizados y la delimitación D-08.8.
2. Aprobar el alcance del bloque local B-L y su puerta de regresión.
3. Posteriormente, aprobar el diseño operativo de selección individual MariaDB y cada destino/campaña.
4. Autorizar infraestructura E2E cuando se presente preparada y revisable.
5. Decidir aceptación o reservas al cierre, con evidencia disponible.

No se incorporan como obligaciones de este incremento las propuestas históricas de motivo, contraseña reciente, promociones/degradaciones críticas o cierre de sesión por todo cambio de rol. La advertencia de vigencia del documento histórico y DT-03 impiden asumirlas aprobadas por inferencia.

---

## J. Próxima ejecución recomendada

**B-L — Regularización local conjunta GRP-01…06**, una vez aprobada esta matriz.

Alcance cerrado:

- Corregir RF-01…04, RF-06 y RF-08/09.
- Implementar las ampliaciones propuestas; en RF-05/07/10 tocar dominio únicamente si la prueba demuestra un defecto dentro del contrato vigente.
- Conservar modelos, protocolos transaccionales, auditoría y resolvedor existentes.
- Ejecutar PHPUnit focalizado bajo SQLite `:memory:` sin PDO MySQL.
- Aplicar la regresión de H, verificaciones acotadas y seguimiento documental.
- Presentar diff, resultados nuevos y reservas.

Quedan excluidos MariaDB, migraciones persistentes, conciliación real, instalación de infraestructura, Playwright, AT-10 permanente y operaciones Git de escritura.

Esta recomendación **no inicia la implementación**.

---

## K. Estado Git y cierre de la fase

Comprobaciones iniciales y finales:

| Comprobación | Resultado |
|---|---|
| `git branch --show-current` | `feature/gestion-roles-permisos`. |
| `git rev-parse HEAD` | `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, coincidente con la referencia. |
| `git status --short` | Mismo estado inicial/final; modificaciones y archivos sin seguimiento conservados. |
| `git diff --cached --stat` | Sin salida: índice vacío. |
| `git stash list --format='%H %gs'` | Stash `514c8a890a1b51caa07795ea410e724336fffdef` conservado. |
| `git diff --stat -- …` acotado | **48 archivos, 736 inserciones y 563 eliminaciones preexistentes**. No incluye archivos sin seguimiento. |
| `git diff --check -- …` acotado | Salida 0, sin incidencias. |
| Lectura XML del JUnit definitivo | 708/5.216; cero errores/fallos/omisiones; subconjunto GRP 112 casos/82 métodos/646 aserciones. |
| Comparación SHA-256 de cuatro archivos principales | Los cuatro coinciden con el manifiesto histórico. |
| Pruebas/builds/conexiones/servicios | **NO EJECUTADOS**. |

Se inspeccionaron las fuentes documentales citadas; los cuatro archivos principales, auxiliares de Usuarios/registro/Historia Clínica/guardas y dos suites MariaDB; controladores, Requests, Policies, modelos, Actions, servicios y vistas señalados en F; migraciones 000001/000002; configuración, bootstrap y componentes pertinentes del arnés. La lectura de implementación Laravel aclaró el comportamiento de callbacks en testing.

**Archivos creados o modificados por esta fase: ninguno.** No se accedió a credenciales ni a bases de datos. No se inspeccionó el contenido de `docs/archivo/`. No se modificaron índice, stash, entorno o dependencias. No se avanzó a implementación, certificación ni otro bloque.

**MATRIZ ACADÉMICA Y PLAN DE REGULARIZACIÓN GRP V1.1 PREPARADOS — PENDIENTES DE APROBACIÓN**
