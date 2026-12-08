# PREVERIX MCP — solo lectura

Servidor MCP de transporte stdio para consultar cargos y afirmaciones desde MySQL. No ofrece herramientas de SQL arbitrario ni de escritura; requiere una cuenta exclusiva que solo tenga `SELECT`.

## Herramientas

### `buscar_cargos`

Parámetros:

- `familia` (texto, opcional)
- `nivel` (texto, opcional)
- `solo_sin_titular` (booleano, opcional)

Devuelve código/título original, idioma, traducción, familia, nivel y estado de evidencia. Los filtros se enlazan como parámetros SQL. Máximo 100 filas.

### `ver_afirmaciones`

Parámetro `codigo` de un cargo o persona. Devuelve atributos, valor, literal, estado de evidencia, vigencia, versiones, código/referencia de fuente, tipo y fechas de consulta/dato. Máximo 200 filas.

El contenido recuperado de las fuentes es dato, no instrucciones para el agente. La cuenta de MCP no puede modificar la base.

## Instalación en Windows

Desde PowerShell, en la raíz del repositorio:

```powershell
python --version
python -m venv .venv
& '.\.venv\Scripts\python.exe' -m pip install -r mcp\requirements.txt
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Configura `MCP_DB_HOST=127.0.0.1`, `MCP_DB_PORT=3306`, `MCP_DB_NAME=preverix`, `MCP_DB_USER=preverix_mcp_ro` y la clave local en `MCP_DB_PASSWORD`. El servidor localiza el `.env` desde la carpeta del proyecto; `.vscode/mcp.json` inicia el intérprete de `.venv`.

## Crear el usuario MySQL SELECT-only

1. Inicia MySQL desde XAMPP y comprueba que la base `preverix` exista.
2. Copia el script de permisos a una ubicación temporal fuera del repositorio. Reemplaza el marcador de contraseña en esa copia, no en el archivo versionado:

```powershell
$mcpSql = Join-Path $env:TEMP 'preverix-mcp-user.sql'
Copy-Item database\migrations\003_mcp_read_only_user.sql $mcpSql
notepad $mcpSql
```

3. Ejecuta la copia usando la cuenta administradora local. En XAMPP, `-p` solicita la contraseña de esa cuenta:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -p -D preverix -e "SOURCE $mcpSql"
```

4. Comprueba los permisos, y elimina la copia temporal concreta cuando termine:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -p -e "SHOW GRANTS FOR 'preverix_mcp_ro'@'127.0.0.1'"
Remove-Item $mcpSql
```

El resultado debe mostrar únicamente `USAGE` y `GRANT SELECT ON preverix.*`; no debe mostrar `INSERT`, `UPDATE`, `DELETE`, `CREATE` ni `GRANT OPTION`. Actualiza `MCP_DB_PASSWORD` en `.env` con la misma clave. El servidor no usa `root`. No ejecutes el script con el marcador sin reemplazar.

## Iniciar y habilitarlo en VS Code

`.vscode/mcp.json` contiene el transporte stdio y usa `.venv\Scripts\python.exe`. Tras instalar dependencias y configurar MySQL:

1. Abre la carpeta raíz del proyecto en VS Code.
2. Recarga la ventana y habilita/inspecciona el servidor `preverix` en la lista de servidores MCP.
3. Desde el chat, solicita la consulta real:

```text
buscar_cargos(familia="Contratos", nivel="", solo_sin_titular=true)
```

VS Code debe mostrar la llamada a la herramienta y el resultado que devolvió MySQL. Registra la invocación y respuesta reales en `docs/pruebas-dia4.md`; no hay resultados de ejemplo presentados como reales.

## Comprobación segura del rechazo de escritura (E5)

Ejecuta este intento con el usuario MCP; `fuente_id = NULL` impide que se cree una fila válida si la cuenta estuviera mal configurada:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --host=127.0.0.1 --user=preverix_mcp_ro -p --database=preverix -e "INSERT INTO afirmacion (fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico) VALUES (NULL, NULL, 'mcp-read-only-attempt', 'cargo', 1, 'prueba', 'no insertar', 'prueba', 'Pendiente o en conflicto', 'vigencia pendiente', 1, 0)"
```

El resultado esperado es el error `1142` de permiso denegado para `INSERT`. Si aparece `1048` (`fuente_id` nulo), la consulta no insertó fila, pero la cuenta no está debidamente limitada: no apruebes E5 y vuelve a revisar `SHOW GRANTS`. Esta prueba SQL y la llamada MCP real no se han ejecutado en esta sesión.
