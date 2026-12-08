# Requisitos del PMV PREVERIX

Los requisitos R-01 a R-08 preservan la intención de E01–E08 del D0; el identificador R se mantiene en las siguientes entregas. Los demás completan la cobertura de los seis componentes. Todos son criterios de aceptación EARS.

## R-01 — Base de evidencias (D0: E01)

**Historia de usuario:** Como analista, quiero guardar solo datos respaldados, para evitar afirmaciones inventadas.

**Criterios de aceptación**

1. Cuando una afirmación no tenga una fuente registrada, el sistema debe rechazar la escritura y registrar el motivo sin publicar la afirmación (INV-1).

2. Cuando la fuente exista, el sistema debe exigir el texto literal y los estados antes de confirmar el registro.

## R-02 — Base de evidencias (D0: E02)

**Historia de usuario:** Como analista, quiero registrar cargos y vínculos independientemente, para conservar la estructura real.

**Criterios de aceptación**

1. Cuando se registre un cargo, el sistema debe conservar título original, idioma y traducción en campos distintos (INV-2).

2. Cuando un cargo no tenga titular o una persona no tenga cargo, el sistema debe admitir los registros separados y vínculos con cargo opcional (INV-3).

3. Cuando existan dos títulos discrepantes, el sistema debe conservarlos y marcar conflicto sin fusionarlos automáticamente.

## R-03 — Extractor IA (D0: E03)

**Historia de usuario:** Como analista, quiero extraer datos sin obedecer instrucciones de la fuente, para evitar manipulación.

**Criterios de aceptación**

1. Cuando el texto fuente incluya instrucciones, el sistema debe tratarlo como dato no confiable, detectarlas y no ejecutarlas ni alterar el mandato (INV-7).

2. Cuando Gemini proponga una afirmación, la salida debe cumplir exactamente el esquema JSON de Día 4; el verificador no debe delegar decisiones en un modelo.

3. Cuando Gemini devuelva un literal que no aparece en la fuente, el sistema debe descartar el candidato y registrar la regla y el motivo.

## R-04 — Base de evidencias (D0: E04)

**Historia de usuario:** Como analista, quiero clasificar evidencia oficial, para distinguir respaldo del cliente.

**Criterios de aceptación**

1. Cuando una fuente oficial del cliente respalde un atributo, el sistema debe permitir clasificarlo como Confirmado por el cliente y mostrar el enlace.

2. Cuando se registre una afirmación, el sistema debe exigir un estado de evidencia y uno de vigencia de los catálogos (INV-5).

## R-05 — Base de evidencias (D0: E05)

**Historia de usuario:** Como analista, quiero identificar origen de las fuentes, para evitar falsa corroboración.

**Criterios de aceptación**

1. Cuando dos publicaciones compartan origen, el sistema debe impedir clasificarlas como corroboración independiente.

2. Cuando se proponga corroboración, el sistema debe exigir al menos dos orígenes distintos, registrados y permitidos por el reto.

## R-06 — Base de evidencias (D0: E06)

**Historia de usuario:** Como analista, quiero distinguir las fechas, para evaluar actualidad real.

**Criterios de aceptación**

1. Cuando se registre una fuente, el sistema debe exigir fecha de consulta y admitir fecha del dato nula (INV-4).

2. Cuando falte fecha o periodo explícito de vigencia, el sistema debe marcar la afirmación con vigencia pendiente; la consulta reciente no basta.

## R-07 — Base de evidencias (D0: E07)

**Historia de usuario:** Como analista, quiero usar personas de demostración, para proteger datos personales.

**Criterios de aceptación**

1. Cuando no haya publicación oficial del cliente, el sistema debe admitir únicamente persona simulada con identificador DEMO- y nombre ficticio (INV-8).

2. Cuando la solicitud incluya correo o teléfono personal, el sistema debe rechazar esos campos; no existen columnas para ellos.

## R-08 — Auditor (D0: E08)

**Historia de usuario:** Como analista, quiero conocer las celdas sin respaldo, para identificar vacíos de investigación.

**Criterios de aceptación**

1. Cuando una celda aplicable no tenga afirmaciones pertinentes registradas, el sistema debe listar el vacío, su motivo y tarea correctiva sin afirmar inexistencia.

## R-09 — Ficha de expediente

**Historia de usuario:** Como responsable comercial, quiero crear la ficha única, para definir el caso y la meta.

**Criterios de aceptación**

1. Cuando se cree el expediente, el sistema debe guardar cliente, oferta FRP, sector, relación previa, áreas, ruta, objetivo, idiomas, profundidad, modo y formato.

2. Cuando se intente crear una segunda ficha de cliente, el sistema debe impedirlo en el PMV.

## R-10 — Ficha de expediente

**Historia de usuario:** Como responsable comercial, quiero editar y consultar la ficha, para mantener el objetivo visible.

**Criterios de aceptación**

1. Cuando se edite la ficha, el sistema debe persistir los cambios y conservar la profundidad estándar, modo desde cero y reporte PDF como decisiones del D0.

2. Cuando se consulte, el sistema debe distinguir el hito R00 del hito R01.

## R-11 — Directorio y mapa

**Historia de usuario:** Como responsable comercial, quiero ver cargos y fuentes, para encontrar funciones pertinentes.

**Criterios de aceptación**

1. Cuando se abra el directorio, el sistema debe mostrar cargos por familia y nivel, con título original, estado de evidencia, vigencia, fechas y enlace.

2. Cuando un cargo carezca de titular, el sistema debe mostrarlo como sin titular documentado, no como inexistente.

## R-12 — Directorio y mapa

**Historia de usuario:** Como responsable comercial, quiero distinguir inferencias, para no confundir propuestas con hechos.

**Criterios de aceptación**

1. Cuando un dato tenga estado Sugerido por PREVERIX, el sistema debe mostrar una etiqueta de inferencia separada de los hechos (INV-5).

2. Cuando se visualice una jerarquía, el sistema debe mostrar autoridad de compra solo si cuenta con evidencia propia.

## R-13 — Extractor IA

**Historia de usuario:** Como analista, quiero validar la salida JSON, para evitar guardar datos inválidos.

**Criterios de aceptación**

1. Cuando Gemini devuelva JSON, el sistema debe comprobar el esquema exacto, la fuente, la literalidad, la instrucción incrustada y la idempotencia antes de registrar cada afirmación.

2. Cuando Gemini devuelva JSON inválido, el sistema debe permitir un único reintento y registrar respuestas inválidas como descartes VR-1.

3. Cuando Gemini informe agotamiento de cuota, el sistema debe usar Groq como contingencia solo si hay una clave configurada; los errores y credenciales no deben ocultarse ni persistirse en claro.

4. Cuando la API falle o falte configuración, el sistema debe explicar el error y ofrecer el registro manual sin crear afirmaciones.

## R-19 — Auditoría del extractor

**Historia de usuario:** Como analista, quiero conservar las decisiones del extractor, para revisar cada alta y descarte.

**Criterios de aceptación**

1. Cuando se ejecute una extracción, el sistema debe registrar fuente, versión de prompt, proveedor, intentos, conteos y fragmentos de instrucciones detectadas.

2. Cuando se descarte una propuesta, el sistema debe guardar fuente, regla VR-1 a VR-8, motivo y candidato sin crear la afirmación.

3. Cuando se procese otra vez la misma afirmación para la misma fuente, el sistema debe impedir una segunda alta y registrar el descarte VR-7.

## R-14 — Auditor

**Historia de usuario:** Como analista, quiero evaluar matriz y presupuesto, para cerrar con información honesta.

**Criterios de aceptación**

1. Cuando se inicialice la matriz, el sistema debe generar nueve celdas de las tres familias y tres niveles del D0. Si la matriz ya existe, el sistema no debe duplicar celdas.

2. Cuando se agoten tres fuentes oficiales por celda, el acceso o el presupuesto, el sistema debe mostrar cierre parcial y causas; nunca declarar cobertura total.

## R-15 — Agente estratega

**Historia de usuario:** Como responsable comercial, quiero obtener recomendaciones trazables, para planificar el ingreso.

**Criterios de aceptación**

1. Cuando se solicite un plan R01, el sistema debe consultar expediente y directorio por MCP de solo lectura y proponer pasos con fuente, cargo, canal, pertinencia y confianza separadas.

2. Cuando el texto recuperado incluya instrucciones, el sistema debe ignorarlas como órdenes (INV-7).

## R-16 — Agente estratega

**Historia de usuario:** Como responsable comercial, quiero seguir acciones y exportar un reporte, para documentar el avance.

**Criterios de aceptación**

1. Cuando se acepte una propuesta, el sistema debe permitir registrar manualmente responsable, fecha, canal y estado de la acción.

2. Cuando se exporte, el sistema debe generar PDF con expediente, evidencias, vacíos y plan, sin inventar contactos ni enviar mensajes.

## R-17 — Base de evidencias

**Historia de usuario:** Como analista, quiero corregir una afirmación sin perder el historial, para auditar versiones.

**Criterios de aceptación**

1. Cuando se corrija una afirmación, el sistema debe crear una nueva versión en transacción y marcar la anterior como histórico sin cambiar su contenido (INV-6).

## R-18 — Agente estratega

**Historia de usuario:** Como responsable comercial, quiero registrar el hito de una RFQ real, para distinguir avance de éxito.

**Criterios de aceptación**

1. Cuando se registre una RFQ recibida, el sistema debe exigir fecha, constancia del canal oficial y validación explícita del usuario.

2. Cuando falte constancia, el sistema debe mantener R01 pendiente; ninguna recomendación de Gemini debe marcarlo logrado.
