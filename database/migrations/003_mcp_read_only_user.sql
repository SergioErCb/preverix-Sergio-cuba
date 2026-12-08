-- Ejecutar con una cuenta administradora desde MySQL/MariaDB.
-- Sustituye el valor de contraseña antes de ejecutar; no reutilices una clave de producción.
CREATE USER IF NOT EXISTS 'preverix_mcp_ro'@'127.0.0.1'
    IDENTIFIED BY 'CAMBIA_ESTE_TEXTO_POR_UNA_CLAVE_UNICA';

ALTER USER 'preverix_mcp_ro'@'127.0.0.1'
    IDENTIFIED BY 'CAMBIA_ESTE_TEXTO_POR_UNA_CLAVE_UNICA';

REVOKE ALL PRIVILEGES, GRANT OPTION
    FROM 'preverix_mcp_ro'@'127.0.0.1';

GRANT SELECT ON preverix.*
    TO 'preverix_mcp_ro'@'127.0.0.1';
