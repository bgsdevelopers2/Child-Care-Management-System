<?php
/**
 * Environment loader for local .env and cloud runtime (Render) variables.
 * Never overwrites variables already provided by the process environment.
 */

if (!function_exists('load_env_file')) {
    function load_env_file(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            $len = strlen($val);
            if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
                $val = substr($val, 1, -1);
            } else {
                // Strip inline comments for unquoted values
                $hashPos = strpos($val, ' #');
                if ($hashPos !== false) {
                    $val = trim(substr($val, 0, $hashPos));
                }
            }

            // Do not overwrite existing environment variables (e.g. Render env vars)
            if (getenv($key) !== false || array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
                continue;
            }

            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
}

if (!function_exists('env_get')) {
    function env_get(string $key, ?string $default = null): ?string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

if (!function_exists('cf_env')) {
    /**
     * Resolve Cloudflare environment variable supporting both CF_* and CLOUDFLARE_* names.
     */
    function cf_env(string $suffix, string $default = ''): string
    {
        $candidates = [
            'CF_' . $suffix,
            'CLOUDFLARE_' . $suffix,
        ];
        foreach ($candidates as $name) {
            $val = env_get($name);
            if ($val !== null && $val !== '') {
                return $val;
            }
        }
        return $default;
    }
}

load_env_file(dirname(__DIR__) . '/.env');
