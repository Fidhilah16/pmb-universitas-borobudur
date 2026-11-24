<?php
require_once __DIR__ . '/../config/auth.php';
auth_require_login();
$pageTitle = 'Pengumuman | PMB Universitas Borobudur';
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= auth_escape($pageTitle) ?></title>
<link rel="stylesheet" href="../assets/css/auth-standalone.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"></head>
<body class="auth-page-body"><div class="auth-page-shell">
<header class="auth-topbar"><a class="auth-brand" href="./"><span class="auth-brand-icon"><i class="fa-solid fa-graduation-cap"></i></span><span><strong>UNIVERSITAS BOROBUDUR</strong><small>AREA PENDAFTAR</small></span></a><a class="auth-back-link" href="./">Dashboard</a></header>
<main style="width:min(900px,calc(100% - 32px));margin:50px auto;background:white;padding:32px;border-radius:18px">
<span class="auth-kicker">AREA PENDAFTAR</span><h1>Pengumuman</h1><p>Informasi hasil seleksi dan pengumuman PMB akan ditampilkan di halaman ini.</p><p><a href="./">Kembali ke dashboard</a></p></main>
<footer class="auth-page-footer">© <?= date('Y') ?> Universitas Borobudur</footer></div></body></html>