<?php
$publicPageDir = str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '/')
);

$publicBase = preg_match('~/pages$~', $publicPageDir)
    ? '..'
    : '.';

$activeMenu = $activeMenu ?? 'beranda';
?>

<aside id="sidebar" class="sidebar">

    <div class="sidebar-brand">

        <a href="<?= $publicBase ?>/index.php" class="brand-logo">
            <i class="fa-solid fa-graduation-cap"></i>
        </a>

        <div class="brand-text">
            <h2>UNIVERSITAS</h2>
            <h2>BOROBUDUR</h2>
            <span>PORTAL PMB</span>
        </div>

        <button type="button" id="close-sidebar" class="mobile-close" aria-label="Tutup menu">

            <i class="fa-solid fa-xmark"></i>

        </button>

    </div>

    <div class="sidebar-divider"></div>

    <nav class="sidebar-menu">

        <span class="menu-label">MENU UTAMA</span>

        <a href="<?= $publicBase ?>/index.php" class="menu-item <?= $activeMenu === 'beranda' ? 'active' : '' ?>">

            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>

        </a>

        <a href="<?= $publicBase ?>/pages/tentang.php"
            class="menu-item <?= $activeMenu === 'tentang' ? 'active' : '' ?>">

            <i class="fa-solid fa-building-columns"></i>
            <span>Tentang Kampus</span>

        </a>

        <a href="<?= $publicBase ?>/pages/fakultas.php"
            class="menu-item <?= $activeMenu === 'fakultas' ? 'active' : '' ?>">

            <i class="fa-solid fa-graduation-cap"></i>
            <span>Fakultas & Prodi</span>

        </a>

        <a href="<?= $publicBase ?>/pages/informasi.php"
            class="menu-item <?= $activeMenu === 'informasi' ? 'active' : '' ?>">

            <i class="fa-solid fa-calendar-days"></i>
            <span>Informasi PMB</span>

        </a>

        <a href="<?= $publicBase ?>/pages/berita.php" class="menu-item <?= $activeMenu === 'berita' ? 'active' : '' ?>">

            <i class="fa-regular fa-newspaper"></i>
            <span>Berita Kampus</span>

        </a>

        <div class="sidebar-divider"></div>

        <span class="menu-label">PENDAFTARAN</span>

        <?php if (!empty($_SESSION['user']['id'])): ?>

        <a href="<?= $publicBase ?>/mahasiswa/" class="menu-item">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard Pendaftar</span>
        </a>

        <?php else: ?>

        <a href="<?= $publicBase ?>/register.php" class="menu-item">
            <i class="fa-solid fa-user-plus"></i>
            <span>Buat Akun</span>
        </a>

        <a href="<?= $publicBase ?>/login.php" class="menu-item">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>Login Pendaftar</span>
        </a>

        <?php endif; ?>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-promo">

            <i class="fa-solid fa-star"></i>

            <h3>Mulai Masa Depanmu!</h3>

            <p>
                Jadilah bagian dari Universitas Borobudur.
            </p>

            <a href="<?= $publicBase ?>/register.php">
                Daftar Sekarang
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

        <div class="sidebar-copyright">
            &copy; <?= date('Y') ?> Universitas Borobudur
        </div>

    </div>

</aside>