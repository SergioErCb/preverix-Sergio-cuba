<?php
declare(strict_types=1);

try {
    require dirname(__DIR__) . '/bootstrap.php';
    $pdo = Connection::create($config['database']);
    $page = $_GET['page'] ?? 'p1';

    if ($page === 'p2') {
        $repository = new DirectoryRepository($pdo);
        (new DirectoryController($repository, $config['app']['base_path']))->handle();
    } elseif ($page === 'p3') {
        $repository = new EvidenceDetailRepository($pdo);
        (new EvidenceDetailController($repository, $config['app']['base_path']))->handle();
    } elseif ($page === 'p4') {
        $repository = new AffirmationManagementRepository($pdo);
        $detailRepository = new EvidenceDetailRepository($pdo);
        (new AffirmationController($repository, $detailRepository, $config['app']['base_path']))->handle();
    } elseif ($page === 'extract') {
        $repository = new ExtractorRepository($pdo);
        $verifier = new AffirmationVerifier();
        $extractor = new GeminiExtractor($verifier);
        (new ExtractAffirmationsController(
            $pdo,
            $repository,
            $verifier,
            $extractor,
            $config['app']['base_path']
        ))->handle();
    } elseif ($page === 'p1') {
        $repository = new ExpedienteRepository($pdo);
        (new ExpedienteController($repository, $config['app']['base_path']))->handle();
    } else {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Pantalla no disponible.';
    }
} catch (Throwable $exception) {
    error_log('PREVERIX bootstrap: ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'PREVERIX no pudo iniciar. Verifica la configuración local y la conexión a MySQL.';
}