<?php
declare(strict_types=1);

// Ambil 1 periode aktif untuk badge informasi di topbar
$navActivePeriod = null;
try {
    $stmtNavPeriod = $pdo->query("
        SELECT period_name, academic_year
        FROM admission_periods
        WHERE status = 'open'
        ORDER BY registration_end ASC
        LIMIT 1
    ");
    $navActivePeriod = $stmtNavPeriod->fetch();
} catch (PDOException $e) {
    $navActivePeriod = null;
}

$isLoggedIn   = isset($_SESSION['user_id']);
$sessionRole  = $_SESSION['role_name'] ?? '';
$dashboardUrl = ($sessionRole === 'admin') ? url('admin/dashboard.php') : url('mahasiswa/dashboard.php');
?>
<!-- Top Bar -->
<div class="bg-[#172554] text-white text-xs py-2 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-4">
            <span class="inline-flex items-center gap-1.5 text-slate-200">
                <i class="fa-solid fa-location-dot text-[#F59E0B]"></i>
                <span class="truncate max-w-[240px] sm:max-w-none"><?= e(CAMPUS_ADDRESS) ?></span>
            </span>
            <span class="hidden md:inline-flex items-center gap-1.5 text-slate-200">
                <i class="fa-solid fa-phone text-[#F59E0B]"></i>
                <?= e(CAMPUS_PHONE) ?>
            </span>
        </div>
        <div>
            <?php if ($navActivePeriod): ?>
                <span class="inline-flex items-center gap-1.5 bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 px-2.5 py-0.5 rounded-full font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    Dibuka: <?= e($navActivePeriod['period_name']) ?> (<?= e($navActivePeriod['academic_year']) ?>)
                </span>
            <?php else: ?>
                <span class="text-slate-300">Portal Resmi Penerimaan Mahasiswa Baru</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main Navbar -->
<header id="main-navbar" class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-[#E2E8F0] transition-shadow duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between py-3.5">
            <!-- Brand -->
            <a href="<?= e(url('public/index.php')) ?>" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-[#1E3A8A] text-white flex items-center justify-center font-bold text-lg shadow-sm group-hover:bg-[#172554] transition-colors">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <span class="block text-base sm:text-lg font-bold text-[#1E3A8A] leading-tight"><?= e(APP_SHORT_NAME) ?></span>
                    <span class="block text-[11px] font-medium text-[#64748B] tracking-wide"><?= e(CAMPUS_NAME) ?></span>
                </div>
            </a>

            <!-- Desktop Menu -->
            <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-[#1E293B]">
                <a href="<?= e(url('public/index.php')) ?>"
                   class="hover:text-[#2563EB] transition-colors <?= is_active_route('/public/index.php') ? 'text-[#1E3A8A] font-semibold' : '' ?>">
                    Beranda
                </a>
                <a href="<?= e(url('public/profil.php')) ?>"
                   class="hover:text-[#2563EB] transition-colors <?= is_active_route('/public/profil.php') ? 'text-[#1E3A8A] font-semibold' : '' ?>">
                    Profil
                </a>
                <a href="<?= e(url('public/fakultas.php')) ?>"
                   class="hover:text-[#2563EB] transition-colors <?= is_active_route('/public/fakultas.php') ? 'text-[#1E3A8A] font-semibold' : '' ?>">
                    Fakultas
                </a>
                <a href="<?= e(url('public/program-studi.php')) ?>"
                   class="hover:text-[#2563EB] transition-colors <?= is_active_route('/public/program-studi.php') ? 'text-[#1E3A8A] font-semibold' : '' ?>">
                    Program Studi
                </a>
                <a href="<?= e(url('public/berita.php')) ?>"
                   class="hover:text-[#2563EB] transition-colors <?= is_active_route('/public/berita.php') ? 'text-[#1E3A8A] font-semibold' : '' ?>">
                    Berita & Info
                </a>
                <a href="<?= e(url('public/kontak.php')) ?>"
                   class="hover:text-[#2563EB] transition-colors <?= is_active_route('/public/kontak.php') ? 'text-[#1E3A8A] font-semibold' : '' ?>">
                    Kontak
                </a>
            </nav>

            <!-- Action Buttons Desktop -->
            <div class="hidden lg:flex items-center gap-3">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= e($dashboardUrl) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-all shadow-sm">
                        <i class="fa-solid fa-gauge-high"></i>
                        Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="px-4 py-2.5 rounded-lg text-sm font-semibold text-[#1E3A8A] border border-[#1E3A8A]/30 hover:bg-[#1E3A8A]/5 transition-colors">
                        Masuk
                    </a>
                    <a href="<?= e(url('register.php')) ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-all shadow-sm">
                        Daftar Sekarang
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Hamburger Button Mobile -->
            <button id="mobile-menu-btn" type="button" aria-label="Buka Menu Navigasi" aria-expanded="false"
                class="lg:hidden inline-flex items-center justify-center p-2.5 rounded-lg text-[#1E293B] hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                <i class="fa-solid fa-bars text-xl" id="mobile-menu-icon"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Dropdown -->
    <div id="mobile-menu" class="hidden lg:hidden bg-white border-t border-[#E2E8F0] px-4 pt-3 pb-5 space-y-1.5 shadow-lg">
        <a href="<?= e(url('public/index.php')) ?>" class="mobile-nav-link block px-3 py-2 rounded-lg text-sm font-medium text-[#1E293B] hover:bg-slate-50 hover:text-[#2563EB]">Beranda</a>
        <a href="<?= e(url('public/profil.php')) ?>" class="mobile-nav-link block px-3 py-2 rounded-lg text-sm font-medium text-[#1E293B] hover:bg-slate-50 hover:text-[#2563EB]">Profil Kampus</a>
        <a href="<?= e(url('public/fakultas.php')) ?>" class="mobile-nav-link block px-3 py-2 rounded-lg text-sm font-medium text-[#1E293B] hover:bg-slate-50 hover:text-[#2563EB]">Fakultas</a>
        <a href="<?= e(url('public/program-studi.php')) ?>" class="mobile-nav-link block px-3 py-2 rounded-lg text-sm font-medium text-[#1E293B] hover:bg-slate-50 hover:text-[#2563EB]">Program Studi</a>
        <a href="<?= e(url('public/berita.php')) ?>" class="mobile-nav-link block px-3 py-2 rounded-lg text-sm font-medium text-[#1E293B] hover:bg-slate-50 hover:text-[#2563EB]">Berita & Info</a>
        <a href="<?= e(url('public/kontak.php')) ?>" class="mobile-nav-link block px-3 py-2 rounded-lg text-sm font-medium text-[#1E293B] hover:bg-slate-50 hover:text-[#2563EB]">Kontak</a>
        <div class="pt-3 border-t border-[#E2E8F0] grid grid-cols-2 gap-2.5">
            <?php if ($isLoggedIn): ?>
                <a href="<?= e($dashboardUrl) ?>" class="col-span-2 text-center py-2.5 rounded-lg text-sm font-semibold bg-[#1E3A8A] text-white">
                    Ke Dashboard
                </a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>" class="text-center py-2.5 rounded-lg text-sm font-semibold text-[#1E3A8A] border border-[#1E3A8A]/30">
                    Masuk
                </a>
                <a href="<?= e(url('register.php')) ?>" class="text-center py-2.5 rounded-lg text-sm font-semibold bg-[#1E3A8A] text-white">
                    Daftar Akun
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>