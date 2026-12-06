<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/TestDatabase.php';
$config = TestDatabase::apply($config);

if (ExternalUrl::validate('https://www.example.org/evidence') !== 'https://www.example.org/evidence'
    || ExternalUrl::validate('javascript:alert(1)') !== null
    || ExternalUrl::validate('DEMO-FUENTE-001 | escenario sintético') !== null
    || ExternalUrl::validate('https://user:pass@example.org/') !== null) {
    throw new RuntimeException('La validación de enlaces P3 no acepta/rechaza los esquemas esperados.');
}

$pdo = Connection::create($config['database']);
$repository = new EvidenceDetailRepository($pdo);
$controller = new EvidenceDetailController($repository, $config['app']['base_path']);
$selectableRecords = $repository->selectableRecords();

$cargoEnglish = $repository->findRecord('cargo', 1);
if ($cargoEnglish === null
    || $cargoEnglish['idioma'] !== 'en'
    || $cargoEnglish['titulo_original'] !== 'DEMO-CARGO-001 | Procurement Manager'
    || $cargoEnglish['traduccion'] !== 'DEMO-TRAD-001 | Gerente de compras (simulado)') {
    throw new RuntimeException('V2: el título original y la traducción no se conservan por separado.');
}

$cargoAffirmations = $repository->affirmations('cargo', 1);
if ($cargoAffirmations === []
    || count(array_filter($cargoAffirmations, static fn (array $item): bool => $item['estado_evidencia'] === 'Confirmado por el cliente')) > 0
    || count(array_filter($cargoAffirmations, static fn (array $item): bool => $item['oficial_cliente'])) > 0) {
    throw new RuntimeException('La oficialidad de una fuente no debe convertir automáticamente una afirmación de cargo en confirmada.');
}

$cargoHistory = $repository->affirmations('cargo', 5);
$versionChain = array_values(array_filter(
    $cargoHistory,
    static fn (array $item): bool => $item['clave_logica'] === 'DEMO-CARGO-005-NIVEL'
));
$historical = array_values(array_filter($versionChain, static fn (array $item): bool => $item['version'] === 1));
$current = array_values(array_filter($versionChain, static fn (array $item): bool => $item['version'] === 2));
if (count($historical) !== 1 || !$historical[0]['es_historico']
    || count($current) !== 1 || $current[0]['es_historico']) {
    throw new RuntimeException('No se distinguen la versión histórica y la actual.');
}

$hasMissingDataDate = count(array_filter($cargoHistory, static fn (array $item): bool => $item['fecha_dato'] === null)) > 0;
if (!$hasMissingDataDate) {
    throw new RuntimeException('El caso de prueba no cubre una fecha del dato no disponible.');
}

$supplementarySources = $repository->complementarySources([8]);
if ($supplementarySources === []) {
    throw new RuntimeException('Las fuentes complementarias de la afirmación no se consultaron.');
}

$request = static function (array $query) use ($controller): array {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET = $query;
    http_response_code(200);
    ob_start();
    $controller->handle();

    return [http_response_code(), (string) ob_get_clean()];
};

[$selectorStatus, $selectorHtml] = $request(['page' => 'p3']);
if ($selectorStatus !== 200 || !str_contains($selectorHtml, 'Seleccionar registro')) {
    throw new RuntimeException('P3 no permite seleccionar un registro directamente.');
}

[$selectedInP3Status, $selectedInP3Html] = $request(['page' => 'p3', 'record' => 'cargo:1']);
if ($selectedInP3Status !== 200 || !str_contains($selectedInP3Html, 'Título original')) {
    throw new RuntimeException('El selector independiente de P3 no abre el registro elegido.');
}

[$v2Status, $v2Html] = $request(['page' => 'p3', 'record_type' => 'cargo', 'record_id' => '1']);
foreach ([$cargoEnglish['titulo_original'], $cargoEnglish['traduccion'], 'Título original', 'Idioma original', 'Traducción'] as $label) {
    if (!str_contains($v2Html, $label)) {
        throw new RuntimeException('V2: falta campo original/traducción: ' . $label);
    }
}
if ($v2Status !== 200 || !str_contains($v2Html, 'DEMO-FUENTE-001')) {
    throw new RuntimeException('No se mostró la fuente del cargo bilingüe.');
}
if (!str_contains($v2Html, 'Fecha de consulta')
    || !str_contains($v2Html, '06/12/2026')
    || !str_contains($v2Html, 'DEMO-PERSONA-001')
    || !str_contains($v2Html, 'Simulado')) {
    throw new RuntimeException('P3 omitió fecha de consulta o la identificación DEMO de una relación.');
}

[$supplementaryStatus, $supplementaryHtml] = $request(['page' => 'p3', 'record_type' => 'cargo', 'record_id' => '2']);
if ($supplementaryStatus !== 200
    || !str_contains($supplementaryHtml, 'Fuentes complementarias')
    || !str_contains($supplementaryHtml, 'DEMO-FUENTE-003')) {
    throw new RuntimeException('P3 no muestra una fuente complementaria registrada.');
}

[$historyStatus, $historyHtml] = $request(['page' => 'p3', 'record_type' => 'cargo', 'record_id' => '5']);
if ($historyStatus !== 200
    || !str_contains($historyHtml, 'Versión 1')
    || !str_contains($historyHtml, 'Versión 2')
    || !str_contains($historyHtml, 'Histórica')
    || !str_contains($historyHtml, 'Actual')
    || !str_contains($historyHtml, 'DEMO-FUENTE-002')
    || !str_contains($historyHtml, 'Fecha del dato no disponible')
    || str_contains($historyHtml, 'href="DEMO-FUENTE-002')) {
    throw new RuntimeException('P3 no distingue visualmente las versiones históricas y actuales.');
}

[$personStatus, $personHtml] = $request(['page' => 'p3', 'record_type' => 'persona', 'record_id' => '7']);
if ($personStatus !== 200
    || !str_contains($personHtml, 'DEMO-PERSONA-007')
    || !str_contains($personHtml, 'Sin cargo conocido')
    || !str_contains($personHtml, 'class="simulation-label">Simulado · DEMO-PERSONA-007</span>')) {
    throw new RuntimeException('P3 no representa correctamente la persona DEMO sin cargo conocido.');
}

[$missingStatus, $missingHtml] = $request(['page' => 'p3', 'record_type' => 'cargo', 'record_id' => '999999']);
if ($missingStatus !== 404 || !str_contains($missingHtml, 'No se encontró el registro solicitado.')) {
    throw new RuntimeException('P3 no gestiona un identificador inexistente.');
}

[$invalidStatus, $invalidHtml] = $request(['page' => 'p3', 'record_type' => 'organizacion', 'record_id' => '1']);
if ($invalidStatus !== 400 || !str_contains($invalidHtml, 'Selección inválida.')) {
    throw new RuntimeException('P3 no rechaza tipos de registro no permitidos.');
}

$cargoLink = array_filter(
    $selectableRecords,
    static fn (array $item): bool => $item['record_type'] === 'cargo' && $item['id'] === 1
);
if ($cargoLink === []) {
    throw new RuntimeException('No existe una opción válida de cargo para los enlaces P2→P3.');
}

echo "PASS V2: título original en inglés, idioma y traducción en campos distintos\n";
echo "PASS fuentes principales/complementarias, fechas y URLs HTTP(S) seguras\n";
echo "PASS historial: versión 1 histórica y versión 2 actual\n";
echo "PASS selector independiente, ID inexistente (404) y tipo inválido (400)\n";
echo "PASS estado de evidencia no se infiere de oficialidad de fuente\n";
echo "PASS URLs HTTPS seguras y rechazo de javascript, credenciales y referencias DEMO\n";