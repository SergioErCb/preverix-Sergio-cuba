-- Enmienda P1 documentada en design.md: el país pertenece a ORGANIZACION.
-- Seguro de repetir en MariaDB 10.4; solo asigna Perú al cliente del caso original.
ALTER TABLE organizacion
    ADD COLUMN IF NOT EXISTS pais VARCHAR(100) NULL AFTER razon_social;

UPDATE organizacion
SET pais = 'Perú'
WHERE razon_social = 'Minera Las Bambas S.A.'
  AND pais IS NULL;

ALTER TABLE organizacion
    MODIFY COLUMN pais VARCHAR(100) NOT NULL;