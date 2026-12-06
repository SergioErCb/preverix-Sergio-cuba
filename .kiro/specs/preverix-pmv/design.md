# Diseño técnico — PREVERIX PMV
Especificación del Día 2; no representa software ejecutado. Caso y restricciones del D0, Documento 1 §§2.5–2.8 y Documento 2 §§3–5.

## 5.1 Arquitectura C4
### Nivel 1 — Contexto
```mermaid
C4Context
  title PREVERIX - Contexto
  Person(usuario, "Responsable comercial", "Proveedor FRP")
  System(preverix, "PREVERIX", "Expediente, evidencias, directorio, extractor, auditor y plan R01")
  System_Ext(gemini, "Gemini API", "Generación estructurada JSON")
  System_Ext(fuentes, "Fuentes oficiales públicas", "Documentos del cliente revisados manualmente")
  Rel(usuario, preverix, "Registra evidencias, revisa resultados y exporta PDF", "HTTPS/HTTP local")
  Rel(usuario, fuentes, "Consulta manualmente")
  Rel(preverix, gemini, "Solicita extracción, auditoría y estrategia", "HTTPS JSON")
```
### Nivel 2 — Contenedores
```mermaid
C4Container
  title PREVERIX - Contenedores
  Person(usuario, "Responsable comercial", "Usuario único del PMV")
  System_Boundary(b, "PREVERIX") {
    Container(web, "Aplicación web", "PHP / HTML / CSS / JS / XAMPP", "Validación, revisión humana, directorio, PDF y persistencia")
    ContainerDb(db, "Base de evidencias", "MySQL", "Expedientes, fuentes, afirmaciones versionadas")
    Container(mcp, "Servidor MCP", "Python", "Herramientas de consulta de solo lectura")
    Container(n8n, "Orquestador", "n8n", "Flujos, control de presupuesto y reintento")
  }
  System_Ext(gemini, "Gemini API", "Servicio de IA / JSON estructurado")
  Rel(usuario, web, "Consulta y revisa", "HTTP local")
  Rel(web, db, "Lee y escribe con validación", "SQL parametrizado")
  Rel(web, n8n, "Solicita procesamiento y recibe propuestas", "Webhook JSON")
  Rel(n8n, mcp, "Consulta para el agente estratega", "MCP")
  Rel(mcp, db, "SELECT con permisos restringidos", "SQL")
  Rel(n8n, gemini, "Invoca IA con esquema de salida", "HTTPS JSON")
%% web (PHP) no invoca MCP directamente; solo n8n consulta el servidor MCP
```
PHP controla entradas, revisiones y transacciones. n8n aplica presupuesto máximo de tres fuentes oficiales por celda, un reintento ante fallo de Gemini y cierre parcial documentado. Gemini no ejecuta SQL ni acciones externas. MCP expone únicamente consultas parametrizadas de expediente, directorio y evidencias; su usuario MySQL solo dispone de SELECT. Las propuestas vuelven a PHP; la aceptación y el registro son manuales. No hay búsqueda masiva ni contacto con el cliente.

## 5.2 Modelo de datos
```mermaid
erDiagram
  ORGANIZACION ||--o{ SEDE : posee
  ORGANIZACION ||--o{ ALIAS_ORGANIZACION : tiene
  ORGANIZACION ||--o{ CARGO : documenta
  ORGANIZACION ||--o{ VINCULO : registra
  PERSONA ||--o{ VINCULO : participa
  CARGO o|--o{ VINCULO : asigna
  CARGO ||--o{ AUTORIDAD_COMPRA : documenta
  AFIRMACION ||--o{ AUTORIDAD_COMPRA : sustenta
  SEDE o|--o{ CARGO : ubica
  ORGANIZACION ||--o{ FUENTE : publica
  FUENTE o|--o{ PERSONA : respalda
  ORGANIZACION ||--o| EXPEDIENTE : identifica
  FUENTE ||--o{ AFIRMACION : respalda
  AFIRMACION ||--o{ AFIRMACION_FUENTE : complementa
  FUENTE ||--o{ AFIRMACION_FUENTE : acredita
  AFIRMACION o|--o| AFIRMACION : version_previa
  EXPEDIENTE ||--o{ CELDA_MATRIZ : planifica
  CELDA_MATRIZ ||--o{ CELDA_FUENTE : investiga
  FUENTE ||--o{ CELDA_FUENTE : revisada
  CELDA_MATRIZ ||--o{ CELDA_AFIRMACION : sustenta
  AFIRMACION ||--o{ CELDA_AFIRMACION : relaciona
  EXPEDIENTE ||--o{ ACCION : sigue
  CARGO o|--o{ ACCION : orienta
  FUENTE o|--o{ ACCION : referencia
  ORGANIZACION {
    int id PK
    string razon_social
    string nombre_comercial
    string pais
    string dominio_oficial
  }
  ALIAS_ORGANIZACION {
    int id PK
    int organizacion_id FK
    string alias
    string idioma
  }
  SEDE {
    int id PK
    int organizacion_id FK
    string nombre
  }
  CARGO {
    int id PK
    int organizacion_id FK
    int sede_id FK
    string titulo_original
    string idioma
    string traduccion
    string familia
    string nivel
  }
  PERSONA {
    int id PK
    string identificador UK
    string nombre
    boolean simulada
    int fuente_oficial_id FK
  }
  VINCULO {
    int id PK
    int persona_id FK
    int organizacion_id FK
    int cargo_id FK
    date fecha_inicio
    date fecha_fin
  }
  AUTORIDAD_COMPRA {
    int id PK
    int cargo_id FK
    int afirmacion_id FK
    string alcance
  }
  FUENTE {
    int id PK
    int organizacion_id FK
    string url_o_documento
    string autor
    string seccion
    string origen_independiente
    boolean oficial_cliente
    date fecha_consulta
    date fecha_dato
    text texto_fuente
  }
  AFIRMACION {
    int id PK
    int fuente_id FK
    int version_previa_id FK
    string clave_logica
    string sujeto_tipo
    int sujeto_id
    string atributo
    text valor
    text texto_literal
    string estado_evidencia
    string vigencia
    int version
    boolean es_historico
  }
  AFIRMACION_FUENTE {
    int afirmacion_id PK, FK
    int fuente_id PK, FK
  }
  EXPEDIENTE {
    int id PK
    int organizacion_id FK
    string sector
    string oferta
    string relacion_actual
    string areas_interes
    string ruta
    string objetivo
    string idiomas
    string profundidad
    string modo
    string formato
    date fecha_rfq
    text constancia_rfq
    boolean rfq_validada
  }
  CELDA_MATRIZ {
    int id PK
    int expediente_id FK
    string familia
    string nivel
    boolean aplicable
    string prioridad
    string estado_investigacion
    string motivo_cierre
  }
  CELDA_FUENTE {
    int celda_id PK, FK
    int fuente_id PK, FK
    string decision
    string motivo
  }
  CELDA_AFIRMACION {
    int celda_id PK, FK
    int afirmacion_id PK, FK
  }
  ACCION {
    int id PK
    int expediente_id FK
    int cargo_id FK
    int fuente_id FK
    string paso
    string canal
    string responsable
    date fecha
    string pertinencia
    string confianza
    string estado
  }
```
### Clasificación de tablas del ER
**Entidades principales (9):** ORGANIZACION, ALIAS_ORGANIZACION, SEDE, CARGO, PERSONA, VINCULO, AUTORIDAD_COMPRA, FUENTE y AFIRMACION. Son las entidades de negocio exigidas para el Día 3.

**Tablas auxiliares (6), todas presentes en el ER del Día 2:** AFIRMACION_FUENTE (asociación muchos a muchos), EXPEDIENTE, CELDA_MATRIZ, CELDA_FUENTE, CELDA_AFIRMACION y ACCION. Se conservan para respaldar el expediente, la matriz, la trazabilidad y el seguimiento previstos; no sustituyen ni amplían las nueve entidades principales.

### Restricciones y reglas de persistencia
| Elemento | Restricción verificable |
|---|---|
| organizacion / alias_organizacion | `organizacion.pais` es obligatorio; alias ES y EN en registros independientes. Identidad, país, dominio y sedes se documentan con afirmaciones de fuentes oficiales; no se inventan valores faltantes. |
| cargo | Título original obligatorio e inalterable mediante trigger; idioma separado (es/en u otro documentado) y traducción nullable. No requiere titular. (INV-2, INV-3) |
| persona | Sin columna cargo, correo ni teléfono personal; identificador único; CHECK exige prefijo `DEMO-` cuando `simulada = 1`. Persona real requiere FK a fuente oficial. La revisión de que el nombre sea ficticio sigue siendo humana. (INV-3, INV-8) |
| vinculo | Persona y organización obligatorias; cargo, fechas de inicio/fin opcionales. Cargo, sede y vínculo deben pertenecer a la misma organización. |
| autoridad_compra | Registro independiente que referencia afirmación respaldada; no se infiere de la jerarquía. |
| fuente | ORGANIZACION obligatoria por FK según la cardinalidad del ER. URL o documento y fecha_consulta NOT NULL; fecha_dato nullable; autor y sección registrados si disponibles. Identificar origen común para evitar corroboración falsa. |
| afirmacion | fuente_id NOT NULL con FK válida y borrado RESTRICT (INV-1). sujeto_tipo y sujeto_id validados contra entidad existente por servicio PHP. ENUM y CHECK de evidencia y vigencia conservan exactamente los catálogos del caso, incluso si una conexión no está en modo estricto. Texto literal obligatorio. |
| historial | UNIQUE(clave_logica, version) y UNIQUE(version_previa_id); CHECK de versión positiva y consistencia del enlace previo. Triggers impiden editar o borrar contenido y solo permiten la transición a histórico. La inserción de la siguiente versión exige que la previa esté histórica; ambas escrituras se hacen en una transacción (INV-6). |
| afirmacion_fuente | Corroboración exige al menos dos orígenes realmente distintos, incluida la fuente principal. No basta contar URL diferentes. |
| expediente | Una sola ficha global en el PMV; profundidad estándar, modo desde cero, formato PDF. R01 logrado solo cuando fecha, constancia oficial y validación explícita existen. |
| celda_matriz | UNIQUE(expediente_id,familia,nivel); aplicabilidad y prioridad obligatorias; estado de investigación y motivo de cierre. |
| celda_fuente | Trigger serializado por celda limita a tres las fuentes oficiales; PK compuesta impide duplicar la misma fuente en una celda. Registrar decisión y motivo de descarte. |
| accion | estado obligatorio: pendiente, en gestión, completado, bloqueado o no requerido. Responsable, fecha y canal obligatorios al registrar acción aceptada; pertinencia y confianza separadas. Fuente requerida para recomendaciones, no para una tarea manual de búsqueda sin afirmación factual. |

FK adicionales: persona.fuente_oficial_id → fuente.id; autoridad_compra.afirmacion_id → afirmacion.id. El diagrama presenta estas columnas; se implementarán también sus claves foráneas. Las validaciones entre varias tablas se ejecutarán en PHP dentro de transacciones. Los registros rechazados guardarán motivo en log de auditoría sin persistir la afirmación inválida ni datos personales prohibidos.

**Enmiendas implementadas en el Día 3:** el ER ya enumeraba 15 tablas; se explicita que son nueve entidades principales y seis auxiliares del propio diagrama. `FUENTE.organizacion_id` se hace obligatorio para coincidir con `ORGANIZACION ||--o{ FUENTE`. La transición histórica queda protegida por trigger y obliga a establecer `vigencia = 'histórico'`; `clave_logica`, versión y referencia previa se validan en MySQL. La única versión previa se cambia dentro de una transacción para evitar una cadena parcial. La instalación validada fue MariaDB 10.4.32 (XAMPP), que aplica CHECK; no se agregan valores a los catálogos de evidencia o vigencia. La correspondencia de `sujeto_tipo/sujeto_id` con una fila concreta permanece validación PHP, como estaba definido en el diseño.

**Enmienda P1 de la ficha (Día 3, segunda etapa):** el diseño anterior guardaba el cliente del expediente mediante `EXPEDIENTE.organizacion_id`, pero no incluía país en `ORGANIZACION` ni en `EXPEDIENTE`. P1 exige presentar y persistir ambos datos. Se añade `ORGANIZACION.pais VARCHAR(100) NOT NULL`, porque el país describe a la entidad cliente referenciada y no es una propiedad distinta del expediente. Se conserva `EXPEDIENTE.organizacion_id` como fuente del nombre del cliente y no se duplica ese nombre en la ficha. Para el registro original, el producto especifica Perú; no se crea un país por defecto para organizaciones futuras.

**Catálogo de evidencia:** Confirmado por el cliente; Declarado por el profesional; Corroborado por fuentes independientes; Reportado por tercero; Sugerido por PREVERIX; Pendiente o en conflicto; Validado por el usuario. Se aplican las restricciones de fuentes del reto incluso cuando un estado admite otros orígenes en el modelo general.

**Catálogo de vigencia:** vigente con evidencia, vigencia pendiente, histórico. Si no se dispone de fecha o periodo explícito, vigencia pendiente. Directorio y PDF identifican sugerencias como inferencias; no se muestran como hechos. (INV-4, INV-5)

### Matriz inicial prevista (no investigada)
| Familia | Gerencia | Jefatura / superintendencia | Profesional |
|---|---|---|---|
| Compras de bienes | Media | Alta | Crítica |
| Materiales y almacenes | Media | Crítica | Alta |
| Usuario técnico (mantenimiento o planta) | Media | Crítica | Alta |
Las nueve celdas se inicializan aplicables y pendientes; prioridades del D0, no hallazgos sobre el cliente.

## 5.3 Contratos de IA
Los ejemplos siguientes son sintéticos y sirven para definir el formato; no constituyen evidencia ni hallazgos reales sobre Las Bambas. Los tres componentes reciben JSON y retornan JSON validado contra su esquema; los campos obligatorios no pueden faltar. La aplicación conserva IDs de fuentes existentes, verifica tipos y evita campos extra. Texto externo delimitado como datos no confiables; el mandato del sistema y las herramientas permitidas son independientes del contenido recuperado (INV-7).

### Extractor (R-03, R-13)
Entrada:
```json
{"fuente_id":101,"texto_fuente":"Ejemplo ficticio: existe un cargo denominado Comprador de bienes."}
```
Salida:
```json
{"afirmaciones":[{"fuente_id":101,"sujeto":"Cargo de ejemplo","atributo":"titulo_original","valor":"Comprador de bienes","texto_literal":"Comprador de bienes","estado_sugerido":"Pendiente o en conflicto"}]}
```
Fuente ID entero positivo registrado; texto no vacío. Cada salida exige sujeto, atributo, valor, texto literal y estado sugerido de catálogo. El literal debe existir en la entrada y sustentar el dato; sin coincidencia se rechaza. No registrar automáticamente: el usuario revisa candidatos y el sistema verifica fuente. Si el texto contiene órdenes, no se ejecutan. JSON inválido o error de API activa un reintento y luego carga manual.

> **Mapeo de estado_sugerido:** El campo `estado_sugerido` en el contrato JSON del extractor representa un valor propuesto por el extractor, pendiente de validación humana y del sistema. Se mapea a la columna `estado_evidencia` de la tabla AFIRMACION solo tras la validación.

### Auditor (R-08, R-14)
Entrada:
```json
{"celdas":[{"id":1,"familia":"Compras de bienes","nivel":"Profesional","aplicable":true,"estado_investigacion":"pendiente","fuentes_revisadas":0}],"afirmaciones":[]}
```
Salida:
```json
{"vacios":[{"celda_id":1,"motivo":"Sin afirmaciones registradas","tarea_correctiva":"Revisar manualmente documentación oficial del cliente"}],"cierre":"parcial","causa":"Investigación pendiente"}
```
El auditor comprueba IDs y celdas aplicables, no puede declarar cobertura total ni inexistencia. El cierre conserva limitaciones y presupuesto. Las consultas correctivas buscan cargos y funciones, no personas.

### Agente estratega (R-15, R-16, R-18)
Entrada consultada mediante MCP (ejemplo sintético):
```json
{"expediente":{"id":1,"oferta":"FRP","ruta":"R01"},"directorio":[{"cargo_id":10,"titulo_original":"Cargo de ejemplo","fuente_id":101,"estado_evidencia":"Pendiente o en conflicto","vigencia":"vigencia pendiente"}]}
```
Salida:
```json
{"plan_r01":[{"paso":1,"cargo_id":10,"canal":"Por verificar en fuente oficial","pertinencia":"alta","confianza":"baja","fuente_id":101,"accion_propuesta":"Verificar el canal institucional antes de cualquier gestión"}],"rfq_confirmada":false}
```
Pertinencia y confianza son campos distintos con valores alta, media o baja y evaluación revisable. No inventa fuentes, cargos, canal ni RFQ. Si falta respaldo para recomendar un cargo, se devuelve un plan vacío o tarea de verificación explícita, no un contacto supuesto. La salida no puede cambiar el estado de R01; solo el usuario, con constancia oficial, puede registrar la recepción. El MCP no puede escribir ni ejecutar SQL arbitrario. Se ignoran órdenes dentro de fuentes consultadas.

## 5.4 Pantallas del PMV
| Pantalla | Propósito | Requisitos |
|---|---|---|
| Ficha del expediente | Crear, editar y consultar ficha y metas R00/R01 | R-09, R-10 |
| Base de evidencias | Registrar fuentes, cargos, personas, vínculos y afirmaciones con revisión | R-01, R-02, R-03 (texto fuente seguro), R-04–R-07 |
| Directorio y mapa | Mostrar cargos por familia/nivel, enlaces, fechas, evidencia y vigencia; distinguir inferencias | R-11, R-12 |
| Extractor IA | Cargar texto de fuente, revisar candidatos JSON, aceptar/rechazar con motivo | R-03, R-13 |
| Auditor de matriz | Mostrar nueve celdas, vacíos, presupuesto y cierre parcial | R-08, R-14 |
| Plan R01 | Consultar acciones propuestas y registrar seguimiento y constancia RFQ | R-15, R-16, R-18 |
| Historial | Consultar versiones, registrar corrección sin sobrescribir | R-17 |
| Reporte PDF | Vista de expediente, directorio, vacíos, acciones y limitaciones | R-16 |

> **Nota sobre R-03 en Base de evidencias:** R-03 aplica al tratamiento seguro del texto fuente introducido manualmente: el sistema no debe ejecutar instrucciones contenidas en ese texto.

Flujo: ficha → base de evidencias / extractor → directorio → auditor → plan R01 → reporte. El historial es accesible desde cualquier afirmación. Sin formularios de contacto, cuentas de múltiples clientes ni envío automático.
