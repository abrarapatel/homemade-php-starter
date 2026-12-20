<?php
// app/Core/Env.php

namespace App\Core;

class Env
{
    /** @var array<string, bool> */
    private static array $loadedPaths = [];

    /**
     * Load environment variables from a .env file once per request.
     */
    public static function loadOnce(string $path): void
    {
        $resolved = realpath($path) ?: $path;
        if (isset(self::$loadedPaths[$resolved])) {
            return;
        }
        self::$loadedPaths[$resolved] = true;

        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $rawLine) {
            $line = trim(rtrim($rawLine, "\r"));
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }

            if (strpos($line, 'export ') === 0) {
                $line = ltrim(substr($line, 7));
            }

            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $eqPos));
            if ($key === '') {
                continue;
            }

            $value = self::parseValue(trim(substr($line, $eqPos + 1)));

            // Respect real environment variables if already provided by the host.
            if (array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER) || getenv($key) !== false) {
                continue;
            }

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("$key=$value");
        }
    }

    /**
     * Read an environment variable with an optional fallback.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER)) {
            return (string) $_SERVER[$key];
        }
        $value = getenv($key);
        if ($value !== false) {
            return (string) $value;
        }
        return $default;
    }

    private static function parseValue(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        $first = $raw[0];
        $last = $raw[strlen($raw) - 1];

        if (strlen($raw) >= 2 && $first === '"' && $last === '"') {
            $inner = substr($raw, 1, -1);
            return str_replace(['\\n', '\\r', '\\t', '\\"', '\\\\'], ["\n", "\r", "\t", '"', '\\'], $inner);
        }

        if (strlen($raw) >= 2 && $first === "'" && $last === "'") {
            return substr($raw, 1, -1);
        }

        $commentPos = strpos($raw, ' #');
        if ($commentPos !== false) {
            $raw = rtrim(substr($raw, 0, $commentPos));
        }

        return $raw;
    }
}
