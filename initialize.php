<?php
require_once __DIR__ . '/includes/env.php';

if (!defined('base_app')) {
    define('base_app', str_replace('\\', '/', __DIR__) . '/');
}

if (!function_exists('detect_base_url')) {
    function detect_base_url(): string
    {
        $configured = env_get('APP_BASE_URL');
        if ($configured !== null && $configured !== '') {
            return rtrim($configured, '/') . '/';
        }

        if (PHP_SAPI === 'cli') {
            return 'http://localhost/';
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

        $scheme = $isHttps ? 'https' : 'http';
        $host = 'localhost';
        if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $host = trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
        } elseif (!empty($_SERVER['HTTP_HOST'])) {
            $host = (string)$_SERVER['HTTP_HOST'];
        }

        return "{$scheme}://{$host}/";
    }
}

if (!defined('base_url')) {
    define('base_url', detect_base_url());
}
