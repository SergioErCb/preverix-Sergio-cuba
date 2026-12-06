# ADR-001 — Fuente obligatoria en aplicación y base de datos
**Estado:** Propuesta del Día 2.

## Contexto
INV-1 exige que una afirmación sin fuente no se guarde. La salida de Gemini puede incluir identificadores inexistentes o datos no sustentados. E01 del D0 exigía rechazo y registro del motivo.

## Decisión
Aplicar control en dos niveles: PHP valida fuente existente, literal, permisos y estados antes de escribir; MySQL exige fuente_id NOT NULL y FK con borrado RESTRICT. El extractor solo propone candidatos; usuario revisa. Registrar rechazos en auditoría sin almacenar afirmación inválida.

## Alternativas descartadas
- Solo PHP: una escritura directa o error de código podría crear registros huérfanos.
- Solo MySQL: la FK no verifica que el literal sustente el atributo ni que se respeten las fuentes permitidas.

## Consecuencias
Mayor consistencia y trazabilidad; se requieren validaciones semánticas y pruebas de restricciones por separado. Una FK no certifica verdad del dato; la revisión humana sigue siendo necesaria. Relación: R-01, R-03, R-13; INV-1.
