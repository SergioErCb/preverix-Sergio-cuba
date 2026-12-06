<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$expectedDatabase = 'preverix_p4_validation_20261206';
$testDatabase = getenv('PREVERIX_TEST_DATABASE');
if ($testDatabase !== $expectedDatabase) {
    throw new RuntimeException('PREVERIX_TEST_DATABASE debe ser exactamente la base temporal autorizada.');
}

$databaseSettings = $config['database'];
$databaseSettings['name'] = $testDatabase;
$pdo = Connection::create($databaseSettings);
$management = new AffirmationManagementRepository($pdo);
$details = new EvidenceDetailRepository($pdo);
$controller = new AffirmationController($management, $details, $config['app']['base_path']);
$p3Controller = new EvidenceDetailController($details, $config['app']['base_path']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION = [];

$countAssertions = static fn (): int => (int) $pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();
$initialCount = $countAssertions();

$requestP4 = static function (string $method, array $query = [], array $post = []) use ($controller): array {
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['HTTPS'] = 'off';
    $_GET = $query;
    $_POST = $post;
    http_response_code(200);
    ob_start();
    $controller->handle();

    return [http_response_code(), (string) ob_get_clean()];
};

$requestP3 = static function (array $query) use ($p3Controller): array {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET = $query;
    $_POST = [];
    http_response_code(200);
    ob_start();
    $p3Controller->handle();

    return [http_response_code(), (string) ob_get_clean()];
};

[$newFormStatus, $newFormHtml] = $requestP4('GET', ['page' => 'p4', 'mode' => 'new']);
if ($newFormStatus !== 200
    || !str_contains($newFormHtml, 'Fuente obligatoria')
    || !str_contains($newFormHtml, 'Sugerido por PREVERIX')
    || !str_contains($newFormHtml, 'histórico')
    || !preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $newFormHtml, $tokenMatch)) {
    throw new RuntimeException('No se pudo cargar el formulario P4 con CSRF/catálogos.');
}

$invalidNew = [
    'csrf_token' => $tokenMatch[1],
    'mode' => 'new',
    'record_selection' => 'cargo:1',
    'record_type' => '',
    'record_id' => '',
    'atributo' => 'P4-test-missing-source',
    'valor' => 'Valor sin fuente',
    'texto_literal' => 'Literal sin fuente',
    'fuente_id' => '',
    'estado_evidencia' => 'Sugerido por PREVERIX',
    'vigencia' => 'vigencia pendiente',
];
[$missingSourceStatus, $missingSourceHtml] = $requestP4('POST', ['page' => 'p4', 'mode' => 'new'], $invalidNew);
if ($missingSourceStatus !== 422 || !str_contains($missingSourceHtml, 'La fuente es obligatoria.')) {
    throw new RuntimeException('V1: P4 no rechazó la afirmación sin fuente.');
}
if ($countAssertions() !== $initialCount) {
    throw new RuntimeException('V1: el POST sin fuente modificó afirmaciones.');
}

$directInsertRejected = false;
try {
    $directInsert = $pdo->prepare(
        'INSERT INTO afirmacion
            (fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
             atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
         VALUES
            (NULL, NULL, :clave, :tipo, :sujeto, :atributo, :valor, :literal,
             :estado, :vigencia, 1, 0)'
    );
    $directInsert->execute([
        'clave' => 'p4-test-direct-without-source',
        'tipo' => 'cargo',
        'sujeto' => 1,
        'atributo' => 'P4-test-direct',
        'valor' => 'Directo sin fuente',
        'literal' => 'Literal directo sin fuente',
        'estado' => 'Pendiente o en conflicto',
        'vigencia' => 'vigencia pendiente',
    ]);
} catch (PDOException) {
    $directInsertRejected = true;
}
if (!$directInsertRejected || $countAssertions() !== $initialCount) {
    throw new RuntimeException('V1: MySQL no rechazó INSERT directo sin fuente.');
}

$officialSourceRejectedForDemo = false;
try {
    $management->registerNew(
        'cargo', 1, 'P4-test-demo-official', 'Valor simulado', 'Literal DEMO', 1,
        'Sugerido por PREVERIX', 'vigencia pendiente'
    );
} catch (DomainException $exception) {
    $officialSourceRejectedForDemo = str_contains($exception->getMessage(), 'Simulado debe usar una fuente DEMO');
}
if (!$officialSourceRejectedForDemo || $countAssertions() !== $initialCount) {
    throw new RuntimeException('Una fila DEMO pudo asociarse a una fuente oficial.');
}

[$newId] = [
    $management->registerNew(
        'cargo', 1, 'P4-test-new-claim', 'Valor nuevo de prueba', 'Literal de la fuente DEMO 001', 4,
        'Sugerido por PREVERIX', 'vigencia pendiente'
    ),
];
if ($newId < 1 || $countAssertions() !== $initialCount + 1) {
    throw new RuntimeException('P4 no registró una afirmación nueva con fuente DEMO válida.');
}

$oldAssertion = $management->findCurrent(7);
if ($oldAssertion === null || (int) $oldAssertion['version'] !== 1) {
    throw new RuntimeException('No se encontró la versión actual que se va a corregir.');
}
[$editFormStatus, $editFormHtml] = $requestP4('GET', ['page' => 'p4', 'mode' => 'correct', 'assertion_id' => '7']);
if ($editFormStatus !== 200
    || !str_contains($editFormHtml, 'Valor anterior · se conservará')
    || !str_contains($editFormHtml, $oldAssertion['valor'])
    || !str_contains($editFormHtml, 'La afirmación anterior permanecerá en el historial')) {
    throw new RuntimeException('P4 no muestra comparación/advertencia antes de corregir.');
}
if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $editFormHtml, $editTokenMatch)) {
    throw new RuntimeException('No se generó token CSRF para corregir.');
}

$correctionPost = [
    'csrf_token' => $editTokenMatch[1],
    'mode' => 'correct',
    'assertion_id' => '7',
    'expected_version' => '1',
    'valor' => 'DEMO-CARGO-001 | Procurement Manager (corrección de prueba)',
    'texto_literal' => 'DEMO-FUENTE-001 respalda esta corrección sintética.',
    'fuente_id' => '4',
    'estado_evidencia' => 'Validado por el usuario',
    'vigencia' => 'vigente con evidencia',
];
[$correctionStatus] = $requestP4('POST', ['page' => 'p4', 'mode' => 'correct', 'assertion_id' => '7'], $correctionPost);
if ($correctionStatus !== 303) {
    throw new RuntimeException('V4: P4 no completó la corrección mediante redirect 303.');
}

$oldAfter = $management->findCurrent(7);
$versions = $pdo->prepare(
    'SELECT id, version_previa_id, clave_logica, valor, estado_evidencia, vigencia, version, es_historico
     FROM afirmacion WHERE clave_logica = :clave ORDER BY version'
);
$versions->execute([$oldAssertion['clave_logica']]);
$chain = $versions->fetchAll();
if ($oldAfter !== null || count($chain) !== 2
    || (int) $chain[0]['id'] !== 7
    || $chain[0]['valor'] !== $oldAssertion['valor']
    || (int) $chain[0]['es_historico'] !== 1
    || $chain[0]['vigencia'] !== 'histórico'
    || (int) $chain[1]['version'] !== 2
    || (int) $chain[1]['version_previa_id'] !== 7
    || (int) $chain[1]['es_historico'] !== 0) {
    throw new RuntimeException('V4: no se conservó el valor anterior ni creó la nueva versión histórica/actual.');
}

$staleRejected = false;
try {
    $management->correctCurrent(7, 1, 'Valor obsoleto', 'Literal obsoleto', 4, 'Validado por el usuario', 'vigencia pendiente');
} catch (DomainException) {
    $staleRejected = true;
}
if (!$staleRejected || $countAssertions() !== $initialCount + 2) {
    throw new RuntimeException('Una corrección obsoleta creó una versión duplicada.');
}

$_SESSION['flash'] = 'Corrección guardada como nueva versión. El valor anterior permanece en el historial.';
[$p3Status, $p3Html] = $requestP3(['page' => 'p3', 'record_type' => 'cargo', 'record_id' => '1']);
if ($p3Status !== 200
    || !str_contains($p3Html, 'Corrección guardada como nueva versión.')
    || !str_contains($p3Html, $oldAssertion['valor'])
    || !str_contains($p3Html, 'Versión 2')
    || !str_contains($p3Html, 'Actual')) {
    throw new RuntimeException('P3 no muestra la corrección ni el historial actualizado.');
}

echo "PASS V1: P4 rechaza fuente vacía (422), no escribe; INSERT SQL directo falla por NOT NULL\n";
echo "PASS fuente DEMO: no puede asociarse a fuente oficial real\n";
echo "PASS registro nuevo P4 con fuente DEMO compatible\n";
echo "PASS V4: nueva versión transaccional, anterior histórica e inmutable\n";
echo "PASS concurrencia: intento obsoleto no duplica versión\n";
echo "PASS P3 muestra flash y cadena histórica actualizada\n";