<?php
$headerScriptDir = str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$headerBase = preg_match('~/pages$~', $headerScriptDir) ? '..' : '.';
?>
<header class="top-header">
    <div class="header-left">
        <button type="button" id="open-sidebar" class="mobile-menu-btn" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="header-page-info">
            <span class="header-eyebrow">PORTAL PENERIMAAN MAHASISWA BARU</span>
            <h1><?= htmlspecialchars($headerTitle ?? 'Beranda', ENT_QUOTES, 'UTF-8') ?></h1>
        </div>
    </div>
    <div class="header-right">
        <?php if (!empty($_SESSION['user']['id'])): ?>
            <a href="<?= $headerBase ?>/mahasiswa/" class="header-register-btn">
                <i class="fa-solid fa-gauge-high"></i><span>Dashboard Pendaftar</span>
            </a>
        <?php else: ?>
            <a href="<?= $headerBase ?>/login.php" class="header-register-btn">
                <i class="fa-solid fa-right-to-bracket"></i><span>Login Pendaftar</span>
            </a>
            <a href="<?= $headerBase ?>/register.php" class="header-register-btn">
                <i class="fa-solid fa-user-plus"></i><span>Daftar Sekarang</span>
            </a>
        <?php endif; ?>
    </div>
</header>
