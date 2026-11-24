<?php
require_once __DIR__ . '/config/auth.php';
auth_require_login();
header('Location: mahasiswa/');
exit;
