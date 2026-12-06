<?php
declare(strict_types=1);

final class TestDatabase
{
    public const TEMPORARY_NAME = 'preverix_p4_validation_20261206';

    public static function apply(array $config): array
    {
        $databaseName = getenv('PREVERIX_TEST_DATABASE');
        if ($databaseName === false) {
            return $config;
        }

        if ($databaseName !== self::TEMPORARY_NAME) {
            throw new RuntimeException('PREVERIX_TEST_DATABASE no coincide con la base temporal autorizada.');
        }

        $config['database']['name'] = $databaseName;

        return $config;
    }
}