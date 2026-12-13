<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

// Kosongkan semua data sesi
$_SESSION = [];

// Hapus cookie sesi di browser jika aktif
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

// Mulai sesi baru singkat khusus untuk flash message
session_start();
set_flash('info', 'Anda telah berhasil keluar dari sistem.');

header('Location: ' . url('login.php'));
exit;