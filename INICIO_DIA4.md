# PREVERIX — Día 4: cómo continuar

Estudiante: Enrique Cuba Sergio Armando. Copia revisada el 8 de diciembre de 2026.

## 1. Recuperar el proyecto sin perder GitHub

1. Guarda una copia de tu carpeta original `preverix sergio cuba` y de tu base local mediante Exportar de phpMyAdmin.
2. Extrae el ZIP en otra ubicación. Copia el **contenido** de la carpeta `preverix sergio cuba` extraída sobre la carpeta original y acepta reemplazar los archivos coincidentes. No borres la carpeta original ni su `.git` ni `app/config.local.php`. Este ZIP no incluye esos elementos, ni `.env`, ni claves reales.
3. Abre la carpeta original en Visual Studio Code. Comprueba `git status --short` antes de hacer commits. No necesitas crear otro repositorio ni volver a importar `schema.sql`/`seed.sql`.

## 2. Configurar y probar

1. Inicia Apache y MySQL en XAMPP. En phpMyAdmin, selecciona la base `preverix` y aplica mediante Importar el archivo `database/migrations/002_day4_ai_engine.sql`. Esta versión permite reaplicación en MariaDB; no elimina datos. Comprueba que no existan errores antes de continuar.
2. En PowerShell, en la raíz del proyecto:
   ```powershell
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   notepad .env
   ```
   Obtén tu clave en https://aistudio.google.com/apikey y rellena `GEMINI_API_KEY` de forma privada. Si ya tienes `.env`, conserva tus claves y añade las nuevas opciones de `.env.example` que falten. Groq es opcional. No envíes tu clave en capturas ni al repositorio.
3. Redacta tus propias instrucciones dentro de `prompts/extractor_v1.md`, reemplazando el marcador de estudiante. La docente permite revisión crítica por IA, no delegar la redacción. Conserva el encabezado y el esquema exacto. Tus instrucciones deben explicar cómo identificar sujeto, atributo, literal, idioma, traducción, inferencias, vacantes y órdenes dirigidas al sistema, distinguiéndolas de los hechos legítimos de la fuente. No asignes estado ni vigencia en el prompt. Si lo revisas después, crea `extractor_v2.md` y cambia `EXTRACTOR_PROMPT_VERSION` en `.env`.
4. Abre `http://localhost/preverix/?page=extract`. Ejecuta A, B, C y A nuevamente, en ese orden. Registra los resultados observados en `docs/pruebas-dia4.md`. En la repetición se re-verifica la respuesta real guardada de A; se indica explícitamente que no se envía otra solicitud al modelo. Si el modelo no propone afirmaciones falsas en C, no inventes descartes: muestra la instrucción bloqueada y el conteo real.
5. Sigue `mcp/README.md` para instalar las dependencias Python, configurar un usuario exclusivo SELECT y probar las dos herramientas desde VS Code. Verifica E5 incluyendo el INSERT rechazado por permisos.

## 3. Qué está validado y qué falta

- 22 comprobaciones automatizadas PHP superadas sin acceso a la API, con transporte de prueba donde corresponde.
- Sintaxis PHP y Python comprobada.
- Migraciones, persistencia contra MySQL, E1–E5 reales y regresión P1–P4 pendientes de ejecución local; no hay resultados inventados.
- `tests/run_p4_isolated.ps1` prepara una base temporal para las pruebas de regresión y la prueba de persistencia del Día 4, sin tocar los registros de la base principal. Revisa el script antes de ejecutarlo; presupone la instalación XAMPP habitual y root local sin contraseña. No sustituye E1–E5.
- La clave, la redacción del prompt, la configuración MCP y la grabación son pasos locales. Una vez verificados, actualiza los documentos y haz commit/push desde el repositorio original.

## 4. Video y Padlet

Máximo 4 minutos, con voz y producto real, sin diapositivas. Presenta repositorio/commit (0:00–0:15), E1 (0:15–1:00), E2 (1:00–1:40), E3 (1:40–2:30), E4 (2:30–2:50) y E5 (2:50–4:00). La docente indica publicación única y hora límite 10 p. m.; comprueba la fecha y estado de la entrega en el curso. No afirmes haber realizado una prueba pendiente.
