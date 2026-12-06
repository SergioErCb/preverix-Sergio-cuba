# Tareas de implementación
Estado actualizado al cierre del Día 3. `[x]` realizada, `[~]` parcialmente realizada y `[ ]` pendiente. Ninguna tarea se descarta definitivamente; las de IA/MCP/orquestación pertenecen a los días posteriores y no se implementaron en P1–P4.

## Día 3 — Base y aplicación núcleo
- [x] T-01 Crear estructura PHP/XAMPP y configuración local. `config.example.php`, configuración local ignorada, Apache alias local a `app/public`; inicio verificado. Dep.: ninguna.
- [x] T-02 Crear esquema MySQL, FKs, catálogos y restricciones INV-1 a INV-6 e INV-8. Importado y probado en MariaDB 10.4.32/XAMPP; esquema actualizado con `organizacion.pais` mediante enmienda documentada. (R-01, R-02, R-04–R-07, R-17)
- [x] T-03 Implementar ficha única y metas R00/R01. P1 lee/crea/edita el expediente y valida obligatorios. (R-09, R-10)
- [~] T-04 Implementar registros de evidencias. P4 registra y corrige afirmaciones con fuente obligatoria; faltan formularios CRUD generales de fuentes, cargos, personas, sedes, vínculos y autoridad, además de auditoría persistente de rechazos. (R-01, R-02, R-04–R-07)
- [x] T-05 Implementar directorio con filtros y estados diferenciados. P2 lista cargos/personas, búsqueda, filtros y relaciones. (R-11, R-12)
- [x] T-06 Implementar correcciones transaccionales e historial. P4 crea versiones; P3 muestra actuales/históricas. (R-17)
- [x] T-07 Sembrar nueve celdas y datos sintéticos DEMO- sin contactos personales. Seed importado; nueve celdas y personas DEMO probadas. (R-07, R-14)

## Día 4 — Motor de IA
- [ ] T-08 Preparar Gemini con esquema JSON, mandato fijo y separación de texto no confiable. Pendiente para Día 4; IA no se incorporó a P1–P4. (R-03, R-13)
- [ ] T-09 Implementar revisión de candidatos, rechazo de datos no sustentados, reintento único y alternativa manual. Pendiente para Día 4. (R-01, R-03, R-13)
- [ ] T-10 Crear servidor MCP en Python y usuario MySQL SELECT; herramientas de consulta parametrizadas. Pendiente para Día 4. (R-15)

## Día 5 — Agentes y orquestación
- [ ] T-11 Implementar auditor de celdas, control de tres fuentes por celda, vacíos y motivos de cierre parcial. Pendiente para Día 5. (R-08, R-14)
- [ ] T-12 Crear flujo n8n y estrategia con MCP/Gemini. Pendiente para Día 5. (R-15)
- [ ] T-13 Crear seguimiento de acciones y registro manual de RFQ con constancia. Pendiente para Día 5. (R-16, R-18)
- [ ] T-14 Exportar reporte PDF con fuentes, limitaciones, inferencias y plan. Pendiente para Día 5. (R-16)

## Día 6 — Calidad y demostración
- [~] T-15 Pruebas P1–P4 y V1–V5 ejecutadas en base temporal; falta la suite completa R00/R01 tras implementar T-08–T-14. (Dep.: T-01–T-14)
- [~] T-16 Verificadas CSRF, PDO/prepared statements, escape, datos DEMO, restricción de fuentes y credenciales locales ignoradas; faltan pruebas de inyección de instrucciones y MCP de solo lectura porque esos componentes aún no existen. (Dep.: T-15)
- [~] T-17 Bitácora Día 3 y resultados registrados; acta de aceptación y demostración final del Documento 6 pendientes. (Dep.: T-15, T-16)

## Descartes
No se descarta ninguna tarea del roadmap. La inteligencia artificial no forma parte de P1–P4 por alcance del Día 3; T-08/T-09 siguen pendientes para el Día 4, no descartadas.
