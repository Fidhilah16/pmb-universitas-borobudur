<?php
declare(strict_types=1);

// Lokasi file: pages/fakultas.php
require_once dirname(__DIR__) . '/config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Fakultas & Program Studi — ' . APP_NAME;

$faculties = [];
$programsByFaculty = [];
$totalPrograms = 0;

try {
    // Ambil daftar fakultas aktif
    $faculties = $pdo->query("
        SELECT id, faculty_code, faculty_name, description
        FROM faculties
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();

    // Ambil seluruh program studi aktif beserta jenjang pendidikannya
    $programs = $pdo->query("
        SELECT sp.id, sp.faculty_id, sp.program_code, sp.program_name, sp.accreditation, sp.description,
               el.level_code, el.level_name
        FROM study_programs sp
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        WHERE sp.is_active = 1
        ORDER BY el.id ASC, sp.program_name ASC
    ")->fetchAll();

    $totalPrograms = count($programs);

    foreach ($programs as $sp) {
        $fid = (int) $sp['faculty_id'];
        if (!isset($programsByFaculty[$fid])) {
            $programsByFaculty[$fid] = [];
        }
        $programsByFaculty[$fid][] = $sp;
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR pages/fakultas.php] ' . $e->getMessage());
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="min-h-screen flex flex-col bg-[#F8FAFC] text-[#1E293B]">
    <!-- Navbar Publik -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
            <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#1E3A8A] text-[#F59E0B] flex items-center justify-center font-bold text-lg shadow-sm">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <span class="block text-sm sm:text-base font-extrabold text-[#1E3A8A] leading-tight">PMB UNBOR</span>
                    <span class="block text-[11px] font-medium text-[#64748B]">Universitas Borobudur</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-[#1E293B]">
                <a href="<?= e(url('index.php')) ?>" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                <a href="<?= e(url('pages/fakultas.php')) ?>" class="text-[#1E3A8A] font-bold">Fakultas & Prodi</a>
                <a href="<?= e(url('index.php#jalur-seleksi')) ?>" class="hover:text-[#2563EB] transition-colors">Jalur Seleksi</a>
                <a href="<?= e(url('index.php#pengumuman')) ?>" class="hover:text-[#2563EB] transition-colors">Informasi PMB</a>
            </nav>

            <div class="flex items-center gap-2.5">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <?php $dashUrl = ($_SESSION['role_name'] ?? '') === 'admin' ? url('admin/dashboard.php') : url('mahasiswa/dashboard.php'); ?>
                    <a href="<?= e($dashUrl) ?>"
                       class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors">
                        <i class="fa-solid fa-gauge-high mr-1.5"></i> Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>"
                       class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#1E3A8A] hover:bg-blue-50 transition-colors">
                        Masuk
                    </a>
                    <a href="<?= e(url('register.php')) ?>"
                       class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-colors">
                        Daftar Sekarang
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Header -->
    <section class="bg-gradient-to-br from-[#172554] via-[#1E3A8A] to-[#2563EB] text-white py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-amber-300">
                <i class="fa-solid fa-building-columns"></i>
                <span><?= count($faculties) ?> Fakultas • <?= $totalPrograms ?> Program Studi Aktif</span>
            </div>
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight max-w-3xl">
                Fakultas & Program Studi Universitas Borobudur
            </h1>
            <p class="text-xs sm:text-base text-blue-100 max-w-2xl leading-relaxed">
                Temukan jenjang pendidikan Diploma (D3), Sarjana (S1), Magister (S2), hingga Doktor (S3) yang terakreditasi dan sesuai dengan minat karier masa depan Anda.
            </p>
        </div>
    </section>

    <!-- Filter Cepat Fakultas & Pencarian -->
    <section class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 -mt-6 relative z-10">
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E2E8F0] shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2" id="faculty-filter-tabs">
                <button type="button" data-filter="all" onclick="filterFaculty('all', this)"
                        class="filter-tab px-3.5 py-2 rounded-xl text-xs font-bold bg-[#1E3A8A] text-white cursor-pointer transition-colors">
                    Semua Fakultas
                </button>
                <?php foreach ($faculties as $fac): ?>
                    <button type="button" data-filter="fac-<?= (int) $fac['id'] ?>" onclick="filterFaculty('fac-<?= (int) $fac['id'] ?>', this)"
                            class="filter-tab px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A] cursor-pointer transition-colors">
                        <?= e($fac['faculty_code'] ?: $fac['faculty_name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="relative w-full md:w-72">
                <i class="fa-solid fa-magnifying-glass text-xs text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="search-prodi" oninput="searchProgram(this.value)"
                       placeholder="Cari nama program studi..."
                       class="w-full pl-9 pr-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
            </div>
        </div>
    </section>

    <!-- Daftar Fakultas & Program Studi -->
    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
        <?php if (!empty($faculties)): ?>
            <?php foreach ($faculties as $fac): ?>
                <?php
                    $fid = (int) $fac['id'];
                    $prodiList = $programsByFaculty[$fid] ?? [];
                ?>
                <div class="faculty-card bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden" data-faculty="fac-<?= $fid ?>">
                    <!-- Header Fakultas -->
                    <div class="p-6 sm:px-8 bg-[#F8FAFC] border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5">
                                <?php if (!empty($fac['faculty_code'])): ?>
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-[#1E3A8A] text-white">
                                        <?= e($fac['faculty_code']) ?>
                                    </span>
                                <?php endif; ?>
                                <h2 class="text-lg sm:text-xl font-bold text-[#1E3A8A]">
                                    <?= e($fac['faculty_name']) ?>
                                </h2>
                            </div>
                            <?php if (!empty($fac['description'])): ?>
                                <p class="text-xs sm:text-sm text-[#64748B] max-w-3xl">
                                    <?= e($fac['description']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-blue-50 text-[#2563EB] shrink-0 self-start sm:self-center">
                            <i class="fa-solid fa-layer-group"></i> <?= count($prodiList) ?> Program Studi
                        </span>
                    </div>

                    <!-- Grid Program Studi -->
                    <div class="p-6 sm:p-8">
                        <?php if (!empty($prodiList)): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php foreach ($prodiList as $sp): ?>
                                    <div class="prodi-item p-5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] hover:border-[#2563EB] transition-colors flex flex-col justify-between gap-4"
                                         data-name="<?= e(strtolower($sp['program_name'] . ' ' . $sp['level_code'] . ' ' . $fac['faculty_name'])) ?>">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="px-2.5 py-0.5 rounded-md text-xs font-extrabold bg-blue-100 text-[#1E3A8A]">
                                                    <?= e($sp['level_code']) ?> — <?= e($sp['level_name']) ?>
                                                </span>
                                                <?php if (!empty($sp['accreditation'])): ?>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-[#16A34A]">
                                                        Akreditasi: <?= e($sp['accreditation']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <h3 class="text-base font-bold text-[#1E293B]">
                                                <?= e($sp['program_name']) ?>
                                            </h3>

                                            <?php if (!empty($sp['description'])): ?>
                                                <p class="text-xs text-[#64748B] line-clamp-2">
                                                    <?= e($sp['description']) ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="pt-3 border-t border-[#E2E8F0] flex items-center justify-between">
                                            <span class="text-[11px] font-medium text-[#64748B]">
                                                Kode: <?= e($sp['program_code'] ?: '-') ?>
                                            </span>
                                            <a href="<?= e(url('register.php')) ?>"
                                               class="inline-flex items-center gap-1 text-xs font-bold text-[#2563EB] hover:text-[#1E3A8A]">
                                                Daftar Prodi Ini <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs sm:text-sm text-[#64748B] italic">
                                Belum ada program studi aktif yang terdaftar pada fakultas ini.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="bg-white rounded-2xl p-10 border border-[#E2E8F0] text-center space-y-2">
                <h2 class="text-base font-bold text-[#1E3A8A]">Data Fakultas Belum Tersedia</h2>
                <p class="text-xs sm:text-sm text-[#64748B]">Silakan hubungi panitia PMB atau kembali ke halaman beranda.</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer Publik -->
    <footer class="bg-[#172554] text-slate-300 py-8 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <p>&copy; <?= date('Y') ?> <?= e(CAMPUS_NAME) ?> — Panitia Penerimaan Mahasiswa Baru.</p>
            <div class="flex items-center gap-4">
                <a href="<?= e(url('index.php')) ?>" class="hover:text-white">Beranda</a>
                <a href="<?= e(url('register.php')) ?>" class="hover:text-white">Pendaftaran Online</a>
                <a href="<?= e(url('login.php')) ?>" class="hover:text-white">Portal Login</a>
            </div>
        </div>
    </footer>
</div>

<script>
function filterFaculty(facKey, btnEl) {
    document.querySelectorAll('.filter-tab').forEach(function (btn) {
        btn.classList.remove('bg-[#1E3A8A]', 'text-white', 'font-bold');
        btn.classList.add('bg-[#F8FAFC]', 'text-[#64748B]', 'border', 'border-[#E2E8F0]', 'font-semibold');
    });
    if (btnEl) {
        btnEl.classList.remove('bg-[#F8FAFC]', 'text-[#64748B]', 'border', 'border-[#E2E8F0]', 'font-semibold');
        btnEl.classList.add('bg-[#1E3A8A]', 'text-white', 'font-bold');
    }

    document.querySelectorAll('.faculty-card').forEach(function (card) {
        if (facKey === 'all' || card.getAttribute('data-faculty') === facKey) {
            card.classList.remove('hidden');
        } else {
            card.classList.add('hidden');
        }
    });
}

function searchProgram(keyword) {
    var kw = (keyword || '').toLowerCase().trim();
    document.querySelectorAll('.faculty-card').forEach(function (card) {
        var visibleCount = 0;
        card.querySelectorAll('.prodi-item').forEach(function (item) {
            var text = item.getAttribute('data-name') || '';
            if (kw === '' || text.indexOf(kw) !== -1) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        if (kw !== '' && visibleCount === 0) {
            card.classList.add('hidden');
        } else if (kw === '') {
            card.classList.remove('hidden');
        }
    });
}
</script>

</body>
</html>