-- PREVERIX PMV: esquema compatible con MariaDB 10.4.32 de XAMPP.
-- Seleccionar una base de datos vacía antes de ejecutar este archivo.
-- No contiene datos iniciales ni elimina tablas existentes.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET SESSION sql_mode = IF(
    FIND_IN_SET('STRICT_ALL_TABLES', @@SESSION.sql_mode) = 0,
    IF(@@SESSION.sql_mode = '', 'STRICT_ALL_TABLES', CONCAT(@@SESSION.sql_mode, ',STRICT_ALL_TABLES')),
    @@SESSION.sql_mode
);

-- Entidades principales (9): organizacion, alias_organizacion, sede,
-- cargo, persona, vinculo, autoridad_compra, fuente y afirmacion.
-- Tablas auxiliares del ER (6): afirmacion_fuente, expediente,
-- celda_matriz, celda_fuente, celda_afirmacion y accion.

CREATE TABLE organizacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social VARCHAR(255) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    nombre_comercial VARCHAR(255) NULL,
    dominio_oficial VARCHAR(255) NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_organizacion_razon_social
        CHECK (CHAR_LENGTH(TRIM(razon_social)) > 0),
    CONSTRAINT chk_organizacion_pais CHECK (CHAR_LENGTH(TRIM(pais)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sede (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sede_id_organizacion (id, organizacion_id),
    KEY ix_sede_organizacion (organizacion_id),
    CONSTRAINT fk_sede_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_sede_nombre CHECK (CHAR_LENGTH(TRIM(nombre)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuente (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    url_o_documento VARCHAR(2048) NOT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(255) NULL,
    origen_independiente VARCHAR(255) NULL,
    oficial_cliente TINYINT UNSIGNED NOT NULL DEFAULT 0,
    fecha_consulta DATE NOT NULL,
    fecha_dato DATE NULL,
    texto_fuente LONGTEXT NULL,
    PRIMARY KEY (id),
    KEY ix_fuente_organizacion (organizacion_id),
    CONSTRAINT fk_fuente_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_fuente_oficial_cliente CHECK (oficial_cliente IN (0, 1)),
    CONSTRAINT chk_fuente_referencia CHECK (CHAR_LENGTH(TRIM(url_o_documento)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alias_organizacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    alias VARCHAR(255) NOT NULL,
    idioma VARCHAR(32) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_alias_organizacion (organizacion_id),
    CONSTRAINT fk_alias_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_alias_texto CHECK (CHAR_LENGTH(TRIM(alias)) > 0),
    CONSTRAINT chk_alias_idioma CHECK (CHAR_LENGTH(TRIM(idioma)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cargo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    sede_id BIGINT UNSIGNED NULL,
    titulo_original VARCHAR(512) NOT NULL,
    idioma VARCHAR(32) NOT NULL,
    traduccion VARCHAR(512) NULL,
    familia VARCHAR(128) NULL,
    nivel VARCHAR(128) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cargo_id_organizacion (id, organizacion_id),
    KEY ix_cargo_sede_organizacion (sede_id, organizacion_id),
    CONSTRAINT fk_cargo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_cargo_sede_misma_organizacion
        FOREIGN KEY (sede_id, organizacion_id)
        REFERENCES sede (id, organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_cargo_titulo CHECK (CHAR_LENGTH(TRIM(titulo_original)) > 0),
    CONSTRAINT chk_cargo_idioma CHECK (CHAR_LENGTH(TRIM(idioma)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE persona (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador VARCHAR(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    simulada TINYINT UNSIGNED NOT NULL DEFAULT 0,
    fuente_oficial_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persona_identificador (identificador),
    KEY ix_persona_fuente_oficial (fuente_oficial_id),
    CONSTRAINT fk_persona_fuente_oficial
        FOREIGN KEY (fuente_oficial_id) REFERENCES fuente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_persona_simulada_boolean CHECK (simulada IN (0, 1)),
    CONSTRAINT chk_persona_demo_prefix CHECK (simulada = 0 OR identificador LIKE 'DEMO-%'),
    CONSTRAINT chk_persona_real_con_fuente CHECK (simulada = 1 OR fuente_oficial_id IS NOT NULL),
    CONSTRAINT chk_persona_nombre CHECK (CHAR_LENGTH(TRIM(nombre)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    PRIMARY KEY (id),
    KEY ix_vinculo_persona (persona_id),
    KEY ix_vinculo_organizacion (organizacion_id),
    KEY ix_vinculo_cargo_organizacion (cargo_id, organizacion_id),
    CONSTRAINT fk_vinculo_persona
        FOREIGN KEY (persona_id) REFERENCES persona (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_cargo_misma_organizacion
        FOREIGN KEY (cargo_id, organizacion_id)
        REFERENCES cargo (id, organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_vinculo_fechas
        CHECK (fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fuente_id BIGINT UNSIGNED NOT NULL,
    version_previa_id BIGINT UNSIGNED NULL,
    clave_logica VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    sujeto_tipo VARCHAR(64) NOT NULL,
    sujeto_id BIGINT UNSIGNED NOT NULL,
    atributo VARCHAR(128) NOT NULL,
    valor LONGTEXT NOT NULL,
    texto_literal LONGTEXT NOT NULL,
    estado_evidencia ENUM(
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario'
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    vigencia ENUM(
        'vigente con evidencia',
        'vigencia pendiente',
        'histórico'
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    es_historico TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_clave_version (clave_logica, version),
    UNIQUE KEY uq_afirmacion_version_previa (version_previa_id),
    KEY ix_afirmacion_fuente (fuente_id),
    KEY ix_afirmacion_clave_actual (clave_logica, es_historico),
    CONSTRAINT fk_afirmacion_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_version_previa
        FOREIGN KEY (version_previa_id) REFERENCES afirmacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_afirmacion_version_positiva CHECK (version >= 1),
    CONSTRAINT chk_afirmacion_historico_boolean CHECK (es_historico IN (0, 1)),
    CONSTRAINT chk_afirmacion_version_previa
        CHECK ((version = 1 AND version_previa_id IS NULL)
            OR (version > 1 AND version_previa_id IS NOT NULL)),
    CONSTRAINT chk_afirmacion_historico_vigencia
        CHECK (es_historico = 0 OR vigencia = 'histórico'),
    CONSTRAINT chk_afirmacion_estado_catalogo
        CHECK (estado_evidencia IN (
            'Confirmado por el cliente',
            'Declarado por el profesional',
            'Corroborado por fuentes independientes',
            'Reportado por tercero',
            'Sugerido por PREVERIX',
            'Pendiente o en conflicto',
            'Validado por el usuario'
        )),
    CONSTRAINT chk_afirmacion_vigencia_catalogo
        CHECK (vigencia IN ('vigente con evidencia', 'vigencia pendiente', 'histórico')),
    CONSTRAINT chk_afirmacion_campos
        CHECK (CHAR_LENGTH(TRIM(clave_logica)) > 0
            AND CHAR_LENGTH(TRIM(sujeto_tipo)) > 0
            AND CHAR_LENGTH(TRIM(atributo)) > 0
            AND CHAR_LENGTH(TRIM(texto_literal)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE autoridad_compra (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cargo_id BIGINT UNSIGNED NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    alcance VARCHAR(512) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_autoridad_cargo (cargo_id),
    KEY ix_autoridad_afirmacion (afirmacion_id),
    CONSTRAINT fk_autoridad_cargo
        FOREIGN KEY (cargo_id) REFERENCES cargo (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_autoridad_afirmacion
        FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_autoridad_alcance CHECK (CHAR_LENGTH(TRIM(alcance)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auxiliar: asociación muchos-a-muchos de fuentes complementarias.
CREATE TABLE afirmacion_fuente (
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (afirmacion_id, fuente_id),
    KEY ix_afirmacion_fuente_fuente (fuente_id),
    CONSTRAINT fk_afirmacion_fuente_afirmacion
        FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_fuente_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auxiliar: el ID fijo y la PK limitan el PMV a un expediente global.
CREATE TABLE expediente (
    id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    sector VARCHAR(255) NOT NULL,
    oferta VARCHAR(255) NOT NULL,
    relacion_actual VARCHAR(255) NOT NULL,
    areas_interes TEXT NOT NULL,
    ruta VARCHAR(64) NOT NULL,
    objetivo TEXT NOT NULL,
    idiomas VARCHAR(128) NOT NULL,
    profundidad VARCHAR(64) NOT NULL,
    modo VARCHAR(64) NOT NULL,
    formato VARCHAR(64) NOT NULL,
    fecha_rfq DATE NULL,
    constancia_rfq TEXT NULL,
    rfq_validada TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_expediente_organizacion (organizacion_id),
    CONSTRAINT fk_expediente_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_expediente_unico CHECK (id = 1),
    CONSTRAINT chk_expediente_rfq_boolean CHECK (rfq_validada IN (0, 1)),
    CONSTRAINT chk_expediente_rfq_validada
        CHECK (rfq_validada = 0
            OR (fecha_rfq IS NOT NULL AND constancia_rfq IS NOT NULL
                AND CHAR_LENGTH(TRIM(constancia_rfq)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auxiliar: cuadrícula de investigación definida en el ER del Día 2.
CREATE TABLE celda_matriz (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id TINYINT UNSIGNED NOT NULL,
    familia VARCHAR(128) NOT NULL,
    nivel VARCHAR(128) NOT NULL,
    aplicable TINYINT UNSIGNED NOT NULL,
    prioridad VARCHAR(32) NOT NULL,
    estado_investigacion VARCHAR(64) NOT NULL,
    motivo_cierre TEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_celda_expediente_familia_nivel (expediente_id, familia, nivel),
    CONSTRAINT fk_celda_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_celda_aplicable CHECK (aplicable IN (0, 1)),
    CONSTRAINT chk_celda_campos
        CHECK (CHAR_LENGTH(TRIM(familia)) > 0 AND CHAR_LENGTH(TRIM(nivel)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auxiliar: fuentes revisadas por celda; el trigger limita fuentes oficiales a tres.
CREATE TABLE celda_fuente (
    celda_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    decision VARCHAR(64) NOT NULL,
    motivo TEXT NULL,
    PRIMARY KEY (celda_id, fuente_id),
    KEY ix_celda_fuente_fuente (fuente_id),
    CONSTRAINT fk_celda_fuente_celda
        FOREIGN KEY (celda_id) REFERENCES celda_matriz (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_celda_fuente_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auxiliar: afirmaciones relacionadas con celdas.
CREATE TABLE celda_afirmacion (
    celda_id BIGINT UNSIGNED NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (celda_id, afirmacion_id),
    KEY ix_celda_afirmacion_afirmacion (afirmacion_id),
    CONSTRAINT fk_celda_afirmacion_celda
        FOREIGN KEY (celda_id) REFERENCES celda_matriz (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_celda_afirmacion_afirmacion
        FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auxiliar: seguimiento de acciones aceptadas; no contiene datos de contacto.
CREATE TABLE accion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id TINYINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    fuente_id BIGINT UNSIGNED NULL,
    paso TEXT NOT NULL,
    canal VARCHAR(255) NOT NULL,
    responsable VARCHAR(255) NOT NULL,
    fecha DATE NOT NULL,
    pertinencia ENUM('alta', 'media', 'baja') NOT NULL,
    confianza ENUM('alta', 'media', 'baja') NOT NULL,
    estado ENUM('pendiente', 'en gestión', 'completado', 'bloqueado', 'no requerido') NOT NULL,
    PRIMARY KEY (id),
    KEY ix_accion_expediente (expediente_id),
    KEY ix_accion_cargo (cargo_id),
    KEY ix_accion_fuente (fuente_id),
    CONSTRAINT fk_accion_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_accion_cargo
        FOREIGN KEY (cargo_id) REFERENCES cargo (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_accion_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_accion_paso CHECK (CHAR_LENGTH(TRIM(paso)) > 0),
    CONSTRAINT chk_accion_canal CHECK (CHAR_LENGTH(TRIM(canal)) > 0),
    CONSTRAINT chk_accion_responsable CHECK (CHAR_LENGTH(TRIM(responsable)) > 0),
    CONSTRAINT chk_accion_pertinencia CHECK (pertinencia IN ('alta', 'media', 'baja')),
    CONSTRAINT chk_accion_confianza CHECK (confianza IN ('alta', 'media', 'baja')),
    CONSTRAINT chk_accion_estado CHECK (estado IN ('pendiente', 'en gestión', 'completado', 'bloqueado', 'no requerido'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

-- INV-2: el título original del cargo no se sustituye por una traducción o corrección.
CREATE TRIGGER trg_cargo_titulo_original_inmutable
BEFORE UPDATE ON cargo
FOR EACH ROW
BEGIN
    IF NOT (BINARY OLD.titulo_original <=> BINARY NEW.titulo_original) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El título original del cargo es inmutable';
    END IF;
END$$

-- INV-6: cada afirmación nueva debe comenzar una cadena o continuar la versión histórica previa.
CREATE TRIGGER trg_afirmacion_validar_version_insert
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    DECLARE v_coincidencias INT DEFAULT 0;
    DECLARE v_version_activa INT DEFAULT 0;

    IF NEW.es_historico <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una afirmación nueva debe ser la versión actual';
    END IF;

    IF NEW.version = 1 THEN
        IF NEW.version_previa_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La primera versión no puede referenciar una versión previa';
        END IF;

        SELECT COUNT(*) INTO v_coincidencias
        FROM afirmacion
        WHERE clave_logica = NEW.clave_logica;

        IF v_coincidencias <> 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La clave lógica ya tiene historial; continúe la cadena de versiones';
        END IF;
    ELSE
        SELECT COUNT(*) INTO v_coincidencias
        FROM afirmacion
        WHERE id = NEW.version_previa_id
          AND clave_logica = NEW.clave_logica
          AND version = NEW.version - 1
          AND es_historico = 1;

        IF v_coincidencias <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La versión previa debe existir, coincidir y estar marcada como histórica';
        END IF;
    END IF;

    SELECT COUNT(*) INTO v_version_activa
    FROM afirmacion
    WHERE clave_logica = NEW.clave_logica
      AND es_historico = 0;

    IF v_version_activa <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Marque la versión actual como histórica antes de insertar la siguiente';
    END IF;
END$$

-- INV-6: solo se permite la transición a histórico; el resto del contenido queda congelado.
CREATE TRIGGER trg_afirmacion_proteger_update
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
    IF OLD.es_historico = 1 OR NEW.es_historico <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Las afirmaciones son inmutables salvo su transición a histórico';
    END IF;

    IF NOT (
        OLD.id <=> NEW.id
        AND OLD.fuente_id <=> NEW.fuente_id
        AND OLD.version_previa_id <=> NEW.version_previa_id
        AND BINARY OLD.clave_logica <=> BINARY NEW.clave_logica
        AND BINARY OLD.sujeto_tipo <=> BINARY NEW.sujeto_tipo
        AND OLD.sujeto_id <=> NEW.sujeto_id
        AND BINARY OLD.atributo <=> BINARY NEW.atributo
        AND BINARY OLD.valor <=> BINARY NEW.valor
        AND BINARY OLD.texto_literal <=> BINARY NEW.texto_literal
        AND BINARY OLD.estado_evidencia <=> BINARY NEW.estado_evidencia
        AND OLD.version <=> NEW.version
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede modificar el contenido de una afirmación';
    END IF;

    SET NEW.vigencia = 'histórico';
END$$

-- INV-6: las afirmaciones no se borran, para conservar el historial auditable.
CREATE TRIGGER trg_afirmacion_impedir_delete
BEFORE DELETE ON afirmacion
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se pueden borrar afirmaciones; cree una nueva versión';
END$$

-- La fuente principal no se repite como fuente complementaria.
CREATE TRIGGER trg_afirmacion_fuente_no_duplicar_principal
BEFORE INSERT ON afirmacion_fuente
FOR EACH ROW
BEGIN
    DECLARE v_fuente_principal BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_coincidencias INT DEFAULT 0;

    SELECT COUNT(*), MAX(fuente_id)
      INTO v_coincidencias, v_fuente_principal
    FROM afirmacion
    WHERE id = NEW.afirmacion_id;

    IF v_coincidencias = 1 AND v_fuente_principal = NEW.fuente_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La fuente principal no debe repetirse como fuente complementaria';
    END IF;
END$$

-- Restricción del ER: máximo tres fuentes oficiales por celda, serializado por celda.
CREATE TRIGGER trg_celda_fuente_limite_oficiales
BEFORE INSERT ON celda_fuente
FOR EACH ROW
BEGIN
    DECLARE v_celda_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_oficial TINYINT UNSIGNED DEFAULT 0;
    DECLARE v_total_oficiales INT DEFAULT 0;

    SELECT id INTO v_celda_id
    FROM celda_matriz
    WHERE id = NEW.celda_id
    FOR UPDATE;

    SELECT oficial_cliente INTO v_oficial
    FROM fuente
    WHERE id = NEW.fuente_id;

    IF v_oficial = 1 THEN
        SELECT COUNT(*) INTO v_total_oficiales
        FROM celda_fuente cf
        INNER JOIN fuente f ON f.id = cf.fuente_id
        WHERE cf.celda_id = NEW.celda_id
          AND f.oficial_cliente = 1;

        IF v_total_oficiales >= 3 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una celda no puede revisar más de tres fuentes oficiales';
        END IF;
    END IF;
END$$

DELIMITER ;