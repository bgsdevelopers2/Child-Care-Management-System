<?php
if (!function_exists('is_authenticated_staff_or_admin')) {
    require_once dirname(__DIR__, 2) . '/config.php';
}

$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$isLoginPage = str_ends_with($scriptName, '/admin/login.php') || basename($scriptName) === 'login.php';
$isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

if (!is_authenticated_staff_or_admin() && !$isLoginPage) {
    if ($isAjax) {
        http_response_code(401);
        echo '<div class="alert alert-danger">Session expired. Please log in again.</div>';
        exit;
    }
    redirect('admin/login.php');
}

if (is_authenticated_staff_or_admin() && $isLoginPage) {
    redirect('admin/index.php');
}
