$ErrorActionPreference = 'Stop'

$client = 'C:\xampp\mysql\bin\mysql.exe'
$php = 'C:\xampp\php\php.exe'
$databaseName = 'preverix_p4_validation_20261206'
$root = Split-Path -Parent $PSScriptRoot

function Get-PreverixSnapshot {
    $snapshotSql = @"
SELECT CONCAT('organizacion:', HEX(GROUP_CONCAT(CONCAT_WS(CHAR(31), id, razon_social, pais, nombre_comercial, dominio_oficial) ORDER BY id SEPARATOR ''))) FROM preverix.organizacion;
SELECT CONCAT('expediente:', HEX(GROUP_CONCAT(CONCAT_WS(CHAR(31), id, organizacion_id, sector, oferta, relacion_actual, areas_interes, ruta, objetivo, idiomas, profundidad, modo, formato, fecha_rfq, constancia_rfq, rfq_validada) ORDER BY id SEPARATOR ''))) FROM preverix.expediente;
SELECT CONCAT('afirmaciones:', COUNT(*), ':', COALESCE(SHA2(GROUP_CONCAT(HEX(CONCAT_WS(CHAR(31), id, fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)) ORDER BY id SEPARATOR ''), 256), 'empty')) FROM preverix.afirmacion;
SELECT CONCAT('cargos:', COUNT(*)) FROM preverix.cargo;
SELECT CONCAT('personas:', COUNT(*)) FROM preverix.persona;
"@
    $snapshot = & $client --protocol=TCP -h 127.0.0.1 -u root --batch --skip-column-names -e $snapshotSql
    if ($LASTEXITCODE -ne 0) {
        throw 'No se pudo consultar la huella de la base principal.'
    }

    return $snapshot -join "`n"
}

$exists = & $client --protocol=TCP -h 127.0.0.1 -u root --batch --skip-column-names -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$databaseName'"
if ($LASTEXITCODE -ne 0 -or $exists.Trim() -ne '0') {
    throw 'La base temporal ya existe o no se pudo comprobar; no se ejecutará ni sobrescribirá.'
}

$mainBefore = Get-PreverixSnapshot
$createdByThisRun = $false
$failure = $null
$cleanupFailure = $null

try {
    & $client --protocol=TCP -h 127.0.0.1 -u root -e "CREATE DATABASE $databaseName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    $createExitCode = $LASTEXITCODE
    if ($createExitCode -ne 0) {
        throw 'CREATE DATABASE no terminó correctamente; createdByThisRun no se activa.'
    }
    $createdByThisRun = $true

    & $client --protocol=TCP -h 127.0.0.1 -u root -D $databaseName -e "SOURCE $($root.Replace('\', '/'))/database/schema.sql"
    if ($LASTEXITCODE -ne 0) {
        throw 'Falló la importación temporal de schema.sql.'
    }

    & $client --protocol=TCP -h 127.0.0.1 -u root -D $databaseName -e "SOURCE $($root.Replace('\', '/'))/database/seed.sql"
    if ($LASTEXITCODE -ne 0) {
        throw 'Falló la importación temporal de seed.sql.'
    }

    $day4Migration = (Join-Path $root 'database\migrations\002_day4_ai_engine.sql').Replace('\', '/')
    & $client --protocol=TCP -h 127.0.0.1 -u root -D $databaseName -e "SOURCE $day4Migration"
    if ($LASTEXITCODE -ne 0) {
        throw 'Falló la migración temporal 002_day4_ai_engine.sql.'
    }

    $env:PREVERIX_TEST_DATABASE = $databaseName
    foreach ($testFile in @('p1_smoke.php', 'p2_smoke.php', 'p3_smoke.php', 'p4_smoke.php', 'day4_repository_smoke.php')) {
        & $php -d error_reporting=E_ALL (Join-Path $PSScriptRoot $testFile)
        if ($LASTEXITCODE -ne 0) {
            throw "Falló tests/$testFile en la base temporal."
        }
    }
} catch {
    $failure = $_.Exception.Message
} finally {
    Remove-Item Env:PREVERIX_TEST_DATABASE -ErrorAction SilentlyContinue
    if ($createdByThisRun) {
        & $client --protocol=TCP -h 127.0.0.1 -u root -e "DROP DATABASE IF EXISTS $databaseName"
        if ($LASTEXITCODE -ne 0) {
            $cleanupFailure = 'No se pudo eliminar la base temporal.'
        } else {
            $remaining = & $client --protocol=TCP -h 127.0.0.1 -u root --batch --skip-column-names -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$databaseName'"
            if ($LASTEXITCODE -ne 0 -or $remaining.Trim() -ne '0') {
                $cleanupFailure = 'La base temporal todavía existe.'
            }
        }
    }
}

$mainAfter = Get-PreverixSnapshot
if ($mainBefore -cne $mainAfter) {
    throw 'Cambió la organización, expediente o contenido de afirmaciones de la base principal.'
}
if ($cleanupFailure) {
    throw $cleanupFailure
}
if ($failure) {
    throw $failure
}

'PASS: CREATE DATABASE tuvo exit code 0 antes de activar createdByThisRun.'
'PASS: schema.sql, seed.sql y la migración Día 4 solo se aplicaron en la base temporal exacta.'
'PASS: regresiones P1/P2/P3 y V1/V4 se ejecutaron secuencialmente en la temporal.'
'PASS: base temporal eliminada y variable PREVERIX_TEST_DATABASE retirada.'
'PASS: snapshot de preverix idéntico antes y después.'