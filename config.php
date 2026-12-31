<?php
$tz = 'UTC';
require_once __DIR__ . '/initialize.php';
require_once __DIR__ . '/includes/security.php';

$tz = env_get('APP_TIMEZONE', 'UTC') ?: 'UTC';
@ini_set('date.timezone', $tz);
date_default_timezone_set($tz);

start_secure_session();

require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db->conn;

function redirect(string $url = ''): void
{
    $target = base_url . ltrim($url, '/');
    if (!headers_sent()) {
        header('Location: ' . $target);
        exit;
    }
    echo '<script>location.href=' . json_encode($target) . ';</script>';
    exit;
}

function validate_image(?string $file): string
{
    if (!empty($file)) {
        $ex = explode('?', $file, 2);
        $cleanPath = ltrim($ex[0], '/');
        $param = isset($ex[1]) ? '?' . $ex[1] : '';
        if ($cleanPath !== '' && is_file(base_app . $cleanPath)) {
            return base_url . $cleanPath . $param;
        }
    }
    return base_url . 'dist/img/no-image-available.png';
}

function isMobileDevice(): bool
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '') {
        return false;
    }
    $aMobileUA = [
        '/iphone/i',
        '/ipod/i',
        '/ipad/i',
        '/android/i',
        '/blackberry/i',
        '/webos/i',
    ];
    foreach ($aMobileUA as $pattern) {
        if (preg_match($pattern, $ua)) {
            return true;
        }
    }
    return false;
}
