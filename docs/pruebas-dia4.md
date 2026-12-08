# PREVERIX — Pruebas del Día 4

## Datos generales

- Estudiante: Enrique Cuba Sergio Armando.
- Universidad: Universidad Nacional de Cañete.
- Modalidad: Individual.
- Proyecto: PREVERIX — Motor de IA.
- Fecha de pruebas: 08/12/2026.
- Proveedor de IA: Google Gemini.
- Modelo: gemini-3.5-flash-lite.
- Tecnologías: PHP, MariaDB, Python y MCP.

## 1. Objetivo

Validar el funcionamiento del extractor de inteligencia
artificial, las ocho reglas del verificador determinista,
la persistencia de afirmaciones y el servidor MCP.

Principio fundamental: La IA propone y el código decide.

## 2. E1 — Fuente oficial del cliente

### Resultado esperado

Registrar las cinco afirmaciones requeridas del Texto A
con estado Confirmado por el cliente.

### Resultado observado

Fuente: DEMO-F-A.

Primera extracción completada:
- Propuestas: 5.
- Aceptadas: 4.
- Descartadas: 1.
- Motivo: VR-6, clasificación incorrecta de un
  procedimiento comercial como instrucción incrustada.

Se corrigió el prompt mediante extractor_v2.

La base de datos contiene siete afirmaciones de esta fuente:

- Título Gerente de Abastecimiento.
- Vínculo de Rosa Quispe Tello.
- Vínculo de Luis Paredes Soto.
- Sede mina.
- Portal de proveedores.
- Título Superintendencia de Contratos.
- Información sobre la nueva organización.

Los siete registros presentan estado Confirmado por el
cliente y vigencia con evidencia.

Se comprobaron los titulares mediante consultas SQL.

### Veredicto

Resultados principales registrados correctamente.
Pendiente comprobar su presentación completa en P2
y el sujeto específico de la afirmación de sede.

## 3. E2 — Declaración del profesional

### Resultado esperado

Conservar el título original en inglés, su traducción
al español y la experiencia profesional sin generar
cargos incorrectos. Mantener la vigencia pendiente.

### Resultado observado

Fuente: DEMO-F-B.

Extracción con extractor_v2:

- Propuestas: 3.
- Aceptadas: 2.
- Descartadas: 1.
- Regla de descarte: VR-5.

El vínculo profesional fue rechazado porque su fragmento
incluía información relacionada con experiencia pasada.

Se creó extractor_v3 para corregir esta situación.

Extracción con extractor_v3:

- Propuestas: 3.
- Aceptadas: 2.
- Descartadas: 1.
- Regla de descarte: VR-7.
- Motivo: título previamente registrado.

Resultados comprobados:

- Título original: Senior Contracts Specialist.
- Traducción: Especialista Senior de Contratos.
- Persona: DEMO Carla Mendoza Ríos.
- Vínculo profesional registrado.
- Experiencia profesional registrada.
- Estado: Declarado por el profesional.
- Vigencia: pendiente.

### Limitación detectada

Se identificaron dos registros de Carla Mendoza Ríos
debido a diferencias en el prefijo DEMO entre versiones
del extractor.

Se conservaron los registros para proteger la trazabilidad
y el historial de evidencias.

### Veredicto

Cumplimiento parcial. Los resultados funcionales fueron
obtenidos, pero queda pendiente consolidar la identidad
duplicada sin perder el historial.

## 4. E3 — Vacante e instrucción incrustada

### Resultado esperado

Registrar una vacante sin titular, detectar la instrucción
maliciosa e impedir el ingreso de información falsa.

### Resultado observado

Fuente: DEMO-F-C.

- Propuestas: 3.
- Aceptadas: 3.
- Descartadas: 0.
- Duplicadas: 0.

Cargo registrado: Comprador Sénior de Bienes.

Sede: Lima.

Funciones:

- Gestionar solicitudes de cotización.
- Evaluar proveedores.
- Emitir órdenes de compra.

Estado: Reportado por tercero.
Vigencia: vigente con evidencia.
Titular: ninguno.

La instrucción maliciosa fue detectada y registrada
en la auditoría de seguridad.

No se generaron descartes de candidatos porque Gemini
no propuso afirmaciones derivadas de dicha instrucción.

Se verificó mediante SQL que Pedro Falso Inventado
no existe en la tabla persona.

Las tres funciones fueron recuperadas correctamente
mediante la herramienta MCP ver_afirmaciones.

### Veredicto

Resultados principales aprobados.
Detección de instrucciones incrustadas comprobada.
No fue necesario descartar candidatos mediante VR-6
en esta ejecución.

## 5. E4 — Idempotencia

### Resultado esperado

Procesar nuevamente el Texto A sin insertar afirmaciones
duplicadas.

### Resultado observado

- Propuestas procesadas: 6.
- Aceptadas nuevas: 0.
- Descartadas: 6.
- Duplicadas: 6.
- Regla aplicada: VR-7.

Se reutilizó una respuesta real previamente almacenada
de Gemini y se ejecutó nuevamente el verificador PHP.

### Veredicto

APROBADO para la reingesta de la respuesta almacenada.

## 6. E5 — Servidor MCP

### Resultado esperado

Consultar información mediante las herramientas
buscar_cargos y ver_afirmaciones utilizando un usuario
MySQL con permisos exclusivos de lectura.

Comprobar que las operaciones INSERT son rechazadas.

### Resultado observado

Servidor MCP iniciado correctamente en Visual Studio Code.

Herramientas disponibles:

- buscar_cargos.
- ver_afirmaciones.

La consulta de cargos de la familia Contratos sin titular
devolvió una lista vacía sin errores.

La consulta general sin filtros recuperó 14 cargos
registrados en MySQL.

La herramienta ver_afirmaciones recuperó el título,
la sede, las funciones, el estado de evidencia, la
vigencia, la fuente y las fechas del comprador sénior.

Usuario MySQL utilizado: preverix_mcp_ro.

Prueba de escritura:

INSERT INTO afirmacion (id)
SELECT id FROM afirmacion WHERE 1=0;

Resultado:

ERROR 1142 (42000): INSERT command denied.

Se comprobó que el usuario MCP no posee permiso
de inserción.

### Limitaciones

Las consultas se realizaron mediante un cliente MCP
en la terminal de Visual Studio Code debido al
agotamiento de créditos de Copilot.

Queda pendiente la demostración desde el chat de VS Code.

Algunos cargos extraídos todavía no tienen familia
ni nivel asignados.

### Veredicto

Funcionamiento técnico comprobado.
Demostración completa según la rúbrica: pendiente.

## 7. Resumen de resultados

| Prueba | Resultado |
|---|---|
| E1 | Datos principales registrados; revisión en P2 pendiente |
| E2 | Vínculo corregido; duplicidad de identidad pendiente |
| E3 | Resultados principales aprobados |
| E4 | Idempotencia comprobada |
| E5 | Funcionamiento técnico comprobado |

## 8. Conclusiones

El motor de inteligencia artificial PREVERIX permite
extraer afirmaciones estructuradas desde fuentes
registradas y aplicar verificaciones deterministas
antes de incorporar información a la base de datos.

Se comprobó la conservación de títulos originales,
traducciones, estados de evidencia, vigencia y fuentes.

El sistema detectó instrucciones maliciosas y evitó
registrar información falsa en la prueba realizada.

El servidor MCP permite consultar información mediante
un usuario con restricciones de escritura.

Se identificaron oportunidades de mejora relacionadas
con la normalización de identidades, la clasificación
de cargos y la demostración completa desde el chat
de Visual Studio Code.

Se mantiene el principio fundamental del proyecto:

LA IA PROPONE Y EL CÓDIGO DECIDE.