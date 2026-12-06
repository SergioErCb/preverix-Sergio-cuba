---
inclusion: always
---
# Producto y alcance
PREVERIX es un motor de inteligencia comercial B2B. Usuario: responsable comercial de un proveedor de rejillas, plataformas y tuberías FRP/PRFV que nunca ha vendido a Minera Las Bambas (corporativo y operaciones, Perú). Sector minería; áreas de interés: logística, compras, abastecimiento, contratos, materiales y almacenes. Idiomas español e inglés. Profundidad estándar, modo desde cero, reporte PDF.

R00: identificar un cargo o canal pertinente con evidencia. R01: recibir la primera RFQ por vía oficial; registrar constancia, fecha y validación del usuario. Un nombre sin respaldo o una venta prometida no constituye éxito.

## Seis componentes (D0, C)
| Componente | PMV | Exclusión y razón |
|---|---|---|
| Ficha de expediente | Crear, consultar y editar cliente, oferta, ruta y objetivo | Múltiples clientes y cuentas: exceden el reto |
| Base de evidencias | Empresas, sedes, cargos, personas, vínculos, autoridad, afirmaciones y fuentes separadas | Redes y contactos personales: prohibidos |
| Directorio y mapa | Cargos por familia y nivel, estados, fechas y enlaces | Organigrama exhaustivo: evidencia insuficiente |
| Extractor IA | Texto fuente a Gemini; validar JSON y asociar fuente | Búsqueda masiva: fuera de alcance |
| Auditor | Contrastar nueve celdas y listar vacíos | Auditoría externa automática: tiempo y acceso |
| Agente estratega | Plan R01, hitos y reporte PDF | Enviar mensajes o prometer RFQ: fuera de alcance |

*Nota: MySQL y n8n no son componentes funcionales del PMV sino infraestructura tecnológica que da soporte a los componentes anteriores.*

También se excluyen generación de correos, pagos y extracción de redes sociales. No contactar a la empresa por el reto.

## Decisiones D0
Hasta tres fuentes oficiales por celda; vigencia requiere fecha o periodo explícito; títulos discrepantes se conservan y se marcan en conflicto; duplicidad por URL, autor y origen; Gemini reintenta una vez y habilita carga manual si falla; priorizar pertinencia sin mezclar confianza; RFQ exige constancia oficial; cierre parcial con causa al agotar presupuesto.
