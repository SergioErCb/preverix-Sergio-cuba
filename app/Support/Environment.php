<?php
declare(strict_types=1);

final class Environment
{
    public static function load(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('No se pudo leer el archivo de entorno.');
        }

        foreach ($lines as $line) {
            if (trim($line) === '' || preg_match('/^\s*#/', $line) === 1) {
                continue;
            }
            if (preg_match('/^\s*(?:export\s+)?([A-Z_][A-Z0-9_]*)\s*=\s*(.*)\s*$/', $line, $matches) !== 1) {
                continue;
            }

            $name = $matches[1];
            if (getenv($name) !== false) {
                continue;
            }

            $value = trim($matches[2]);
            if (strlen($value) >= 2
                && (($value[0] === '"' && $value[strlen($value) - 1] === '"')
                    || ($value[0] === "'" && $value[strlen($value) - 1] === "'"))) {
                $value = substr($value, 1, -1);
            } else {
                $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
            }

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}
