<?php
declare(strict_types=1);

if (!isset($_SESSION['user_id'])) {
    set_flash('info', 'Silakan masuk terlebih dahulu untuk mengakses panel admin.');
    header('Location: ' . url('login.php'));
    exit;
}

if (($_SESSION['role_name'] ?? '') !== 'admin') {
    http_response_code(403);
    set_flash('info', 'Anda tidak memiliki hak akses ke halaman Administrator.');
    header('Location: ' . url('mahasiswa/dashboard.php'));
    exit;
}