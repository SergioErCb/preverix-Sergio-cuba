<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$expectedTestDatabase = 'preverix_p1_create_check_20261206';
$testDatabase = getenv('PREVERIX_TEST_DATABASE');
if ($testDatabase !== $expectedTestDatabase) {
    throw new RuntimeException('PREVERIX_TEST_DATABASE debe ser exactamente la base temporal autorizada.');
}

$databaseSettings = $config['database'];
$databaseSettings['name'] = $testDatabase;
$pdo = Connection::create($databaseSettings);
$organization = $pdo->prepare(
    'INSERT INTO organizacion (razon_social, pais) VALUES (:razon_social, :pais)'
);
$organization->execute([
    'razon_social' => 'Cliente de prueba P1',
    'pais' => 'Perú',
]);
$organizationId = (int) $pdo->lastInsertId();

$repository = new ExpedienteRepository($pdo);
$repository->save($organizationId, [
    'pais' => 'Perú',
    'sector' => 'Prueba',
    'oferta' => 'Oferta de prueba',
    'relacion_actual' => 'Relación de prueba',
    'areas_interes' => 'Área de prueba',
    'ruta' => 'R00',
    'objetivo' => 'Objetivo de prueba',
    'idiomas' => 'Español',
    'profundidad' => 'Estándar',
    'modo' => 'Desde cero',
    'formato' => 'PDF',
]);

$created = $repository->find();
if ($created === null
    || (int) $created['organizacion_id'] !== $organizationId
    || $created['objetivo'] !== 'Objetivo de prueba') {
    throw new RuntimeException('La rama de creación no persistió el expediente esperado.');
}

echo "PASS creación del primer expediente en base aislada\n";