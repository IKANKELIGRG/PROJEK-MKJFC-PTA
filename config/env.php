<?php

declare(strict_types=1);

/**
 * Load a .env file into the process environment.
 * Real environment variables always win.
 *
 * @return array<string, string> Parsed values, also available through env().
 */
function loadEnvFile(string $path = __DIR__ . '/.env'): array
{
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }

    $values = [];
    $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];

    foreach ($lines as $raw) {
        $line = trim($raw);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        // Allow shell-style `export KEY=value`.
        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }

        $eq = strpos($line, '=');
        if ($eq === false) {
            continue;
        }

        $key = trim(substr($line, 0, $eq));
        $value = trim(substr($line, $eq + 1));

        if ($key === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
            continue;
        }

        // Strip matching quotes, and unescape double-quoted values.
        $length = strlen($value);
        if ($length >= 2) {
            $first = $value[0];
            $last = $value[$length - 1];

            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);

                if ($first === '"') {
                    // Order matters: escaped backslash first, then the others.
                    $value = str_replace(
                        ['\\\\', '\\n', '\\r', '\\"'],
                        ["\x00", "\n", "\r", '"'],
                        $value
                    );
                    $value = str_replace("\x00", '\\', $value);
                }
            }
        }

        $values[$key] = $value;

        // Only fill in missing values. The platform's runtime env wins.
        $existing = $_ENV[$key] ?? getenv($key);
        if ($existing === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }

    return $values;
}

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null) ? $default : (string) $value;
}

function envRequired(string $key): string
{
    $value = env($key);
    if ($value === null || $value === '') {
        throw new RuntimeException("Missing required environment variable: {$key}");
    }
    return $value;
}

function envInt(string $key, int $default): int
{
    $value = env($key);
    return ($value === null || $value === '') ? $default : (int) $value;
}

function envBool(string $key, bool $default = false): bool
{
    $value = env($key);
    if ($value === null || $value === '') {
        return $default;
    }
    $parsed = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
    return $parsed ?? $default;
}