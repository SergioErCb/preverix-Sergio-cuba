# Tareas de implementación
Todas están pendientes: el Día 2 no ejecuta implementación. Prioridades y dependencias propuestas para continuar el reto; contrastar con cada documento diario.

## Día 3 — Base y aplicación núcleo
- [ ] T-01 Crear estructura PHP/XAMPP, configuración local y variables de entorno. Dep.: ninguna. Verificar arranque local sin claves versionadas.
- [ ] T-02 Crear esquema MySQL, FKs, catálogos y restricciones de INV-1 a INV-6 e INV-8. Dep.: T-01. Probar fuente nula, títulos y vínculos separados, fechas y versiones. (R-01, R-02, R-04–R-07, R-17)
- [ ] T-03 Implementar ficha de expediente único y metas R00/R01. Dep.: T-02. (R-09, R-10)
- [ ] T-04 Implementar registro de fuentes, cargos, personas, sedes, vínculos, autoridad y afirmaciones; validaciones y auditoría de rechazos. Dep.: T-02. (R-01, R-02, R-04–R-07)
- [ ] T-05 Implementar directorio y mapa con filtros y estados diferenciados. Dep.: T-04. (R-11, R-12)
- [ ] T-06 Implementar correcciones transaccionales y consulta de historial. Dep.: T-04. (R-17)
- [ ] T-07 Sembrar nueve celdas y datos sintéticos DEMO- sin contactos personales. Dep.: T-02, T-03. (R-07, R-14)

## Día 4 — Motor de IA
- [ ] T-08 Preparar Gemini con esquema JSON, mandato fijo y separación de texto no confiable. Dep.: T-04. (R-03, R-13)
- [ ] T-09 Implementar revisión de candidatos, rechazo de datos no sustentados, reintento único y alternativa manual. Dep.: T-08. (R-01, R-03, R-13)
- [ ] T-10 Crear servidor MCP en Python y usuario MySQL SELECT; herramientas de consulta parametrizadas. Dep.: T-02, T-05. (R-15)

## Día 5 — Agentes y orquestación
- [ ] T-11 Implementar auditor de celdas, control de tres fuentes por celda, vacíos y motivos de cierre parcial. Dep.: T-04, T-07, T-08. (R-08, R-14)
- [ ] T-12 Crear flujo n8n y estrategia con MCP y Gemini, salida estructurada y separación pertinencia/confianza. Dep.: T-08, T-10, T-11. (R-15)
- [ ] T-13 Crear seguimiento de acciones y registro manual de RFQ con constancia. Dep.: T-03, T-12. (R-16, R-18)
- [ ] T-14 Exportar reporte PDF con fuentes, limitaciones, inferencias y plan. Dep.: T-05, T-11, T-13. (R-16)

## Día 6 — Calidad y demostración
- [ ] T-15 Probar todos los criterios EARS, los ocho invariantes y flujo R00/R01 con datos sintéticos. Dep.: T-01–T-14.
- [ ] T-16 Verificar seguridad: inyección de instrucciones, MCP sin escritura, ausencia de secretos y datos prohibidos. Dep.: T-15.
- [ ] T-17 Registrar resultados de prueba, acta de aceptación y preparar demostración final de acuerdo con Documento 6. Dep.: T-15, T-16.
