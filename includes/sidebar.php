<?php
declare(strict_types=1);

$adminName    = $_SESSION['full_name'] ?? 'Administrator';
$adminEmail   = $_SESSION['email'] ?? 'admin@borobudur.ac.id';
$currentUri   = $_SERVER['REQUEST_URI'] ?? '';

$adminMenus = [
    [
        'group' => 'Utama',
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'url' => 'admin/dashboard.php', 'match' => '/admin/dashboard.php'],
        ],
    ],
    [
        'group' => 'Seleksi & Pendaftaran',
        'items' => [
            ['label' => 'Data Pendaftar', 'icon' => 'fa-users', 'url' => 'admin/pendaftar/index.php', 'match' => '/admin/pendaftar'],
            ['label' => 'Verifikasi Dokumen', 'icon' => 'fa-file-circle-check', 'url' => 'admin/dokumen/index.php', 'match' => '/admin/dokumen'],
            ['label' => 'Laporan & Rekap', 'icon' => 'fa-chart-column', 'url' => 'admin/laporan/index.php', 'match' => '/admin/laporan'],
        ],
    ],
    [
        'group' => 'Master Akademik',
        'items' => [
            ['label' => 'Periode & Gelombang', 'icon' => 'fa-calendar-days', 'url' => 'admin/periode/index.php', 'match' => '/admin/periode'],
            ['label' => 'Fakultas & Prodi', 'icon' => 'fa-building-columns', 'url' => 'admin/akademik/index.php', 'match' => '/admin/akademik'],
            ['label' => 'Jalur & Persyaratan', 'icon' => 'fa-list-check', 'url' => 'admin/pengaturan/index.php', 'match' => '/admin/pengaturan'],
        ],
    ],
    [
        'group' => 'Publikasi & Sistem',
        'items' => [
            ['label' => 'Konten & Info PMB', 'icon' => 'fa-newspaper', 'url' => 'admin/konten/index.php', 'match' => '/admin/konten'],
            ['label' => 'Slider & Mitra', 'icon' => 'fa-images', 'url' => 'admin/tampilan/index.php', 'match' => '/admin/tampilan'],
            ['label' => 'Manajemen Pengguna', 'icon' => 'fa-user-shield', 'url' => 'admin/pengguna/index.php', 'match' => '/admin/pengguna'],
        ],
    ],
];
?>
<div class="min-h-screen flex bg-[#F8FAFC] text-[#1E293B]">
    <!-- Overlay Mobile -->
    <div id="admin-sidebar-overlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden"></div>

    <!-- Sidebar -->
    <aside id="admin-sidebar"
            class="fixed lg:sticky top-0 left-0 z-50 w-64 h-screen bg-[#172554] text-slate-200 flex flex-col transition-transform duration-300 -translate-x-full lg:translate-x-0 shrink-0 overflow-hidden">        <!-- Brand -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-white/10">
            <a href="<?= e(url('admin/dashboard.php')) ?>" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#F59E0B] text-[#172554] flex items-center justify-center font-bold text-base">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <span class="block text-sm font-bold text-white leading-tight"><?= e(APP_SHORT_NAME) ?></span>
                    <span class="block text-[10px] text-amber-300 uppercase tracking-wider font-semibold">Admin Panel</span>
                </div>
            </a>
            <button type="button" id="admin-sidebar-close" class="lg:hidden text-slate-300 hover:text-white p-1.5">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Menu List -->
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5 text-xs sm:text-sm">
            <?php foreach ($adminMenus as $section): ?>
                <div>
                    <span class="block px-3 mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        <?= e($section['group']) ?>
                    </span>
                    <ul class="space-y-1">
                        <?php foreach ($section['items'] as $menu): ?>
                            <?php $active = str_contains($currentUri, $menu['match']); ?>
                            <li>
                                <a href="<?= e(url($menu['url'])) ?>"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors <?= $active ? 'bg-[#2563EB] text-white shadow-xs' : 'text-slate-300 hover:bg-white/10 hover:text-white' ?>">
                                    <i class="fa-solid <?= e($menu['icon']) ?> w-4 text-center <?= $active ? 'text-white' : 'text-slate-400' ?>"></i>
                                    <span><?= e($menu['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>

        <!-- Footer Sidebar -->
        <div class="p-4 border-t border-white/10 space-y-2 text-xs">
            <a href="<?= e(url('public/index.php')) ?>" target="_blank"
               class="flex items-center justify-center gap-2 w-full py-2 px-3 rounded-xl bg-white/10 hover:bg-white/15 text-slate-200 font-medium transition-colors">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                Lihat Portal Publik
            </a>
            <a href="<?= e(url('logout.php')) ?>"
               class="flex items-center justify-center gap-2 w-full py-2 px-3 rounded-xl bg-red-500/15 hover:bg-red-500/25 text-red-300 font-medium transition-colors">
                <i class="fa-solid fa-right-from-bracket text-[11px]"></i>
                Keluar Sistem
            </a>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar Admin -->
        <header class="h-16 bg-white border-b border-[#E2E8F0] px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button type="button" id="admin-sidebar-open"
                        class="lg:hidden p-2 rounded-lg text-[#1E293B] hover:bg-slate-100 focus:outline-none">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div>
                    <h1 class="text-sm sm:text-base font-bold text-[#1E3A8A] leading-tight">
                        <?= e($adminPageHeading ?? 'Panel Administrator') ?>
                    </h1>
                    <p class="text-[11px] text-[#64748B] hidden sm:block">
                        <?= e($adminPageSubheading ?? 'Sistem Informasi Penerimaan Mahasiswa Baru Universitas Borobudur') ?>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <span class="block text-xs font-semibold text-[#1E293B]"><?= e($adminName) ?></span>
                    <span class="block text-[11px] text-[#64748B]"><?= e($adminEmail) ?></span>
                </div>
                <div class="w-9 h-9 rounded-full bg-[#1E3A8A] text-white flex items-center justify-center font-bold text-xs uppercase">
                    <?= e(mb_substr($adminName, 0, 2)) ?>
                </div>
            </div>
        </header>

        <!-- Area Konten Utama -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6">