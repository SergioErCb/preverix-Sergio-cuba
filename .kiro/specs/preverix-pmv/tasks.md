# Tareas de implementación
Estado actualizado al Día 4 (revisión del código; integración pendiente). `[x]` realizada, `[~]` parcialmente realizada y `[ ]` pendiente. Ninguna tarea se descarta definitivamente; las de IA/MCP/orquestación pertenecen a los días posteriores y no se implementaron en P1–P4.

## Día 3 — Base y aplicación núcleo
- [x] T-01 Crear estructura PHP/XAMPP y configuración local. `config.example.php`, configuración local ignorada, Apache alias local a `app/public`; inicio verificado. Dep.: ninguna.
- [x] T-02 Crear esquema MySQL, FKs, catálogos y restricciones INV-1 a INV-6 e INV-8. Importado y probado en MariaDB 10.4.32/XAMPP; esquema actualizado con `organizacion.pais` mediante enmienda documentada. (R-01, R-02, R-04–R-07, R-17)
- [x] T-03 Implementar ficha única y metas R00/R01. P1 lee/crea/edita el expediente y valida obligatorios. (R-09, R-10)
- [~] T-04 Implementar registros de evidencias. P4 registra y corrige afirmaciones con fuente obligatoria; faltan formularios CRUD generales de fuentes, cargos, personas, sedes, vínculos y autoridad, además de auditoría persistente de rechazos. (R-01, R-02, R-04–R-07)
- [x] T-05 Implementar directorio con filtros y estados diferenciados. P2 lista cargos/personas, búsqueda, filtros y relaciones. (R-11, R-12)
- [x] T-06 Implementar correcciones transaccionales e historial. P4 crea versiones; P3 muestra actuales/históricas. (R-17)
- [x] T-07 Sembrar nueve celdas y datos sintéticos DEMO- sin contactos personales. Seed importado; nueve celdas y personas DEMO probadas. (R-07, R-14)

## Día 4 — Motor de IA
- [~] T-08 Implementar Gemini con esquema JSON, mandato fijo y texto no confiable; Groq se limita a contingencia por cuota. La plantilla `prompts/extractor_v1.md` espera la redacción del estudiante y las claves/configuración están pendientes. (R-03, R-13)
- [~] T-09 Implementar pantalla Extractor, VR-1–VR-8, registro transaccional de aceptadas/descartadas, fuentes DEMO-F-A/B/C y pruebas unitarias. 22 comprobaciones locales pasaron; E1–E4 requieren prompt del estudiante, credenciales y MySQL. (R-01, R-03, R-13, R-19)
- [~] T-10 Implementar MCP Python con `buscar_cargos`/`ver_afirmaciones`, configuración VS Code y script de permisos SELECT. La conexión, la llamada desde VS Code y el rechazo INSERT de E5 quedan pendientes de configuración MySQL. (R-15)

## Día 5 — Agentes y orquestación
- [ ] T-11 Implementar auditor de celdas, control de tres fuentes por celda, vacíos y motivos de cierre parcial. Pendiente para Día 5. (R-08, R-14)
- [ ] T-12 Crear flujo n8n y estrategia con MCP/Gemini. Pendiente para Día 5. (R-15)
- [ ] T-13 Crear seguimiento de acciones y registro manual de RFQ con constancia. Pendiente para Día 5. (R-16, R-18)
- [ ] T-14 Exportar reporte PDF con fuentes, limitaciones, inferencias y plan. Pendiente para Día 5. (R-16)

## Día 6 — Calidad y demostración
- [~] T-15 Pruebas P1–P4 y V1–V5 son avance del Día 3; 22 comprobaciones unitarias VR del Día 4 pasaron. E1–E5 no se ejecutaron en esta sesión porque XAMPP está cerrado y faltan configuración y credenciales. (Dep.: T-01–T-14)
- [~] T-16 Continúan las verificaciones del Día 3; el test local cubre validación de literal, inyección en fuente y reintento de esquema. La aplicación MCP/permiso SQL y las pruebas integrales requieren MySQL activo. (Dep.: T-15)
- [~] T-17 Bitácoras Día 3 y Día 4 y especificaciones actualizadas; pruebas de aceptación E1–E5, acta y demostración final pendientes. (Dep.: T-15, T-16)

## Descartes
No se descarta ninguna tarea del roadmap. El Día 4 ya tiene implementación preparada; no se declaran completos el prompt de estudiante, las credenciales ni las pruebas E1–E5 hasta ejecutarlos.
