<?php
require_once dirname(__DIR__) . '/config.php';

class Master extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_service(): string
    {
        require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $name = trim((string)($_POST['name'] ?? ''));
        $rawDesc = (string)($_POST['description'] ?? '');
        $status = in_array((int)($_POST['status'] ?? 1), [0, 1], true) ? (int)$_POST['status'] : 1;

        if ($name === '' || trim(strip_tags($rawDesc)) === '') {
            return json_encode(['status' => 'failed', 'msg' => 'Service name and description are required.']);
        }

        $description = htmlentities(sanitize_rich_html($rawDesc), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $dupSql = $id > 0
            ? 'SELECT id FROM service_list WHERE name = ? AND id != ? LIMIT 1'
            : 'SELECT id FROM service_list WHERE name = ? LIMIT 1';
        $dupParams = $id > 0 ? [$name, $id] : [$name];

        if ($this->conn->fetchOne($dupSql, $dupParams)) {
            return json_encode(['status' => 'failed', 'msg' => 'Service Name Already Exists.']);
        }

        if ($id === 0) {
            $ok = $this->conn->execute(
                "INSERT INTO service_list (name, description, status, date_created, date_updated) VALUES (?, ?, ?, datetime('now'), datetime('now'))",
                [$name, $description, $status]
            );
            $msg = 'Service details successfully added.';
        } else {
            $ok = $this->conn->execute(
                "UPDATE service_list SET name = ?, description = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                [$name, $description, $status, $id]
            );
            $msg = 'Service details has been updated successfully.';
        }

        if (!$ok) {
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
        }

        $this->settings->set_flashdata('success', $msg);
        return json_encode(['status' => 'success', 'msg' => $msg]);
    }

    public function delete_service(): string
    {
        require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid service ID.']);
        }

        if ($this->conn->execute('DELETE FROM service_list WHERE id = ?', [$id])) {
            $this->settings->set_flashdata('success', 'Service has been deleted successfully.');
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'msg' => $this->conn->error]);
    }

    public function save_babysitter(): string
    {
        require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $firstname = trim((string)($_POST['firstname'] ?? ''));
        $middlename = trim((string)($_POST['middlename'] ?? ''));
        $lastname = trim((string)($_POST['lastname'] ?? ''));
        $gender = in_array((string)($_POST['gender'] ?? ''), ['Male', 'Female'], true) ? (string)$_POST['gender'] : '';
        $email = trim((string)($_POST['email'] ?? ''));
        $contact = trim((string)($_POST['contact'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $skills = trim((string)($_POST['skills'] ?? ''));
        $yearsExperience = (string)max(0, (int)($_POST['years_experience'] ?? 0));
        $achievement = trim((string)($_POST['achievement'] ?? ''));
        $other = trim((string)($_POST['other'] ?? ''));
        $status = in_array((int)($_POST['status'] ?? 1), [0, 1], true) ? (int)$_POST['status'] : 1;

        if ($firstname === '' || $lastname === '' || $gender === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $contact === '' || $address === '' || $skills === '') {
            return json_encode(['status' => 'failed', 'msg' => 'Please fill all required fields with a valid email address.']);
        }

        $dupSql = $id > 0
            ? "SELECT babysitter_id FROM babysitter_details WHERE meta_field = 'email' AND meta_value = ? AND babysitter_id != ? LIMIT 1"
            : "SELECT babysitter_id FROM babysitter_details WHERE meta_field = 'email' AND meta_value = ? LIMIT 1";
        $dupParams = $id > 0 ? [$email, $id] : [$email];

        if ($this->conn->fetchOne($dupSql, $dupParams)) {
            return json_encode(['status' => 'failed', 'msg' => "Babysitter's Email Already Exists."]);
        }

        $fullname = trim("{$lastname}, {$firstname} {$middlename}");

        if ($id === 0) {
            $prefix = 'BS-' . date('Ym');
            $seq = 1;
            while (true) {
                $candidate = $prefix . sprintf('%04d', $seq);
                if (!$this->conn->fetchOne('SELECT id FROM babysitter_list WHERE code = ? LIMIT 1', [$candidate])) {
                    break;
                }
                $seq++;
            }
            $ok = $this->conn->execute(
                "INSERT INTO babysitter_list (code, fullname, status, date_created, date_updated) VALUES (?, ?, ?, datetime('now'), datetime('now'))",
                [$candidate, $fullname, $status]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
            }
            $bsid = (int)$this->conn->insert_id;
            $msg = 'Babysitter details successfully added.';
        } else {
            $ok = $this->conn->execute(
                "UPDATE babysitter_list SET fullname = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                [$fullname, $status, $id]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
            }
            $bsid = $id;
            $msg = 'Babysitter details has been updated successfully.';
        }

        $metaFields = [
            'firstname' => $firstname,
            'middlename' => $middlename,
            'lastname' => $lastname,
            'gender' => $gender,
            'email' => $email,
            'contact' => $contact,
            'address' => $address,
            'skills' => $skills,
            'years_experience' => $yearsExperience,
            'achievement' => $achievement,
            'other' => $other,
        ];

        $batch = [
            ['sql' => 'DELETE FROM babysitter_details WHERE babysitter_id = ?', 'params' => [$bsid]],
        ];
        foreach ($metaFields as $k => $v) {
            $batch[] = [
                'sql' => 'INSERT INTO babysitter_details (babysitter_id, meta_field, meta_value) VALUES (?, ?, ?)',
                'params' => [$bsid, $k, $v],
            ];
        }

        if ($this->conn->batch($batch) === false) {
            if ($id === 0) {
                $this->conn->execute('DELETE FROM babysitter_list WHERE id = ?', [$bsid]);
            }
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred while saving details: ' . $this->conn->error]);
        }

        if (isset($_FILES['img']) && ($_FILES['img']['tmp_name'] ?? '') !== '') {
            $check = validate_uploaded_image($_FILES['img']);
            if (!$check['ok']) {
                $msg .= ' But Image failed to upload: ' . $check['error'];
            } else {
                $uploadDir = base_app . 'uploads/babysitters/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $destPath = $uploadDir . $bsid . '.png';
                if (!$this->saveSquarePng($_FILES['img']['tmp_name'], $check['mime'], $destPath, 200, 200)) {
                    $msg .= ' But Image failed to process.';
                }
            }
        }

        $this->settings->set_flashdata('success', $msg);
        return json_encode(['status' => 'success', 'msg' => $msg]);
    }

    private function saveSquarePng(string $tmpPath, string $mime, string $destPath, int $newWidth, int $newHeight): bool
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
        imagealphablending($tImage, false);
        imagesavealpha($tImage, true);
        imagecopyresampled($tImage, $gdImg, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        if (is_file($destPath)) {
            @unlink($destPath);
        }
        $saved = imagepng($tImage, $destPath);
        imagedestroy($gdImg);
        imagedestroy($tImage);
        return (bool)$saved;
    }

    public function delete_babysitter(): string
    {
        require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid babysitter ID.']);
        }

        $res = $this->conn->batch([
            ['sql' => 'DELETE FROM babysitter_details WHERE babysitter_id = ?', 'params' => [$id]],
            ['sql' => 'DELETE FROM babysitter_list WHERE id = ?', 'params' => [$id]],
        ]);

        if ($res !== false) {
            $imgPath = base_app . "uploads/babysitters/{$id}.png";
            if (is_file($imgPath)) {
                @unlink($imgPath);
            }
            $this->settings->set_flashdata('success', 'Babysitter has been deleted successfully.');
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'msg' => $this->conn->error]);
    }

    public function save_enrollment(): string
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            require_auth_json();
        }

        $childFirstname = trim((string)($_POST['child_firstname'] ?? ''));
        $childMiddlename = trim((string)($_POST['child_middlename'] ?? ''));
        $childLastname = trim((string)($_POST['child_lastname'] ?? ''));
        $gender = in_array((string)($_POST['gender'] ?? ''), ['Male', 'Female'], true) ? (string)$_POST['gender'] : '';
        $childDob = trim((string)($_POST['child_dob'] ?? ''));
        $parentFirstname = trim((string)($_POST['parent_firstname'] ?? ''));
        $parentMiddlename = trim((string)($_POST['parent_middlename'] ?? ''));
        $parentLastname = trim((string)($_POST['parent_lastname'] ?? ''));
        $parentContact = trim((string)($_POST['parent_contact'] ?? ''));
        $parentEmail = trim((string)($_POST['parent_email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));

        if ($childFirstname === '' || $childLastname === '' || $gender === '' || $childDob === '' || $parentFirstname === '' || $parentLastname === '' || $parentContact === '' || !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please complete all required child and parent/guardian fields with a valid email.']);
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $childDob)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please provide a valid child date of birth (YYYY-MM-DD).']);
        }

        $childFullname = trim("{$childLastname}, {$childFirstname} {$childMiddlename}");
        $parentFullname = trim("{$parentLastname}, {$parentFirstname} {$parentMiddlename}");

        if ($id === 0) {
            $alpha = range('A', 'Z');
            shuffle($alpha);
            $prefix = substr(implode('', $alpha), 0, 3) . '-' . date('Ym');
            $seq = 1;
            while (true) {
                $code = $prefix . sprintf('%04d', $seq);
                if (!$this->conn->fetchOne('SELECT id FROM enrollment_list WHERE code = ? LIMIT 1', [$code])) {
                    break;
                }
                $seq++;
            }

            $ok = $this->conn->execute(
                "INSERT INTO enrollment_list (code, child_fullname, parent_fullname, status, date_created, date_updated) VALUES (?, ?, ?, 0, datetime('now'), datetime('now'))",
                [$code, $childFullname, $parentFullname]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
            }
            $eid = (int)$this->conn->insert_id;
            $msg = 'Enrollment Details has successfully submitted. Your Enrollment Code is <b>' . e($code) . '</b>.';
        } else {
            $ok = $this->conn->execute(
                "UPDATE enrollment_list SET child_fullname = ?, parent_fullname = ?, date_updated = datetime('now') WHERE id = ?",
                [$childFullname, $parentFullname, $id]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
            }
            $eid = $id;
            $msg = 'Enrollment details has been updated successfully.';
        }

        $metaFields = [
            'child_firstname' => $childFirstname,
            'child_middlename' => $childMiddlename,
            'child_lastname' => $childLastname,
            'gender' => $gender,
            'child_dob' => $childDob,
            'parent_firstname' => $parentFirstname,
            'parent_middlename' => $parentMiddlename,
            'parent_lastname' => $parentLastname,
            'parent_contact' => $parentContact,
            'parent_email' => $parentEmail,
            'address' => $address,
            'child_fullname' => $childFullname,
            'parent_fullname' => $parentFullname,
        ];

        $batch = [
            ['sql' => 'DELETE FROM enrollment_details WHERE enrollment_id = ?', 'params' => [$eid]],
        ];
        foreach ($metaFields as $k => $v) {
            $batch[] = [
                'sql' => 'INSERT INTO enrollment_details (enrollment_id, meta_field, meta_value) VALUES (?, ?, ?)',
                'params' => [$eid, $k, $v],
            ];
        }

        if ($this->conn->batch($batch) === false) {
            if ($id === 0) {
                $this->conn->execute('DELETE FROM enrollment_list WHERE id = ?', [$eid]);
            }
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred while saving enrollment details.']);
        }

        if ($id > 0) {
            $this->settings->set_flashdata('success', $msg);
        } else {
            $this->settings->set_flashdata('pop_msg', $msg);
        }

        return json_encode(['status' => 'success', 'msg' => $msg, 'code' => $code ?? null]);
    }

    public function delete_enrollment(): string
    {
        require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid enrollment ID.']);
        }

        $res = $this->conn->batch([
            ['sql' => 'DELETE FROM enrollment_details WHERE enrollment_id = ?', 'params' => [$id]],
            ['sql' => 'DELETE FROM enrollment_list WHERE id = ?', 'params' => [$id]],
        ]);

        if ($res !== false) {
            $this->settings->set_flashdata('success', 'Enrollment has been deleted successfully.');
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'msg' => $this->conn->error]);
    }

    public function update_status(): string
    {
        require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = (int)($_POST['id'] ?? 0);
        $status = (int)($_POST['status'] ?? -1);
        if ($id <= 0 || !in_array($status, [0, 1], true)) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid enrollment ID or status.']);
        }

        $ok = $this->conn->execute(
            "UPDATE enrollment_list SET status = ?, date_updated = datetime('now') WHERE id = ?",
            [$status, $id]
        );
        if ($ok) {
            $msg = 'Enrollment Status has successfully updated.';
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        }

        return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
    }
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
switch ($action) {
    case 'save_service':
        echo $Master->save_service();
        break;
    case 'delete_service':
        echo $Master->delete_service();
        break;
    case 'save_babysitter':
        echo $Master->save_babysitter();
        break;
    case 'delete_babysitter':
        echo $Master->delete_babysitter();
        break;
    case 'save_enrollment':
        echo $Master->save_enrollment();
        break;
    case 'delete_enrollment':
        echo $Master->delete_enrollment();
        break;
    case 'update_status':
        echo $Master->update_status();
        break;
    default:
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'failed', 'msg' => 'Invalid action.']);
        break;
}
