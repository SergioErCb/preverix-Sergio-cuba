<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/TestDatabase.php';
$config = TestDatabase::apply($config);

$pdo = Connection::create($config['database']);
$repository = new DirectoryRepository($pdo);
$options = $repository->filterOptions();
$counts = $repository->counts();
$allRecords = $repository->directory([
    'search' => '',
    'family' => '',
    'level' => '',
    'evidence' => '',
    'validity' => '',
]);

$expectedEvidence = [
    'Confirmado por el cliente',
    'Declarado por el profesional',
    'Corroborado por fuentes independientes',
    'Reportado por tercero',
    'Sugerido por PREVERIX',
    'Pendiente o en conflicto',
    'Validado por el usuario',
];
$expectedValidity = ['vigente con evidencia', 'vigencia pendiente', 'histórico'];

if ($options['evidence_states'] !== $expectedEvidence || $options['validity_states'] !== $expectedValidity) {
    throw new RuntimeException('Los catálogos de P2 no coinciden exactamente con el esquema.');
}
if ($counts !== ['cargo' => 10, 'persona' => 8] || count($allRecords) !== 18) {
    throw new RuntimeException('Los contadores dinámicos de P2 no coinciden con la base.');
}

$cargoWithoutHolder = array_filter(
    $allRecords,
    static fn (array $record): bool => $record['record_type'] === 'cargo' && $record['related_records'] === []
);
$personWithoutPosition = array_filter(
    $allRecords,
    static fn (array $record): bool => $record['record_type'] === 'persona' && $record['related_records'] === []
);
if ($cargoWithoutHolder === [] || $personWithoutPosition === []) {
    throw new RuntimeException('V3 requiere cargos sin titular y personas sin cargo visible.');
}

$familyFiltered = $repository->directory([
    'search' => '', 'family' => 'Compras de bienes', 'level' => '', 'evidence' => '', 'validity' => '',
]);
if ($familyFiltered === []
    || count(array_filter($familyFiltered, static fn (array $record): bool => !in_array('Compras de bienes', $record['families'], true))) > 0) {
    throw new RuntimeException('El filtro de familia no restringe correctamente los registros.');
}

$levelFiltered = $repository->directory([
    'search' => '', 'family' => '', 'level' => 'Profesional', 'evidence' => '', 'validity' => '',
]);
if ($levelFiltered === []
    || count(array_filter($levelFiltered, static fn (array $record): bool => !in_array('Profesional', $record['levels'], true))) > 0) {
    throw new RuntimeException('El filtro de nivel no restringe correctamente los registros.');
}

$suggested = $repository->directory([
    'search' => '', 'family' => '', 'level' => '',
    'evidence' => 'Sugerido por PREVERIX', 'validity' => '',
]);
if ($suggested === [] || count(array_filter($suggested, static fn (array $record): bool => !$record['simulated'])) > 0) {
    throw new RuntimeException('V5 debe separar sugerencias DEMO de hechos reales.');
}

$historic = $repository->directory([
    'search' => '', 'family' => '', 'level' => '', 'evidence' => '', 'validity' => 'histórico',
]);
if (!in_array(5, array_column($historic, 'id'), true)) {
    throw new RuntimeException('El filtro de vigencia histórica no encuentra la versión histórica.');
}

$search = $repository->directory([
    'search' => 'DEMO-PERSONA-007', 'family' => '', 'level' => '', 'evidence' => '', 'validity' => '',
]);
if (count($search) !== 1 || $search[0]['record_type'] !== 'persona' || $search[0]['related_records'] !== []) {
    throw new RuntimeException('La búsqueda por identificador/persona no funciona.');
}

$officialClient = $repository->officialClientEvidence();
if ($officialClient === null
    || (int) $officialClient['has_official_source'] !== 1
    || $officialClient['estado_evidencia'] !== 'Confirmado por el cliente') {
    throw new RuntimeException('V5 no encuentra evidencia institucional oficial separada del directorio.');
}

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['page' => 'p2'];
http_response_code(200);
ob_start();
(new DirectoryController($repository, $config['app']['base_path']))->handle();
$html = (string) ob_get_clean();

foreach (array_merge($expectedEvidence, $expectedValidity, ['Sin titular documentado', 'Sin cargo conocido', 'Limpiar filtros', 'Ver evidencia', 'Simulado']) as $visibleLabel) {
    if (!str_contains($html, $visibleLabel)) {
        throw new RuntimeException('La vista P2 no contiene el texto esperado: ' . $visibleLabel);
    }
}
if (!str_contains($html, 'Cargos y personas')
    || !str_contains($html, 'Confirmado por el cliente')
    || !str_contains($html, 'Sugerido por PREVERIX')
    || !str_contains($html, 'evidence-confirmed')
    || !str_contains($html, 'evidence-suggested')
    || !str_contains($html, 'simulation-label')) {
    throw new RuntimeException('La vista no distingue V5 o no presenta el directorio.');
}
if (!str_contains($html, 'page=p3&amp;record_type=cargo&amp;record_id=1')
    || !str_contains($html, 'page=p3&amp;record_type=persona&amp;record_id=1')) {
    throw new RuntimeException('P2 no enlaza cargos y personas seleccionados a P3.');
}

echo "PASS conteos: 10 cargos, 8 personas y 18 resultados\n";
echo "PASS filtros familia, nivel, estado, vigencia histórica y búsqueda preparada\n";
echo "PASS V3: cargo sin titular y persona sin cargo conocido\n";
echo "PASS V5: Confirmado oficial separado de sugerencias DEMO/Simulado\n";
echo "PASS catálogos exactos: 7 estados y 3 vigencias\n";