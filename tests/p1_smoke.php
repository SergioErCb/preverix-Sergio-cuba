<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/TestDatabase.php';
$config = TestDatabase::apply($config);

$pdo = Connection::create($config['database']);
$repository = new ExpedienteRepository($pdo);
$controller = new ExpedienteController($repository, $config['app']['base_path']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$_SESSION = [];
$original = $repository->find();

if ($original === null) {
    throw new RuntimeException('No existe el expediente de prueba en MySQL.');
}

$request = static function (string $method, array $post = []) use ($controller): array {
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['HTTPS'] = 'off';
    $_POST = $post;
    http_response_code(200);
    ob_start();
    $controller->handle();

    return [http_response_code(), (string) ob_get_clean()];
};

[$getStatus, $getHtml] = $request('GET');
$tokenMatch = [];

if ($getStatus !== 200
    || !str_contains($getHtml, 'Minera Las Bambas S.A.')
    || !str_contains($getHtml, 'Perú')
    || !preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $getHtml, $tokenMatch)) {
    throw new RuntimeException('GET no mostró datos dinámicos del expediente o token CSRF.');
}

$invalidPost = [
    'csrf_token' => $tokenMatch[1],
    'organizacion_id' => '',
    'pais' => '',
    'sector' => 'Minería',
    'oferta' => '',
    'relacion_actual' => 'Relación de prueba',
    'areas_interes' => '<script>alert(1)</script>',
    'ruta' => 'R01',
    'objetivo' => '',
    'idiomas' => 'Español e inglés',
    'profundidad' => 'Estándar',
    'modo' => 'Desde cero',
    'formato' => 'PDF',
];
[$invalidStatus, $invalidHtml] = $request('POST', $invalidPost);

foreach (['El cliente es obligatorio.', 'País es obligatorio.', 'Oferta es obligatorio.', 'Objetivo es obligatorio.'] as $message) {
    if (!str_contains($invalidHtml, $message)) {
        throw new RuntimeException('No apareció la validación obligatoria: ' . $message);
    }
}

if ($invalidStatus !== 422
    || !str_contains($invalidHtml, '&lt;script&gt;alert(1)&lt;/script&gt;')
    || str_contains($invalidHtml, '<script>alert(1)</script>')) {
    throw new RuntimeException('POST inválido no devolvió 422 o no escapó HTML.');
}

$afterInvalid = $repository->find();
if ($afterInvalid['objetivo'] !== $original['objetivo']) {
    throw new RuntimeException('El POST inválido modificó el expediente.');
}

$validPost = [
    'csrf_token' => $tokenMatch[1],
    'organizacion_id' => (string) $original['organizacion_id'],
];
foreach (['pais', 'sector', 'oferta', 'relacion_actual', 'areas_interes', 'ruta', 'objetivo', 'idiomas', 'profundidad', 'modo', 'formato'] as $field) {
    $validPost[$field] = (string) $original[$field];
}
$editedObjective = $original['objetivo'] . ' [edición de prueba P1]';
$validPost['objetivo'] = $editedObjective;

[$validStatus] = $request('POST', $validPost);
if ($validStatus !== 303) {
    throw new RuntimeException('POST válido no guardó/actualizó el expediente.');
}
$editedRecord = $repository->find();
if ($editedRecord['objetivo'] !== $editedObjective) {
    throw new RuntimeException('El cambio válido no persistió en MySQL.');
}

[$confirmationStatus, $confirmationHtml] = $request('GET');
if ($confirmationStatus !== 200 || !str_contains($confirmationHtml, 'Ficha de expediente guardada correctamente.')) {
    throw new RuntimeException('No se mostró la confirmación después de guardar.');
}

$validPost['objetivo'] = $original['objetivo'];
[$restoreStatus] = $request('POST', $validPost);
if ($restoreStatus !== 303 || $repository->find()['objetivo'] !== $original['objetivo']) {
    throw new RuntimeException('No se pudo restaurar el objetivo original tras la prueba.');
}

[$csrfStatus, $csrfHtml] = $request('POST', ['csrf_token' => ['manipulado']]);
if ($csrfStatus !== 403 || !str_contains($csrfHtml, 'La sesión del formulario venció.')) {
    throw new RuntimeException('Un token CSRF manipulado no fue rechazado.');
}

echo "PASS GET y lectura dinámica desde MySQL\n";
echo "PASS rechazo 422 de cliente, país, oferta y objetivo vacíos\n";
echo "PASS escape HTML del contenido del usuario\n";
echo "PASS POST inválido no modifica la ficha\n";
echo "PASS actualización válida y mensaje de confirmación\n";
echo "PASS rechazo 403 de token CSRF manipulado\n";