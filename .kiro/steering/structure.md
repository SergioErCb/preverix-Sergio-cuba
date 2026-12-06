---
inclusion: always
---
# Estructura y convenciones
## Día 2 (estructura entregada)
- `README.md`, `.gitignore` en la raíz.
- `.kiro/steering/`: producto, tecnología, estructura y reglas.
- `.kiro/specs/preverix-pmv/`: `requirements.md`, `design.md`, `tasks.md`.
- `docs/`: `D0.pdf`, `validacion.md`, `adr/`.

## Estructura prevista para implementación (aún no creada)
- `public/`: punto de entrada PHP y recursos CSS/JS.
- `app/controllers/`, `app/services/`, `app/repositories/`, `app/views/`: responsabilidades separadas.
- `database/`: esquema y datos de demostración; sin contactos reales no autorizados.
- `mcp/`: servidor Python de lectura.
- `workflows/`: flujos n8n exportados sin credenciales.
- `tests/`: pruebas de aceptación y seguridad.

Archivos Markdown con nombres en minúsculas y guiones, salvo README, D0 y ADR. Archivos PHP y Python con nombres descriptivos, tablas y campos `snake_case`, PK `id`, FK `entidad_id`, fechas ISO 8601. Requisitos R-01 a R-18; invariantes INV-1 a INV-8; tareas T-01 en adelante. UTF-8 para preservar títulos originales bilingües.
