<?php
if (!class_exists('DBConnection')) {
    require_once dirname(__DIR__) . '/config.php';
    require_once __DIR__ . '/DBConnection.php';
}

class SystemSettings extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_connection(): D1Client
    {
        return $this->conn;
    }

    public function load_system_info(): void
    {
        $qry = $this->conn->query('SELECT meta_field, meta_value FROM system_info ORDER BY id ASC');
        if ($qry === false) {
            return;
        }
        $_SESSION['system_info'] = [];
        while ($row = $qry->fetch_assoc()) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
    }

    public function update_system_info(): bool
    {
        $this->load_system_info();
        return true;
    }

    private function upsertMeta(string $field, string $value): bool
    {
        return $this->conn->execute(
            'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) '
            . 'ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
            [$field, $value]
        );
    }

    public function update_settings_info(): string
    {
        require_admin_json();

        $allowedFields = ['name', 'short_name', 'email', 'contact', 'address', 'from_time', 'to_time'];
        $warnings = [];

        foreach ($allowedFields as $field) {
            if (isset($_POST[$field])) {
                $val = trim((string)$_POST[$field]);
                if ($field === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    return json_encode(['status' => 'failed', 'msg' => 'Please enter a valid email address.']);
                }
                if (!$this->upsertMeta($field, $val)) {
                    return json_encode(['status' => 'failed', 'msg' => 'Failed to save setting: ' . $this->conn->error]);
                }
            }
        }

        if (isset($_POST['content']) && is_array($_POST['content'])) {
            $allowedContent = [
                'welcome' => 'welcome_content',
                'about_us' => 'about_us_content',
            ];
            foreach ($allowedContent as $key => $metaKey) {
                if (isset($_POST['content'][$key])) {
                    $cleanHtml = sanitize_rich_html((string)$_POST['content'][$key]);
                    $this->upsertMeta($metaKey, $cleanHtml);
                    @file_put_contents(base_app . $key . '.html', $cleanHtml);
                }
            }
        }

        $uploadDir = base_app . 'uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        if (isset($_FILES['img']) && ($_FILES['img']['tmp_name'] ?? '') !== '') {
            $check = validate_uploaded_image($_FILES['img']);
            if (!$check['ok']) {
                $warnings[] = 'Logo: ' . $check['error'];
            } else {
                $fname = 'uploads/logo-' . time() . '.png';
                $dirPath = base_app . $fname;
                if ($this->resizeAndSavePng($_FILES['img']['tmp_name'], $check['mime'], $dirPath, 200, 200, true)) {
                    $oldLogo = $this->info('logo');
                    $this->upsertMeta('logo', $fname);
                    if ($oldLogo && $oldLogo !== $fname && is_file(base_app . $oldLogo)) {
                        @unlink(base_app . $oldLogo);
                    }
                } else {
                    $warnings[] = 'Logo image processing failed.';
                }
            }
        }

        if (isset($_FILES['cover']) && ($_FILES['cover']['tmp_name'] ?? '') !== '') {
            $check = validate_uploaded_image($_FILES['cover']);
            if (!$check['ok']) {
                $warnings[] = 'Cover: ' . $check['error'];
            } else {
                $fname = 'uploads/cover-' . time() . '.png';
                $dirPath = base_app . $fname;
                if ($this->resizeAndSavePng($_FILES['cover']['tmp_name'], $check['mime'], $dirPath, 1280, 720, false)) {
                    $oldCover = $this->info('cover');
                    $this->upsertMeta('cover', $fname);
                    if ($oldCover && $oldCover !== $fname && is_file(base_app . $oldCover)) {
                        @unlink(base_app . $oldCover);
                    }
                } else {
                    $warnings[] = 'Cover image processing failed.';
                }
            }
        }

        $this->update_system_info();
        $msg = 'System Info Successfully Updated.';
        if (!empty($warnings)) {
            $msg .= ' Note: ' . implode(' ', $warnings);
        }
        $this->set_flashdata('success', $msg);

        return json_encode(['status' => 'success', 'msg' => $msg]);
    }

    private function resizeAndSavePng(string $tmpPath, string $mime, string $destPath, int $newWidth, int $newHeight, bool $preserveAlpha): bool
    {
        if (!function_exists('imagecreatetruecolor')) {
            return @move_uploaded_file($tmpPath, $destPath) || @copy($tmpPath, $destPath);
        }
        $size = @getimagesize($tmpPath);
        if ($size === false) {
            return false;
        }
        [$width, $height] = $size;
        $gdImg = ($mime === 'image/png') ? @imagecreatefrompng($tmpPath) : @imagecreatefromjpeg($tmpPath);
        if (!$gdImg) {
            return false;
        }

        $tImage = imagecreatetruecolor($newWidth, $newHeight);
        if ($preserveAlpha) {
            imagealphablending($tImage, false);
            imagesavealpha($tImage, true);
        }
        imagecopyresampled($tImage, $gdImg, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        if (is_file($destPath)) {
            @unlink($destPath);
        }
        $saved = imagepng($tImage, $destPath);
        imagedestroy($gdImg);
        imagedestroy($tImage);
        return (bool)$saved;
    }

    public function set_userdata(string $field = '', mixed $value = ''): void
    {
        if ($field !== '' && $value !== '' && $value !== null) {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata(string $field = ''): mixed
    {
        if ($field !== '') {
            return $_SESSION['userdata'][$field] ?? null;
        }
        return false;
    }

    public function set_flashdata(string $flash = '', string $value = ''): bool
    {
        if ($flash !== '' && $value !== '') {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata(string $flash = ''): bool
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata(string $flash = ''): mixed
    {
        if ($flash !== '' && isset($_SESSION['flashdata'][$flash])) {
            $tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $tmp;
        }
        return false;
    }

    public function sess_des(): bool
    {
        if (isset($_SESSION['userdata'])) {
            unset($_SESSION['userdata']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        return true;
    }

    public function info(string $field = ''): mixed
    {
        if ($field !== '') {
            return $_SESSION['system_info'][$field] ?? false;
        }
        return false;
    }

    public function set_info(string $field = '', mixed $value = ''): void
    {
        if ($field !== '' && $value !== '') {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
$_settings->load_system_info();

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'SystemSettings.php') {
    $action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
    if ($action === 'update_settings') {
        header('Content-Type: application/json; charset=utf-8');
        echo $_settings->update_settings_info();
        exit;
    }
}
