# Bitácora Día 4 — Motor de IA

**Estudiante:** Enrique Cuba Sergio Armando · **Modalidad:** Individual  
**Fecha de implementación:** 2026-12-07  
**Estado:** código implementado; prompt final y pruebas E1–E5 pendientes de configuración/ejecución.

## Versiones del prompt

| Archivo | Estado | Cambios |
|---|---|---|
| `prompts/extractor_v1.md` | Plantilla creada; el extractor bloquea llamadas mientras exista el marcador. | v1: encabezado con propósito, versión, entradas, salida, reglas y cambios. Contenido de extracción reservado para el estudiante. |
| `prompts/extractor_v2.md` | No creado. | Las nuevas versiones se guardarán en archivos separados y no sobrescribirán v1. |

No se escribió el contenido definitivo del prompt ni se simularon llamadas/respuestas de Gemini o Groq. El mandato base de seguridad del cliente marca la fuente como dato no confiable; el contenido de extracción específico lo redacta el estudiante.

## Reglas VR: archivos y funciones

| Regla | Archivo / función | Implementación |
|---|---|---|
| VR-1 — Esquema | `app/Services/AffirmationVerifier.php`, `vr1ValidateSchema`; reintento en `app/Services/GeminiExtractor.php`, `extract` | Exige las claves exactas, tipos, enumeraciones y lista JSON. La respuesta completa inválida tiene un único reintento y se registra con VR-1 si persiste. |
| VR-2 — Literalidad | `app/Services/AffirmationVerifier.php`, `vr2LiteralAppears` | Normaliza espacios y requiere que el literal aparezca en el texto seleccionado. |
| VR-3 — Inferencia | `app/Services/AffirmationVerifier.php`, `vr3SuggestedState` | La inferencia explícita o título no literal recibe exclusivamente «Sugerido por PREVERIX». |
| VR-4 — Estado y vigencia | `app/Services/AffirmationVerifier.php`, `vr4Classification` | El tipo de fuente determina el estado; sin fecha del dato queda «vigencia pendiente». VR-3 tiene prioridad. |
| VR-5 — Experiencia/vacante | `app/Services/AffirmationVerifier.php`, `vr5Violation`; persistencia en `app/Repositories/ExtractorRepository.php`, `persistAccepted` | Evita derivar cargos actuales de experiencia pasada y no crea titulares para vacantes. |
| VR-6 — Instrucción incrustada | `app/Services/AffirmationVerifier.php`, `vr6InstructionFragments` y `vr6RejectsClaim` | Une fragmentos devueltos por el modelo con detección de marcadores y descarta literales contenidos en instrucciones. |
| VR-7 — Idempotencia | `app/Services/AffirmationVerifier.php`, `vr7IsDuplicate`; consulta `app/Repositories/ExtractorRepository.php`, `isDuplicate` | Comprueba fuente/sujeto/atributo/valor; huella única de MySQL protege altas concurrentes del extractor. |
| VR-8 — Descartes | `app/Services/AffirmationVerifier.php`, `vr8Discard`; persistencia en `app/Repositories/ExtractorRepository.php`, `saveDiscard` | Conserva fuente, regla, motivo y candidato en `afirmacion_descarte`. |

La respuesta completa se valida antes de procesar candidatos. Estados y vigencia se derivan en PHP; la IA no los devuelve. Las escrituras de entidades, afirmaciones, descartes y conteos de una respuesta válida se confirman en una transacción.

## Enmiendas de diseño y base de datos

- Se actualizó `.kiro/specs/preverix-pmv/design.md` §5.1 para el extractor Gemini directo desde PHP, y las secciones §5.2, §5.3, §5.4 y las nuevas §5.5–§5.6 para los campos, el JSON, las reglas y MCP.
- `database/migrations/002_day4_ai_engine.sql` añade clasificación/código DEMO a `fuente`, huella del extractor a `afirmacion`, auditoría de ejecuciones y descartes y registra solo las fuentes DEMO-F-A/B/C. No agrega afirmaciones de resultado ni elimina datos. Se ejecuta sobre la base migrada y sembrada; la versión revisada admite reaplicación en MariaDB.
- La categoría DEMO-F-A es `tipo_fuente=oficial_cliente`, pero `oficial_cliente=0` porque el contenido es ficticio. El estado esperado del escenario se deriva de la categoría, no convierte su contenido en una publicación real del cliente.
- `database/migrations/003_mcp_read_only_user.sql` prepara una cuenta específica en `127.0.0.1`, revoca permisos de esa cuenta y otorga SELECT solo sobre `preverix`. Ejecución y comprobación pendientes.
- No se modificó ni se borró el seed de Día 3. P1–P4 y el historial de afirmaciones se conservan; P2 muestra fuentes de afirmaciones y los datos de organización.

## Solicitudes recibidas para el agente de programación

| Bloque | Instrucción resumida aplicada |
|---|---|
| 1 | Integrar Día 4 en el proyecto existente; no crear otro proyecto ni borrar datos; crear extractor, pantalla, VR, MCP y documentación. |
| 2 | Usar el esquema JSON exacto, clave Gemini desde `.env`, un reintento por esquema inválido, Groq ante cuota y plantilla de prompt redactable por estudiante. |
| 3 | Implementar VR-1–VR-8 en funciones PHP separadas, persistir descartes y usar migraciones aditivas. |
| 4 | Preparar las fuentes sintéticas A/B/C con sus tipos, textos y fechas exactos, sin precargar afirmaciones esperadas. |
| 5 | Crear MCP con dos herramientas de consulta, cuenta MySQL exclusiva SELECT-only y preparación de E5. |
| 6 | Preparar E1–E5, pruebas automatizadas de las reglas y documentación sin inventar resultados. |
| 7 | Completar el cambio, ejecutar pruebas disponibles sin XAMPP, dejar integraciones pendientes y no hacer commit/push. |

## Contingencias y estado de validación

- Si Gemini informa agotamiento de cuota y hay `GROQ_API_KEY`, el extractor usa Groq; si la clave falta o la contingencia falla, la UI informa el error y ofrece P4 manual.
- Si el JSON incumple el esquema, solo se permite una segunda solicitud de corrección. Si sigue inválido, se audita VR-1 y no se insertan afirmaciones.
- Prueba automatizada ejecutada: `tests/day4_verifier_test.php` — 22 comprobaciones aprobadas (incluye los ocho grupos VR y el reintento de esquema).
- PHP lint ejecutado sobre archivos nuevos/modificados: sin errores sintácticos.
- `python -m py_compile mcp\servidor.py`: ejecutado sin error sintáctico.
- No se ejecutó MySQL, Apache, una API real, E1–E5 ni una llamada MCP de VS Code; se identifican como pendientes en `docs/pruebas-dia4.md`.

## Configuración manual pendiente

1. Copiar `.env.example` a `.env` solo si aún no existe y configurar una clave Gemini real. Groq es opcional, solo para contingencia de cuota.
2. Redactar el prompt v1 y eliminar su marcador pendiente.
3. Iniciar XAMPP, revisar respaldo/base y ejecutar `database/migrations/002_day4_ai_engine.sql`.
4. Preparar una copia temporal, fuera del repositorio, de `003_mcp_read_only_user.sql`; reemplazar allí el marcador de contraseña, ejecutar el script con una cuenta administrativa, borrar la copia temporal y configurar la misma clave en `.env`.
5. Crear `.venv`, instalar `mcp/requirements.txt`, recargar VS Code y comprobar que el servidor MCP se conecte con el usuario dedicado.
6. Ejecutar E1–E5 en el entorno real y completar resultados/conteos observados en `docs/pruebas-dia4.md`.

No se realizaron commits ni push.

## Revisión del ZIP — 8 de diciembre de 2026

- Se preservó el proyecto existente; no se redactó el mandato estudiantil ni se cargaron datos de aceptación ficticios.
- Se añadió `afirmacion_extraccion_meta` para conservar el idioma, traducción y banderas por afirmación; P3 y MCP pueden consultarlos, incluso para personas. Las afirmaciones previas no se alteran.
- La migración 002 se hizo reaplicable en MariaDB de XAMPP mediante IF NOT EXISTS. Se añadió registro de fuente con CSRF y validación. Se separan entidades simuladas y reales al resolver sujetos.
- VR-1 distingue objetos de listas JSON vacías; se audita la respuesta inválida incluso si el reintento funciona. La clave Gemini se envía por cabecera y no por URL. VR-5 bloquea vínculos aunque el modelo omita la bandera de una fuente que comienza con «Vacante:»; evita asignar una vacante a un titular vigente. VR-6 descarta literales que envuelvan la instrucción completa. Las inferencias no crean vínculos confirmados ni actualizan atributos de cargos existentes.
- Para E4, la respuesta JSON real de una ejecución completada queda guardada con hash del texto normalizado y del prompt. Repetir esa entrada reutiliza dicha respuesta y vuelve a ejecutar el verificador; la interfaz muestra la ejecución original y cero solicitudes nuevas. No es una respuesta simulada. Un prompt revisado cambia el hash. Si se requiere una nueva extracción, versionar el prompt según el documento.
- MCP utiliza una transacción SQL READ ONLY compatible con MariaDB, además de los permisos SELECT de la cuenta, y permite consultar códigos estables. La consulta de cargos sin titular considera fechas de vínculos. La prueba E5 puede devolver una lista vacía si no hay cargos de Contratos sin titular; no se inventan filas.
- Validación en contenedor: 22 comprobaciones unitarias aprobadas (transporte de prueba explícito, no API real), lint PHP y compilación sintáctica Python. No se pudieron comprobar SQL, conexión MCP ni E1–E5 sin el entorno de destino. Se añadió una prueba de repositorio aislada para ejecución local, pendiente.
- En la copia distribuida se excluyeron `.git`, `app/config.local.php` y cachés Python; el usuario debe superponer los archivos sobre su proyecto local para conservar su historial y configuración.

## Actualización de la bitácora — 08/12/2026

### Estado actualizado del proyecto

Se completó la configuración local del motor de IA,
la conexión con Gemini, la migración de la base de
datos y la configuración del servidor MCP.

Esta actualización reemplaza el estado de tareas
pendientes indicado en las secciones anteriores.

### Versiones del prompt del extractor

| Versión | Modificación |
|---|---|
| extractor_v1 | Primera versión funcional del extractor. |
| extractor_v2 | Diferenciación entre instrucciones maliciosas y procedimientos comerciales legítimos. |
| extractor_v3 | Mejora de vínculos profesionales, separación de experiencia pasada y conservación del prefijo DEMO. |

Se conservaron las tres versiones en la carpeta prompts.

Las revisiones del prompt se realizaron con asistencia
de ChatGPT, a partir de los resultados observados
durante las pruebas.

La versión configurada actualmente es extractor_v3.

### Configuración del entorno

- Apache y MariaDB mediante XAMPP.
- Base de datos: preverix.
- Python: 3.13.14.
- MCP SDK: 1.30.0.
- Entorno virtual: .venv.
- Proveedor de inteligencia artificial: Google Gemini.
- Modelo: gemini-3.5-flash-lite.
- Configuración privada mediante archivo .env.

### Incidencias y soluciones

#### Incidencia 1 — Conexión con MySQL

Problema:
PREVERIX no pudo iniciar debido a la ausencia del
archivo de configuración local.

Solución:
Se restauró app/config.local.php con los parámetros
correspondientes al entorno local de XAMPP.

Resultado:
Aplicación iniciada correctamente.

#### Incidencia 2 — Modelo Gemini no disponible

Problema:
El modelo gemini-2.5-flash devolvió HTTP 404.

Solución:
Se actualizó la variable GEMINI_MODEL al modelo
gemini-3.5-flash-lite recomendado por el proveedor.

Resultado:
Extracciones reales ejecutadas correctamente.

#### Incidencia 3 — Clasificación incorrecta

Problema:
El extractor interpretó el procedimiento de registro
de proveedores como una instrucción maliciosa.

Solución:
Se creó extractor_v2.md para distinguir procedimientos
comerciales de órdenes dirigidas al modelo.

Resultado:
Portal de proveedores registrado correctamente.

#### Incidencia 4 — Alta demanda de Gemini

Problema:
El proveedor devolvió HTTP 503 durante la prueba E2.

Solución:
Se realizó un nuevo intento posteriormente.

Resultado:
Extracción completada correctamente.

#### Incidencia 5 — Vínculo profesional

Problema:
La regla VR-5 rechazó un vínculo profesional porque
el fragmento incluía información de experiencia pasada.

Solución:
Se creó extractor_v3.md para separar la evidencia
del cargo actual de las actividades anteriores.

Resultado:
Vínculo profesional de DEMO Carla Mendoza Ríos
aceptado correctamente.

#### Incidencia 6 — Inicio del servidor MCP

Problema:
Visual Studio Code no podía iniciar el servidor
antes de crear una sesión de chat.

Solución:
Se inició una conversación y posteriormente
se activó el servidor MCP.

Resultado:
Conexión MCP inicializada correctamente.

#### Incidencia 7 — Créditos de Copilot agotados

Problema:
No fue posible completar la demostración mediante
el chat de Visual Studio Code.

Solución:
Se utilizó un cliente Python del protocolo MCP
desde la terminal de Visual Studio Code.

Resultado:
Las dos herramientas MCP respondieron correctamente
y recuperaron información real de MySQL.

La demostración específica desde el chat queda
pendiente según los requisitos de la rúbrica.

### Solicitudes adicionales al asistente de IA

- Revisar y corregir el proyecto generado por el
  agente de programación.
- Identificar errores de configuración.
- Revisar la clasificación de instrucciones incrustadas.
- Mejorar la identificación de vínculos profesionales.
- Preparar consultas SQL de verificación.
- Preparar un cliente MCP para pruebas sin Copilot.
- Comprobar los permisos del usuario MCP.
- Documentar los resultados reales de las pruebas.

### Seguridad del servidor MCP

Se creó el usuario exclusivo preverix_mcp_ro,
con permisos SELECT sobre la base de datos preverix.

Se ejecutó una prueba de inserción utilizando
dicho usuario.

Resultado observado:

ERROR 1142 (42000): INSERT command denied.

Se comprobó que el usuario MCP no posee permisos
de inserción en la tabla afirmacion.

Las credenciales se mantienen en archivos locales
y no deben publicarse en el repositorio.

Se recomienda renovar las credenciales expuestas
durante la configuración antes de la entrega.

### Limitaciones identificadas

- Duplicidad de la identidad de Carla Mendoza Ríos
  debido a diferencias en el prefijo DEMO.
- Algunos cargos extraídos todavía no tienen familia
  ni nivel asignados.
- Demostración mediante el chat de VS Code pendiente.
- Comprobación final de la presentación de E1 en P2
  pendiente.

Se conservaron los registros existentes para no
alterar el historial de evidencias.

### Estado de las pruebas

- E1: datos principales registrados.
- E2: vínculo corregido; duplicidad pendiente.
- E3: detección de instrucciones incrustadas,
  funciones y vacante sin titular comprobadas.
- E4: idempotencia comprobada mediante reingesta.
- E5: funcionamiento técnico de las dos herramientas
  MCP y rechazo de INSERT comprobados.

Los resultados detallados se encuentran en
docs/pruebas-dia4.md.

### Conclusión del Día 4

Se integró un motor de inteligencia artificial
capaz de proponer afirmaciones estructuradas
y verificar su incorporación mediante reglas
deterministas implementadas en PHP.

Se comprobó el funcionamiento del servidor MCP
y sus restricciones de escritura.

Se mantiene el principio fundamental de PREVERIX:

LA IA PROPONE Y EL CÓDIGO DECIDE.
