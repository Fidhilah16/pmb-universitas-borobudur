<?php
$pageTitle = $pageTitle ?? 'Akun PMB | Universitas Borobudur';
$pageDescription = $pageDescription ?? 'Portal akun Penerimaan Mahasiswa Baru Universitas Borobudur.';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=3">
    <link rel="stylesheet" href="assets/css/auth-standalone.css?v=2">
</head>

<body class="auth-page-body">
    <div class="auth-page-shell">
        <header class="auth-topbar">
            <a class="auth-brand" href="index.php" aria-label="Universitas Borobudur - Portal PMB">
                <img class="auth-brand-logo" src="assets/images/unbor-mark.png" alt="Ikon Universitas Borobudur">
                <span class="auth-brand-copy"><strong>UNIVERSITAS BOROBUDUR</strong><small>PORTAL PMB</small></span></a>
            <a class="auth-back-link" href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
        </header>