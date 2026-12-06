---
inclusion: always
---
# Stack obligatorio
| Capa | Tecnología y responsabilidad |
|---|---|
| Aplicación | PHP sobre XAMPP; HTML, CSS y JavaScript nativos |
| Persistencia | MySQL; tablas relacionales, claves foráneas y transacciones |
| IA | API Gemini; salida JSON estructurada, validada por PHP |
| Acceso del agente | MCP en Python, solo lectura, consultas parametrizadas |
| Orquestación | n8n; presupuesto, reintento y cierre parcial |
| Versionado | Git y GitHub público; diagramas Mermaid dentro de Markdown |

Sin React, Node.js ni PostgreSQL. Las claves API y credenciales se leen desde variables de entorno y nunca se suben al repositorio. El modelo no dispone de permisos de escritura ni de envío de mensajes. Toda persistencia pasa por PHP y las restricciones de MySQL.
