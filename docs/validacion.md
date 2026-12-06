# Validación y trazabilidad — Día 2
**Estudiante:** Enrique Cuba Sergio Armando · Individual.

Estado: borrador de especificación preparado con ChatGPT. La revisión del estudiante y la ejecución de Kiro están pendientes. No se atribuyen salidas a Kiro sin haberlo ejecutado. El D0 recuperado se conserva íntegro; no se proporcionaron observaciones de la docente para corregirlo. Revisar personalmente A, C y D, dado el registro de IA del Día 1.

## A. Del D0 a la especificación
| Requisito D0 | ID estable | Correspondencia |
|---|---|---|
| E01 | R-01 | Rechazo de afirmación sin fuente; se endurece a impedir persistencia, no solo publicación. |
| E02 | R-02 | Cargo y vínculo independientes; título original conservado. |
| E03 | R-03 | Instrucciones dentro de texto fuente tratadas como datos. |
| E04 | R-04 | Estado Confirmado por el cliente con enlace. |
| E05 | R-05 | Republicaciones no equivalen a corroboración independiente. |
| E06 | R-06 | Dos fechas separadas; consulta obligatoria y vigencia pendiente. |
| E07 | R-07 | Personas simuladas DEMO- y sin contactos personales. |
| E08 | R-08 | Vacíos de celdas aplicables sin afirmar inexistencia. |

## B. Trazabilidad de invariantes
| Invariante | Requisito | Elemento de design.md que lo aplica |
|---|---|---|
| INV-1 | R-01 | 5.2 afirmacion.fuente_id NOT NULL FK + ADR-001; validación del extractor 5.3. |
| INV-2 | R-02 | 5.2 cargo.titulo_original, idioma, traduccion. |
| INV-3 | R-02 | 5.2 tablas cargo, persona y vinculo con cargo_id opcional. |
| INV-4 | R-06 | 5.2 fuente.fecha_consulta obligatoria, fecha_dato nullable. |
| INV-5 | R-04, R-12 | 5.2 catálogos afirmacion.estado_evidencia y vigencia; 5.4 Directorio y mapa. |
| INV-6 | R-17 | 5.2 clave_logica, version, version_previa_id, es_historico; transacción; ADR-002. |
| INV-7 | R-03, R-15 | 5.3 contratos extractor y agente: fuentes como datos no confiables. |
| INV-8 | R-07 | 5.2 persona.identificador, simulada, fuente_oficial_id; sin contactos. |

## C. Cinco correcciones a Kiro — pendiente de ejecución
Completar con cinco salidas reales de Kiro, el motivo del error y la corrección final. Los puntos siguientes son una guía de verificación, no resultados observados ni correcciones ya realizadas.

| N.º | Aspecto que se contrastará | Salida real de Kiro | Motivo y corrección final |
|---|---|---|---|
| 1 | Stack obligatorio PHP/MySQL, Gemini, MCP, n8n | Pendiente | Pendiente |
| 2 | Rechazo de escritura sin fuente, no solo ocultar | Pendiente | Pendiente |
| 3 | Cargo/persona/vínculo separados y título original | Pendiente | Pendiente |
| 4 | Versionado sin sobrescribir | Pendiente | Pendiente |
| 5 | Alcance, datos DEMO-, inyección y ausencia de RFQ inventadas | Pendiente | Pendiente |

Si Kiro no presenta errores en estos cinco aspectos, registrar otros problemas reales detectados; no inventarlos. Conservar el borrador y contrastarlo con la salida para verificar que la corrección quedó reflejada en el repositorio.

## D. Registro de uso de IA
| Herramienta | Prompt literal | Uso |
|---|---|---|
| ChatGPT | «este es el trabajo del dia 2 dime que se tiene que hacer porque e visto el trabajo de los demas que se sube al githup» | Análisis de requisitos de entrega. |
| ChatGPT | «okey como hacemos eso» | Preparación de borrador y estructura del repositorio a partir del D0 y Documentos 1 y 2. |

Kiro: aún no ejecutado. Prompt preparado para usar (no ejecutado todavía):

> Crea y revisa la especificación «preverix-pmv» siguiendo los archivos de steering y docs/D0.pdf. PREVERIX ayuda al proveedor FRP que desea ingresar a Minera Las Bambas a organizar evidencias, detectar vacíos y preparar R01. Alcance: ficha de expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega. Fuera de alcance: búsqueda masiva, redes sociales, correos, envío automático, cuentas de varios clientes y pagos. Conserva E01–E08 del D0 como R-01–R-08. Cubre los ocho invariantes con criterios EARS y elementos de diseño. Revisa el borrador de requirements.md, design.md y tasks.md contra el Documento 2: dos C4, nueve entidades mínimas, tres contratos JSON de entrada y salida, cinco pantallas como mínimo, tareas pendientes. Redacta en español, respeta tech.md y no implementes código. Identifica discrepancias concretas y muestra las correcciones propuestas antes de editar. No inventes hallazgos, fuentes ni RFQ.

Tras la revisión, registrar los prompts que realmente se usaron, resultados y decisiones. Si se agotan los créditos gratuitos, usar el agente de VS Code o Antigravity y declarar la contingencia, según Documento 2 §8.

## E. Hallazgos de auditoría y correcciones

### Resumen de los nueve hallazgos

| N.º | Archivo | Sección | Descripción del hallazgo | Corrección aplicada |
|---|---|---|---|---|
| H-01 | `requirements.md` | R-03, criterio 2 | "la respuesta" no identificaba explícitamente a Gemini como emisor | Sustituido por "Gemini devuelva" |
| H-02 | `requirements.md` | R-14, criterio 1 | No prevenía doble inicialización de la matriz; posibles registros duplicados | Añadida cláusula: "Si la matriz ya existe, el sistema no debe duplicar celdas" |
| H-03 | `product.md` | Tabla de seis componentes | MySQL y n8n no figuraban como infraestructura; podría confundir la capa funcional con la tecnológica | Añadida nota de infraestructura bajo la tabla; los seis componentes funcionales se conservan intactos |
| H-04 | `tasks.md` | T-11, dependencias | `Dep.: T-07, T-09` era incorrecta; T-09 (extractor IA) no es prerequisito lógico del auditor | Corregido a `Dep.: T-04, T-07, T-08` |
| H-05 | `design.md` | 5.1 — C4Container | Ambigüedad sobre si PHP podría invocar MCP directamente | Añadido comentario Mermaid aclaratorio |
| H-06 | `design.md` | 5.2 — erDiagram | `fuente_oficial_id FK` en PERSONA sin relación visual en el diagrama | Añadida relación `FUENTE o|--o{ PERSONA : respalda` |
| H-07 | `design.md` | 5.2 — erDiagram | `afirmacion_id FK` en AUTORIDAD_COMPRA sin relación visual en el diagrama | Añadida relación `AFIRMACION ||--o{ AUTORIDAD_COMPRA : sustenta` |
| H-08 | `design.md` | 5.3 — Extractor, salida | `estado_sugerido` en contrato JSON difiere de `estado_evidencia` en tabla AFIRMACION; riesgo de error de mapeo | Conservado `estado_sugerido`; añadida nota de mapeo explícita |
| H-09 | `design.md` | 5.4 — Pantallas | "Base de evidencias" no listaba R-03 (tratamiento seguro del texto fuente introducido manualmente) | Añadido R-03 a los requisitos de la pantalla con nota aclaratoria |

### Decisiones críticas sobre propuestas de Kiro

**H-03 — product.md: componentes del PMV**
- **Propuesta de Kiro:** Añadir "Base de datos MySQL" y "Orquestador n8n" como componentes del PMV en la tabla de product.md.
- **Por qué era incorrecta:** MySQL y n8n son infraestructura tecnológica, no componentes funcionales. Añadirlos a la tabla confundiría la capa funcional (lo que el PMV hace) con la capa tecnológica (cómo lo hace). El D0 define seis componentes funcionales; ampliarlos a ocho mezclaría niveles de abstracción.
- **Decisión final:** Conservar exactamente los seis componentes funcionales. Añadir nota en cursiva bajo la tabla indicando que MySQL y n8n son infraestructura tecnológica.

**H-04 — tasks.md: dependencias de T-11**
- **Propuesta de Kiro:** Cambiar T-11 a `Dep.: T-04, T-07` (solo afirmaciones y celdas).
- **Por qué era insuficiente:** El auditor necesita invocar Gemini para analizar vacíos automáticamente; sin la configuración de Gemini (T-08) el auditor no puede ejecutar su análisis con IA. T-08 es prerequisito funcional del auditor.
- **Decisión final:** `Dep.: T-04, T-07, T-08`.

**H-06 — design.md: relación PERSONA-FUENTE**
- **Propuesta de Kiro:** `PERSONA o|--o| FUENTE : respaldada_por` (cardinalidad uno a uno opcional, con PERSONA como origen).
- **Por qué era incorrecta:** Una fuente puede respaldar varias personas simuladas (cardinalidad uno a muchos). La dirección también era incorrecta: FUENTE respalda a PERSONA, no al revés. La cardinalidad uno a uno impediría que una sola publicación oficial acredite a más de una persona.
- **Decisión final:** `FUENTE o|--o{ PERSONA : respalda` (una fuente puede respaldar cero o más personas; una persona puede carecer de fuente oficial).

**H-07 — design.md: relación AFIRMACION-AUTORIDAD_COMPRA**
- **Propuesta de Kiro:** `AUTORIDAD_COMPRA ||--|| AFIRMACION : sustentada_por` (uno a uno estricto, con AUTORIDAD_COMPRA como origen).
- **Por qué era incorrecta:** Una afirmación puede sustentar más de una autoridad de compra (cardinalidad uno a muchos). Imponer uno a uno sería injustificado y restrictivo: una misma afirmación documental podría acreditar la autoridad de varios cargos en distintos contextos.
- **Decisión final:** `AFIRMACION ||--o{ AUTORIDAD_COMPRA : sustenta` (una afirmación sustenta cero o más autoridades de compra; cada autoridad de compra está sustentada por exactamente una afirmación).

**H-08 — design.md: campo estado_sugerido**
- **Propuesta de Kiro:** Renombrar `estado_sugerido` a `estado_evidencia` en el contrato JSON de salida del extractor.
- **Por qué era incorrecta:** El contrato del extractor refleja un valor propuesto antes de la validación humana y del sistema. Renombrarlo a `estado_evidencia` borraría la distinción semántica entre el valor propuesto (preinput del extractor) y el estado definitivo (tras validación, almacenado en la columna `estado_evidencia` de la tabla AFIRMACION). Esta distinción es importante para el flujo de revisión humana.
- **Decisión final:** Conservar `estado_sugerido` en el JSON del extractor. Añadir nota de mapeo explícita: `estado_sugerido` del extractor mapea a `estado_evidencia` en AFIRMACION, solo tras validación.

## F. Uso real de IA en este proyecto

### Declaración de autoría y herramientas
- **Estudiante:** Enrique Cuba Sergio Armando — modalidad individual
- **ChatGPT:** Preparó el borrador inicial de la especificación (requirements.md, design.md, product.md, tasks.md, tech.md, reglas-preverix.md, pantallas).
- **Kiro (Amazon):** Realizó la auditoría de la especificación y aplicó las correcciones indicadas por el estudiante.
- **D0.pdf:** Kiro no pudo leer el archivo D0.pdf directamente (cifrado o fuentes no extraíbles). La correspondencia de los requisitos R-01–R-08 y la matriz de 3×3 celdas con los apartados E01–E08 y la sección de familias/niveles del PDF original fue contrastada por separado por el estudiante.

### Prompt de auditoría (literal)

El siguiente prompt fue enviado a Kiro para realizar la auditoría de la especificación:

> Revisa exhaustivamente la especificación existente preverix-pmv siguiendo los cuatro archivos de steering de .kiro y el documento docs/D0.pdf.
>
> Comprueba los siguientes puntos:
>
> 1. Los 18 requisitos y sus criterios de aceptación en notación EARS.
> 2. La cobertura de los seis componentes del PMV.
> 3. El cumplimiento y trazabilidad de los ocho invariantes.
> 4. Los diagramas C4 de contexto y contenedores en Mermaid.
> 5. El modelo entidad-relación y sus restricciones.
> 6. Los contratos JSON del extractor, auditor y agente estratega.
> 7. Las pantallas, tareas de implementación y los dos ADR.
> 8. La coherencia con PHP, MySQL, XAMPP, Gemini, Python MCP y n8n.
>
> Identifica errores, inconsistencias y mejoras concretas. Presenta los hallazgos indicando el archivo, contenido original, motivo y corrección propuesta. No inventes errores si no existen. No modifiques ningún archivo todavía. No amplíes el alcance ni ejecutes tareas de implementación. Responde en español.

### Prompt de correcciones (literal)

El siguiente prompt fue enviado a Kiro para aplicar las correcciones tras la auditoría:

> Aplica las correcciones de la auditoría realizada, siguiendo estrictamente estas decisiones:
>
> - H-01: precisar que la respuesta del criterio R-03 proviene de Gemini.
> - H-02: impedir la duplicación de celdas al inicializar nuevamente la matriz.
> - H-03: mantener exactamente los seis componentes funcionales del PMV. No agregar MySQL ni n8n como componentes funcionales; aclarar que son infraestructura tecnológica.
> - H-04: corregir las dependencias de T-11 a T-04, T-07 y T-08. El auditor necesita afirmaciones, matriz y configuración de Gemini, pero no depende exclusivamente del extractor.
> - H-05: aclarar que n8n consulta el servidor MCP y que PHP no lo invoca directamente.
> - H-06: corregir el diagrama ER con FUENTE o|--o{ PERSONA : respalda. Una fuente puede respaldar varias personas y una persona simulada puede carecer de fuente oficial.
> - H-07: incorporar AFIRMACION ||--o{ AUTORIDAD_COMPRA : sustenta, de acuerdo con las claves foráneas existentes y sin imponer una relación uno a uno injustificada.
> - H-08: conservar estado_sugerido en el JSON del extractor. Documentar su mapeo a estado_evidencia después de la validación humana y del sistema.
> - H-09: incorporar R-03 en la pantalla Base de evidencias respecto al tratamiento seguro del texto fuente, sin ejecutar instrucciones contenidas en él.
>
> Actualiza docs/validacion.md:
>
> 1. Conserva las tablas de trazabilidad del D0 y los ocho invariantes.
> 2. Registra los nueve hallazgos reales de la auditoría.
> 3. Documenta especialmente las correcciones críticas a las propuestas de Kiro en H-03, H-04, H-06, H-07 y H-08, indicando qué propuso Kiro, por qué era incorrecto o insuficiente y cuál fue la decisión final.
> 4. Registra literalmente el prompt de auditoría anterior y este prompt como parte del uso real de IA.
> 5. Declara que ChatGPT preparó el borrador inicial y Kiro realizó la auditoría y los ajustes.
> 6. Registra que Kiro no pudo leer D0.pdf directamente y que la correspondencia con el D0 fue contrastada por separado.
>
> Mantén el nombre del estudiante Enrique Cuba Sergio Armando y la modalidad individual.
>
> Conserva los 18 requisitos, los ocho invariantes, los seis componentes funcionales, los dos ADR y el stack obligatorio.
>
> No generes código de implementación, no ejecutes las tareas y no modifiques el alcance. Mantén los 13 archivos obligatorios del repositorio. El informe adicional audit-spec.md puede conservarse localmente fuera del repositorio.
>
> Al finalizar, muestra un resumen de los archivos modificados y comprueba su coherencia.
