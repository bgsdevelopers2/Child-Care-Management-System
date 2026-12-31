<?php
require_once dirname(__DIR__) . '/config.php';

class Users extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_users(): string
    {
        require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $currentUserId = (int)$this->settings->userdata('id');
        $isAdmin = is_authenticated_admin();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        if ($id === 0 || $id !== $currentUserId) {
            if (!$isAdmin) {
                http_response_code(403);
                return json_encode(['status' => 'failed', 'msg' => 'Forbidden. Administrator privileges required.']);
            }
        }

        $firstname = trim((string)($_POST['firstname'] ?? ''));
        $middlename = trim((string)($_POST['middlename'] ?? ''));
        $lastname = trim((string)($_POST['lastname'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($firstname === '' || $lastname === '' || $username === '') {
            return json_encode(['status' => 'failed', 'msg' => 'First name, last name, and username are required.']);
        }

        if ($id === 0 && $password === '') {
            return json_encode(['status' => 'failed', 'msg' => 'Password is required for new users.']);
        }

        if (isset($_POST['oldpassword']) && (string)$_POST['oldpassword'] !== '') {
            $existing = $this->conn->fetchOne('SELECT password FROM users WHERE id = ? LIMIT 1', [$id > 0 ? $id : $currentUserId]);
            if (!$existing || !password_verify((string)$_POST['oldpassword'], (string)$existing['password'])) {
                return json_encode(['status' => 'failed', 'msg' => 'Old password is incorrect.']);
            }
        }

        $dupQuery = $id > 0
            ? 'SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1'
            : 'SELECT id FROM users WHERE username = ? LIMIT 1';
        $dupParams = $id > 0 ? [$username, $id] : [$username];
        if ($this->conn->fetchOne($dupQuery, $dupParams)) {
            return json_encode(['status' => 'failed', 'msg' => 'Username already exists.']);
        }

        // Only admins can set/change user type and status
        $type = 2;
        if ($isAdmin && isset($_POST['type'])) {
            $type = in_array((int)$_POST['type'], [1, 2], true) ? (int)$_POST['type'] : 2;
        } elseif ($id > 0) {
            $curRow = $this->conn->fetchOne('SELECT type FROM users WHERE id = ? LIMIT 1', [$id]);
            $type = $curRow ? (int)$curRow['type'] : 2;
        }

        $status = 1;
        if ($isAdmin && isset($_POST['status'])) {
            $status = in_array((int)$_POST['status'], [0, 1], true) ? (int)$_POST['status'] : 1;
        } elseif ($id > 0) {
            $curRow = $this->conn->fetchOne('SELECT status FROM users WHERE id = ? LIMIT 1', [$id]);
            $status = $curRow ? (int)$curRow['status'] : 1;
        }

        $middlenameVal = $middlename !== '' ? $middlename : null;

        if ($id === 0) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ok = $this->conn->execute(
                "INSERT INTO users (firstname, middlename, lastname, username, password, type, status, date_added, date_updated) "
                . "VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                [$firstname, $middlenameVal, $lastname, $username, $hash, $type, $status]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to create user: ' . $this->conn->error]);
            }
            $id = (int)$this->conn->insert_id;
            $successMsg = 'User details successfully saved.';
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ok = $this->conn->execute(
                    "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, password = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                    [$firstname, $middlenameVal, $lastname, $username, $hash, $type, $status, $id]
                );
            } else {
                $ok = $this->conn->execute(
                    "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                    [$firstname, $middlenameVal, $lastname, $username, $type, $status, $id]
                );
            }
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to update user: ' . $this->conn->error]);
            }
            if ($id === $currentUserId) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                $this->settings->set_userdata('type', $type);
            }
            $successMsg = 'User details successfully updated.';
        }

        if (isset($_FILES['img']) && ($_FILES['img']['tmp_name'] ?? '') !== '') {
            $check = validate_uploaded_image($_FILES['img']);
            if (!$check['ok']) {
                $successMsg .= ' But image failed to upload: ' . $check['error'];
            } else {
                $uploadDir = base_app . 'uploads/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $fname = 'uploads/avatar-' . $id . '.png';
                $dirPath = base_app . $fname;
                if ($this->resizeAvatar($_FILES['img']['tmp_name'], $check['mime'], $dirPath)) {
                    $avatarValue = $fname . '?v=' . time();
                    $this->conn->execute('UPDATE users SET avatar = ? WHERE id = ?', [$avatarValue, $id]);
                    if ($id === $currentUserId) {
                        $this->settings->set_userdata('avatar', $avatarValue);
                    }
                } else {
                    $successMsg .= ' But image failed to process.';
                }
            }
        }

        $this->settings->set_flashdata('success', $successMsg);
        return json_encode(['status' => 'success', 'msg' => $successMsg, 'id' => $id]);
    }

    private function resizeAvatar(string $tmpPath, string $mime, string $destPath): bool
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
        $tImage = imagecreatetruecolor(200, 200);
        imagealphablending($tImage, false);
        imagesavealpha($tImage, true);
        imagecopyresampled($tImage, $gdImg, 0, 0, 0, 0, 200, 200, $width, $height);
        if (is_file($destPath)) {
            @unlink($destPath);
        }
        $saved = imagepng($tImage, $destPath);
        imagedestroy($gdImg);
        imagedestroy($tImage);
        return (bool)$saved;
    }

    public function delete_users(): string
    {
        require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id'] ?? 0);
        $currentUserId = (int)$this->settings->userdata('id');
        if ($id <= 1 || $id === $currentUserId) {
            return json_encode(['status' => 'failed', 'msg' => 'Cannot delete primary administrator or your own account.']);
        }

        $row = $this->conn->fetchOne('SELECT avatar FROM users WHERE id = ? LIMIT 1', [$id]);
        $ok = $this->conn->execute('DELETE FROM users WHERE id = ?', [$id]);
        if ($ok) {
            $avatar = explode('?', (string)($row['avatar'] ?? ''))[0];
            if ($avatar !== '' && is_file(base_app . $avatar)) {
                @unlink(base_app . $avatar);
            }
            $this->settings->set_flashdata('success', 'User details successfully deleted.');
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'msg' => 'Failed to delete user.']);
    }

    public function verify_user(): string
    {
        require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid user ID.']);
        }

        $ok = $this->conn->execute("UPDATE users SET status = 1, date_updated = datetime('now') WHERE id = ?", [$id]);
        if ($ok) {
            $this->settings->set_flashdata('success', 'User account has been verified.');
            return json_encode(['status' => 'success']);
        }
        return json_encode(['status' => 'failed', 'msg' => 'Failed to verify user.']);
    }
}

$users = new Users();
$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
switch ($action) {
    case 'save':
        echo $users->save_users();
        break;
    case 'delete':
        echo $users->delete_users();
        break;
    case 'verify_user':
        echo $users->verify_user();
        break;
    default:
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'failed', 'msg' => 'Invalid action.']);
        break;
}
