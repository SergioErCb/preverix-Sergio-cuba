<?php
declare(strict_types=1);

$configPath = getenv('PREVERIX_CONFIG') ?: __DIR__ . '/config.local.php';

if (!is_file($configPath) || !is_readable($configPath)) {
    throw new RuntimeException('Falta la configuración local de PREVERIX.');
}

$config = require $configPath;

if (!is_array($config) || !isset($config['database'], $config['app'])) {
    throw new RuntimeException('La configuración local de PREVERIX no es válida.');
}

return $config;