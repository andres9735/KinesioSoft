# KinesioSoft — Metodología de desarrollo con la app de Codex

**Versión:** V1.1 · **Estado:** ADOPTADA DOCUMENTALMENTE por autorización expresa · **Fecha:** 03/12/2026
**Ámbito:** nuevos casos de uso, refactors e incrementos autorizados de KinesioSoft.
**Tecnologías:** Laravel 12, PHP 8.2, Blade/Breeze, Tailwind/Alpine/Vite, Spatie Permission, PHPUnit y MariaDB; Playwright para E2E cuando esté preparado.

La adopción aprueba este procedimiento y la reorganización documental; no autoriza iniciar implementaciones, ejecutar pruebas, modificar bases ni instalar infraestructura. El arnés Playwright del proyecto continúa pendiente de instalación, configuración y certificación. No aumentar el presupuesto global de instrucciones ni crear AGENTS anidados mediante esta adopción.

## 1. Propósito y principios

Desarrollar KinesioSoft de forma **iterativa e incremental, dirigida por casos de uso extendidos y compatible con el Proceso Unificado (UP)**, empleando la **app de Codex como herramienta principal de análisis, planificación, implementación, pruebas, revisión y documentación**.

Este procedimiento no sustituye las actividades ni artefactos del UP. Organiza su ejecución asistida por IA y garantiza que cada incremento produzca funcionalidad comprobable y evidencia reproducible.

Principios obligatorios:

1. **El usuario decide:** aprueba alcance, reglas de negocio, matriz de pruebas, cambios de riesgo y cierre.
2. **Las fuentes gobiernan:** requisitos, decisiones aprobadas, casos extendidos y diseños técnicos/UX aplicables preceden a las sugerencias del agente; no modificar fuentes congeladas por inferencia.
3. **Reutilizar antes de crear:** inspeccionar servicios, Actions, Policies, modelos, migraciones, tests y UX existentes; minimizar regresiones y abstracciones innecesarias.
4. **Bloques útiles, no fragmentación artificial:** una ejecución principal por bloque aprobado, que incluya implementación, pruebas y documentación. Separar operaciones por riesgo, no por una cantidad fija de mensajes.
5. **Verificación escalonada:** unitarias pertinentes → integración focalizada → E2E aplicable → aceptación humana breve → cierre, con regresión proporcional y puertas aprobadas. Una modificación exclusivamente documental se verifica documentalmente; no exige suites funcionales por defecto.
6. **Seguridad por diseño:** no usar bases reales de desarrollo para pruebas, ni alterar datos persistentes sin autorización específica.
7. **Evidencia verificable:** una prueba propuesta, escrita, ejecutada, aprobada y aceptada son estados distintos. No atribuir resultados ajenos o históricos como actuales.

## 2. Alcance, autoridades y fuentes

Consultar en cada trabajo:

- `AGENTS.md`: convenciones, protección de archivos, Git, contratos compartidos y restricciones permanentes.
- Caso de uso extendido y criterios de aceptación: **qué debe hacer el sistema**.
- Decisiones funcionales aprobadas: reglas de negocio, invariantes y límites de alcance.
- Diseños técnicos y UX consolidados: **cómo implementar** dentro de esas reglas.
- Código/migraciones/tests actuales: estado real, compatibilidad y dependencias; no reemplazan una regla funcional congelada.
- Este documento: **cómo coordinar a Codex y registrar las pruebas**.

Un texto anterior o un resumen no sustituye los archivos de referencia. Si una fuente está en DOCX/PDF, Codex debe poder inspeccionarla íntegramente antes de decidir. Si no puede, declarar el impedimento, no inventar el contenido.

**Incrementos históricos:** conservar contratos y certificados; no rehabilitar, ampliar ni migrar trabajos cerrados por el solo hecho de leerlos. Verificar Git y determinar el trabajo autorizado mediante la solicitud y fuentes vigentes de la conversación. Una rama no identifica por sí sola el CU activo. La jerarquía particular del CU, sus enmiendas aprobadas y las restricciones de la app/sandbox siguen siendo exigibles. El índice de `AGENTS.md` y `docs/implementacion/conservacion-agents-20261203.md` localizan los antecedentes sin sustituir sus originales.

## 3. Organización recomendada en la app de Codex

- **Proyecto local:** abrir la carpeta raíz del repositorio KinesioSoft en la app de Codex.
- **Hilo por CU o incremento:** conservar decisiones y resultados en una misma conversación de trabajo; abrir otro hilo si el diagnóstico es realmente independiente.
- **Planificación:** utilizar el modo de planificación disponible para discutir requisitos, bloques y matriz **sin modificar archivos**.
- **Ejecución local:** implementar y probar donde estén las dependencias y los arneses aislados autorizados. No asumir que Cloud/Worktree comparten bases, credenciales DPAPI, rutas o archivos no versionados.
- **Diff:** revisar cambios antes de autorizar staging o commit.
- **Evidencias persistentes:** guardar decisiones, matrices y resultados en documentación versionable; no depender exclusivamente del historial del chat.

La capacidad concreta de cada modo depende de la instalación de Codex. La metodología no exige un modo ni un comando no disponible. Solicitar planificación no cambia por sí solo la configuración o los permisos de la app: establecer también el alcance de solo lectura. Las herramientas de navegador disponibles no equivalen a un arnés Playwright instalado en el repositorio. No depender de la persistencia de un chat para conservar decisiones.

## 4. Unidad de trabajo y estrategia de bloques

**Unidad funcional:** caso de uso extendido o proceso que integra varios CU.
**Unidad técnica de ejecución:** bloque funcional verificable, aprobado antes de modificar.
**Regla:** dividir por flujo, dependencia o riesgo solo cuando simplifique la revisión y las pruebas.

- Un CU sencillo y autocontenido puede implementarse completo en una ejecución principal.
- Un CU con numerosas decisiones, migraciones, concurrencia, actores o canales puede dividirse en bloques: infraestructura, flujo principal, alternativas/excepciones, integración/UX; cada bloque debe tener una salida comprobable.
- No exigir una ejecución adicional solo por separar «camino feliz» y «alternativas» si pueden probarse y revisarse juntas.
- No adelantar funciones futuras, casos relacionados ni refactors generalizados por conveniencia.
- Los puntos de autorización para bases persistentes, credenciales, servicios, DDL y Git pueden requerir ejecuciones independientes aunque el bloque funcional sea único.

**Criterio de tamaño:** un bloque es adecuado si pueden identificarse entradas, resultados y reglas precisos, sus archivos afectados son revisables y su batería focalizada puede ejecutarse sin comprometer otros módulos.

## 5. Flujo operativo por caso de uso (siete fases)

### Fase 1 — Analizar requisitos y contexto (solo lectura)

Codex:

1. Lee el CU extendido, decisiones, criterios, diseños y `AGENTS.md`.
2. Inspecciona el código real relacionado y sus dependencias.
3. Identifica ambigüedades, contradicciones, reglas omitidas, estados límite y flujos alternativos.
4. Propone preguntas de decisión funcional concretas y sus consecuencias, sin fijarlas por cuenta propia.

**Salida:** diagnóstico y decisiones pendientes. **Puerta:** el usuario resuelve las cuestiones materiales; se conservan las decisiones aprobadas.

### Fase 2 — Planificar el incremento o bloque (solo lectura)

Codex propone: objetivo, límites, bloques, dependencias, archivos/componentes previsibles, riesgos, datos/migraciones, controles de seguridad y condiciones de finalización. Registrar explícitamente lo que queda fuera.

**Salida:** plan breve por bloques. **Puerta:** aprobación del alcance y orden, sin autorizar automáticamente operaciones persistentes. El usuario puede aprobar plan y matriz juntos; no fragmentar aprobaciones ya cubiertas por una decisión expresa.

### Fase 3 — Diseñar y aprobar la matriz de pruebas (antes del código nuevo)

Codex prepara una matriz basada en los criterios **reales** del CU. Cada fila corresponde a un comportamiento verificable, no a «probar que el método funciona». Combinar pruebas cuando resulte razonable y evitar duplicar el mismo escenario en las tres capas.

**Columnas mínimas:**

| Columna | Contenido |
| --- | --- |
| ID | Identificador estable, p. ej. `GRP03-T01` |
| Fuente | CA, regla, precondición, postcondición o paso exacto del CU |
| Tipo | Unitaria / Integración SQLite / Integración MariaDB / E2E / Aceptación humana |
| Escenario | Dado / Cuando / Entonces |
| Aserciones | Resultado observable, persistencia, autorización, efectos secundarios o ausencia de ellos |
| Riesgo o dependencia | Concurrencia, migración, actor, estado externo, etc. |
| Evidencia final | Archivo y método, comando, resultado o estado pendiente (se completa al ejecutar) |

**Puerta:** aprobación de la matriz antes de implementar nuevas funcionalidades o escenarios. Una corrección de un test ya aprobado no exige otra aprobación salvo cambio de criterio, semántica o alcance. La adopción no exige rehacer ni reejecutar retroactivamente suites históricas: conservar su evidencia y conciliar sólo el alcance autorizado.

### Fase 4 — Implementar y verificar localmente

En una ejecución principal por bloque aprobado, Codex actúa con autonomía técnica dentro del alcance y matriz autorizados, sin solicitar confirmación por cada lectura, edición segura o comando previsto:

1. Verifica rama/HEAD/estado Git y preserva archivos previos.
2. Implementa el código en arquitectura existente; no modifica reglas congeladas.
3. Crea pruebas unitarias para funciones o reglas aisladas, cuando sean pertinentes.
4. Crea pruebas de integración SQLite `:memory:` para rutas HTTP, autorización, servicios, persistencia, auditoría, excepciones y rollback.
5. Ejecuta primero las pruebas focalizadas; corrige sus fallos sin debilitar cobertura.
6. Ejecuta las regresiones afectadas y puertas aprobadas, más sintaxis/Pint acotados, `git diff --check` y build cuando corresponda. Un nuevo impacto que requiera una puerta adicional se propone antes de ejecutarla; no dispara automáticamente una regresión global.
7. Actualiza la matriz con rutas, métodos y resultados reales.

**Salida:** bloque implementado y resultados verificables. **Puerta:** sin defectos conocidos del cambio en suites obligatorias o con bloqueo explícito para decisión del usuario.

### Fase 5 — Verificar integración sobre MariaDB cuando corresponda

- Conservar PHPUnit SQLite para iterar rápido.
- Usar **solo** arneses y destinos de certificación expresamente autorizados para esa ejecución, con preflight de identidad/usuario/esquema, aislamiento y protecciones contra otras bases. La autorización funcional de la matriz no constituye autorización operativa de MariaDB.
- Ejecutar la integración MariaDB focalizada después de implementar el bloque que afecta persistencia o comportamiento dependiente de MariaDB, y tras comprobar que el esquema de pruebas está actualizado.
- Si hay migraciones, separar: revisión de DDL → respaldo recuperable según riesgo y procedimiento validado → autorización de actualización del esquema → pruebas focalizadas → comparación de integridad.
- Las pruebas ordinarias con `DatabaseTransactions` revierten cambios transaccionales, **no** DDL, `AUTO_INCREMENT` ni efectos de otras conexiones/procesos. Una prueba con rollback sigue escribiendo sobre un destino permanente y requiere autorización de la corrida y sus efectos. Reservar concurrencia, commits independientes y migraciones para ensayos especiales autorizados, preferentemente en un destino descartable compatible.
- Una prueba que no se ejecuta por falta de esquema o autorización queda **PENDIENTE**; no atribuirle PASS de SQLite.

**Salida:** certificación focalizada MariaDB o reserva documentada. **Puerta:** autorización operativa del destino, arnés, operaciones y efectos **antes de ejecutar**, seguida de comprobación de integridad. No ampliar el permiso a otras bases, corridas o procedimientos.

### Fase 6 — E2E Playwright y aceptación humana breve

**Momento recomendado:** escribir y ejecutar E2E cuando exista un recorrido observable completo y relativamente estable; repetir la suite E2E focalizada al terminar el CU. Al cerrar el módulo, ejecutar además E2E transversales. No ejecutar toda la E2E después de cada cambio interno.

Playwright verifica desde el navegador: autenticación, navegación, formularios, mensajes, permisos visibles/servidor, redirecciones, estados y recorridos exitosos/de error. Para funciones sensibles, comprobar también persistencia o efecto observable indirecto sin exponer datos reales.

**Aislamiento E2E obligatorio antes de habilitarla:**

- Servidor Laravel de pruebas con configuración propia y destino confirmado por el proceso servidor.
- Base descartable separada (por ejemplo, SQLite en **archivo temporal**, no SQLite `:memory:` de PHPUnit), compatible con los escenarios previstos. Las E2E no se dirigen a `kinesiosoft_db` ni a `kinesiosoftcert` permanente: utilizar un destino aislado propio cuya preparación esté autorizada.
- Factories/fixtures sintéticos para actores y estados; no escribir en cuentas de desarrollo.
- Cookies, storage, cache, colas y servicios externos aislados/simulados cuando corresponda; prohibir envíos reales.
- Navegadores Playwright en entorno permitido y disponible; no asumir acceso a Chrome/Edge desde Codex sin autorización.
- Limpiar solo recursos descartables cuya pertenencia al ensayo se haya verificado.
- No asumir que el rollback de PHPUnit cubre solicitudes E2E atendidas por otro proceso.

**Selección de escenarios E2E:** recorridos críticos de alto valor, al menos el flujo principal y los errores visibles/controles de acceso más importantes; no duplicar todas las combinaciones de validación ya cubiertas exhaustivamente por PHPUnit.

**UX y accesibilidad:** cuando esté previsto, comprobar viewport de escritorio, tableta y móvil; teclado, foco, textos, mensajes y ausencia de desbordamientos. Las capturas y la accesibilidad automatizada ayudan, pero no reemplazan la evaluación humana de claridad, comprensión y adecuación funcional.

**Aceptación manual mínima:** el usuario recorre brevemente el flujo principal y revisa claridad, adecuación de reglas y presentación. Registrar PASS, PARCIAL o FALLÓ con motivo. Una imposibilidad de abrir navegador no cuenta como PASS.

**Salida:** E2E focalizadas ejecutadas o marcadas como pendientes; aceptación humana documentada. **Puerta:** decisión expresa del usuario sobre las reservas y el cierre.

### Fase 7 — Documentar, revisar y cerrar

Codex:

1. Presenta diff y archivos nuevos/modificados, más la revisión de seguridad y contratos.
2. Actualiza matriz de trazabilidad, resultados exactos, comandos reproducibles y evidencias.
3. Declara por separado estados de implementación, SQLite, MariaDB, E2E y aceptación.
4. Registra limitaciones, dependencias, defectos no resueltos y próximas acciones.
5. Verifica Git; no stagea, no comitea, no hace push ni inicia el siguiente bloque sin autorización explícita.

**Salida:** informe de cierre reproducible y decisión del usuario de aceptar, aceptar con reservas o devolver para corrección.

## 6. Cadencia de ejecución de las pruebas

| Momento | Unitarias | Integración SQLite | Integración MariaDB | E2E Playwright | Manual |
| --- | --- | --- | --- | --- | --- |
| Durante un bloque | Tras cambios en lógica aislada | Focalizadas durante implementación | Solo si ya está preparado/autorizado y el bloque lo exige | No por defecto | No |
| Al completar recorrido visible | Regresión afectada | Focalizadas + relacionadas | Focalizadas si corresponde | Flujo focalizado de alto valor | Opcional |
| Al finalizar el CU | Suite focalizada | Regresión relacionada | Certificación focalizada pendiente del CU | Suite E2E del CU | Revisión breve |
| Al finalizar el módulo | Regresión transversal | Regresión transversal/general según puerta | Ensayos transversales, concurrencia o DDL según riesgo | Recorridos entre casos de uso | Aceptación final |

No sumar resultados de corridas superpuestas. No hacer regresiones globales después de cada pequeño cambio: respetar las puertas aprobadas. Un impacto nuevo justifica revisar y aprobar la puerta adicional, no ejecutarla por inferencia. Para cambios sólo documentales, comprobar estructura, referencias, conservación, hashes y Git, sin ejecutar suites funcionales o builds.

## 7. Documentación de pruebas y trazabilidad

**Ruta propuesta por CU:** `docs/pruebas/<IDENTIFICADOR>.md` (ejemplo de nombre futuro: GRP-03.md). Si ya existe documentación aprobada con otra ruta, actualizarla en lugar de duplicarla. El ejemplo no identifica un archivo existente ni autoriza crearlo fuera del bloque aprobado.

Estructura mínima:

1. Identificación del CU, versión de las fuentes, alcance aprobado y bloque.
2. Matriz aprobada: ID, requisito, escenario, tipo, aserciones esperadas.
3. Implementación de cada escenario: archivo y método de prueba, comando y entorno.
4. Evidencias: fecha, código de salida, pruebas/aserciones, versiones relevantes, archivo JUnit o captura **sin secretos**.
5. Resultado: `PASS`, `FAIL`, `PENDIENTE`, `NO EJECUTADA`, `BLOQUEADA`, `PARCIAL` o `NO APLICA` justificado; distinguir alcance. No usar NO APLICA para omitir un criterio obligatorio.
6. Regresiones y pruebas fuera de alcance, pendientes de MariaDB/E2E/manual.
7. Decisión de aceptación y referencia al commit **solo cuando exista**.

**Regla de honestidad:** no inventar tests ni declarar trazabilidad donde no existe. Para suites históricas, registrar como histórico y documentar progresivamente cuando se modifica ese módulo, sin detener el desarrollo de funcionalidades nuevas por falta de documentación antigua.

## 8. Puertas de autorización y límites operativos

| Actividad | Autonomía de Codex | Aprobación requerida |
| --- | --- | --- |
| Leer fuentes, inspeccionar Git, proponer diseño y matriz | Sí, dentro de la tarea | No para cada lectura |
| Implementar código/test del bloque aprobado | Sí | Aprobación inicial del bloque y matriz |
| Ejecutar unitarias/SQLite focalizadas y linters | Sí, en entorno aislado validado | No por cada comando |
| Ejecutar Playwright sobre entorno E2E descartable ya configurado | Sí, si fue autorizado y su preflight pasa | Preparación inicial del arnés e instalación/acceso a navegador cuando se requieran |
| Actualizar esquema MariaDB, conciliar datos o restaurar | No automáticamente | Autorización explícita del destino y operaciones |
| Ejecutar pruebas sobre bases permanentes, incluso con rollback | No automáticamente | Destino, arnés, corrida, fixtures y efectos autorizados; no autorización por cada sentencia SQL prevista |
| Escribir datos permanentes, iniciar servicios, enviar correos reales | No automáticamente | Autorización específica de la operación |
| Cambiar fuentes congeladas, `.env`, permisos de entorno/cuentas operativas o dependencias | No automáticamente | Autorización explícita |
| Stage, commit, push, cambiar de rama, limpiar working tree | No automáticamente | Autorización específica por operación |

Respetar las autorizaciones ya otorgadas dentro de su alcance: no pedirlas repetidamente por cada operación segura prevista. Pedir una ampliación cuando cambien destino, alcance, riesgo, efectos o condiciones. La app/sandbox puede requerir además su propia aprobación; ninguna autorización funcional la desactiva.

Los cambios de seguridad y concurrencia no se validan simplemente «con una prueba verde». Si una operación requiere permisos especiales o un nuevo entorno, separar su preparación de la ejecución efectiva.

## 9. Definición de terminado (Definition of Done)

Un CU puede declararse **IMPLEMENTADO** si el código cubre su alcance aprobado y sus pruebas SQLite previstas pasan. No equivale al cierre funcional ni a certificación en MariaDB.

Antes de declararlo **CERRADO** comprobar:

- Criterios de aceptación y contratos sin omisiones materiales; decisiones congeladas preservadas.
- Unitarias/integración focalizada y regresiones pertinentes ejecutadas con resultados verificables.
- MariaDB certificada en lo que aplique, o reserva explícita aceptada por el usuario.
- E2E del recorrido de usuario si el arnés está disponible y el alcance lo exige; si aún no existe, marcar `NO EJECUTADA`, no `PASS`.
- Revisión humana de usabilidad/conformidad si la funcionalidad tiene interfaz; aceptación o reservas expresas.
- Matriz y resultados documentados; evidencia no sensible.
- Diff revisado, Git preservado y versionado solo cuando se autorice.

**CERRADO CON RESERVAS** requiere aceptación expresa del usuario y enumeración de criterios, entornos o dependencias pendientes. No significa cumplimiento integral, certificación productiva ni permiso de activación. Un fallo obligatorio causado por el bloque impide declarar cierre integral; documentar y solicitar decisión. Para un bloque documental, los resultados de PHPUnit/MariaDB/E2E se registran como NO EJECUTADOS o NO APLICA justificado, sin inventar PASS.

## 10. Aplicación a Gestión de Roles y Permisos

GRP-01…GRP-06 conservan el alcance de sus fuentes y enmiendas aprobadas. Consultar `docs/referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md` y su diseño UX vinculado; su sección 8 registra implementación y evidencia local. Los Word mantienen su versión histórica y se leen junto con las decisiones posteriores documentadas, incluida DT-03 de rol único.

La auditoría documental identificó código local correspondiente también a GRP-03…GRP-06. La adopción no inicia, reinicia ni sustituye esos trabajos. Antes de una intervención nueva, conciliar código, pruebas, evidencia y autorización específica. No atribuir PASS MariaDB ni aceptación manual a partir de un resumen o una suite preparada: citar una ejecución verificable y sus límites.

La transición de permisos clínicos directos a herencia por rol (AT-10) es excepcional. Su ensayo sintético no acredita una ejecución sobre datos permanentes; nunca se ejecuta como efecto secundario de una suite ordinaria o de crear roles. Esta metodología no autoriza AT-10.

## 11. Implantación de esta metodología

1. Aprobación documental concedida por el usuario para incorporar V1.1 y reorganizar `AGENTS.md`, preservando contratos e historia.
2. Incorporación mediante una operación exclusivamente documental, separada de toda implementación funcional, prueba operativa o actualización de bases. Preservar cambios locales, índice y stash; no realizar commits automáticos. La conservación del original se registra en `docs/implementacion/conservacion-agents-20261203.md`.
3. Adaptar cada nuevo prompt para que cite CU, plan aprobado, matriz aprobada, alcance y límites de ejecución.
4. **Playwright es una incorporación futura**: revisar su instalación y preparar un arnés aislado mediante una autorización propia; no afirmar que ya existe o que está certificado.
5. No modificar retroactivamente documentos y certificados históricos solo para ajustar su formato.

---

**Estado de adopción:** V1.1 incorporada documentalmente por autorización expresa del 03/12/2026. La operación no certifica la carga de instrucciones en Codex. Cada implementación, ensayo operativo o instalación futura conserva sus autorizaciones y arneses propios.

## Apéndice A — Diagnóstico posterior en una conversación nueva

Abrir una conversación nueva desde la raíz del proyecto, sin pegar nuevamente AGENTS.md ni las reglas que se quieren comprobar. El contenido recordado en el chat de adopción podría ocultar un problema de carga. La lectura de un documento referenciado requiere una acción explícita: un enlace no acredita su carga automática.

Mensaje sugerido:

> Realizá un diagnóstico de instrucciones de solo lectura. No modifiques archivos, ejecutes pruebas, migraciones, servicios o conexiones a bases.
>
> Primero, sin herramientas, resumí las instrucciones del proyecto que reconocés. Distinguí las fuentes que sabés cargadas de las que no podés comprobar.
>
> Después inspeccioná archivos y Git e informá: fuentes de instrucciones aplicables y precedencia; tamaño de AGENTS.md y presupuesto configurado o predeterminado documentado; ruta, versión y estado de la metodología; trabajo actualmente autorizado y fuentes que lo determinan, sin inferir un CU por la rama o un antecedente; protección de Git y cambios locales; protección de kinesiosoft_db y kinesiosoftcert; diferencias entre SQLite, MariaDB y E2E; y autorizaciones necesarias antes de modificar bases permanentes.
>
> Contrastá el reconocimiento inicial con la inspección. No reveles ni inventes configuraciones inaccesibles; declaralas no comprobadas. No inicies otro incremento.

Registrar qué se reconoció inicialmente, qué requirió lectura posterior y cualquier discrepancia. El diagnóstico es una comprobación de reconocimiento/comportamiento; no prueba absoluta de todos los mecanismos internos de la app. No declarar carga correcta hasta realizarlo y revisar sus resultados.
