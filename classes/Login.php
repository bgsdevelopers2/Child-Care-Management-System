<?php
require_once dirname(__DIR__) . '/config.php';

class Login extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function index(): string
    {
        http_response_code(403);
        return '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    public function login(): string
    {
        header('Content-Type: application/json; charset=utf-8');
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            return json_encode(['status' => 'incorrect']);
        }

        $user = $this->conn->fetchOne(
            'SELECT id, firstname, middlename, lastname, username, password, avatar, type, status FROM users WHERE username = ? LIMIT 1',
            [$username]
        );

        if (!$user || !password_verify($password, (string)$user['password'])) {
            return json_encode(['status' => 'incorrect']);
        }

        if ((int)$user['status'] !== 1) {
            return json_encode(['status' => 'notverified']);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        foreach ($user as $k => $v) {
            if ($k !== 'password') {
                $this->settings->set_userdata($k, $v);
            }
        }
        $this->settings->set_userdata('login_type', 1);

        $this->conn->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int)$user['id']]);

        return json_encode(['status' => 'success']);
    }

    public function logout(): void
    {
        $this->settings->sess_des();
        redirect('admin/login.php');
    }
}

$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
$auth = new Login();
switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'logout':
        $auth->logout();
        break;
    default:
        echo $auth->index();
        break;
}
