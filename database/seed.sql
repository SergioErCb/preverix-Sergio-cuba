-- PREVERIX PMV: datos iniciales del caso y escenarios de prueba sintéticos.
-- Ejecutar después de schema.sql, en la misma base de datos vacía.
-- Las filas DEMO no describen hechos reales de Minera Las Bambas.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET SESSION sql_mode = IF(
    FIND_IN_SET('STRICT_ALL_TABLES', @@SESSION.sql_mode) = 0,
    IF(@@SESSION.sql_mode = '', 'STRICT_ALL_TABLES', CONCAT(@@SESSION.sql_mode, ',STRICT_ALL_TABLES')),
    @@SESSION.sql_mode
);

START TRANSACTION;

INSERT INTO organizacion
    (id, razon_social, pais, nombre_comercial, dominio_oficial)
VALUES
    (1, 'Minera Las Bambas S.A.', 'Perú', 'Las Bambas', 'www.lasbambas.com');

INSERT INTO alias_organizacion (id, organizacion_id, alias, idioma)
VALUES
    (1, 1, 'Las Bambas', 'es'),
    (2, 1, 'Las Bambas', 'en');

INSERT INTO fuente
    (id, organizacion_id, url_o_documento, autor, seccion, origen_independiente,
     oficial_cliente, fecha_consulta, fecha_dato, texto_fuente)
VALUES
    (1, 1,
     'https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad',
     'Minera Las Bambas', 'Política de Privacidad; consideraciones generales; modificación',
     'Las Bambas / lasbambas.com', 1, '2026-12-06', '2023-12-20',
     'La política identifica a Minera Las Bambas S.A. y muestra: Fecha de última Modificación: 20/12/2023.'),
    (2, 1,
     'https://www.lasbambas.com/accesos-directos-suppliers',
     'Minera Las Bambas', 'Suppliers; Supplier Code of Conduct',
     'Las Bambas / lasbambas.com', 1, '2026-12-06', NULL,
     'La página en inglés se titula Suppliers; dice Las Bambas y enlaza Our Supplier Code of Conduct.'),
    (3, 1,
     'https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores',
     'Minera Las Bambas', 'Registro para Proveedores',
     'Las Bambas / lasbambas.com', 1, '2026-12-06', NULL,
     'La página Registro para Proveedores indica que se llevan a cabo procesos de homologación de proveedores.'),
    (4, 1,
     'DEMO-FUENTE-001 | escenario sintético, no es una URL real',
     'DEMO-AUTOR-001', 'DEMO-ESCENARIO-001', 'DEMO-ORIGEN-A',
     0, '2026-12-06', '2026-12-06',
     'DEMO-FUENTE-001. Escenario ficticio de prueba vigente solo para 2026-12-06; no describe hechos de Las Bambas. DEMO-CARGO-001 | Procurement Manager; familia=Compras de bienes; nivel=Gerencia. DEMO-CARGO-005 | Coordinador de materiales (simulado); familia=Materiales y almacenes; nivel=Profesional. DEMO-CARGO-006 | Gerente de materiales y almacenes (simulado); familia=Materiales y almacenes; nivel=Gerencia. DEMO-CARGO-010 | Gerente de operaciones técnicas (simulado); familia=Usuario técnico (mantenimiento o planta); nivel=Gerencia.'),
    (5, 1,
     'DEMO-FUENTE-002 | escenario sintético, no es una URL real',
     'DEMO-AUTOR-002', 'DEMO-ESCENARIO-002', 'DEMO-ORIGEN-B',
     0, '2026-12-06', NULL,
     'DEMO-FUENTE-002. Material ficticio de prueba, sin fecha del dato y sin hechos de Las Bambas. DEMO-CARGO-002 | Procurement Superintendent; familia=Compras de bienes; nivel=Jefatura / superintendencia. DEMO-CARGO-004 | Jefe de materiales y almacenes (simulado); familia=Materiales y almacenes; nivel=Jefatura / superintendencia. DEMO-CARGO-005 | Analista de materiales (versión sintética anterior); nivel=Jefatura / superintendencia. DEMO-CARGO-007 | Jefe de mantenimiento (simulado); familia=Usuario técnico (mantenimiento o planta); nivel=Jefatura / superintendencia. DEMO-CARGO-009 | Superintendente de planta (simulado); familia=Usuario técnico (mantenimiento o planta); nivel=Jefatura / superintendencia.'),
    (6, 1,
     'DEMO-FUENTE-003 | escenario sintético, no es una URL real',
     'DEMO-AUTOR-003', 'DEMO-ESCENARIO-003', 'DEMO-ORIGEN-C',
     0, '2026-12-06', NULL,
     'DEMO-FUENTE-003. Material ficticio independiente solo para comprobar relaciones de prueba; no representa corroboración real sobre Las Bambas. DEMO-CARGO-002 | Procurement Superintendent; familia=Compras de bienes; nivel=Jefatura / superintendencia. DEMO-CARGO-003 | Comprador de bienes (simulado); familia=Compras de bienes; nivel=Profesional. DEMO-CARGO-008 | Maintenance Planner; familia=Usuario técnico (mantenimiento o planta); nivel=Profesional.');

INSERT INTO cargo
    (id, organizacion_id, sede_id, titulo_original, idioma, traduccion, familia, nivel)
VALUES
    (1, 1, NULL, 'DEMO-CARGO-001 | Procurement Manager', 'en',
     'DEMO-TRAD-001 | Gerente de compras (simulado)', 'Compras de bienes', 'Gerencia'),
    (2, 1, NULL, 'DEMO-CARGO-002 | Procurement Superintendent', 'en',
     'DEMO-TRAD-002 | Superintendente de compras (simulado)', 'Compras de bienes', 'Jefatura / superintendencia'),
    (3, 1, NULL, 'DEMO-CARGO-003 | Comprador de bienes (simulado)', 'es',
     NULL, 'Compras de bienes', 'Profesional'),
    (4, 1, NULL, 'DEMO-CARGO-004 | Jefe de materiales y almacenes (simulado)', 'es',
     NULL, 'Materiales y almacenes', 'Jefatura / superintendencia'),
    (5, 1, NULL, 'DEMO-CARGO-005 | Coordinador de materiales (simulado)', 'es',
     NULL, 'Materiales y almacenes', 'Profesional'),
    (6, 1, NULL, 'DEMO-CARGO-006 | Gerente de materiales y almacenes (simulado)', 'es',
     NULL, 'Materiales y almacenes', 'Gerencia'),
    (7, 1, NULL, 'DEMO-CARGO-007 | Jefe de mantenimiento (simulado)', 'es',
     NULL, 'Usuario técnico (mantenimiento o planta)', 'Jefatura / superintendencia'),
    (8, 1, NULL, 'DEMO-CARGO-008 | Maintenance Planner', 'en',
     'DEMO-TRAD-008 | Planificador de mantenimiento (simulado)',
     'Usuario técnico (mantenimiento o planta)', 'Profesional'),
    (9, 1, NULL, 'DEMO-CARGO-009 | Superintendente de planta (simulado)', 'es',
     NULL, 'Usuario técnico (mantenimiento o planta)', 'Jefatura / superintendencia'),
    (10, 1, NULL, 'DEMO-CARGO-010 | Gerente de operaciones técnicas (simulado)', 'es',
     NULL, 'Usuario técnico (mantenimiento o planta)', 'Gerencia');

INSERT INTO persona (id, identificador, nombre, simulada, fuente_oficial_id)
VALUES
    (1, 'DEMO-PERSONA-001', 'Persona ficticia de prueba 001', 1, NULL),
    (2, 'DEMO-PERSONA-002', 'Persona ficticia de prueba 002', 1, NULL),
    (3, 'DEMO-PERSONA-003', 'Persona ficticia de prueba 003', 1, NULL),
    (4, 'DEMO-PERSONA-004', 'Persona ficticia de prueba 004', 1, NULL),
    (5, 'DEMO-PERSONA-005', 'Persona ficticia de prueba 005', 1, NULL),
    (6, 'DEMO-PERSONA-006', 'Persona ficticia de prueba 006', 1, NULL),
    (7, 'DEMO-PERSONA-007', 'Persona ficticia de prueba 007', 1, NULL),
    (8, 'DEMO-PERSONA-008', 'Persona ficticia de prueba 008', 1, NULL);

INSERT INTO vinculo (id, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin)
VALUES
    (1, 1, 1, 1, NULL, NULL),
    (2, 2, 1, 2, NULL, NULL),
    (3, 3, 1, 3, NULL, NULL),
    (4, 4, 1, 4, NULL, NULL),
    (5, 5, 1, 5, NULL, NULL),
    (6, 6, 1, 6, NULL, NULL),
    (7, 7, 1, NULL, NULL, NULL),
    (8, 8, 1, NULL, NULL, NULL);

INSERT INTO expediente
    (id, organizacion_id, sector, oferta, relacion_actual, areas_interes,
     ruta, objetivo, idiomas, profundidad, modo, formato,
     fecha_rfq, constancia_rfq, rfq_validada)
VALUES
    (1, 1, 'Minería', 'FRP/PRFV: rejillas, plataformas y tuberías',
     'Proveedor que nunca ha vendido a Minera Las Bambas',
     'Logística; compras; abastecimiento; contratos; materiales y almacenes',
     'R01',
     'Recibir la primera RFQ por vía oficial y registrar constancia, fecha y validación del usuario.',
     'Español e inglés', 'Estándar', 'Desde cero', 'PDF', NULL, NULL, 0);

-- Nueve celdas de la matriz inicial definida en design.md, sección 5.2.
-- Todas quedan aplicables y pendientes; prioridades copiadas de esa matriz.
INSERT INTO celda_matriz
    (id, expediente_id, familia, nivel, aplicable, prioridad, estado_investigacion, motivo_cierre)
VALUES
    (1, 1, 'Compras de bienes', 'Gerencia', 1, 'Media', 'pendiente', NULL),
    (2, 1, 'Compras de bienes', 'Jefatura / superintendencia', 1, 'Alta', 'pendiente', NULL),
    (3, 1, 'Compras de bienes', 'Profesional', 1, 'Crítica', 'pendiente', NULL),
    (4, 1, 'Materiales y almacenes', 'Gerencia', 1, 'Media', 'pendiente', NULL),
    (5, 1, 'Materiales y almacenes', 'Jefatura / superintendencia', 1, 'Crítica', 'pendiente', NULL),
    (6, 1, 'Materiales y almacenes', 'Profesional', 1, 'Alta', 'pendiente', NULL),
    (7, 1, 'Usuario técnico (mantenimiento o planta)', 'Gerencia', 1, 'Media', 'pendiente', NULL),
    (8, 1, 'Usuario técnico (mantenimiento o planta)', 'Jefatura / superintendencia', 1, 'Crítica', 'pendiente', NULL),
    (9, 1, 'Usuario técnico (mantenimiento o planta)', 'Profesional', 1, 'Alta', 'pendiente', NULL);

-- Todas las acciones son tareas de demostración pendientes, no gestiones realizadas.
INSERT INTO accion
    (id, expediente_id, cargo_id, fuente_id, paso, canal, responsable, fecha,
     pertinencia, confianza, estado)
VALUES
    (1, 1, NULL, 3, 'DEMO-ACCION-001 | Registro de proveedor en canal oficial (pendiente)',
     'DEMO-CANAL-001 | Portal oficial por verificar', 'DEMO-RESPONSABLE-001', '2026-12-06', 'media', 'baja', 'pendiente'),
    (2, 1, NULL, 3, 'DEMO-ACCION-002 | Confirmar categoría de proveedor aplicable (pendiente)',
     'DEMO-CANAL-002 | Portal oficial por verificar', 'DEMO-RESPONSABLE-002', '2026-12-06', 'media', 'baja', 'pendiente'),
    (3, 1, NULL, NULL, 'DEMO-ACCION-003 | Verificar interlocutor institucional solo por vía oficial (pendiente)',
     'DEMO-CANAL-003 | Canal institucional por verificar', 'DEMO-RESPONSABLE-003', '2026-12-06', 'media', 'baja', 'pendiente'),
    (4, 1, NULL, NULL, 'DEMO-ACCION-004 | Preparar presentación institucional de FRP para revisión (pendiente)',
     'DEMO-CANAL-004 | Presentación por canal oficial, si corresponde', 'DEMO-RESPONSABLE-004', '2026-12-06', 'media', 'baja', 'pendiente'),
    (5, 1, NULL, 3, 'DEMO-ACCION-005 | Revisar requisitos del proceso de homologación (pendiente)',
     'DEMO-CANAL-005 | Portal oficial por verificar', 'DEMO-RESPONSABLE-005', '2026-12-06', 'media', 'baja', 'pendiente'),
    (6, 1, NULL, NULL, 'DEMO-ACCION-006 | Solicitud de cotización solo si el proceso oficial la habilita (pendiente)',
     'DEMO-CANAL-006 | Canal oficial por verificar', 'DEMO-RESPONSABLE-006', '2026-12-06', 'media', 'baja', 'pendiente');

-- Afirmaciones 1-6: hechos textuales sustentados por las tres fuentes oficiales.
-- Fuente 2 y 3 no publican fecha del dato; por eso fecha_dato permanece NULL.
INSERT INTO afirmacion
    (id, fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
     atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
VALUES
    (1, 1, NULL, 'ORG-RAZON-SOCIAL', 'organizacion', 1, 'razon_social',
     'Minera Las Bambas S.A.', 'Minera Las Bambas S.A.',
     'Confirmado por el cliente', 'vigencia pendiente', 1, 0),
    (2, 1, NULL, 'ORG-FECHA-MODIFICACION-POLITICA', 'organizacion', 1, 'fecha_ultima_modificacion_politica',
     '2023-12-20', 'Fecha de última Modificación: 20/12/2023',
     'Confirmado por el cliente', 'vigente con evidencia', 1, 0),
    (3, 2, NULL, 'ORG-DENOMINACION-PORTAL-INGLES', 'organizacion', 1, 'nombre_en_portal_ingles',
     'Las Bambas', 'Las Bambas',
     'Confirmado por el cliente', 'vigencia pendiente', 1, 0),
    (4, 2, NULL, 'ORG-CODIGO-CONDUCTA-PROVEEDORES', 'organizacion', 1, 'codigo_conducta_proveedores',
     'Existe un Supplier Code of Conduct', 'Our Supplier Code of Conduct',
     'Confirmado por el cliente', 'vigencia pendiente', 1, 0),
    (5, 3, NULL, 'ORG-REGISTRO-PROVEEDORES', 'organizacion', 1, 'registro_proveedores',
     'Existe una página de registro para proveedores', 'REGISTRO PARA PROVEEDORES',
     'Confirmado por el cliente', 'vigencia pendiente', 1, 0),
    (6, 3, NULL, 'ORG-HOMOLOGACION-PROVEEDORES', 'organizacion', 1, 'proceso_homologacion',
     'La página indica que se realizan procesos de homologación',
     'llevamos a cabo procesos de homologación de nuestros proveedores',
     'Confirmado por el cliente', 'vigencia pendiente', 1, 0),
    (7, 4, NULL, 'DEMO-CARGO-001-TITULO', 'cargo', 1, 'titulo_original',
     'DEMO-CARGO-001 | Procurement Manager', 'DEMO-CARGO-001 | Procurement Manager',
     'Declarado por el profesional', 'vigente con evidencia', 1, 0),
    (8, 5, NULL, 'DEMO-CARGO-002-TITULO', 'cargo', 2, 'titulo_original',
     'DEMO-CARGO-002 | Procurement Superintendent', 'DEMO-CARGO-002 | Procurement Superintendent',
     'Corroborado por fuentes independientes', 'vigencia pendiente', 1, 0),
    (9, 6, NULL, 'DEMO-CARGO-003-TITULO', 'cargo', 3, 'titulo_original',
     'DEMO-CARGO-003 | Comprador de bienes (simulado)', 'DEMO-CARGO-003 | Comprador de bienes (simulado)',
     'Reportado por tercero', 'vigencia pendiente', 1, 0),
    (10, 5, NULL, 'DEMO-CARGO-004-TITULO', 'cargo', 4, 'titulo_original',
     'DEMO-CARGO-004 | Jefe de materiales y almacenes (simulado)',
     'DEMO-CARGO-004 | Jefe de materiales y almacenes (simulado)',
     'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
    (11, 5, NULL, 'DEMO-CARGO-005-NIVEL', 'cargo', 5, 'nivel',
     'Jefatura / superintendencia', 'DEMO-CARGO-005 | Analista de materiales (versión sintética anterior); nivel=Jefatura / superintendencia',
     'Pendiente o en conflicto', 'vigencia pendiente', 1, 0);

-- Una transacción crea la corrección sin sobrescribir el valor previo.
START TRANSACTION;
UPDATE afirmacion SET es_historico = 1 WHERE id = 11;
INSERT INTO afirmacion
    (id, fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
     atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
VALUES
    (12, 4, 11, 'DEMO-CARGO-005-NIVEL', 'cargo', 5, 'nivel',
     'Profesional', 'DEMO-CARGO-005 | Coordinador de materiales (simulado); nivel=Profesional',
     'Validado por el usuario', 'vigente con evidencia', 2, 0);
COMMIT;

INSERT INTO afirmacion
    (id, fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
     atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
VALUES
    (13, 4, NULL, 'DEMO-CARGO-006-TITULO', 'cargo', 6, 'titulo_original',
     'DEMO-CARGO-006 | Gerente de materiales y almacenes (simulado)',
     'DEMO-CARGO-006 | Gerente de materiales y almacenes (simulado)',
     'Declarado por el profesional', 'vigente con evidencia', 1, 0),
    (14, 5, NULL, 'DEMO-CARGO-007-TITULO', 'cargo', 7, 'titulo_original',
     'DEMO-CARGO-007 | Jefe de mantenimiento (simulado)',
     'DEMO-CARGO-007 | Jefe de mantenimiento (simulado)',
     'Reportado por tercero', 'vigencia pendiente', 1, 0),
    (15, 6, NULL, 'DEMO-CARGO-008-TITULO', 'cargo', 8, 'titulo_original',
     'DEMO-CARGO-008 | Maintenance Planner', 'DEMO-CARGO-008 | Maintenance Planner',
     'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
    (16, 5, NULL, 'DEMO-CARGO-009-TITULO', 'cargo', 9, 'titulo_original',
     'DEMO-CARGO-009 | Superintendente de planta (simulado)',
     'DEMO-CARGO-009 | Superintendente de planta (simulado)',
     'Pendiente o en conflicto', 'vigencia pendiente', 1, 0),
    (17, 4, NULL, 'DEMO-CARGO-010-TITULO', 'cargo', 10, 'titulo_original',
     'DEMO-CARGO-010 | Gerente de operaciones técnicas (simulado)',
     'DEMO-CARGO-010 | Gerente de operaciones técnicas (simulado)',
     'Validado por el usuario', 'vigente con evidencia', 1, 0),
    (18, 4, NULL, 'DEMO-CARGO-001-FAMILIA', 'cargo', 1, 'familia',
     'Compras de bienes', 'DEMO-CARGO-001 | Procurement Manager; familia=Compras de bienes',
     'Declarado por el profesional', 'vigente con evidencia', 1, 0),
    (19, 5, NULL, 'DEMO-CARGO-002-NIVEL', 'cargo', 2, 'nivel',
     'Jefatura / superintendencia', 'DEMO-CARGO-002 | Procurement Superintendent; nivel=Jefatura / superintendencia',
     'Corroborado por fuentes independientes', 'vigencia pendiente', 1, 0),
    (20, 6, NULL, 'DEMO-CARGO-003-FAMILIA', 'cargo', 3, 'familia',
     'Compras de bienes', 'DEMO-CARGO-003 | Comprador de bienes (simulado); familia=Compras de bienes',
     'Reportado por tercero', 'vigencia pendiente', 1, 0),
    (21, 5, NULL, 'DEMO-CARGO-004-NIVEL', 'cargo', 4, 'nivel',
     'Jefatura / superintendencia', 'DEMO-CARGO-004 | Jefe de materiales y almacenes (simulado); nivel=Jefatura / superintendencia',
     'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
    (22, 5, NULL, 'DEMO-CARGO-005-FAMILIA', 'cargo', 5, 'familia',
     'Materiales y almacenes', 'DEMO-CARGO-005 | Coordinador de materiales (simulado); familia=Materiales y almacenes',
     'Pendiente o en conflicto', 'vigencia pendiente', 1, 0),
    (23, 4, NULL, 'DEMO-CARGO-006-NIVEL', 'cargo', 6, 'nivel',
     'Gerencia', 'DEMO-CARGO-006 | Gerente de materiales y almacenes (simulado); nivel=Gerencia',
     'Validado por el usuario', 'vigente con evidencia', 1, 0),
    (24, 5, NULL, 'DEMO-CARGO-007-FAMILIA', 'cargo', 7, 'familia',
     'Usuario técnico (mantenimiento o planta)', 'DEMO-CARGO-007 | Jefe de mantenimiento (simulado); familia=Usuario técnico (mantenimiento o planta)',
     'Declarado por el profesional', 'vigencia pendiente', 1, 0),
    (25, 6, NULL, 'DEMO-CARGO-008-NIVEL', 'cargo', 8, 'nivel',
     'Profesional', 'DEMO-CARGO-008 | Maintenance Planner; nivel=Profesional',
     'Reportado por tercero', 'vigencia pendiente', 1, 0),
    (26, 5, NULL, 'DEMO-CARGO-009-FAMILIA', 'cargo', 9, 'familia',
     'Usuario técnico (mantenimiento o planta)', 'DEMO-CARGO-009 | Superintendente de planta (simulado); familia=Usuario técnico (mantenimiento o planta)',
     'Sugerido por PREVERIX', 'vigencia pendiente', 1, 0),
    (27, 4, NULL, 'DEMO-CARGO-010-NIVEL', 'cargo', 10, 'nivel',
     'Gerencia', 'DEMO-CARGO-010 | Gerente de operaciones técnicas (simulado); nivel=Gerencia',
     'Pendiente o en conflicto', 'vigente con evidencia', 1, 0);

-- Segunda fuente complementaria también sintética; no es corroboración real.
INSERT INTO afirmacion_fuente (afirmacion_id, fuente_id)
VALUES (8, 6), (19, 6);