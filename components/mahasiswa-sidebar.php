<?php
$activeMenu = $activeMenu ?? 'dashboard';

$studentMenus = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-house',
        'url' => 'index.php'
    ],
    [
        'key' => 'biodata',
        'label' => 'Biodata',
        'icon' => 'fa-id-card',
        'url' => 'biodata.php'
    ],
    [
        'key' => 'pendaftaran',
        'label' => 'Pendaftaran',
        'icon' => 'fa-file-pen',
        'url' => 'pendaftaran.php'
    ],
    [
        'key' => 'dokumen',
        'label' => 'Dokumen Persyaratan',
        'icon' => 'fa-cloud-arrow-up',
        'url' => 'dokumen.php'
    ],
    [
        'key' => 'jadwal',
        'label' => 'Jadwal',
        'icon' => 'fa-calendar-days',
        'url' => 'jadwal.php'
    ],
    [
        'key' => 'pengumuman',
        'label' => 'Pengumuman',
        'icon' => 'fa-bullhorn',
        'url' => 'pengumuman.php'
    ],
    [
        'key' => 'profil',
        'label' => 'Profil Akun',
        'icon' => 'fa-user',
        'url' => 'profil.php'
    ],
];
?>

<aside class="student-sidebar" id="studentSidebar">

    <div class="student-sidebar-brand">
        <div class="student-brand-icon">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>

        <div>
            <strong>UNIVERSITAS</strong>
            <strong>BOROBUDUR</strong>
            <small>PORTAL PMB</small>
        </div>
    </div>

    <div class="student-sidebar-label">
        MENU PENDAFTAR
    </div>

    <nav class="student-navigation">

        <?php foreach ($studentMenus as $menu): ?>

        <a href="<?= htmlspecialchars($menu['url'], ENT_QUOTES, 'UTF-8') ?>"
            class="student-nav-link <?= $activeMenu === $menu['key'] ? 'active' : '' ?>">
            <i class="fa-solid <?= htmlspecialchars($menu['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>

            <span>
                <?= htmlspecialchars($menu['label'], ENT_QUOTES, 'UTF-8') ?>
            </span>
        </a>

        <?php endforeach; ?>

    </nav>

    <div class="student-sidebar-bottom">

        <a href="../index.php" class="student-nav-link">
            <i class="fa-solid fa-globe"></i>
            <span>Website Publik</span>
        </a>

        <a href="../logout.php" class="student-nav-link student-logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Keluar</span>
        </a>

    </div>

</aside>