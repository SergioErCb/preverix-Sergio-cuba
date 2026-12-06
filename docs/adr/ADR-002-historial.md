# ADR-002 — Historial mediante nuevas versiones
**Estado:** Propuesta del Día 2.

## Contexto
Las fuentes cambian y los títulos pueden entrar en conflicto. INV-6 impide sobrescribir una afirmación corregida. Se necesita reconstruir qué se sabía en cada momento.

## Decisión
Una clave lógica identifica la afirmación; cada versión tiene ID propio, número correlativo y referencia a la anterior. La corrección bloquea la versión vigente en transacción MySQL, marca la anterior como histórica y crea la nueva. UNIQUE(clave_logica,version) evita duplicados. Se preservan valor, fuente y texto literal anteriores. El directorio usa la versión actual y el historial conserva todas.

## Alternativas descartadas
- UPDATE destructivo: elimina la evidencia previa e impide auditar cambios.
- Solo un log de texto: dificulta consultas estructuradas, relaciones con fuentes y reconstrucción de versiones.

## Consecuencias
Aumenta almacenamiento y complejidad transaccional; se requieren pruebas de concurrencia y consistencia. A cambio, permite trazabilidad y revisión del pasado. Relación: R-17 e INV-6.
