<?php
/**
 * Security utilities: secure proxy-aware session cookies, HTML escaping,
 * role-based authorization, strict route allowlists, and upload validation.
 */

if (!function_exists('is_https_request')) {
    function is_https_request(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        return false;
    }
}

if (!function_exists('start_secure_session')) {
    function start_secure_session(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = is_https_request();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('sanitize_rich_html')) {
    /**
     * Sanitizes Summernote rich-text HTML while preserving safe formatting tags.
     */
    function sanitize_rich_html(string $html): string
    {
        $clean = preg_replace('#<\s*(script|iframe|object|embed|form|meta|link|base)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html) ?? '';
        $clean = preg_replace('#<\s*(script|iframe|object|embed|form|meta|link|base)\b[^>]*/?>#is', '', $clean) ?? '';
        // Strip inline event handlers like onclick=..., onerror=...
        $clean = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? '';
        // Neutralize javascript: / vbscript: URLs
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript):[^"\']*\2/i', '$1=$2#$2', $clean) ?? '';
        return $clean;
    }
}

if (!function_exists('is_authenticated_staff_or_admin')) {
    function is_authenticated_staff_or_admin(): bool
    {
        return isset($_SESSION['userdata']['id'])
            && (int)$_SESSION['userdata']['id'] > 0
            && (int)($_SESSION['userdata']['login_type'] ?? 0) === 1
            && (int)($_SESSION['userdata']['status'] ?? 0) === 1;
    }
}

if (!function_exists('is_authenticated_admin')) {
    function is_authenticated_admin(): bool
    {
        return is_authenticated_staff_or_admin()
            && (int)($_SESSION['userdata']['type'] ?? 0) === 1;
    }
}

if (!function_exists('require_auth_json')) {
    function require_auth_json(): void
    {
        if (!is_authenticated_staff_or_admin()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'failed', 'msg' => 'Unauthorized. Please log in.']);
            exit;
        }
    }
}

if (!function_exists('require_admin_json')) {
    function require_admin_json(): void
    {
        require_auth_json();
        if (!is_authenticated_admin()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'failed', 'msg' => 'Forbidden. Administrator privileges required.']);
            exit;
        }
    }
}

if (!function_exists('require_auth_html')) {
    function require_auth_html(): void
    {
        if (!is_authenticated_staff_or_admin()) {
            http_response_code(401);
            echo '<div class="alert alert-danger">Unauthorized. Please log in.</div>';
            exit;
        }
    }
}

if (!function_exists('require_admin_html')) {
    function require_admin_html(): void
    {
        require_auth_html();
        if (!is_authenticated_admin()) {
            http_response_code(403);
            echo '<div class="alert alert-danger">Forbidden. Administrator access required.</div>';
            exit;
        }
    }
}

if (!function_exists('resolve_public_page')) {
    /**
     * Strict allowlist for public index.php?page= routing (prevents LFI).
     */
    function resolve_public_page(string $page): ?string
    {
        $routes = [
            'home' => 'home.php',
            'programs' => 'programs.php',
            'babysitters' => 'babysitters.php',
            'enrollment' => 'enrollment.php',
            'about' => 'about.php',
            'about_us' => 'about_us.php',
        ];
        return $routes[$page] ?? null;
    }
}

if (!function_exists('resolve_admin_page')) {
    /**
     * Strict allowlist for admin/index.php?page= routing with role enforcement.
     */
    function resolve_admin_page(string $page, int $userType): array
    {
        $staffAllowed = [
            'home' => 'home.php',
            'enrollment' => 'enrollment/index.php',
            'babysitters' => 'babysitters/index.php',
            'babysitters/manage_babysitter' => 'babysitters/manage_babysitter.php',
            'user' => 'user/index.php',
        ];
        $adminOnly = [
            'services' => 'services/index.php',
            'user/list' => 'user/list.php',
            'user/manage_user' => 'user/manage_user.php',
            'system_info' => 'system_info/index.php',
        ];

        if (isset($staffAllowed[$page])) {
            return ['allowed' => true, 'file' => $staffAllowed[$page], 'status' => 200];
        }
        if (isset($adminOnly[$page])) {
            if ($userType === 1) {
                return ['allowed' => true, 'file' => $adminOnly[$page], 'status' => 200];
            }
            return ['allowed' => false, 'file' => null, 'status' => 403];
        }
        return ['allowed' => false, 'file' => '404.html', 'status' => 404];
    }
}

if (!function_exists('validate_uploaded_image')) {
    /**
     * Validates an uploaded PNG/JPEG image file before GD re-encoding.
     *
     * @return array{ok: bool, mime?: string, error?: string}
     */
    function validate_uploaded_image(array $file, int $maxBytes = 5242880): array
    {
        if (!isset($file['tmp_name']) || $file['tmp_name'] === '') {
            return ['ok' => false, 'error' => 'No file uploaded.'];
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Image upload failed (code ' . (int)$file['error'] . ').'];
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Invalid upload source.'];
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            return ['ok' => false, 'error' => 'Image size must be under 5 MB.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : mime_content_type($file['tmp_name']);
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return ['ok' => false, 'error' => 'Invalid image type. Only PNG and JPEG are allowed.'];
        }

        $info = @getimagesize($file['tmp_name']);
        if ($info === false || ($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0) {
            return ['ok' => false, 'error' => 'Corrupted or invalid image file.'];
        }

        return ['ok' => true, 'mime' => $mime];
    }
}
