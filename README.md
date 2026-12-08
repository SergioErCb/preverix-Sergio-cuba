# PREVERIX

Universidad Nacional de Cañete · Ingeniería de Sistemas · Inteligencia Artificial · 2026-II

**Estudiante:** Enrique Cuba Sergio Armando · **Modalidad:** Individual
**Docente:** Dra. Amanda Durán Carhuamaca

PREVERIX organiza el expediente de un proveedor FRP/PRFV que busca ingresar a Minera Las Bambas. El PMV separa organización, cargos, personas, vínculos, fuentes y afirmaciones; muestra evidencia y vigencia sin inferir titularidad, autoridad de compra ni éxito comercial.

## Día 2: Especificación

Se conserva la documentación de producto, arquitectura, requisitos y decisiones preparada en el Día 2. El PMV mantiene sus seis componentes funcionales: ficha de expediente, base de evidencias, directorio y mapa, extractor IA, auditor y agente estratega. La IA no está implementada en las pantallas P1–P4.

## Día 3: Aplicación

La aplicación usa PHP nativo, HTML5, CSS, JavaScript y PDO. P1 permite crear/editar la ficha; P2 lista cargos/personas con filtros; P3 muestra afirmaciones, fuentes y versiones; P4 registra afirmaciones y crea versiones sin sobrescribir las anteriores. Las correcciones son transaccionales y las restricciones MySQL siguen siendo la autoridad final de integridad.

### Requisitos

- Windows con XAMPP; Apache 2.4 y MariaDB 10.4.32 (o MySQL/MariaDB compatible con `CHECK`, `ENUM`, InnoDB y triggers).
- PHP 8.2 con `PDO` y `pdo_mysql` habilitados.
- MySQL/MariaDB accesible desde PHP y el cliente `mysql.exe` de XAMPP.
- phpMyAdmin es opcional; sirve para importar y consultar el modelo.
- El proyecto se sirve directamente desde su carpeta GitHub mediante un alias Apache; no copies ni muevas el repositorio.

### Instalación de la base

1. En phpMyAdmin, comprueba que `preverix` no exista. Si falta, crea una base vacía con `utf8mb4` y `utf8mb4_unicode_ci`. No importes sobre una base ya poblada.
2. Selecciona `preverix` e importa primero `database/schema.sql`.
3. Sin cambiar la base seleccionada, importa `database/seed.sql` una sola vez. El seed contiene los datos iniciales y escenarios DEMO; no es idempotente.
4. No ejecutes `database/migrations/001_add_organization_country.sql` en una instalación limpia: `schema.sql` ya incluye `organizacion.pais`. Esa migración solo corresponde a bases creadas con el esquema anterior al cambio de P1.

También puede importarse desde PowerShell, después de confirmar que la base está vacía:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "CREATE DATABASE preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
& 'C:\xampp\mysql\bin\mysql.exe' -u root -D preverix -e "SOURCE database/schema.sql"
& 'C:\xampp\mysql\bin\mysql.exe' -u root -D preverix -e "SOURCE database/seed.sql"
```

Ejecuta los dos comandos `SOURCE` desde la carpeta raíz del repositorio. Usa un usuario MySQL que pueda crear la base e importar las tablas; el ejemplo `root` corresponde al XAMPP local usado para validar PREVERIX.

Si `preverix` ya existe, no repitas el primer comando ni importes el seed sobre datos existentes. `schema.sql` crea las 15 tablas (9 principales y 6 auxiliares justificadas en el ER); `seed.sql` no crea la base ni selecciona una por su cuenta.

### Configuración PHP

1. Copia `app/config.example.php` como `app/config.local.php`.
2. Edita `app/config.local.php` con host, puerto, nombre de base y credenciales locales de MySQL.
3. Comprueba que el nombre de base sea `preverix` y que la conexión funcione.

`app/config.local.php` está excluido por `.gitignore`. No publiques ese archivo, contraseñas ni credenciales. `app/config.example.php` contiene valores de ejemplo y no credenciales reales.

## Día 4: extractor y servidor MCP

El Día 4 conserva P1–P4 y añade «Extraer afirmaciones», un verificador determinista PHP y un MCP de solo lectura.

### Migración de la base existente

Comprueba que `preverix` sea la base de este proyecto y que tengas una copia de seguridad local. Ejecuta `002_day4_ai_engine.sql` después de `schema.sql` y `seed.sql`; es aditiva, conserva afirmaciones y agrega metadatos de fuente, huellas, ejecuciones, descartes y tres fuentes DEMO sin afirmaciones precargadas:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -p -D preverix -e "SOURCE database/migrations/002_day4_ai_engine.sql"
```

La migración requiere la fila del expediente y la organización del seed. La versión revisada de la migración 002 admite reaplicación en MariaDB de XAMPP mediante IF NOT EXISTS. No reimportes schema.sql ni seed.sql sobre una base existente. No ejecutes `001_add_organization_country.sql` sobre una base que ya tiene el esquema actualizado.

DEMO-F-A se clasifica como fuente oficial solo dentro del escenario sintético; su columna `oficial_cliente` permanece en `0` para no hacer pasar contenido ficticio por evidencia institucional real. DEMO-F-B es declaración profesional sin fecha del dato y DEMO-F-C es un tercero. Las tres conservan el código `DEMO-` y su texto original; las afirmaciones se crean solo al ejecutar el extractor.

### Credenciales y prompt

No sobrescribas un `.env` local existente. Si todavía no tienes uno, crea la copia y edítala:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Agrega una clave real de Gemini en `GEMINI_API_KEY`. `GROQ_API_KEY` es opcional y solo se usa cuando Gemini reporta agotamiento de cuota. `.env` está excluido por `.gitignore`; `.env.example` no contiene claves. No pongas claves en PHP, `mcp.json`, capturas ni commits.

El extractor no enviará solicitudes hasta que el estudiante reemplace `[[REDACTAR_POR_EL_ESTUDIANTE]]` en `prompts/extractor_v1.md` con sus propias instrucciones. Guarda futuras versiones en archivos separados y cambia EXTRACTOR_PROMPT_VERSION en .env. La API devuelve únicamente el contrato JSON; PHP decide estados y persistencia.

### MCP Python y cuenta SELECT-only

Desde PowerShell, en la raíz del repositorio:

```powershell
python -m venv .venv
& '.\.venv\Scripts\python.exe' -m pip install -r mcp\requirements.txt
```

Sigue la sección de creación de usuario en [mcp/README.md](mcp/README.md): usa una copia temporal del SQL fuera del repositorio y nunca escribas la contraseña real en el archivo versionado.

Configura la misma contraseña en `MCP_DB_PASSWORD` de `.env`. El servidor MCP usa `MCP_DB_USER=preverix_mcp_ro`, no `root`; el script revoca los privilegios de esa cuenta antes de otorgarle solo `SELECT ON preverix.*`. `.vscode/mcp.json` inicia `mcp/servidor.py`. En VS Code, recarga la ventana y habilita el servidor `preverix` desde las herramientas MCP. `mcp/README.md` contiene instalación, herramientas y el procedimiento completo de E5.

### Pruebas del Día 4

Las reglas VR se pueden probar sin Apache, MySQL ni claves:

```powershell
& 'C:\xampp\php\php.exe' tests\day4_verifier_test.php
```

Resultado ejecutado en esta implementación: **22 verificaciones automáticas aprobadas**. E1–E4 requieren ejecutar la pantalla con el prompt del estudiante, credenciales reales y MySQL; E5 requiere el servidor MCP en VS Code y MySQL. No se declaran realizadas en este entorno. Consulta [pruebas-dia4.md](docs/pruebas-dia4.md) y [bitacora-dia4.md](docs/bitacora-dia4.md).

### Alias local Apache

El `DocumentRoot` normal de XAMPP permanece intacto. Para servir el proyecto sin duplicarlo, crea `C:\xampp\apache\conf\extra\preverix-app.conf` con esta configuración, sustituyendo la ruta por la carpeta local del repositorio:

```apache
Alias /preverix "C:/ruta/al/repositorio/app/public"

<Directory "C:/ruta/al/repositorio/app/public">
	Options -Indexes
	AllowOverride None
	Require local
	DirectoryIndex index.php

	<FilesMatch "(?i)(^\.env|config|local|secret|\.(ini|log|sql)$)">
		Require all denied
	</FilesMatch>

	<FilesMatch "^(?!index\.php$).+\.php$">
		Require all denied
	</FilesMatch>
</Directory>
```

Añade una sola inclusión a `C:\xampp\apache\conf\httpd.conf` junto a los otros `Include`:

```apache
Include conf/extra/preverix-app.conf
```

Valida con `C:\xampp\apache\bin\httpd.exe -t`; si indica `Syntax OK`, reinicia Apache desde XAMPP Control Panel. `Require local` limita el alias al equipo local y la raíz pública se limita a `app/public`; los archivos de configuración quedan fuera de esa raíz.

## Pantallas

| Pantalla | Función | URL local |
|---|---|---|
| P1 · Ficha de expediente | Consultar, crear y editar el expediente único | [http://localhost/preverix/](http://localhost/preverix/) |
| P2 · Directorio | Buscar cargos/personas y filtrar por familia, nivel, evidencia y vigencia | [http://localhost/preverix/?page=p2](http://localhost/preverix/?page=p2) |
| P3 · Detalle con evidencia | Revisar afirmaciones, fuentes y versiones | [http://localhost/preverix/?page=p3](http://localhost/preverix/?page=p3) |
| P4 · Registrar o corregir afirmación | Registrar un dato respaldado o crear una nueva versión | [http://localhost/preverix/?page=p4&mode=new](http://localhost/preverix/?page=p4&mode=new) |
| IA · Extraer afirmaciones | Extraer propuestas, verificar reglas y guardar auditoría | [http://localhost/preverix/?page=extract](http://localhost/preverix/?page=extract) |

P3 también acepta `record_type=cargo|persona` y `record_id=<id>`, por ejemplo `?page=p3&record_type=cargo&record_id=1`. P4 admite `mode=correct&assertion_id=<id>` desde los enlaces de corrección de P3.

## Pruebas V1–V5

Ejecuta `tests/run_p4_isolated.ps1` desde la raíz en PowerShell. El script comprueba que la base temporal fija no exista, la crea, importa `schema.sql`, `seed.sql` y la migración aditiva Día 4, ejecuta regresión P1–P4 y V1/V4, elimina la temporal solo si `CREATE DATABASE` terminó correctamente y compara una huella de `preverix` antes/después. No ejecuta la migración sobre la base principal.

| Prueba | Verificación |
|---|---|
| V1 | P4 rechaza fuente vacía; un `INSERT` directo con `fuente_id = NULL` es rechazado por MySQL. Para demostrarlo en phpMyAdmin, selecciona `preverix` y ejecuta la sentencia inválida siguiente; se espera un error `Column 'fuente_id' cannot be null`, no una fila creada. |
| V2 | En P3 abre `DEMO-CARGO-001` y verifica título original en inglés, idioma `en` y traducción en campos distintos. |
| V3 | En P2 comprueba un cargo sin titular documentado y una persona sin cargo conocido. |
| V4 | Corrige `DEMO-CARGO-001-TITULO` en la base temporal; confirma versión 1 histórica, versión 2 actual y que el valor anterior permanece intacto. P3 muestra la cadena actualizada. |
| V5 | Comprueba que «Confirmado por el cliente» está respaldado por la afirmación/fuente oficial y que «Sugerido por PREVERIX» sigue asociado a una fila DEMO etiquetada Simulado. |

Consulta SQL de V1 (debe fallar por `NOT NULL` y no insertar):

```sql
INSERT INTO afirmacion
	(fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
	 atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
VALUES
	(NULL, NULL, 'p4-v1-sin-fuente-demo', 'cargo', 1,
	 'atributo_prueba', 'valor de prueba', 'literal de prueba',
	 'Pendiente o en conflicto', 'vigencia pendiente', 1, 0);
```

Consulta de la afirmación v1 adecuada para demostrar V4:

```sql
SELECT id, clave_logica, atributo, valor, version, es_historico, estado_evidencia, vigencia
FROM afirmacion
WHERE clave_logica = 'DEMO-CARGO-001-TITULO' AND version = 1;
```

En la base principal esa v1 sigue actual. Para grabar una corrección sin cambiar la base instalada, usa el runner aislado; en phpMyAdmin el runner muestra el mismo patrón sobre una copia temporal que elimina al terminar.

## Seguridad e invariantes

- **INV-1:** toda afirmación exige fuente mediante `NOT NULL` y FK `ON DELETE RESTRICT`; P4 verifica la fuente en MySQL y no permite enviar vacío.
- **INV-2:** el cargo conserva título original, idioma y traducción separada; el título original no se sobrescribe.
- **INV-3:** organización, sede, cargo, persona y vínculo siguen en entidades distintas; P4 solo asocia la afirmación al cargo/persona seleccionados.
- **INV-4:** fecha de consulta obligatoria y fecha del dato nullable.
- **INV-5:** siete estados de evidencia y tres vigencias exactas mediante `ENUM`/`CHECK`; el estado es elección explícita, no se deriva de `oficial_cliente`.
- **INV-6:** corrección transaccional: bloquea versión actual, la marca histórica y crea otra con versión y FK previa; triggers impiden sobrescritura y borrado.
- **INV-7:** no se implementa en P1–P4; corresponde a la etapa posterior de IA.
- **INV-8:** identificadores DEMO y ausencia de campos personales de correo/teléfono; P4 no permite vincular registros simulados a fuentes oficiales reales.

La aplicación usa PDO con prepares nativos, validación de IDs, CSRF, `htmlspecialchars`, transacciones y validación de URL HTTP(S). Apache sirve solo `app/public`, desactiva índices, exige acceso local y bloquea rutas/archivos de configuración. No hay frameworks ni IA en P1–P4.

## Documentación del proyecto

| Documento | Enlace |
|---|---|
| D0 de partida | [D0.pdf](docs/D0.pdf) |
| Producto y alcance | [product.md](.kiro/steering/product.md) |
| Tecnologías | [tech.md](.kiro/steering/tech.md) |
| Estructura | [structure.md](.kiro/steering/structure.md) |
| Reglas | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño y enmiendas | [design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| Validación Día 2 | [validacion.md](docs/validacion.md) |
| Bitácora Día 3 | [bitacora-dia3.md](docs/bitacora-dia3.md) |
| ADR-001 | [Fuentes obligatorias](docs/adr/ADR-001-fuentes.md) |
| ADR-002 | [Historial de afirmaciones](docs/adr/ADR-002-historial.md) |

**Pendiente:** `docs/D0.pdf` no ha podido cotejarse directamente; la sección F debe verificarse cuando el archivo sea legible. No se ha hecho commit ni push.
