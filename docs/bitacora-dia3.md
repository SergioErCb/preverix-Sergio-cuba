# Bitácora de implementación — Día 3

**Estudiante:** Enrique Cuba Sergio Armando  
**Modalidad:** Individual  
**Fecha:** 2026-12-06

## Verificación del motor

Se detectó XAMPP en `C:\xampp` y se consultó el servidor activo mediante su cliente local. El motor reportó `10.4.32-MariaDB` (`mariadb.org binary distribution`). Esta versión aplica restricciones `CHECK`; el esquema utiliza además InnoDB, claves foráneas, `ENUM` y triggers. Como el `sql_mode` de importación no se hereda en conexiones futuras, CHECK explícitos junto a los ENUM rechazan valores ajenos al catálogo incluso si la aplicación abre una sesión no estricta.

## Tablas implementadas

**Nueve entidades principales:** `organizacion`, `alias_organizacion`, `sede`, `cargo`, `persona`, `vinculo`, `autoridad_compra`, `fuente` y `afirmacion`.

**Seis tablas auxiliares justificadas por el ER del Día 2:** `afirmacion_fuente` (asociación muchos a muchos), `expediente`, `celda_matriz`, `celda_fuente`, `celda_afirmacion` y `accion`. No se añadieron entidades ajenas al diagrama. En la primera etapa no se generó `seed.sql`; se incorporó en la segunda etapa documentada abajo. La aplicación PHP se implementó en la etapa P1 documentada al final.

## Enmiendas respecto al Día 2

| Diseño anterior | Cambio del Día 3 | Motivo |
|---|---|---|
| El ER mostraba 15 tablas sin distinguir explícitamente nueve principales de las restantes. | Se clasifican nueve entidades principales y seis tablas auxiliares en `design.md` y en los comentarios del esquema. | Mantener el requisito docente y conservar únicamente las auxiliares ya definidas por el ER. |
| `fuente.organizacion_id` figuraba como FK, pero la obligatoriedad no estaba descrita en la tabla de restricciones. | Se declara `NOT NULL` y FK restrictiva. | La relación del ER `ORGANIZACION ||--o{ FUENTE` requiere organización para cada fuente. |
| Cargo tenía título original obligatorio, pero no una regla SQL contra su edición posterior. | Trigger `trg_cargo_titulo_original_inmutable`. | Preservar el título en su idioma original; traducción queda como columna nullable independiente. |
| Persona tenía prefijo `DEMO-` descrito como regla, sin restricción de motor. | CHECK sobre `simulada` e `identificador`; persona real requiere fuente oficial. No se añaden campos de correo o teléfono. | Hacer que la base rechace registros simulados sin el identificador requerido y registros reales sin respaldo. La cualidad ficticia del nombre necesita revisión humana. |
| Versionado documentaba transacción y unicidad, pero no protegía todos los campos mediante SQL. | CHECKs y triggers requieren cadena consecutiva, impiden editar/borrar afirmaciones y restringen la transición a histórico; la transición también fija vigencia en `histórico`. | Evitar sobrescritura y conservar las versiones previas. La aplicación debe actualizar la versión anterior e insertar la nueva en una sola transacción. |
| El máximo de fuentes oficiales por celda estaba descrito, sin mecanismo de base de datos. | Trigger serializado en `celda_fuente` limita a tres; PK compuesta bloquea duplicados. | Aplicar el límite del ER y evitar carreras de inserción por celda. |
| Los catálogos aparecían descritos en texto; el ENUM por sí solo puede degradar un valor inválido a la opción vacía en una sesión no estricta. | ENUM y CHECK explícito con exactamente los siete estados de evidencia y los tres de vigencia indicados en `reglas-preverix.md` y `design.md`. | Cerrar los valores permitidos sin inventar estados y sin depender del `sql_mode` de cada conexión. |
| No se precisaba en SQL el expediente único del PMV ni las condiciones de R01. | PK fija del expediente y CHECK que exige fecha y constancia cuando `rfq_validada = 1`. | Aplicar R-09/R-18 en la base según el alcance documentado. |

## Correspondencia de invariantes

| Invariante Día 3 | Restricción implementada |
|---|---|
| INV-1 | `afirmacion.fuente_id NOT NULL`, FK a `fuente` y `ON DELETE RESTRICT`. |
| INV-2 | `cargo.titulo_original` e `idioma` NOT NULL; `traduccion` nullable; trigger impide cambiar el título original. |
| INV-3 | Tablas separadas para `cargo`, `persona` y `vinculo`; `vinculo.cargo_id` nullable; FKs compuestas garantizan la organización común de sede/cargo/vínculo. |
| INV-4 | `fuente.fecha_consulta DATE NOT NULL`; `fecha_dato DATE NULL`. |
| INV-5 | `ENUM` de evidencia con siete valores exactos y `ENUM` de vigencia con tres valores exactos; `NOT NULL`. |
| INV-6 | `UNIQUE(clave_logica, version)`, referencia previa, checks de secuencia, trigger de inmutabilidad y bloqueo de borrado; transición a histórico exige una nueva versión en transacción. |
| INV-8 | CHECK exige `DEMO-` para simuladas; persona no simulada requiere fuente oficial; no hay columnas de correo ni teléfono. |

INV-7 no se implementa en este día. El esquema no incorpora inteligencia artificial.

## Límites deliberados

La FK polimórfica `sujeto_tipo/sujeto_id` no puede apuntar a varias tablas distintas en una FK MySQL; se conserva la validación PHP prevista en el diseño. La independencia semántica entre orígenes y que el nombre de una persona DEMO sea ficticio también requieren validación de aplicación/revisión humana. Los cambios de versión deben usar transacción; si la inserción nueva falla, la aplicación revierte también el marcado histórico anterior.

## Etapa 2 — seed de demostración

**Instrucción del estudiante aplicada (síntesis, no cita literal):** crear `database/seed.sql` sobre el esquema del Día 3 con la organización y tres fuentes oficiales verificadas, datos DEMO identificados, cargos/personas/vínculos, al menos 25 afirmaciones con los catálogos existentes y una corrección versionada, nueve celdas de la matriz del caso, el expediente y seis acciones R01 pendientes. Importar ambos scripts en una base temporal, verificar conteos, integridad, estados e historial; actualizar esta bitácora. No generar PHP ni hacer commit/push.

**Consulta utilizada para verificar las páginas oficiales:** «Verifica únicamente el contenido visible relevante: razón social y fecha de última modificación de política; nombre Las Bambas en portal Suppliers y código de conducta; registro y homologación de proveedores. Devuelve citas o texto breve y URL asociada.»

### Fuentes oficiales verificadas

Consulta realizada el 2026-12-06. Las tres filas son fuentes públicas oficiales del cliente; la fecha de consulta se registró como tal, sin confundirla con la fecha del dato.

| Fuente | URL | Dato respaldado | Fecha del dato |
|---|---|---|---|
| 1 | [Política de Privacidad](https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad) | La página identifica a Minera Las Bambas S.A.; muestra última modificación 20/12/2023. | 2023-12-20 |
| 2 | [Suppliers](https://www.lasbambas.com/accesos-directos-suppliers) | Página titulada «Suppliers», denomina la operación «Las Bambas» y enlaza «Our Supplier Code of Conduct». | NULL; no se indica fecha del dato en la página revisada. |
| 3 | [Registro para Proveedores](https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores) | La página indica que se realizan procesos de homologación de proveedores. | NULL; no se indica fecha del dato en la página revisada. |

Las otras tres fuentes del seed son escenarios con `DEMO-` explícito, `oficial_cliente = 0` y URLs ficticias marcadas como tales. No representan publicaciones reales ni una corroboración factual de Las Bambas. Las personas son exclusivamente ficticias; no se guardaron correos ni teléfonos. Los registros «Confirmado por el cliente» del seed apuntan a las fuentes oficiales citadas; los demás estados se usan en filas DEMO.

### Trazabilidad de expediente y matriz

Los datos del expediente se copiaron de `product.md`: proveedor FRP/PRFV que nunca ha vendido a Las Bambas, minería, áreas de interés logística/compras/abastecimiento/contratos/materiales y almacenes, español e inglés, profundidad estándar, modo desde cero, PDF y objetivo R01. No hay RFQ recibida, fecha de RFQ ni constancia; por ello `rfq_validada = 0` y sus campos de fecha/constancia son `NULL`.

La matriz de nueve celdas reproduce las familias, niveles, prioridades, aplicabilidad y estado inicial pendientes de `design.md`, sección 5.2. **Límite de verificación:** `docs/D0.pdf` no fue legible como texto con las herramientas disponibles en esta sesión; por tanto, no es posible afirmar una comparación directa con la sección F del PDF. Se utilizó la matriz ya transcrita en la especificación del Día 2, sin agregar ni cambiar celdas. Las nueve celdas no se enlazaron a afirmaciones DEMO para no mostrarlas como hallazgos del cliente.

### Resultado de importación y pruebas

`schema.sql` y `seed.sql` se importaron en `preverix_seed_validation_20261206`, una base temporal creada para esta validación, usando MariaDB 10.4.32 de XAMPP. La base temporal se eliminó al terminar. Resultados de consultas reales:

| Comprobación | Exigido | Generado / resultado | Veredicto |
|---|---:|---:|---|
| Organización real | 1 | 1: Minera Las Bambas S.A. | Cumple |
| Alias en español e inglés | 2 | 2 | Cumple |
| Fuentes oficiales y DEMO | 3 + 3 | 3 oficiales + 3 DEMO | Cumple |
| Consulta de fuentes | 2026-12-06 | 6 de 6 en 2026-12-06 | Cumple |
| Fecha del dato ausente en fuentes 2 y 3 | NULL | 2 de 2 `NULL`; fuente 1: 2023-12-20 | Cumple |
| Cargos / familias / niveles | 10 / ≥3 / ≥3 | 10 / 3 / 3 | Cumple |
| Títulos ingleses con traducción | ≥2 | 3 | Cumple |
| Cargos sin titular | ≥2 | 4 | Cumple |
| Personas simuladas | 8 | 8 con identificador `DEMO-` | Cumple |
| Personas sin vínculo con cargo | 2 | 2 | Cumple |
| Vínculos / con cargo / sin cargo | 8 / 6 / 2 | 8 / 6 / 2 | Cumple |
| Afirmaciones | ≥25 | 27 filas, incluida la versión histórica | Cumple |
| Estados de evidencia | Los 7 definidos | 7 distintos; los 7 tienen filas | Cumple |
| Estados de vigencia | Los 3 definidos | 3 distintos; los 3 tienen filas | Cumple |
| Afirmaciones de organización respaldadas por fuente oficial | ≥3 | 6 | Cumple |
| Historial | Una afirmación con previa y actual | 1 clave, versión 1 histórica y versión 2 actual; valor previo conservado | Cumple |
| Matriz | 9 celdas exactas | 9 aplicables y pendientes; cero combinaciones ausentes/extras respecto a `design.md` §5.2 | Cumple contra diseño; D0 no verificable directamente |
| Expediente | 1 | 1; RFQ sin validar, sin fecha ni constancia | Cumple |
| Acciones R01 | 6, todas pendientes | 6 pendientes: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización | Cumple |
| Integridad referencial | Sin huérfanos | 26 FKs declaradas; 0 referencias rotas en las relaciones comprobadas | Cumple |
| Columnas de correo/teléfono | 0 | 0 en el esquema | Cumple |

No se ejecutó ni se conectó IA al producto. No se hizo commit o push.

## Instalación definitiva en XAMPP

Antes de crear nada se consultó `information_schema.schemata`: la base `preverix` no existía. Se creó como base nueva con `utf8mb4` / `utf8mb4_unicode_ci`; no se eliminó ni sobrescribió ninguna base preexistente. Se importó primero `database/schema.sql` y, tras confirmar las 15 tablas, 26 claves foráneas y 6 triggers, se importó `database/seed.sql`.

### Conteo definitivo de las entidades principales

| Entidad principal | Registros |
|---|---:|
| ORGANIZACION | 1 |
| ALIAS_ORGANIZACION | 2 |
| SEDE | 0 |
| CARGO | 10 |
| PERSONA | 8 |
| VINCULO | 8 |
| AUTORIDAD_COMPRA | 0 |
| FUENTE | 6 |
| AFIRMACION | 27 |

Las tablas auxiliares conservadas son `AFIRMACION_FUENTE` (2), `EXPEDIENTE` (1), `CELDA_MATRIZ` (9), `CELDA_FUENTE` (0), `CELDA_AFIRMACION` (0) y `ACCION` (6). Los conteos cero de sede, autoridad de compra y asociaciones con celdas son intencionales: no hay datos verificados que justifiquen sembrarlos. Las dos fuentes complementarias asocian solo afirmaciones de escenarios DEMO.

### Comprobaciones en la base definitiva

Se reconectó al servidor después de la importación y se consultó la base `preverix`: reportó MariaDB 10.4.32, 15 tablas, 26 FKs y 6 triggers. Las consultas de aceptación dieron `PASS` para organización, fuentes oficiales/DEMO, mínimos de cargos/personas/vínculos, siete estados, tres vigencias, matriz, acciones e historial. La afirmación versionada `DEMO-CARGO-005-NIVEL` mantiene versión 1 histórica y versión 2 actual. Las fechas de consulta constan en las seis fuentes; las fechas de dato de fuentes 2 y 3 son `NULL`. La importación se realizó con las comprobaciones FK habilitadas; la validación temporal previa encontró cero referencias huérfanas en las 26 relaciones.

phpMyAdmin respondió HTTP 200 en `http://localhost/phpmyadmin/index.php?route=/database/structure&db=preverix`; la página contenía el nombre de la base y tablas como `organizacion` y `afirmacion`, sin formulario de inicio de sesión. La configuración local de XAMPP usa autenticación `config` con `AllowNoPassword = true`; esta comprobación acredita el acceso local de desarrollo, no debe exponerse phpMyAdmin a redes públicas.

Se mantiene la limitación: `docs/D0.pdf` no fue legible directamente, así que la matriz definitiva coincide con la transcrita en `design.md` §5.2, pero no se certifica cotejo directo contra la sección F del PDF hasta poder leerlo.

## Etapa P1 — Ficha de expediente

**Estudiante:** Enrique Cuba Sergio Armando · **Modalidad:** Individual.

### Prompt literal recibido

```text
Continuemos con la implementación del Día 3 del reto PREVERIX.

Estudiante: Enrique Cuba Sergio Armando.
Modalidad: Individual.

La base de datos preverix ya se encuentra instalada en XAMPP.

Implementa la estructura inicial de la aplicación PHP y la pantalla P1: Ficha de expediente.

**Requisitos funcionales:**

- Permitir crear y editar expedientes.
- Mostrar el expediente existente en la base de datos.
- Validar los campos obligatorios: cliente, país, oferta y objetivo.
- Mostrar mensajes claros de confirmación y error.
- Obtener los datos directamente de MySQL, sin valores fijos en el código.
- Respetar las entidades, relaciones e invariantes del diseño existente.

**Requisitos técnicos:**

- Crear la aplicación dentro de app/.
- Utilizar PHP, HTML5, CSS y JavaScript sin frameworks.
- Usar PDO y sentencias preparadas.
- No concatenar datos del usuario en consultas SQL.
- Implementar protección CSRF y escape de contenido HTML.
- Crear config.example.php sin credenciales reales.
- Crear la configuración local necesaria para XAMPP y excluirla del repositorio mediante .gitignore.
- No incorporar inteligencia artificial dentro del producto.
- No modificar la base de datos sin justificar previamente una enmienda al diseño.

**Diseño visual:**

- Interfaz profesional de gestión empresarial.
- Estilo moderno con fondo azul oscuro, tarjetas y detalles en azul eléctrico.
- Menú lateral con navegación para P1, P2, P3 y P4.
- Diseño adaptable a diferentes resoluciones.
- Formularios ordenados, legibles y con buen contraste.
- Indicadores de estado y mensajes de validación visibles.
- Evitar textos de relleno, botones decorativos y funcionalidades ficticias.
- Mantener una identidad visual consistente para las siguientes pantallas.
Configura Apache para acceder al proyecto local sin duplicar el repositorio ni perder la conexión con GitHub. Utiliza un alias local si es necesario y restringe el acceso público a los archivos de configuración.

Realiza pruebas funcionales de P1, incluyendo el rechazo de campos obligatorios vacíos.

Actualiza la bitácora del Día 3 con el prompt literal, los cambios realizados, los resultados de las pruebas y las líneas de código donde se cumplen los invariantes correspondientes.

Mantén pendiente la verificación directa de la sección F del D0.pdf.

Por ahora, implementa únicamente P1. No desarrolles P2, P3 ni P4 todavía. No hagas commit ni push.

Al finalizar, proporciona la URL local exacta para abrir la aplicación desde el navegador.
```

### Cambios realizados

Se creó `app/` con `public/index.php`, controlador, repositorio PDO, soporte CSRF/escape HTML, vista P1 y recursos CSS/JS nativos. La ficha consulta organización y expediente reales; si el expediente falta, permite crearlo, y si existe, permite editarlo en una transacción. Las sentencias de escritura usan parámetros. Al cierre de esa etapa P2–P4 se mostraban inactivos y no tenían endpoints; P2 se implementó en la etapa siguiente documentada abajo.

La validación de país reveló que el esquema tenía `EXPEDIENTE.organizacion_id` pero no país en `ORGANIZACION` ni en `EXPEDIENTE`. Antes de modificar MySQL se documentó en `design.md` §5.2 la enmienda: país es atributo obligatorio de la organización cliente y no se duplica en la ficha. `database/schema.sql` y `seed.sql` reflejan esa columna; `database/migrations/001_add_organization_country.sql` la añadió sin eliminar datos y asignó Perú al cliente del caso original. La prueba de importación en una base temporal volvió a crear 15 tablas y 27 afirmaciones.

`app/config.example.php` contiene marcadores, no credenciales reales. `app/config.local.php` usa la configuración local de XAMPP y está excluido por `.gitignore`; permanece fuera de `app/public`. Apache sirve solo `app/public` mediante `/preverix`, con `Require local`, índices desactivados y bloqueo de nombres de configuración y scripts PHP distintos del punto de entrada. Antes del cambio se creó `C:\xampp\apache\conf\httpd.conf.preverix-20261206.bak`; la comparación confirma una única línea añadida a `httpd.conf`: `Include conf/extra/preverix-app.conf`. El archivo de alias está en `C:\xampp\apache\conf\extra\preverix-app.conf`.

La prueba `httpd -t` devolvió `Syntax OK`. No se reinició Apache automáticamente, conforme a la instrucción del estudiante. El proceso de XAMPP activo se inició desde XAMPP Control Panel y no hay servicio Windows `Apache2.4` instalado; su configuración cargada todavía no conoce el alias, por lo que la solicitud actual a `/preverix/` devuelve HTTP 404. **Pendiente manual:** reiniciar Apache desde XAMPP Control Panel para cargar el include; después, la URL prevista es `http://localhost/preverix/`.

### Seguridad e invariantes

| Invariante | Límite y referencia en código |
|---|---|
| INV-1 | P1 no escribe afirmaciones; permanecen `fuente_id NOT NULL` y FK en [schema.sql](../database/schema.sql#L144) y [schema.sql](../database/schema.sql#L173). |
| INV-2 | P1 no modifica cargos; título obligatorio y traducción separada en [schema.sql](../database/schema.sql#L80) y trigger de inmutabilidad en [schema.sql](../database/schema.sql#L353). |
| INV-3 | P1 conserva la relación expediente-organización por FK en [schema.sql](../database/schema.sql#L255); el repositorio carga el cliente mediante JOIN en [ExpedienteRepository.php](../app/Repositories/ExpedienteRepository.php#L19) y guarda `organizacion_id` mediante parámetros en [ExpedienteRepository.php](../app/Repositories/ExpedienteRepository.php#L63). No añade personas ni cargos a la ficha. |
| INV-4 | P1 no modifica fuentes; `fecha_consulta NOT NULL` y `fecha_dato` nullable permanecen en [schema.sql](../database/schema.sql#L50). |
| INV-5 | P1 no crea afirmaciones; catálogos cerrados permanecen en [schema.sql](../database/schema.sql#L152) y [schema.sql](../database/schema.sql#L161). |
| INV-6 | P1 no modifica el historial; validación de secuencia, inmutabilidad y borrado restringido permanecen en [schema.sql](../database/schema.sql#L364), [schema.sql](../database/schema.sql#L416) y [schema.sql](../database/schema.sql#L446). |
| INV-8 | La ficha no tiene controles de correo/teléfono ni crea personas; prefijo DEMO y fuente de personas reales siguen protegidos por [schema.sql](../database/schema.sql#L112) y [schema.sql](../database/schema.sql#L113). |

Controles P1: token aleatorio y comparación segura en [Csrf.php](../app/Support/Csrf.php#L8) y [Csrf.php](../app/Support/Csrf.php#L18); rechazo de token no-string/incorrecto en [ExpedienteController.php](../app/Controllers/ExpedienteController.php#L35); validación servidor de obligatorios en [ExpedienteController.php](../app/Controllers/ExpedienteController.php#L96); escape de salida con `htmlspecialchars` en [Html.php](../app/Support/Html.php#L6); PDO sin prepares emulados en [Connection.php](../app/Database/Connection.php#L19); campos y token del formulario en [expediente.php](../app/views/p1/expediente.php#L75). El estado y objetivo se muestran con datos consultados en [ExpedienteRepository.php](../app/Repositories/ExpedienteRepository.php#L19).

### Pruebas ejecutadas

`php -l` pasó en los PHP de la aplicación y en `tests/p1_smoke.php`; `app/config.local.php` aparece ignorado por Git. Ejecutado `php tests/p1_smoke.php` contra MariaDB 10.4.32 de la base `preverix`:

| Caso | Resultado |
|---|---|
| GET carga cliente, país y ficha existentes desde MySQL y emite CSRF | PASS |
| POST con cliente, país, oferta y objetivo vacíos devuelve 422 con mensajes | PASS |
| HTML enviado en campo inválido se escapa en la respuesta | PASS |
| POST inválido no modifica el expediente | PASS |
| POST válido cambia objetivo y persiste el cambio; la prueba restaura el valor original | PASS |
| Confirmación tras guardar y token CSRF manipulado (403) | PASS |
| Creación aislada del primer expediente (`tests/p1_create_smoke.php`) | PASS en `preverix_p1_create_check_20261206`; base temporal eliminada |
| `httpd -t` tras configurar el alias | PASS (`Syntax OK`) |
| Acceso HTTP al alias antes del reinicio manual | Pendiente: HTTP 404 esperado con configuración antigua aún cargada |

La base terminó con el objetivo original restaurado y país Perú; no se alteraron los 15 objetos/tablas del modelo salvo la columna `organizacion.pais` justificada arriba. En la etapa P1 no se implementó IA ni se desarrollaron P2–P4; P2 se añadió a continuación y P3/P4 permanecen pendientes. No se hizo commit ni push. La verificación directa de la sección F de `docs/D0.pdf` continúa pendiente.

**Ejecución autorizada de la prueba de creación:** se verificó que `preverix_p1_create_check_20261206` no existía, se creó esa base temporal con `utf8mb4`, se importó solo `schema.sql` (15 tablas), y se ejecutó `tests/p1_create_smoke.php` con `PREVERIX_TEST_DATABASE` fijada al nombre temporal exacto. La prueba creó y leyó el expediente. El cleanup eliminó la temporal únicamente tras confirmar que esta ejecución la había creado. Una comparación anterior/posterior de JSON hexadecimal para la organización y el expediente, además del conteo de cada una de las 15 tablas auxiliares y principales de `preverix`, resultó idéntica. Una consulta posterior confirmó que la base temporal ya no existe.

## Etapa P2 — Directorio

**Estudiante:** Enrique Cuba Sergio Armando · **Modalidad:** Individual.

### Prompt literal recibido

```text
Continuemos con el Día 3 del reto PREVERIX.

La pantalla P1 ya funciona correctamente desde [http://localhost/preverix/](http://localhost/preverix/) y ha sido verificada visualmente.

Ahora implementa P2: Directorio de cargos y personas.

Requisitos funcionales obligatorios:

- Listar todos los cargos y personas registrados en MySQL.
- Implementar filtros funcionales por familia, nivel, estado de evidencia y vigencia.
- Mostrar los siete estados de evidencia y los tres estados de vigencia definidos en el D0.
- Mostrar claramente la etiqueta Simulado en los registros DEMO-.
- Diferenciar visualmente Confirmado por el cliente de Sugerido por PREVERIX, sin presentar escenarios simulados como hechos reales.
- Mostrar los cargos sin titular y las personas sin cargo conocido.
- Incorporar búsqueda por nombre o título.
- Incorporar un botón Ver evidencia que posteriormente se conectará con P3.
- Mostrar contadores dinámicos de cargos, personas y resultados filtrados.

Corrección del menú lateral:

- P1: Ficha de expediente.
- P2: Directorio.
- P3: Detalle con evidencia.
- P4: Registrar o corregir afirmación.
Estos nombres corresponden al Documento 3 de la docente.

Diseño visual:

- Mantener estrictamente la identidad visual profesional de P1.
- Conservar los colores, tipografía y menú lateral.
- Incorporar tarjetas de indicadores y tablas modernas.
- Utilizar colores diferenciados para los estados de evidencia.
- Mantener un contraste adecuado y una distribución ordenada.
- Incluir un botón para limpiar los filtros.

Requisitos técnicos:

- PHP, PDO y sentencias preparadas.
- Sin frameworks.
- Sin datos ficticios escritos directamente en el código.
- Sin inteligencia artificial dentro del producto.
- No alterar los datos semilla ni el esquema sin justificarlo.
- No modificar la configuración de Apache, que ya funciona correctamente.
- Conservar íntegramente P1 y sus pruebas.
Ejecuta las pruebas correspondientes a P2, especialmente V3 y V5:

V3: Mostrar un cargo sin titular y una persona sin cargo.

V5: Mostrar y distinguir visualmente Confirmado por el cliente y Sugerido por PREVERIX, conservando las etiquetas Simulado.

Actualiza la bitácora con el prompt literal, los resultados y las líneas de código relacionadas con los invariantes.

Mantén pendiente el cotejo directo de la sección F del D0.pdf.

Implementa únicamente P2. No desarrolles P3 ni P4 todavía. No hagas commit ni push.
```

### Cambios realizados

Se añadió la ruta GET `?page=p2`, el repositorio de directorio y el controlador P2. La consulta devuelve cargos y personas mediante `LEFT JOIN`, conserva filas sin vínculo y agrega los estados y vigencias de afirmaciones asociadas. Los filtros de familia, nivel, evidencia, vigencia y búsqueda utilizan PDO preparado; los valores de listas se validan contra opciones permitidas. Los contadores se obtienen directamente de MySQL.

El menú lateral se compartió entre P1/P2 y quedó con los nombres del Documento 3: P1 Ficha de expediente, P2 Directorio, P3 Detalle con evidencia y P4 Registrar o corregir afirmación. P3/P4 permanecen pendientes; «Ver evidencia» aparece deshabilitado hasta que se implemente P3. No se modificaron esquema, seed, Apache ni datos.

La vista distingue visualmente los siete estados de evidencia y las tres vigencias con clases propias. «Confirmado por el cliente» aparece únicamente en un bloque institucional separado, no se atribuye a cargos/personas: una consulta verificó que la afirmación de razón social referencia fuente 1, con `oficial_cliente = 1`. «Sugerido por PREVERIX» se muestra en afirmaciones de cargos DEMO, acompañadas de la etiqueta «Simulado» y de una nota que aclara que no son hechos del cliente.

La revisión del HTML/CSS identificó que el ancho principal dependía del tamaño disponible mientras la tabla tenía un `min-width`. Se fijó el ancho del contenido al espacio restante del menú en escritorio/tablet, a 100% en móvil y se confinó el scroll horizontal a `.table-scroll`. Se mantuvo la paleta, tipografía y componentes de P1. La revisión visual se hizo en el navegador; no se ejecutó código Playwright.

### Invariantes relacionados

| Invariante | Aplicación y líneas |
|---|---|
| INV-3 | Cargos y personas siguen separados; sus vínculos se consultan en [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L95) y [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L133). El test V3 comprueba filas sin titular/cargo en [p2_smoke.php](../tests/p2_smoke.php#L36). |
| INV-5 | El catálogo exacto de siete estados y tres vigencias se expone en [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L26); los estados se agregan por entidad en [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L104). La afirmación institucional solo se presenta como confirmada si su fuente oficial pasa el filtro de [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L66). |
| INV-6 | El directorio solo lee afirmaciones/versiones y muestra también vigencia histórica; sus filtros son `SELECT`/`EXISTS` en [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L172). No se actualiza ni sobrescribe historial. |
| INV-8 | La etiqueta Simulado deriva de `cargo.titulo_original` DEMO o `persona.simulada`; el mapeo está en [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L103) y [DirectoryRepository.php](../app/Repositories/DirectoryRepository.php#L140), y se muestra en [directorio.php](../app/views/p2/directorio.php#L172). |

La ruta P2 acepta solo GET en [DirectoryController.php](../app/Controllers/DirectoryController.php#L12), y valida los filtros permitidos en [DirectoryController.php](../app/Controllers/DirectoryController.php#L50). El contexto oficial y la separación de V5 están en [directorio.php](../app/views/p2/directorio.php#L58); indicadores en [directorio.php](../app/views/p2/directorio.php#L73); filtros y limpieza en [directorio.php](../app/views/p2/directorio.php#L91); botón «Ver evidencia» pendiente de P3 en [directorio.php](../app/views/p2/directorio.php#L210). El menú está centralizado en [sidebar.php](../app/views/partials/sidebar.php#L4). El control responsive está en [app.css](../app/public/assets/app.css#L39), [app.css](../app/public/assets/app.css#L95) y [app.css](../app/public/assets/app.css#L167).

### Pruebas y resultados

| Validación | Resultado |
|---|---|
| Regresión `tests/p1_smoke.php` | PASS: GET, campos obligatorios, CSRF, escape, edición y restauración |
| Conteos desde MySQL | PASS: 10 cargos, 8 personas, 18 resultados sin filtros |
| Filtros | PASS: familia, nivel, evidencia, vigencia histórica y búsqueda preparada |
| V3 | PASS: 4 cargos sin titular documentado y 2 personas sin cargo conocido |
| V5 | PASS: afirmación institucional Confirmado ligada a fuente oficial; sugerencias DEMO separadas y etiquetadas Simulado |
| Catálogos | PASS: los 7 estados y 3 vigencias exactos en filtros y prueba |
| Solicitudes HTTP | PASS: P1, P2, filtros de familia/estado/vigencia/búsqueda y cero coincidencias responden HTTP 200 |
| CSS/Apache | PASS: P1/P2 y CSS responden HTTP 200; no se alteró Apache |

Prueba automatizada: `php tests/p2_smoke.php`; comprobaciones P1: `php tests/p1_smoke.php`. La sección F del D0.pdf sigue pendiente de cotejo directo hasta que el documento sea legible. No se implementaron P3/P4 ni IA, y no se hizo commit/push.

## Etapa P3 — Detalle con evidencia

**Estudiante:** Enrique Cuba Sergio Armando · **Modalidad:** Individual.

### Prompt literal recibido

```text
Continuemos con el Día 3 del reto PREVERIX.

Estudiante: Enrique Cuba Sergio Armando.
Modalidad: Individual.

Las pantallas P1 y P2 están implementadas y han superado sus pruebas funcionales.

Ahora implementa P3: Detalle con evidencia, siguiendo estrictamente la sección 4 del Documento 3.

Requisitos funcionales:

- Mostrar el detalle individual de cada cargo o persona seleccionado desde P2.
- Habilitar los botones Ver evidencia del directorio y conectarlos correctamente con P3.
- Mostrar todas las afirmaciones relacionadas con el registro seleccionado, atributo por atributo.
- Mostrar el valor, estado de evidencia y vigencia de cada afirmación.
- Mostrar la fuente correspondiente, su enlace, fecha del dato y fecha de consulta.
- Indicar expresamente cuando la fecha del dato no esté disponible.
- Mostrar el título original, idioma y traducción en campos independientes.
- Mostrar el historial de versiones, diferenciando la versión actual de las históricas.
- Identificar todos los registros simulados con su código DEMO- y etiqueta Simulado.
- Diferenciar las sugerencias de PREVERIX de los datos respaldados por evidencia.
- Incluir un botón para regresar al directorio.
- Permitir seleccionar un cargo o persona desde P3 cuando no se llegue desde el directorio.

Diseño visual:

- Mantener la identidad visual de P1 y P2.
- Utilizar tarjetas profesionales para los datos del registro.
- Incorporar una tabla de afirmaciones y sus respectivas fuentes.
- Mostrar el historial de versiones mediante una línea temporal o tabla claramente diferenciada.
- Mantener buen contraste, legibilidad y diseño adaptable.
- Evitar desplazamiento horizontal innecesario.

Requisitos técnicos:

- PHP, PDO y sentencias preparadas.
- Validar los identificadores recibidos.
- Escapar el contenido HTML y validar los enlaces externos.
- Gestionar registros inexistentes sin producir errores PHP.
- Obtener toda la información directamente de MySQL.
- No modificar el esquema, seed ni los datos existentes.
- No modificar Apache.
- No incorporar IA ni frameworks.
- No ejecutar Playwright ni realizar automatizaciones innecesarias sobre el navegador.

Pruebas:

- Ejecutar la prueba V2: abrir un cargo con título original en inglés y comprobar que el título original y su traducción se muestran en campos independientes.
- Verificar que se visualicen correctamente las fuentes y sus fechas.
- Verificar la visualización de versiones actuales e históricas.
- Comprobar la navegación desde P2 hacia P3.
- Verificar que P1 y P2 continúan funcionando.
Actualiza la bitácora del Día 3 con el prompt literal, los resultados reales de las pruebas y las líneas de código donde se cumplen los invariantes.

Mantén pendiente el cotejo directo de la sección F del D0.pdf.

Revisa que el estado Confirmado por el cliente no se atribuya automáticamente a una fuente por el solo hecho de ser oficial.

Implementa únicamente P3. No desarrolles P4 todavía. No hagas commit ni push.

Al terminar, proporciona la URL exacta y un resumen de las validaciones.
```

### Cambios realizados

Se añadió la ruta GET `?page=p3`, habilitada desde el menú P3 y los enlaces «Ver evidencia» de P2. El selector propio de P3 lista cargos y personas desde MySQL. El controlador valida `record_type` contra `cargo/persona`, valida IDs positivos y devuelve `400` para selecciones inválidas y `404` para registros inexistentes, manteniendo el formulario de selección visible.

El repositorio consulta el registro seleccionado, sus afirmaciones completas, la fuente principal y fuentes complementarias. Usa parámetros PDO para el tipo/ID y para los IDs de asociaciones; el tipo se limita a valores conocidos antes de elegir consultas fijas. El HTML escapa nombres, valores, textos y metadatos. Solo se convierten en enlaces referencias que pasan validación URL y tienen esquema `http` o `https`; referencias `DEMO-` quedan como texto. Las fechas `fecha_dato = NULL` se muestran como «Fecha del dato no disponible».

El cargo muestra título original, idioma y traducción en campos independientes. La afirmación muestra el estado leído literalmente de `AFIRMACION.estado_evidencia`; `FUENTE.oficial_cliente` se presenta por separado como tipo de fuente y nunca se usa para inferir «Confirmado por el cliente». El historial diferencia `es_historico` y versión, agrupado por `clave_logica`. Los registros DEMO muestran su código y etiqueta «Simulado».

No se modificaron esquema, seed, filas de `preverix` ni configuración Apache. En este workspace no se encontró un archivo independiente del Documento 3; P3 se implementó según los requisitos de sección 4 suministrados en el prompt. El cotejo directo de la sección F del D0.pdf continúa pendiente.

### Invariantes y puntos de código

| Invariante | Aplicación en P3 |
|---|---|
| INV-1 | No se crean afirmaciones; P3 obtiene cada `fuente_id` mediante el JOIN en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L100) y [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L109). La FK existente permanece en [schema.sql](../database/schema.sql#L173). |
| INV-2 | El repositorio recupera título, idioma y traducción por separado en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L40); la vista los presenta como campos independientes en [detalle.php](../app/views/p3/detalle.php#L117), [detalle.php](../app/views/p3/detalle.php#L118) y [detalle.php](../app/views/p3/detalle.php#L119). La restricción existente está en [schema.sql](../database/schema.sql#L80). |
| INV-3 | El controlador limita el tipo a cargo/persona y valida IDs positivos en [EvidenceDetailController.php](../app/Controllers/EvidenceDetailController.php#L69) y [EvidenceDetailController.php](../app/Controllers/EvidenceDetailController.php#L84). Las consultas y relaciones están en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L36), [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L40) y [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L58). |
| INV-4 | P3 obtiene las dos fechas de la fuente en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L107); `NULL` se muestra explícitamente en [detalle.php](../app/views/p3/detalle.php#L22), con fechas visibles en [detalle.php](../app/views/p3/detalle.php#L187) y [detalle.php](../app/views/p3/detalle.php#L188). Columnas del esquema: [schema.sql](../database/schema.sql#L50). |
| INV-5 | El estado se lee de `a.estado_evidencia` en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L105) y se muestra desde ese valor en [detalle.php](../app/views/p3/detalle.php#L167); la marca de fuente oficial es independiente en [detalle.php](../app/views/p3/detalle.php#L175). La validación URL está en [ExternalUrl.php](../app/Support/ExternalUrl.php#L6) y [ExternalUrl.php](../app/Support/ExternalUrl.php#L15). |
| INV-6 | La consulta incluye versión, previa e histórico sin escribir en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L105); la tabla marca versión en [detalle.php](../app/views/p3/detalle.php#L160) y la línea temporal en [detalle.php](../app/views/p3/detalle.php#L217) y [detalle.php](../app/views/p3/detalle.php#L228). Las restricciones originales siguen en [schema.sql](../database/schema.sql#L364) y [schema.sql](../database/schema.sql#L416). |
| INV-8 | Los prefijos/indicadores DEMO se detectan en [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L14), [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L58) y [EvidenceDetailRepository.php](../app/Repositories/EvidenceDetailRepository.php#L67); la vista muestra Simulado en [detalle.php](../app/views/p3/detalle.php#L112). No se crean ni modifican personas. |

### Pruebas y resultados

| Caso | Resultado |
|---|---|
| V2: cargo inglés ID 1, título `DEMO-CARGO-001 | Procurement Manager`, idioma `en` y traducción separados | PASS |
| Fuente principal, fuentes complementarias, fecha de consulta y fecha del dato | PASS; cuando `fecha_dato` es `NULL`, aparece «Fecha del dato no disponible» |
| Historial de `DEMO-CARGO-005-NIVEL` | PASS: versión 1 histórica, versión 2 actual |
| Acceso P2→P3 y selección directa en P3 | PASS |
| ID inexistente / tipo de registro inválido | PASS: 404 / 400 sin error PHP |
| Referencias que no son HTTP(S) | PASS: texto visible, sin enlace ejecutable |
| Estado Confirmado y fuente oficial | PASS: el estado se muestra solo desde la afirmación almacenada; la marca `oficial_cliente` no asigna ni transforma estados |
| Regresión P1/P2 | PASS: `tests/p1_smoke.php` y `tests/p2_smoke.php` |
| Revisión estática PHP | PASS: lint de aplicación y `tests/p3_smoke.php` |

Prueba P3: `php tests/p3_smoke.php`. El router P3 está en [index.php](../app/public/index.php#L12), y el botón P2→P3 en [directorio.php](../app/views/p2/directorio.php#L210). Se usaron consultas HTTP normales para verificar navegación; no se ejecutó Playwright. Al cierre de la etapa P3, P4 todavía no estaba implementada. No se hizo commit/push.

## Etapa P4 — Registrar o corregir afirmación

**Estudiante:** Enrique Cuba Sergio Armando · **Modalidad:** Individual.

### Prompt literal recibido

```text
Continuemos con el Día 3 del reto PREVERIX.

Estudiante: Enrique Cuba Sergio Armando.
Modalidad: Individual.

Las pantallas P1, P2 y P3 están implementadas y han superado sus pruebas funcionales.

Implementa P4: Registrar o corregir afirmación, respetando estrictamente el Documento 3 y las especificaciones del proyecto.

Requisitos funcionales:

- Permitir registrar una nueva afirmación.
- Permitir seleccionar el cargo o persona correspondiente.
- Permitir seleccionar el atributo, valor, fuente, estado de evidencia y vigencia.
- La fuente debe ser obligatoria.
- Mostrar las fuentes disponibles directamente desde MySQL.
- Impedir el registro de afirmaciones sin fuente.
- Permitir corregir una afirmación existente desde P3.
- Una corrección debe insertar una nueva versión, conservando el contenido de la anterior.
- Marcar la versión anterior como histórica mediante una operación transaccional.
- Mostrar mensajes claros de confirmación y error.
- Después de guardar una corrección, permitir consultar el historial actualizado en P3.
- Impedir que los datos simulados se atribuyan a fuentes oficiales reales.
- Mantener las etiquetas DEMO- y Simulado.
- Respetar exactamente los siete estados de evidencia y tres estados de vigencia del caso.

Diseño visual:

- Mantener la identidad visual de P1, P2 y P3.
- Diferenciar claramente el registro de una afirmación nueva y la corrección de una existente.
- Mostrar una comparación entre el valor anterior y el nuevo durante una corrección.
- Mostrar una advertencia indicando que el valor anterior permanecerá en el historial.
- Mantener formularios legibles, profesionales y adaptables.
- Habilitar P4 en el menú lateral.

Requisitos técnicos:

- Utilizar PHP, PDO y sentencias preparadas.
- Implementar protección CSRF y escape HTML.
- Utilizar transacciones para las correcciones y el versionado.
- Evitar versiones actuales duplicadas y controlar correcciones concurrentes.
- Respetar todos los invariantes implementados en la base de datos.
- No sobrescribir el valor anterior mediante UPDATE.
- No modificar Apache.
- No incorporar inteligencia artificial ni frameworks.
- No ejecutar Playwright.
- No alterar permanentemente los datos originales durante las pruebas automáticas. Utiliza una base temporal aislada, verificando que la base principal permanezca intacta.

Pruebas obligatorias:

V1:

- Intentar guardar una afirmación sin fuente desde P4.
- Verificar que el formulario la rechace.
- Intentar realizar un INSERT directo sin fuente en la base de pruebas.
- Verificar que MySQL lo rechace.
V4:

- Corregir una afirmación existente.
- Comprobar que se genere una nueva versión.
- Comprobar que la versión anterior quede histórica y conserve su valor.
- Verificar que el historial actualizado aparezca en P3.
Ejecuta también las pruebas de regresión de P1, P2 y P3.

Actualiza la bitácora del Día 3 con el prompt literal, las pruebas, los resultados y las referencias de código de cada invariante.

Mantén pendiente el cotejo directo de la sección F del D0.pdf.

No hagas commit ni push todavía.

Al finalizar, proporciona la URL exacta de P4 y un resumen detallado de los resultados.
```

### Cambios realizados

Se añadió la ruta `?page=p4` y se habilitó P4 en el menú. El formulario distingue alta nueva y corrección; la corrección se enlaza desde la afirmación actual en P3, muestra el valor anterior frente al nuevo y advierte que no será sobrescrito. El post-success redirige a P3, que muestra el flash y el historial actualizado.

`AffirmationManagementRepository` consulta los cargos, personas y fuentes existentes. La alta valida entidad, atributo, valor, literal, fuente y catálogos; genera una clave lógica única y crea versión 1. La corrección bloquea la versión actual y fuente con `SELECT ... FOR UPDATE`, comprueba `expected_version`, marca la previa histórica y crea la siguiente versión en la misma transacción. Si el UPDATE, INSERT o trigger falla, se revierte la transacción. La clave lógica, versión y referencia previa conservan las restricciones existentes; no se actualizó el valor previo.

La compatibilidad fuente/registro se comprueba dentro de la transacción: un sujeto DEMO exige una fuente identificada DEMO y no oficial; un sujeto real requiere fuente oficial no DEMO. El estado se guarda exactamente como lo selecciona el usuario y nunca se infiere de `oficial_cliente`. No se modificaron esquema, seed, Apache ni datos de `preverix`. El workspace no incluye un archivo independiente del Documento 3; la implementación sigue los requisitos explícitos del prompt y el diseño existente.

### Invariantes y puntos de código

| Invariante | Aplicación en P4 |
|---|---|
| INV-1 | El controlador exige fuente en [AffirmationController.php](../app/Controllers/AffirmationController.php#L228); alta y corrección usan parámetros en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L102) y [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L174). La BD mantiene `fuente_id NOT NULL` y FK en [schema.sql](../database/schema.sql#L144) y [schema.sql](../database/schema.sql#L173). |
| INV-2 | P4 crea/corrige una afirmación, no actualiza la tabla CARGO; el título original protegido sigue en [schema.sql](../database/schema.sql#L80) y su trigger en [schema.sql](../database/schema.sql#L353). |
| INV-3 | El selector solo acepta tipos `cargo`/`persona` y verifica existencia en [AffirmationController.php](../app/Controllers/AffirmationController.php#L197); la consulta de sujeto bloqueada está en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L212). |
| INV-4 | P4 no modifica FUENTE; usa su FK y las fechas existentes, con `fecha_consulta NOT NULL` y `fecha_dato NULL` en [schema.sql](../database/schema.sql#L50). |
| INV-5 | Los siete estados y tres vigencias exactos se enumeran en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L6); el controlador valida pertenencia a catálogos en [AffirmationController.php](../app/Controllers/AffirmationController.php#L232). El estado elegido se guarda como parámetro, no se deriva de oficialidad. |
| INV-6 | La transacción empieza en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L142), bloquea la actual en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L144), historiza con condición de versión en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L164), inserta la siguiente en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L174) y hace commit/rollback en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L195) y [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L205). La protección MySQL se mantiene en [schema.sql](../database/schema.sql#L364) y [schema.sql](../database/schema.sql#L416). |
| INV-8 | La verificación de marca DEMO y oficialidad está en [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L256); las restricciones de persona siguen en [schema.sql](../database/schema.sql#L112) y [schema.sql](../database/schema.sql#L113). |

CSRF y formulario: el token se valida antes de persistir en [AffirmationController.php](../app/Controllers/AffirmationController.php#L59), y se genera mediante [Csrf.php](../app/Support/Csrf.php#L8) / [Csrf.php](../app/Support/Csrf.php#L18). La fuente obligatoria, comparación anterior/nuevo y advertencia están en [afirmacion.php](../app/views/p4/afirmacion.php#L52), [afirmacion.php](../app/views/p4/afirmacion.php#L57), [afirmacion.php](../app/views/p4/afirmacion.php#L62) y [afirmacion.php](../app/views/p4/afirmacion.php#L153). La corrección se inicia desde P3 en [detalle.php](../app/views/p3/detalle.php#L176); el menú y router están en [sidebar.php](../app/views/partials/sidebar.php#L8) y [index.php](../app/public/index.php#L15).

### Pruebas y resultados

El lanzador [run_p4_isolated.ps1](../tests/run_p4_isolated.ps1#L6) fija el nombre temporal, aborta si ya existe y activa `createdByThisRun` únicamente después de que `CREATE DATABASE` termina con código 0 ([líneas del guard](../tests/run_p4_isolated.ps1#L35)). Importa ambos SQL con `-D` dirigido a la temporal, ejecuta las pruebas secuencialmente y elimina solo bajo la bandera de propiedad.

| Caso | Resultado |
|---|---|
| P4 rechaza fuente vacía (422), sin crear filas | PASS |
| INSERT SQL directo con `fuente_id = NULL` | PASS: MySQL lo rechaza por NOT NULL |
| Sujeto DEMO asociado a fuente oficial real | PASS: rechazado sin insertar |
| Alta nueva con fuente DEMO compatible | PASS |
| Corrección transaccional V4 | PASS: versión 2 nueva; versión 1 histórica, vigencia histórica y valor anterior intacto |
| Corrección obsoleta concurrente | PASS: rechazada; no aparece versión duplicada |
| Historial actualizado consultado en P3 y mensaje de confirmación | PASS |
| Regresiones `p1_smoke.php`, `p2_smoke.php`, `p3_smoke.php` | PASS en la misma base temporal |
| Limpieza y protección de `preverix` | PASS: temporal eliminada y snapshot principal idéntico antes/después |

Ejecución: `tests/run_p4_isolated.ps1`; V1/V4 dentro de `tests/p4_smoke.php`. P4 está disponible en `http://localhost/preverix/?page=p4&mode=new`. La sección F del D0.pdf continúa pendiente de cotejo directo. No se implementó IA/P5, no se modificó Apache y no se hizo commit/push.

## Cierre del Día 3 — Bloques A–E

### A. Prompts principales y herramientas

Los prompts P1, P2, P3 y P4 se conservan literalmente, con su herramienta y resultados, en sus respectivas secciones anteriores de esta bitácora. Para no perder el origen de la base y el seed, se registran también las solicitudes principales de esas etapas:

**Esquema — solicitud de revisión previa (literal):**

```text
Continuaremos con el Día 3 del reto PREVERIX.

Estudiante: Enrique Cuba Sergio Armando.
Modalidad: Individual.

Analiza todos los archivos existentes del proyecto, especialmente design.md, requirements.md, tasks.md, reglas-preverix.md y el documento D0.

Necesitamos implementar database/schema.sql para MySQL sobre XAMPP, respetando las nueve entidades del diseño y los siguientes invariantes:

- INV-1: Fuente obligatoria mediante NOT NULL y clave foránea.
- INV-2: Título original, idioma y traducción opcional.
- INV-3: Cargo, persona y vínculo en tablas independientes. El cargo del vínculo admite NULL.
- INV-4: Fecha de consulta obligatoria y fecha del dato opcional.
- INV-5: Exactamente siete estados de evidencia y tres estados de vigencia definidos en el D0.
- INV-6: Versionado de afirmaciones e indicador de histórico, sin sobrescribir sus valores anteriores.
- INV-8: Registros simulados identificados mediante códigos DEMO-. Sin columnas de correo ni teléfono.
No implementar INV-7 todavía, porque corresponde al Día 4.

Conserva los archivos anteriores. No incorpores inteligencia artificial dentro del producto.

Antes de generar el código, presenta las nueve entidades, sus relaciones y las restricciones que utilizarás para cada invariante. Identifica cualquier enmienda necesaria al diseño y espera mi confirmación.
```

**Esquema — autorización de implementación (literal):**

```text
Confirmo la implementación de database/schema.sql.

Mantén las nueve entidades principales exigidas por la docente y conserva únicamente las tablas auxiliares que estén definidas y justificadas en el modelo ER del Día 2. Identifica claramente cuáles son principales y cuáles son auxiliares.

Implementa lo siguiente:

- Los siete invariantes obligatorios del Día 3 directamente en la base de datos.
- Claves primarias y foráneas.
- Restricciones NOT NULL, ENUM, CHECK o triggers según corresponda.
- Protección del contenido de las afirmaciones y control de versiones históricas.
- Identificación obligatoria de registros simulados mediante DEMO-.
- Compatibilidad con la versión de MySQL/MariaDB instalada en XAMPP.
- Conservación de los archivos y funcionalidades del Día 2.
Comprueba la versión del motor de base de datos antes de implementar las restricciones.

Documenta las enmiendas necesarias en design.md y docs/bitacora-dia3.md, explicando qué decía el diseño anterior, qué se modificó y por qué.

No inventes estados de evidencia ni de vigencia. Respeta exactamente los definidos en el caso original.

Genera database/schema.sql y presenta un resumen de las tablas, restricciones y líneas donde se cumple cada invariante.

Por ahora, no generes seed.sql ni la aplicación PHP. Tampoco realices commit ni push a GitHub.
```

**Seed — solicitud principal (literal):**

```text
Genera database/seed.sql utilizando el schema.sql que acabamos de implementar y validar.

Estudiante: Enrique Cuba Sergio Armando.
Modalidad: Individual.

Cumple todos los mínimos exigidos por la docente:

- 1 organización real: Minera Las Bambas S.A., nombre comercial, alias en español e inglés y dominio oficial.
- 6 fuentes: 3 oficiales reales y 3 simuladas con código DEMO-.
- 10 cargos, distribuidos en al menos 3 familias y 3 niveles. Al menos 2 con título original en inglés y su traducción. Al menos 2 cargos sin titular.
- 8 personas exclusivamente simuladas con código DEMO-, de las cuales 2 no tienen cargo conocido.
- 8 vínculos: 6 con cargo y 2 con cargo NULL.
- Al menos 25 afirmaciones que cubran los siete estados de evidencia y los tres estados de vigencia definidos en el D0.
- 3 afirmaciones sobre la organización respaldadas por fuentes oficiales reales.
- Al menos una afirmación con dos versiones, una histórica y otra actual.
- 9 celdas de matriz correspondientes exactamente a la sección F del D0.
- 1 expediente con los datos del caso original.
- 6 acciones del plan R01, todas en estado pendiente: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización.

**Fuentes oficiales verificadas:**
Fuente 1:
[https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad](https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad)

Dato: razón social Minera Las Bambas S.A.
Última modificación de la política: 20/12/2023.

Fuente 2:
[https://www.lasbambas.com/accesos-directos-suppliers](https://www.lasbambas.com/accesos-directos-suppliers)

Dato: denominación Las Bambas en el portal en inglés y existencia de un código de conducta para proveedores.

Fuente 3:
[https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores](https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores)

Dato: existencia del registro y proceso de homologación de proveedores.

Fecha de consulta de las tres fuentes: 2026-12-06. Si la fecha del dato no está disponible, utiliza NULL.

**Reglas obligatorias:**

- No registrar ninguna persona real.
- Todos los cargos, personas, fuentes y demás registros simulados deben identificarse mediante códigos DEMO- conforme al esquema.
- Nunca atribuir información inventada a una fuente oficial real.
- Los estados como Confirmado por el cliente deben formar parte únicamente de escenarios de prueba simulados, salvo que exista evidencia real.
- No incluir correos ni teléfonos.
- No inventar las celdas de la matriz, los estados ni los datos originales del expediente. Consulta el D0 y las especificaciones existentes. Si algún dato no está disponible, indícalo expresamente.
- Mantener los invariantes implementados.
- No incorporar IA dentro de la aplicación.

Importa schema.sql y seed.sql en una base temporal para validar su funcionamiento.

Ejecuta consultas de conteo para comprobar todos los mínimos exigidos y verifica la integridad referencial, los estados de evidencia, las vigencias y el historial de versiones.

Actualiza la bitácora del Día 3 con los prompts utilizados, las fuentes oficiales y los resultados reales de las pruebas.

No generes todavía la aplicación PHP ni realices commit ni push.

Al terminar, presenta una tabla comparativa con las cantidades exigidas, las cantidades generadas y el resultado de cada validación.
```

**Herramientas utilizadas:** GitHub Copilot en VS Code para análisis y código; PowerShell/XAMPP, PHP 8.2 y cliente MariaDB para pruebas; consultas HTTP locales para comprobar rutas. Las páginas oficiales se consultaron mediante herramienta de lectura web. No se incorporó IA a PREVERIX y no se ejecutó Playwright.

### B. Tres fragmentos de código/SQL

1. **INV-1 — fuente obligatoria en MySQL** ([schema.sql](../database/schema.sql#L144), [schema.sql](../database/schema.sql#L173)):

```sql
fuente_id BIGINT UNSIGNED NOT NULL,
CONSTRAINT fk_afirmacion_fuente
	FOREIGN KEY (fuente_id) REFERENCES fuente (id)
	ON UPDATE RESTRICT ON DELETE RESTRICT
```

La columna no acepta NULL y la FK no permite una afirmación huérfana ni borrar su fuente.

2. **INV-6 — corrección sin sobrescribir** ([AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L142), [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L164), [AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L174)):

```php
$this->pdo->beginTransaction();
$currentStatement = $this->pdo->prepare(
	'SELECT id, fuente_id, clave_logica, sujeto_tipo, sujeto_id,
			atributo, valor, version, es_historico
	 FROM afirmacion
	 WHERE id = :id AND es_historico = 0
	 FOR UPDATE'
);
$archive = $this->pdo->prepare(
	'UPDATE afirmacion
	 SET es_historico = 1
	 WHERE id = :id AND es_historico = 0 AND version = :version'
);
$insert = $this->pdo->prepare(
	'INSERT INTO afirmacion
		(fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
		 atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
	 VALUES
		(:fuente_id, :version_previa_id, :clave_logica, :sujeto_tipo, :sujeto_id,
		 :atributo, :valor, :texto_literal, :estado_evidencia, :vigencia, :version, 0)'
);
$this->pdo->commit();
```

La versión previa conserva su valor; el trigger establece vigencia histórica. Cualquier fallo revierte ambas operaciones.

3. **INV-8 — impedir fuente oficial para un sujeto simulado** ([AffirmationManagementRepository.php](../app/Repositories/AffirmationManagementRepository.php#L256)):

```php
if ($subject['simulated'] && ($source['oficial_cliente'] || !$source['is_demo'])) {
	throw new DomainException('Un registro Simulado debe usar una fuente DEMO, nunca una fuente oficial real.');
}
```

La comprobación se ejecuta en servidor dentro de la transacción; la selección de estado de evidencia se conserva independiente de la marca oficial.

### C. Estado de tareas

El detalle autoritativo está en [tasks.md](../.kiro/specs/preverix-pmv/tasks.md). T-01, T-02, T-03, T-05, T-06 y T-07 están realizadas; T-04, T-15, T-16 y T-17 son parciales; T-08–T-14 permanecen pendientes para los días posteriores. **Descartadas: ninguna.** La IA no se incorporó a P1–P4 por alcance temporal; T-08/T-09 siguen pendientes y no se eliminan del roadmap.

### D. Enmiendas al diseño

| Diseño anterior | Cambio | Motivo |
|---|---|---|
| El ER tenía 15 tablas sin separar explícitamente entidades de apoyo. | `design.md` y `schema.sql` identifican nueve entidades principales y seis auxiliares del ER existente. | Cumplir la exigencia docente sin eliminar relaciones/soporte del diseño. |
| `FUENTE.organizacion_id` era FK sin obligatoriedad explícita. | `NOT NULL` y FK restrictiva. | Hacer cumplir la cardinalidad ORGANIZACION–FUENTE. |
| Faltaba país en organización/expediente aunque P1 lo exige. | Enmienda documentada: `organizacion.pais NOT NULL`; se guarda en la entidad cliente y no se duplica en EXPEDIENTE. | Mantener normalización y persistir el campo requerido por P1. |
| El versionado estaba descrito, pero no se bloqueaba todo el contenido histórico. | Triggers impiden editar/borrar afirmaciones y P4 usa bloqueo transaccional/versionado optimista. | Conservar valores/versiones ante correcciones y concurrencia. |
| P2–P4 eran navegación sin rutas implementadas. | P2, P3 y P4 se conectaron por GET; P4 usa POST protegido por CSRF. | Implementar las pantallas de Día 3 sin frameworks ni IA. |
| `design.md` no precisaba el tipo de relación entre evidencia y fuente oficial. | P4 exige compatibilidad DEMO/real y guarda el estado escogido sin derivarlo de `oficial_cliente`. | Evitar atribuciones simuladas a fuentes oficiales y estados inferidos. |

No se modificaron Apache, esquema ni seed durante P4; no hay enmienda SQL de P4.

### E. Fuentes oficiales consultadas

Consultadas el **2026-12-06**. Las fechas de consulta no se confunden con fechas del dato.

| Fuente | Enlace | Dato obtenido | Fecha del dato |
|---|---|---|---|
| Política de Privacidad | [lasbambas.com · Política de Privacidad](https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad) | Identifica Minera Las Bambas S.A.; indica última modificación 20/12/2023. | 2023-12-20 |
| Portal Suppliers | [lasbambas.com · Suppliers](https://www.lasbambas.com/accesos-directos-suppliers) | Denominación Las Bambas en inglés y enlace al Supplier Code of Conduct. | `NULL` (no indicada) |
| Registro de proveedores | [lasbambas.com · Registro para Proveedores](https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores) | La página informa procesos de homologación de proveedores. | `NULL` (no indicada) |

**Advertencia conservada:** `docs/D0.pdf` no pudo leerse directamente; la sección F permanece pendiente de cotejo. El contenido y las prioridades de matriz se mantienen según la transcripción del Día 2 hasta poder verificar el PDF original.