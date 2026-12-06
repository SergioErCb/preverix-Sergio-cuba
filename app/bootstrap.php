<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => $config['app']['base_path'] ?: '/',
    ]);
    session_start();
}

require_once __DIR__ . '/Support/Csrf.php';
require_once __DIR__ . '/Support/ExternalUrl.php';
require_once __DIR__ . '/Support/Html.php';
require_once __DIR__ . '/Database/Connection.php';
require_once __DIR__ . '/Repositories/ExpedienteRepository.php';
require_once __DIR__ . '/Repositories/DirectoryRepository.php';
require_once __DIR__ . '/Repositories/EvidenceDetailRepository.php';
require_once __DIR__ . '/Repositories/AffirmationManagementRepository.php';
require_once __DIR__ . '/Controllers/ExpedienteController.php';
require_once __DIR__ . '/Controllers/DirectoryController.php';
require_once __DIR__ . '/Controllers/EvidenceDetailController.php';
require_once __DIR__ . '/Controllers/AffirmationController.php';