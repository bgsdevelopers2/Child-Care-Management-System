<?php
if (!defined('base_app')) {
    require_once dirname(__DIR__) . '/initialize.php';
}
require_once base_app . 'includes/D1Client.php';

class DBConnection
{
    public D1Client $conn;

    public function __construct()
    {
        $this->conn = new D1Client();
    }
}
