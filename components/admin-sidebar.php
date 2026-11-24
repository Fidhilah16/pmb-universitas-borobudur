<?php
$baseUrl = auth_project_base();
$activeMenu = $activeMenu ?? 'dashboard';

$adminMenus = [
    [
        'label' => 'Dashboard',
        'icon' => '⌂',
        'url' => $baseUrl . '/admin/',
        'key' => 'dashboard',
    ],
    [
        'label' => 'Data Pendaftar',
        'icon' => '♙',
        'url' => $baseUrl . '/admin/pendaftar/',
        'key' => 'pendaftar',
    ],
    [
        'label' => 'Verifikasi Dokumen',
        'icon' => '▤',
        'url' => $baseUrl . '/admin/dokumen/',
        'key' => 'dokumen',
    ],
    [
        'label' => 'Periode PMB',
        'icon' => '▦',
        'url' => $baseUrl . '/admin/periode/',
        'key' => 'periode',
    ],
    [
        'label' => 'Program Studi',
        'icon' => '⌘',
        'url' => $baseUrl . '/admin/program-studi/',
        'key' => 'program-studi',
    ],
    [
        'label' => 'Konten Website',
        'icon' => '▧',
        'url' => $baseUrl . '/admin/konten/',
        'key' => 'konten',
    ],
    [
        'label' => 'Pengguna',
        'icon' => '♧',
        'url' => $baseUrl . '/admin/pengguna/',
        'key' => 'pengguna',
    ],
    [
        'label' => 'Laporan',
        'icon' => '▥',
        'url' => $baseUrl . '/admin/laporan/',
        'key' => 'laporan',
    ],
];
?>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-brand">
        <div class="admin-brand-mark">UB</div>
        <div>
            <div class="admin-brand-name">UNIVERSITAS BOROBUDUR</div>
            <div class="admin-brand-subtitle">ADMINISTRATION PANEL</div>
        </div>
    </div>

    <div class="admin-profile">
        <div class="admin-avatar">
            <?= strtoupper(substr($_SESSION['user']['full_name'] ?? 'A', 0, 1)) ?>
        </div>
        <div class="admin-profile-info">
            <strong><?= auth_escape($_SESSION['user']['full_name'] ?? 'Akmal') ?></strong>
            <span>Administrator</span>
        </div>
        <span class="admin-online-dot"></span>
    </div>

    <div class="admin-nav-label">MENU UTAMA</div>

    <nav class="admin-nav">
        <?php foreach ($adminMenus as $menu): ?>
        <a href="<?= htmlspecialchars($menu['url'], ENT_QUOTES, 'UTF-8') ?>"
            class="admin-nav-link <?= $activeMenu === $menu['key'] ? 'active' : '' ?>">
            <span class="admin-nav-icon"><?= $menu['icon'] ?></span>
            <span><?= htmlspecialchars($menu['label'], ENT_QUOTES, 'UTF-8') ?></span>

            <?php if ($activeMenu === $menu['key']): ?>
            <span class="admin-nav-indicator"></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-bottom">
        <a href="<?= $baseUrl ?>/index.php" class="admin-bottom-link">
            <span>↗</span>
            Lihat Website
        </a>

        <a href="<?= $baseUrl ?>/logout.php" class="admin-bottom-link logout">
            <span>⇥</span>
            Keluar
        </a>

        <div class="admin-sidebar-footer">
            PMB UNIVERSITAS BOROBUDUR<br>
            <span>Administrator Panel</span>
        </div>
    </div>
</aside>