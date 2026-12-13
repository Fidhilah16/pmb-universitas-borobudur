<?php
declare(strict_types=1);

// Lokasi file: includes/sidebar_mahasiswa.php
// Navigasi sidebar & topbar khusus Portal Calon Mahasiswa

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$mhsHeading    = $mhsHeading ?? 'Portal Calon Mahasiswa';
$mhsSubheading = $mhsSubheading ?? 'Lengkapi tahapan pendaftaran PMB Universitas Borobudur';

$mhsMenus = [
    [
        'label' => 'Dashboard PMB',
        'icon'  => 'fa-solid fa-house',
        'href'  => url('mahasiswa/dashboard.php'),
        'match' => '/mahasiswa/dashboard.php',
    ],
    [
        'label' => 'Biodata & Pendidikan',
        'icon'  => 'fa-solid fa-id-card',
        'href'  => url('mahasiswa/biodata.php'),
        'match' => '/mahasiswa/biodata.php',
    ],
    [
        'label' => 'Formulir & Pilihan Prodi',
        'icon'  => 'fa-solid fa-graduation-cap',
        'href'  => url('mahasiswa/pendaftaran.php'),
        'match' => '/mahasiswa/pendaftaran.php',
    ],
    [
        'label' => 'Unggah Berkas',
        'icon'  => 'fa-solid fa-cloud-arrow-up',
        'href'  => url('mahasiswa/dokumen.php'),
        'match' => '/mahasiswa/dokumen.php',
    ],
    [
        'label' => 'Hasil Seleksi & Kartu',
        'icon'  => 'fa-solid fa-award',
        'href'  => url('mahasiswa/pengumuman.php'),
        'match' => '/mahasiswa/pengumuman.php',
    ],
];
?>
<div class="min-h-screen flex bg-[#F8FAFC] text-[#1E293B]">
    <!-- Overlay Mobile -->
    <div id="mhs-sidebar-backdrop" onclick="toggleMhsSidebar()"
         class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden"></div>

    <!-- Sidebar Fixed 100vh -->
    <aside id="mhs-sidebar"
           class="fixed lg:sticky top-0 left-0 z-50 w-64 h-screen bg-[#1E3A8A] text-slate-100 flex flex-col transition-transform duration-300 -translate-x-full lg:translate-x-0 shrink-0 overflow-hidden">
        <!-- Brand -->
        <div class="px-5 py-5 border-b border-white/10 flex items-center justify-between shrink-0">
            <a href="<?= e(url('mahasiswa/dashboard.php')) ?>" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#F59E0B] text-[#172554] flex items-center justify-center font-bold text-lg shadow">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div>
                    <span class="block text-sm font-bold tracking-wide text-white leading-tight">PMB UNBOR</span>
                    <span class="block text-[10px] uppercase tracking-wider text-amber-300 font-semibold">Portal Pendaftar</span>
                </div>
            </a>
            <button type="button" onclick="toggleMhsSidebar()" class="lg:hidden text-slate-200 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Info Singkat Nomor Registrasi -->
        <?php if (!empty($currentApplicant['registration_number'])): ?>
            <div class="mx-3 mt-4 px-3.5 py-2.5 rounded-xl bg-[#172554]/70 border border-white/10 shrink-0">
                <span class="block text-[10px] uppercase tracking-wider text-blue-200">No. Registrasi Akun</span>
                <span class="block text-xs font-bold text-[#F59E0B] mt-0.5"><?= e($currentApplicant['registration_number']) ?></span>
            </div>
        <?php endif; ?>

        <!-- Menu -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
            <?php foreach ($mhsMenus as $item): ?>
                <?php $isActive = str_ends_with($currentPath, $item['match']); ?>
                <a href="<?= e($item['href']) ?>"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-medium transition-colors <?= $isActive ? 'bg-[#2563EB] text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white' ?>">
                    <i class="<?= e($item['icon']) ?> w-4 text-center"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Footer Sidebar -->
        <div class="p-3 border-t border-white/10 space-y-1.5 shrink-0">
            <a href="<?= e(url('index.php')) ?>"
               class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-medium text-blue-100 hover:bg-white/10 hover:text-white transition-colors">
                <i class="fa-solid fa-globe w-4 text-center"></i>
                <span>Beranda Utama</span>
            </a>
            <a href="<?= e(url('logout.php')) ?>"
               class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-medium text-red-200 hover:bg-red-500/20 hover:text-white transition-colors">
                <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                <span>Keluar Akun</span>
            </a>
        </div>
    </aside>

    <!-- Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-[#E2E8F0] px-4 sm:px-8 py-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleMhsSidebar()"
                        class="lg:hidden w-10 h-10 rounded-xl border border-[#E2E8F0] flex items-center justify-center text-[#1E293B] hover:bg-slate-50">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="text-base sm:text-xl font-bold text-[#1E3A8A] leading-tight"><?= e($mhsHeading) ?></h1>
                    <p class="text-xs text-[#64748B] hidden sm:block"><?= e($mhsSubheading) ?></p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-semibold text-[#1E293B]"><?= e($currentUserName) ?></p>
                    <p class="text-[11px] text-[#64748B]"><?= e($currentUserMail) ?></p>
                </div>
                <?php
                    $rawPhoto   = trim((string) ($currentApplicant['photo_path'] ?? ''));
                    $hasPhoto   = false;
                    $photoUrl   = '';
                    $firstInit  = mb_strtoupper(mb_substr(trim($currentUserName), 0, 1)) ?: 'M';

                    if ($rawPhoto !== '') {
                        if (preg_match('#^https?://#i', $rawPhoto)) {
                            $hasPhoto = true;
                            $photoUrl = $rawPhoto;
                        } else {
                            $localFile = dirname(__DIR__) . '/' . ltrim($rawPhoto, '/');
                            if (is_file($localFile)) {
                                $hasPhoto = true;
                                $photoUrl = asset_or_url($rawPhoto);
                            }
                        }
                    }
                ?>
                <?php if ($hasPhoto): ?>
                    <img src="<?= e($photoUrl) ?>" alt="<?= e($firstInit) ?>"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                         class="w-9 h-9 rounded-full object-cover border border-[#E2E8F0]">
                    <div style="display:none;" class="w-9 h-9 rounded-full bg-[#1E3A8A] text-white items-center justify-center text-sm font-bold shrink-0">
                        <?= e($firstInit) ?>
                    </div>
                <?php else: ?>
                    <div class="w-9 h-9 rounded-full bg-[#1E3A8A] text-white flex items-center justify-center text-sm font-bold shrink-0">
                        <?= e($firstInit) ?>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-8 space-y-6">
<script>
function toggleMhsSidebar() {
    var sb = document.getElementById('mhs-sidebar');
    var bd = document.getElementById('mhs-sidebar-backdrop');
    if (!sb || !bd) return;
    sb.classList.toggle('-translate-x-full');
    bd.classList.toggle('hidden');
}
</script>