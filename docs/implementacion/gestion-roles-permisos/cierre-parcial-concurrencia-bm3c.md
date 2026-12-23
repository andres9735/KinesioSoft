# Gestión de Roles y Permisos — Cierre parcial de concurrencia B-M.3C

**Proyecto:** KinesioSoft, Trabajo Final de Analista de Sistemas.

**Fecha:** 07/12/2026, America/Buenos_Aires.

**Estado:** CIERRE PARCIAL DOCUMENTADO; concurrencia funcional no certificada.

**Decisión:** cierre documental autorizado por el responsable del proyecto después de tres intentos físicos controlados. B-M.3D permanece pendiente de autorización.

Este informe explica el alcance, los resultados y las limitaciones de B-M.3C sin requerir acceso a las conversaciones de trabajo. Se apoya en la [matriz académica GRP V1.1](matriz-academica-pruebas-v1.1.md), el [informe B-M.3B](../../operaciones/certificacion-grp-bm3b.md), el [informe operativo B-M.3C](../../operaciones/certificacion-grp-bm3c.md) y los archivos de evidencia identificados en la sección 15. Los estados de la base corresponden a lecturas históricas verificadas, no a una nueva inspección realizada para redactar este cierre.

## 1. Introducción y contexto

KinesioSoft gestiona un consultorio de kinesiología. Su módulo Gestión de Roles y Permisos permite consultar roles, crear personalizados, renombrarlos o darlos de baja lógicamente, configurar permisos, sustituir el rol de un usuario y consultar sus permisos efectivos. Estas capacidades deben preservar las identidades protegidas, la autorización vigente y la historia de las operaciones. Un permiso administrativo no sustituye las condiciones profesionales y asistenciales necesarias para acceder a información clínica.

La Fase 5 de la metodología KinesioSoft–Codex V1.1 verifica la integración sobre MariaDB cuando las propiedades del motor lo requieren. Dentro de esa fase, B-M.3B comprobó integración funcional mediante operaciones controladas y una transacción exterior revertida al terminar cada caso. B-M.3C debía comprobar carreras entre conexiones independientes que confirman sus propias transacciones. En el Proceso Unificado, esta separación permite relacionar requisitos, riesgos, implementación y evidencia de pruebas sin declarar que una sola clase de prueba cubre todos los riesgos.

**B-M.3B y B-M.3C responden preguntas diferentes.** La primera verifica comportamientos funcionales sobre MariaDB; la segunda debía verificar qué sucede cuando operaciones válidas se superponen temporalmente. Una repetición secuencial correcta no prueba que dos procesos simultáneos obtengan un resultado coherente.

## 2. Objetivo de B-M.3C y riesgos previstos

Certificar la concurrencia significaba ejecutar escenarios definidos, observar realmente la competencia por recursos y alcanzar sus aserciones finales sobre el resultado persistido. Una **aserción** es una comprobación automática que compara el resultado observado con el esperado. En este informe, certificación se refiere a ese alcance de pruebas del proyecto; no a una acreditación externa ni a una demostración matemática para todos los órdenes posibles.

Una **transacción** agrupa operaciones que deben consolidarse o revertirse juntas. El **COMMIT** confirma sus cambios. Un **bloqueo** impide que otra transacción avance sobre un recurso protegido hasta que la primera lo libere. Un **replay idempotente** repite una solicitud reconocida y devuelve el resultado anterior sin duplicar su efecto ni conservar una autoridad que ya fue revocada.

| Contrato y variantes | Riesgo a comprobar | Criterios aplicables de la matriz | Resultado esperado |
| --- | --- | --- | --- |
| MDB-03: creacion, replay, revocacion | Altas duplicadas, doble consumo del mismo comprobante o confirmación después de perder autoridad. | CA-GRP-02-05/06; CA-GRP-T-01/06. | Una creación por solicitud reconocida; mismo resultado en replay; denegación si la revocación consolidó primero. |
| MDB-04: renombrar, permisos | Sobrescritura de nombres o composición de permisos revisados sobre un estado anterior. | CA-GRP-03-06; CA-GRP-04-07. | Un resultado válido y conflicto de la otra propuesta; reservas y permisos exactos, sin mezcla accidental. |
| MDB-05: asignacion-primero, baja-primero | Asignar un rol mientras otra operación intenta retirarlo. La baja es lógica, no un borrado físico. | CA-GRP-03-05/07; D-09.10. | Si la asignación gana, la baja se rechaza; si gana la baja, se rechaza la asignación. |
| MDB-07: simultanea | Dos sustituciones dejan más de un rol operativo o acumulan permisos. | CA-GRP-05-01/08; CA-GRP-05-07 para conservación histórica, con alcance clínico separado. | Un único rol final, conflicto del perdedor e historia preservada. |
| MDB-08: orden-a, orden-b | Dos inactivaciones dejan cero superadministradores activos. | CA-GRP-05-05. | La segunda inactivación es rechazada y permanece un superadministrador antes del retiro técnico. |
| MDB-09: revocacion-primero, operacion-primero, fallo-cache | Una operación clínica usa autoridad anterior a una revocación o a una invalidación de caché fallida. | CA-GRP-T-06/07; AT-09. | Respetar el orden decisivo de locks y autorización clínica actual, conservando la historia válida. |

El paquete administrativo seleccionó **diez variantes y catorce subensayos**, porque algunas variantes debían forzar ambos órdenes de llegada. Las tres variantes clínicas MDB-09 quedaron bloqueadas desde la preparación. Los identificadores y criterios proceden de la matriz; este informe no crea requisitos nuevos ni modifica sus contratos.

## 3. Entorno y metodología de pruebas

La aplicación utiliza Laravel 12 y PHP 8.2; las pruebas se ejecutaron con PHPUnit sobre **MariaDB 10.11.19-MariaDB**, motor InnoDB y aislamiento `REPEATABLE READ`. El destino autorizado fue exclusivamente `127.0.0.1:3307/kinesiosoftcert`.

`kinesiosoftcert` es una base **permanente**, separada de desarrollo y destinada a certificación. El aislamiento no la vuelve descartable: contiene datos originales que deben conservarse y cada escritura exige autorización. No se utilizó `kinesiosoft_db`. Las pruebas emplearon `kscertrun`; el inspector de metadatos utilizó separadamente `kscertmig`, conforme al procedimiento. La constatación administrativa fue aportada por el usuario; Codex no accedió como root.

Fue necesario construir un **arnés de pruebas**: un conjunto de lanzadores, conexiones protegidas, sincronización y registro que prepara el experimento, ejecuta las Actions reales y conserva evidencia. El arnés transaccional ordinario de B-M.3B no permitía confirmar una transacción exterior ni coordinar commits independientes; usarlo habría impedido observar las propiedades buscadas.

El ejecutor de concurrencia incorporó:

- **Conexiones independientes:** coordinador, observador y trabajadores A/B, con sesiones identificables. Una conexión nueva debía consultar el resultado después de los trabajadores.
- **Barreras verificables:** señales explícitas controlaban el avance. El observador comprobaba que el segundo trabajador esperaba un `SELECT ... FOR UPDATE` antes de liberar al primero; una espera temporal por sí sola no acreditaba concurrencia.
- **Diario durable:** archivos con operación, estado, IDs propios y cadenas SHA-256. Escribir, sincronizar y releer antes del COMMIT debía dejar evidencia recuperable incluso si después se interrumpía un proceso. Ese requisito falló inicialmente y fue corregido.
- **Guardas:** verificaciones de destino, cuenta, esquema, configuración, SQL permitido, propiedad de IDs y presupuesto. Se bloquearon DDL, conexiones alternativas y servicios externos reales. Caché, correo, colas, sesiones y almacenamiento se aislaron para la prueba.
- **Fixtures sintéticos:** usuarios y roles identificados por un namespace exclusivo y datos ficticios. El término fixture designa los datos preparados para un escenario.
- **Retiro técnico:** quitar asociaciones propias, inactivar usuarios y retirar roles lógicamente, conservando auditorías, comprobantes y reservas. No equivale a borrar toda huella del experimento ni a probar una baja funcional del último superadministrador.
- **Conservación:** comparación de recuentos y hashes de filas originales y definiciones de las 68 tablas. La revisión y los contadores AUTO_INCREMENT se controlaron aparte; no se redujeron ni reiniciaron.

Las pruebas **offline** utilizaron lógica aislada, dobles puntuales y/o SQLite en memoria, sin PDO MySQL ni conexiones permanentes. Permitieron comprobar reglas del arnés y el recorrido transaccional real de Laravel en ese entorno. Las pruebas **físicas** utilizaron MariaDB, procesos y commits independientes. SQLite no acredita bloqueos InnoDB, esperas físicas, visibilidad bajo `REPEATABLE READ` ni efectos entre procesos de MariaDB.

## 4. Preparación y resultados satisfactorios

La selección quedó cerrada por caso, variante y método. Cada paquete fijó sus archivos por hash y requirió autorización propia. El paquete v3 conservó diez variantes/catorce subensayos, hasta **56 commits nuevos** y DML acotado a nueve tablas. Las previsiones de 293 filas/revisión 47 sólo describían una campaña íntegramente satisfactoria; no eran valores que debieran forzarse.

Los siguientes resultados fueron releídos de sus JUnit; no se ejecutaron nuevamente para este documento:

| Evidencia | Casos | Aserciones | Resultado y alcance |
| --- | ---: | ---: | --- |
| Preparación inicial offline, E05 | 35 | 55 | PASS; protocolo y guardas, sin certificación MariaDB. |
| Corrección posterior a v1 y regresión offline, E06 | 214 | 441 | PASS; diario, transporte, transacciones y guardas relacionadas. |
| Regresión focalizada posterior a v2, E07 | 75 | 245 | PASS; integración transaccional y componentes afectados. |
| Comprobación focalizada final de afterCommit, E08 | 7 | 45 | PASS; gestor nativo, callbacks, rollback, savepoints, separación y guardas. |
| B-M.3B individual, E02 | 24 | 664 | PASS; integración funcional MariaDB previa. |
| B-M.3B puerta conjunta, E03 | 24 | 664 | PASS; repetición de los mismos casos, no 24 casos adicionales. |

Todos esos archivos tienen cero errores, fallos y omisiones. **Las filas no se suman:** hay solapamiento entre suites y campañas. En particular, E07 contiene siete casos afterCommit con **44 aserciones**; E08 conserva la comprobación focalizada final de esos siete casos con **45**. Se preserva la diferencia entre versiones del ensayo, sin atribuir retrospectivamente 45 aserciones a la regresión anterior. Tampoco los tres intentos físicos del mismo MDB-03/replay equivalen a tres escenarios funcionales diferentes cubiertos.

La evidencia física sí permitió observar conexiones independientes, contención real y orden causal; en v2/v3, transporte de IDs y diario previo; y en v3, una creación de A confirmada. Las comprobaciones de retiro y conservación fueron satisfactorias. Son resultados útiles de infraestructura y control del experimento, pero **ningún ensayo funcional físico de concurrencia alcanzó sus aserciones finales con PASS**.

## 5. Primer intento físico — paquete v1

MDB-03/replay debía hacer que A y B consumieran el mismo contexto de creación y obtuvieran el mismo rol, con un solo comprobante y auditoría. El intento comenzó con **199 filas/revisión 1**. Se observaron conexiones independientes y competencia por el mutex, pero A fue rechazado por una guarda de fixtures (`RegistroFixtures.php:138`). El JUnit E09 registra **1 caso, 1 aserción y 1 error**, sin fallos de aserción ni omisiones.

El defecto demostrado estaba en el registro del commit del arnés. Su conexión sobrescribía el método público `commit()`, pero `DB::transaction()` recorría la implementación de Laravel que invocaba directamente `PDO::commit()`. **PDO** es la interfaz de PHP con la base de datos. La preparación se confirmó sin pasar por el registro previo esperado. Los trabajadores recibieron un registro de IDs vacío y la guarda rechazó operaciones sobre un actor no registrado. El comportamiento real de Laravel no estaba cubierto por la prueba inicial del commit explícito.

La falta de diario no se interpretó como rollback. Una lectura independiente identificó por namespace el usuario sintético 900156 y su asociación, comprobó ausencia de las sesiones originales e igualdad de originales al excluir únicamente ese fixture. Los IDs recuperados se registraron expresamente como posteriores al commit; no se fabricó un diario anterior. Se aplicó exclusivamente el retiro autorizado: usuario inactivo, sin privilegios ni token, conservado históricamente. El estado final fue **200 filas/revisión 3**, con originales preservados [E10–E11].

Se identificaron dos commits con efectos persistentes: preparación y retiro. Su identificación deriva del recorrido y las lecturas, **no de un diario precommit exhaustivo**, que precisamente había fallado.

La corrección trasladó el control al evento nativo `committing`, emitido antes del commit PDO en ambos recorridos, y añadió cadenas durables, transporte ligado al diario y tratamiento explícito de incertidumbre. La prueba preventiva reprodujo offline el bypass anterior y la selección final E06 pasó con **214/441**. Esto acreditó la corrección en ese entorno; no convirtió v1 en PASS funcional.

## 6. Segundo intento físico — paquete v2

v2 comenzó desde **200 filas/revisión 3**, preservando 900156. La preparación quedó registrada antes de confirmar y produjo el manifiesto con el nuevo usuario 900157. Ambos trabajadores recibieron y validaron esos IDs. Se observaron conexiones independientes y contención física: el bloqueo de transporte de v1 había sido superado en ese recorrido.

A encontró una nueva excepción al registrar `DB::afterCommit()` (`ManagesTransactions.php:360`). Laravel utiliza **DatabaseTransactionsManager** para seguir transacciones y savepoints —transacciones anidadas mediante puntos de retorno— y ejecutar callbacks sólo cuando corresponde. Un **callback afterCommit** es una función diferida hasta después de confirmar la transacción exterior; en esta Action invalida la caché de permisos. El gestor personalizado del arnés había inyectado la conexión sin pasar por la configuración nativa que asigna ese componente.

La creación de A se revirtió; B fue terminado por el coordinador al detener el episodio. Hubo **dos COMMIT_SOLICITADO y dos COMMIT_CONFIRMADO**, de preparación y retiro. El retiro automático dejó 900157 inactivo y sin privilegios; los originales permanecieron iguales. Resultado final: **201 filas/revisión 5** [E12–E14]. El JUnit volvió a registrar **1/1/1 error**, sin llegar a las aserciones funcionales finales.

La corrección posterior reutilizó `DatabaseManager::configure()` y el servicio nativo `db.transactions` de cada aplicación/trabajador, conservando el PDO protegido. No creó un gestor ficticio paralelo. También aseguró que el diario reconociera la confirmación antes de entregar callbacks posteriores: una excepción después de un commit no puede presentarse como rollback de datos ya persistidos.

Las pruebas offline ejercitaron la conexión y gestor corregidos con el mecanismo nativo de Laravel: ejecución diferida, rollback sin callback, savepoints, independencia entre aplicaciones, diario previo y fallo posterior sin falso rollback. La regresión E07 pasó **75/245** y la comprobación focalizada final E08, **7/45**. El paquete resultante fue v3. v2 permaneció como ensayo funcional fallido.

## 7. Tercer intento físico — paquete v3

El hash autorizado fue `ad487713da3da12ae885a0f320b9bbba91b1aa32d5fbbb79a87d114d419480f4`. Sus 66 fuentes protegidas permanecieron intactas. Después de renovar la constatación administrativa y confirmar la ventana exclusiva, el preflight de lectura verificó **201 filas/revisión 5**, 68 tablas, 64 migraciones y los usuarios históricos retirados. Se ejecutó exclusivamente MDB-03/replay.

Los hechos acreditados fueron:

1. Coordinador **4717**, observador **4718**, A **4719** y B **4720** usaron conexiones independientes con `kscertrun`.
2. A adquirió el mutex; el observador vio la consulta bloqueante de B antes de liberar A; B adquirió después. Las señales monotónicas conservadas acreditan ese orden causal.
3. El manifiesto de preparación entregó los mismos IDs autorizados a ambos trabajadores. Las propuestas A/B tenían hashes iguales.
4. A creó el rol 77 y confirmó su transacción; su diario conservó la solicitud previa y la confirmación. La operación alcanzó el registro de afterCommit y terminó sin la excepción de gestor de v2.
5. B terminó con **ModelNotFoundException**, `Builder.php:630`. Su transacción quedó revertida y no solicitó ni confirmó commit. No se registró SQLSTATE o código nativo del motor asociado a ese error.
6. El retiro automático se completó y una lectura independiente verificó **206 filas/revisión 8**, originales iguales y ausencia de sesiones del ensayo [E15–E19].

El callback de A es compatible con el recorrido nativo posterior al commit que se inspeccionó. **No hubo un contador o timestamp independiente de su cuerpo ni una aserción física final del efecto en caché.** La Action captura errores internos de invalidación y la caché usada era array aislada. Por tanto, no se afirma que esta campaña certificó una caché compartida ni todas las garantías físicas de afterCommit.

### Hecho observado e hipótesis técnica

El hecho demostrado es la excepción de recuperación de modelo en B, la creación persistida por A, la contención y la interrupción antes de las aserciones finales. La lectura del código muestra una posible explicación: las guardas del arnés ejecutan un SELECT ordinario del marcador InnoDB en el mismo PDO antes de cada consulta, incluso dentro de la transacción y antes del mutex.

`REPEATABLE READ` permite que las lecturas ordinarias de una transacción conserven una misma vista de datos, mientras una lectura bloqueante puede consultar el estado actual. Esa lectura previa de la guarda **puede fijar una vista anterior** al commit de A. En el replay, el comprobante se consulta con `FOR UPDATE`, pero el rol se recupera con `Role::findOrFail()` ordinario. Esta combinación es consistente con ver el comprobante reciente y no ver todavía el rol en la vista usada por la consulta ordinaria.

**La vista antigua es una hipótesis técnica respaldada por evidencia y análisis, no una causa raíz reproducida definitivamente.** No se capturó una traza completa de consultas de B ni se instrumentó el instante exacto de creación de su vista. No se ejecutó otro ensayo para aislarla. El fallo no demuestra por sí solo un defecto funcional del módulo ni permite declarar correcto el replay concurrente. No se modificaron guardas, dominio ni aislamiento para obtener un resultado verde.

El JUnit E15 registra **1 caso, 1 aserción y 1 error**. La única aserción alcanzada fue la selección exacta del método; no las comprobaciones de igualdad de resultados, unicidad de efecto o preservación funcional final. Cero fallos de aserción no significa PASS cuando existe un error que interrumpe la prueba.

## 8. Comparación de los tres intentos

| Paquete / escenario | Objetivo | Componentes observados correctamente | Interrupción | Corrección posterior | Resultado físico | Estado final |
| --- | --- | --- | --- | --- | --- | --- |
| v1 / MDB-03/replay | Mismo resultado y único efecto para una solicitud simultánea. | Barreras y contención; lectura de recuperación y retiro verificados. | Preparación confirmada sin diario previo; registro de IDs vacío; rechazo de guarda. | Evento committing, diario durable y manifiesto de fixtures; comprobación offline. | ERROR / FAIL; 1 caso/1 aserción/1 error. | **200/3**, desde 199/1. |
| v2 / MDB-03/replay | Repetir el objetivo con el diario y transporte corregidos. | Diario previo, IDs entregados, barreras y contención; retiro. | afterCommit sin Transactions Manager configurado. | Configuración nativa de Laravel y sellado posterior al commit; comprobación offline. | ERROR / FAIL; 1 caso/1 aserción/1 error. | **201/5**, desde 200/3. |
| v3 / MDB-03/replay | Comprobar el objetivo con ambas correcciones incorporadas. | Cuatro conexiones, contención, diario, creación A confirmada, superación de la excepción anterior y retiro. | ModelNotFoundException de B; posible interferencia MVCC del arnés, sin causa raíz reproducida. | Ninguna; detención definitiva de la estrategia actual. | ERROR / FAIL; 1 caso/1 aserción/1 error. | **206/8**, desde 201/5. |

| Intento | Commits con efectos persistentes acreditados | Límite de la evidencia |
| --- | ---: | --- |
| v1 | **2**: preparación y retiro. | Identificados por recorrido y lecturas; falta el diario previo completo. |
| v2 | **2**: preparación y retiro. | Dos solicitudes y dos confirmaciones durables; negocio revertido. |
| v3 | **3**: preparación, creación A y retiro. | Tres solicitudes y tres confirmaciones durables; B revertido. |

Se identifican **siete commits con efectos persistentes acumulados**, con la reserva de registro de v1. No se presentan siete commits capturados exhaustivamente por el diario. Las consultas de conservación terminadas sin escritura no se cuentan como commits de prueba. Los avances de AUTO_INCREMENT tampoco prueban por sí solos una fila confirmada.

## 9. Estado final de la base y conservación

El último estado comprobado es el del **07/12/2026 a las 17:26:51 (UTC−03:00)** [E18]. Para este cierre documental no se abrió una conexión nueva.

| Elemento | Último estado acreditado |
| --- | --- |
| Estructura | **68 tablas y 64 migraciones**; definiciones y restricciones originales preservadas. |
| Filas / módulo | **206 filas, revisión 8**, fase `identidades_preparadas`. |
| Roles canónicos | 10 kinesiologo, 34 superadmin, 35 administrador y 36 paciente, preservados. |
| Usuarios sintéticos históricos | **900156, 900157 y 900158** inactivos, token nulo y cero membresías/permisos directos propios. |
| Rol sintético | **77 retirado lógicamente**; terminal con cero roles propios vigentes y asociaciones operativas retiradas. |
| Sesiones y trabajadores | Conexiones 4717–4720 ausentes; ninguna otra sesión Run en la lectura final. Ningún arnés visible al cierre de procesos. |
| Originales | Hashes y recuentos originales iguales; ninguna tabla diferente en la comparación; DDL igual con AUTO_INCREMENT separado. |

La base **no es idéntica a su inventario inicial**: pasó de 199 a 206 filas. Se conservaron siete filas sintéticas históricas nuevas: tres usuarios, un rol, una reserva, un comprobante y una auditoría. Cinco corresponden a v3; las otras dos son los usuarios retirados de v1 y v2. Esa conservación estaba autorizada y evita borrar historia protegida para aparentar una restauración.

La revisión pasó de 1 a 8; los contadores avanzaron y no se reiniciaron. En v3, users pasó de 900158 a 900159, roles de 77 a 78, reservas de 56 a 57 y auditorías de 78 a 79. La igualdad de estructuras no incluye restaurar ese valor de contador. Los hashes de conservación no contienen las filas originales y no son un respaldo recuperable.

La evidencia de ausencia de sesiones está limitada a la visibilidad de Run y a los IDs propios registrados; la exclusividad respecto de otras cuentas se sustentó en la ventana declarada. Los tres procesos PHP anteriores permanecieron; el comando de uno no era visible y su fecha antecedía al bloque. No se afirma que se inspeccionaron o detuvieron todos los procesos del equipo.

## 10. Alcance de la certificación obtenida

### A. Comprobaciones satisfactorias

Se acreditaron selección cerrada, aislamiento y guardas en el alcance observado; comprobaciones offline de los dos defectos corregidos; conexiones independientes y contención física; diario previo y transporte de IDs en v2/v3; confirmación de la creación A en v3; retiro técnico y conservación de originales. No se extrapolan estos resultados a fallos no ensayados, rendimiento o ausencia general de deadlocks. La recuperación controlada de v1 no certifica toda recuperación posible ante interrupciones.

### B. Garantías no certificadas

**MDB-03/replay no obtuvo PASS físico en ninguna de las tres tentativas.** Quedaron pendientes sus aserciones conjuntas de mismo resultado y ausencia de duplicación bajo concurrencia.

Las otras **nueve variantes administrativas no se ejecutaron**:

1. MDB-03/creacion.
2. MDB-03/revocacion.
3. MDB-04/renombrar.
4. MDB-04/permisos.
5. MDB-05/asignacion-primero.
6. MDB-05/baja-primero.
7. MDB-07/simultanea.
8. MDB-08/orden-a.
9. MDB-08/orden-b.

Son **trece subensayos pendientes** dentro del paquete administrativo, contando los órdenes previstos. Las tres variantes **MDB-09/revocacion-primero, MDB-09/operacion-primero y MDB-09/fallo-cache** permanecen **BLOQUEADAS**: fase clínica no habilitada para el recorrido requerido, ausencia de `historias-clinicas.abrir` y fixtures clínicos inmutables sin recuperación física admisible delimitada. No se activó AT-10 ni se alteraron reglas para desbloquearlas.

No están certificadas la revocación clínica entre procesos, la caché compartida, todas las carreras administrativas, el rendimiento concurrente ni una aceptación integral del módulo. SQLite, SQL compilado, capturas o futuras E2E no sustituyen automáticamente estas pruebas del motor.

### C. Garantías previamente verificadas en B-M.3B

Los **24 casos de integración funcional MariaDB, 664 aserciones PASS**, conservan su evidencia individual y de puerta [E01–E04]. Incluyen consulta/autorización, creación y replay secuencial, atomicidad, normalización/índice/FK, composición/no-op/rollback y conservación histórica en el alcance del informe B-M.3B. Los alias no agregan casos.

Los defectos posteriores del arnés de concurrencia no invalidan automáticamente esas pruebas, ejecutadas mediante otro régimen transaccional y documentadas separadamente. A la vez, ese PASS previo **no certifica** locks entre conexiones, replay simultáneo o revocación clínica concurrente. El alcance aprobado de cada prueba sigue siendo su límite.

## 11. Justificación del cierre parcial

Se realizaron tres intentos físicos controlados del mismo escenario de entrada. El primero expuso un bypass del diario; el segundo, una integración incompleta del gestor transaccional. Ambos defectos del arnés se corrigieron y superaron verificaciones offline. El tercero superó esas interrupciones, pero terminó ante un nuevo comportamiento de visibilidad de datos que no quedó aislado definitivamente.

Continuar habría requerido modificar el arnés, validar nuevamente su fidelidad al recorrido real y sus guardas, fijar otro paquete y obtener otra autorización física. No era correcto cambiarlo dentro del hash aprobado ni repetir automáticamente la prueba. Además, cada ensayo confirmado deja efectos persistentes en una base permanente: exige presupuestar y comprobar retiro, historia, revisión y contadores.

La decisión de detener se basa en **gestión de riesgos, calidad de evidencia y uso razonable del tiempo del proyecto**. Conservar el estado íntegro y declarar la falta de cobertura es preferible a prolongar un ciclo sin límite o reducir las exigencias para obtener PASS. No implica demostrar que la concurrencia funciona ni afirmar un defecto confirmado del dominio donde la medición puede haber sido alterada por el arnés.

El responsable del proyecto autoriza **cerrar documentalmente B-M.3C con reservas** y mantener una eventual continuidad hacia B-M.3D como decisión separada. La finalidad es permitir que las siguientes decisiones de verificación partan de un resultado explícito y defendible, sin ocultar la deuda de pruebas. Este cierre no inicia B-M.3D, no certifica el módulo integralmente y no habilita uso productivo por sí mismo.

## 12. Riesgos, pendientes y eventual reanudación

La principal deuda es de **verificación física funcional concurrente**. El error de B es un hecho; su explicación MVCC requiere investigación adicional y no debe confundirse con un defecto funcional demostrado. Sigue pendiente comprobar todas las propiedades de la sección 10.B y resolver las dependencias específicas de MDB-09 por decisión propia.

Una eventual reanudación requeriría:

1. Una decisión expresa que reabra el alcance; este cierre y las autorizaciones v1–v3 no habilitan otra tentativa.
2. Delimitar el diagnóstico del arnés y cualquier corrección autorizada, sin cambiar reglas funcionales para satisfacer tests.
3. Comprobar offline el recorrido relevante y la ausencia de lecturas que alteren el experimento; SQLite seguiría sin acreditar la visibilidad física de MariaDB.
4. Un paquete nuevo e inmutable, con matriz/alcance aplicables, evidencias previas preservadas y presupuestos de efectos/retiro definidos.
5. Lectura renovada del estado real, identidad/cuenta/esquema, constatación vigente y ventana exclusiva; 206/8 sería sólo el último antecedente conocido, no un baseline futuro asumido.
6. Autorización específica del destino, operaciones, commits y recuperación, y una regla de detención clara. Ninguna restauración, nueva base, DDL o cambio de privilegios se deriva de este informe.

Las reservas deben trasladarse a B-M.3D y a cualquier declaración académica de calidad: **integración funcional previa comprobada; concurrencia funcional no certificada; clínica MDB-09 bloqueada**. Cambiar de etapa no extingue esos pendientes. No se preparó un paquete v4.

## 13. Conclusión académica

B-M.3C aportó un protocolo reproducible para observar contención física, controlar commits y conservar historia sintética sin alterar originales. También mostró que un instrumento de pruebas tiene riesgos propios: su forma de interceptar transacciones, configurar Laravel o leer para verificar identidad puede modificar aquello que pretende observar.

Se corrigieron dos defectos concretos y se conservó evidencia tanto de errores como de avances. La tercera tentativa dejó una creación confirmada y un retiro seguro, pero no el resultado funcional completo que debía certificar. Por eso el resultado defendible es **un cierre parcial documentado**, con infraestructura parcialmente acreditada y garantías concurrentes pendientes. La transparencia sobre ese límite forma parte del aseguramiento de calidad; no reemplaza las pruebas que faltan.

## 14. Síntesis para exposición ante los docentes

### Explicación breve — aproximadamente un minuto

KinesioSoft administra roles y permisos que protegen operaciones del consultorio. Ya habíamos comprobado veinticuatro casos funcionales sobre MariaDB. En B-M.3C queríamos verificar qué ocurre cuando dos operaciones se ejecutan al mismo tiempo, por ejemplo, repetir una creación sin duplicarla.

Preparamos conexiones independientes, barreras, datos ficticios y un diario de confirmaciones. Hicimos tres intentos del mismo escenario. El primero reveló un problema del registro previo al commit; el segundo, una configuración incompleta de los callbacks de Laravel. Corregimos ambos y los verificamos offline.

En el tercero observamos concurrencia real y una creación confirmada, pero el otro trabajador terminó con una excepción. La posible causa es una lectura del propio arnés que afectó la vista de datos; no quedó reproducida definitivamente.

Retiramos los datos de prueba de uso operativo y preservamos los originales. Cerramos parcialmente: conservamos los avances y declaramos que la concurrencia funcional sigue sin certificarse.

### Explicación ampliada — aproximadamente tres minutos

El módulo Gestión de Roles y Permisos controla quién puede realizar determinadas operaciones de KinesioSoft. Algunas reglas son especialmente sensibles: una solicitud repetida no debe crear dos roles, una sustitución no debe acumular privilegios y dos inactivaciones no deben eliminar al último superadministrador activo.

Antes de B-M.3C completamos veinticuatro casos de integración funcional sobre MariaDB, con seiscientas sesenta y cuatro aserciones. Esas pruebas verifican comportamientos importantes, pero usan un régimen transaccional controlado. No demuestran qué sucede entre dos conexiones que confirman cambios mientras compiten por un recurso.

Para estudiar esa concurrencia construimos un arnés. Es el conjunto de herramientas que prepara datos ficticios, coordina trabajadores y registra resultados. Utilizamos una base permanente de certificación, separada de desarrollo, una cuenta limitada, conexiones independientes y barreras. El observador debía comprobar una espera real antes de liberar al primer trabajador. También necesitábamos un diario durable anterior a cada commit y un retiro que eliminara privilegios de prueba sin borrar historia protegida.

Realizamos tres intentos del escenario de repetición simultánea. En el primero, la preparación se confirmó sin pasar por el registro previsto: Laravel utilizaba un recorrido de commit diferente del que interceptaba nuestra conexión. Recuperamos los IDs mediante lectura, retiramos el usuario sintético y corregimos el diario. La corrección pasó las comprobaciones offline.

En el segundo intento, el diario y el transporte de IDs funcionaron, pero faltaba configurar el gestor nativo que Laravel necesita para ejecutar callbacks después del commit. Se revirtió el negocio y se retiraron los fixtures. Corregimos la configuración y comprobamos offline callbacks, rollback y transacciones anidadas.

En el tercer intento hubo cuatro conexiones, contención real y una creación confirmada. El segundo trabajador terminó con una excepción de modelo no encontrado. El análisis sugiere que una lectura de las guardas pudo fijar una vista antigua bajo el aislamiento de MariaDB, aunque no repetimos el ensayo para demostrar esa causa raíz.

Por seguridad detuvimos la campaña. El último estado comprobado fue de doscientas seis filas y revisión ocho, con originales preservados y datos sintéticos retirados del uso operativo. No alcanzamos las aserciones finales de concurrencia ni ejecutamos las otras nueve variantes administrativas. Las variantes clínicas siguieron bloqueadas.

El cierre parcial conserva los resultados válidos, explica los límites y evita declarar una certificación inexistente. Las pruebas funcionales anteriores siguen vigentes en su alcance. Avanzar a otra etapa requerirá una decisión separada y mantener visibles las garantías pendientes.

### Cinco preguntas posibles y respuestas

**1. Si había PASS funcional, ¿por qué hicieron pruebas de concurrencia?**

Porque el orden secuencial no reproduce operaciones superpuestas. Un replay después de terminar una creación no demuestra qué ocurre si ambos procesos intentan confirmar al mismo tiempo. B-M.3B acreditó su alcance funcional; B-M.3C debía acreditar espera, relectura y resultado entre conexiones independientes.

**2. ¿Los errores prueban que el módulo de roles está mal implementado?**

No por sí solos. Los dos primeros defectos se localizaron en el arnés. En el tercero hay un error observado y una hipótesis de interferencia del instrumento sobre la visibilidad de datos. Sin aislarla, no corresponde atribuir una causa definitiva al dominio ni declarar que su concurrencia funciona correctamente.

**3. ¿Por qué los PASS offline no fueron suficientes?**

Comprobaron propiedades concretas del registro, gestor, callbacks y guardas, con SQLite y componentes controlados. No reproducen el aislamiento ni las esperas InnoDB entre procesos. El resultado offline mantiene valor en su alcance, pero no puede sustituir una aserción funcional física que no se completó.

**4. ¿Por qué quedaron más filas si hubo retiro?**

El retiro anuló vigencia y privilegios; no borró historia. Se conservaron tres usuarios sintéticos inactivos y, en v3, un rol retirado, una reserva, un comprobante y una auditoría. Por eso el inventario pasó de 199 a 206 filas. Los hashes y definiciones originales permanecieron iguales, controlando revisión y contadores por separado.

**5. ¿Por qué detenerse y qué significa pasar a B-M.3D?**

Ya se habían realizado tres tentativas y dos correcciones verificadas. Otro intento exigía cambiar y validar el arnés y autorizar nuevos efectos permanentes. Se priorizó conservar integridad y una evidencia honesta dentro del tiempo del proyecto. B-M.3D no está iniciado ni autorizado por este cierre; una futura continuidad deberá conservar las reservas de concurrencia y MDB-09.

## 15. Trazabilidad documental y evidencias

Las rutas siguientes son relativas a este documento. Los archivos bajo `storage/framework/testing/` son evidencia local privada e ignorada por Git: se verificó su existencia, pero no se incorporan al repositorio por este cierre. Para una defensa en otro equipo será necesario conservar una copia privada autorizada; un clon del repositorio por sí solo no contiene esos JUnit. Este informe y el operativo conservan la explicación y los resultados sin depender del chat.

| Ref. | Documento o archivo existente | Uso en este informe |
| --- | --- | --- |
| E01 | [Informe B-M.3B](../../operaciones/certificacion-grp-bm3b.md) | Alcance, resultados y límites previos. |
| E02 | [JUnit individual B-M.3B](../../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-individuales.xml) | 24/664 PASS. |
| E03 | [JUnit puerta B-M.3B](../../../storage/framework/testing/grp-bm3b-20261207-d9808f63/junit-puerta.xml) | Mismos 24/664 PASS. |
| E04 | [Fichas académicas B-M.3B](../../../storage/framework/testing/grp-bm3b-20261207-d9808f63/fichas-individuales.md) | Criterios, métodos y comandos individuales. |
| E05 | [Preparación offline B-M.3C](../../../storage/framework/testing/grp-bm3c-20261207-8a64e915/offline-protocolo-verificado.xml) | 35/55 PASS. |
| E06 | [Corrección y regresión posterior a v1](../../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/correccion-verificada-final.xml) | 214/441 PASS; detalle en sección 13 operativa. |
| E07 | [Regresión afterCommit](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/aftercommit-regresion.xml) | 75/245 PASS; solapamiento explicado. |
| E08 | [Comprobación focalizada final afterCommit](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/aftercommit-verificado.xml) | 7/45 PASS; detalle en sección 15 operativa. |
| E09 | [JUnit físico v1](../../../storage/framework/testing/grp-bm3c-20261207-8a64e915/corrida-42443ab068a14b5285cda397f14d2678/junit.xml) | 1 caso/1 aserción/1 error. |
| E10 | [Retiro técnico v1](../../../storage/framework/testing/grp-bm3c-20261207-8a64e915/corrida-42443ab068a14b5285cda397f14d2678/retiro-verificado-1298ffd1.json) | Retiro sin certificar el ensayo. |
| E11 | [Lectura final v1](../../../storage/framework/testing/grp-bm3c-20261207-8a64e915/incidencia-cierre.json) | 200/3 y originales preservados. |
| E12 | [JUnit físico v2](../../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/corrida-fa53daa6379e4973ae1c9595ac985170/junit.xml) | 1 caso/1 aserción/1 error. |
| E13 | [Fallo y terminal v2](../../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/corrida-fa53daa6379e4973ae1c9595ac985170/orden-A/fallo-sanitizado.json) | Retiro automático e igualdad de originales. |
| E14 | [Lectura final v2](../../../storage/framework/testing/grp-bm3c-correccion-20261207-18f62d90/estado-final-campania-v2.json) | 201/5 y dos commits registrados. |
| E15 | [JUnit físico v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/corrida-26a59a442d404499837c14141e279c54/junit.xml) | 1 caso/1 aserción/1 error. |
| E16 | [Ficha académica v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/ficha-academica-mdb03-replay-v3.json) | Datos, criterio, señales y límites. |
| E17 | [Fallo y retiro v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/corrida-26a59a442d404499837c14141e279c54/orden-A/fallo-sanitizado.json) | Retiro y terminal 5→8, originales iguales. |
| E18 | [Lectura final v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/estado-final-campania-v3.json) | 206/8, usuarios, sesiones y diarios verificados. |
| E19 | [Procesos finales v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/procesos-finales-campania-v3.json) | Visibilidad y límites de procesos. |
| E20 | [Cierre operativo de campaña v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/cierre-campania-v3.json) y [manifiesto v3](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/manifiesto-campania-v3.json) | Estado de la campaña antes de este cierre documental; huellas históricas. |
| E21 | [Informe operativo B-M.3C](../../operaciones/certificacion-grp-bm3c.md) | Fichas v1/v2 en 12.2/14.2; v3 en 17.2; cierre definitivo parcial en 18. |
| E22 | [Cierre offline afterCommit](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/cierre-aftercommit-offline.json) y [manifiesto offline](../../../storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/manifiesto-aftercommit-offline.json) | Corrección y conservación previas a v3. |

Los diarios `ids-*.json` y barreras de cada ensayo permanecen en la carpeta `orden-A/` contigua a su JUnit. Para v1, el registro [IDs recuperados después del commit](../../../storage/framework/testing/grp-bm3c-20261207-8a64e915/corrida-42443ab068a14b5285cda397f14d2678/orden-A/ids-RECUPERADOS-LECTURA-1.json) conserva expresamente la limitación de su origen. No se reemplaza por un diario supuesto. En v2/v3 se conservan las cadenas previas y posteriores reales.

Las secciones históricas del operativo y sus manifiestos describen el estado de cada momento. El cierre documental posterior cambia la huella del informe operativo, **no los resultados ni archivos de las campañas**; los manifiestos históricos no se regeneran para ocultar esa evolución.

## 16. Verificación y límites de esta entrega documental

Se contrastaron los conteos con los nueve JUnit referenciados, los estados finales y retiros con sus JSON, y las garantías con la matriz y el informe operativo. La lectura de código del arnés se limita al mecanismo ya diagnosticado; no se realizó otra auditoría general ni se reabrió el dominio.

Se comprobaron enlaces locales, existencia y coherencia de cifras, preservación por SHA-256 de las fuentes/evidencias controladas y whitespace de ambos documentos, incluidos los no rastreados, mediante `git diff --check` y comprobaciones documentales equivalentes. Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, índice vacío y stash previo preservados; las 48 diferencias rastreadas anteriores (+738/−563) no pertenecen a este trabajo.

Resultado documental: **52 enlaces locales sin faltantes** entre ambos informes; **211 archivos controlados, 210 intactos**, con el informe operativo como único archivo previo modificado. La reconstrucción de su texto anterior, retirando la nueva sección 18 y reponiendo sólo el encabezado de estado, reproduce exactamente su SHA-256 inicial: se preservan íntegramente las secciones históricas 1–17. Las exposiciones contienen 145 y 395 palabras, respectivamente; su duración es orientativa y depende del ritmo oral.

Sólo se crearon este informe y el cierre añadido al informe operativo. No se sobrescribieron JUnit, fichas, diarios o manifiestos históricos. Pruebas nuevas, conexiones MariaDB, DDL, restauraciones, cambios de cuentas, correcciones de arnés, v4 y B-M.3D: **NO EJECUTADOS** en esta entrega. No hubo staging, commit ni push. La ubicación elegida reúne este informe con la matriz GRP existente y mantiene el detalle de campaña en operaciones.

**B-M.3C — CIERRE PARCIAL DOCUMENTADO. CONCURRENCIA FUNCIONAL NO CERTIFICADA. B-M.3D PENDIENTE DE AUTORIZACIÓN.**
