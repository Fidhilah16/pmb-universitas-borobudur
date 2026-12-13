<?php
declare(strict_types=1);

// Lokasi file: public/program-studi.php
require_once __DIR__ . '/../config/config.php';

$pageTitle       = 'Fakultas & Program Studi — ' . APP_NAME;
$pageDescription = 'Daftar lengkap fakultas, jenjang pendidikan (D3, S1, S2, S3), serta status akreditasi program studi di Universitas Borobudur.';

$faculties         = [];
$programsByFaculty = [];
$educationLevels   = [];
$totalPrograms     = 0;

try {
    // 1. Ambil daftar jenjang pendidikan aktif
    $educationLevels = $pdo->query("
        SELECT id, level_code, level_name
        FROM education_levels
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();

    // 2. Ambil daftar fakultas aktif
    $faculties = $pdo->query("
        SELECT id, faculty_code, faculty_name, description
        FROM faculties
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();

    // 3. Ambil seluruh program studi aktif beserta jenjang pendidikannya
    $programs = $pdo->query("
        SELECT sp.id, sp.faculty_id, sp.education_level_id, sp.program_code, sp.program_name, sp.accreditation, sp.description,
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
    error_log('[PMB-UNBOR public/program-studi.php] ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="flex-1 bg-[#F8FAFC] text-[#1E293B]">
    <!-- Hero Header -->
    <section class="bg-gradient-to-br from-[#172554] via-[#1E3A8A] to-[#2563EB] text-white py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-[#F59E0B]">
                <i class="fa-solid fa-building-columns"></i>
                <span><?= count($faculties) ?> Fakultas • <?= $totalPrograms ?> Program Studi Aktif</span>
            </div>
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight max-w-3xl">
                Fakultas & Program Studi <?= e(CAMPUS_NAME) ?>
            </h1>
            <p class="text-xs sm:text-base text-blue-100 max-w-2xl leading-relaxed">
                Temukan jenjang pendidikan Diploma, Sarjana, Magister, hingga Doktor yang terakreditasi dan relevan dengan kebutuhan karier masa depan Anda.
            </p>
        </div>
    </section>

    <!-- Panel Filter Fakultas, Jenjang & Pencarian -->
    <section class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 -mt-6 relative z-10">
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E2E8F0] shadow-sm space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <!-- Filter Tab Fakultas -->
                <div class="flex flex-wrap items-center gap-2" id="faculty-filter-tabs">
                    <button type="button" data-filter="all" onclick="setFacultyFilter('all', this)"
                            class="filter-tab px-3.5 py-2 rounded-xl text-xs font-bold bg-[#1E3A8A] text-white cursor-pointer transition-colors">
                        Semua Fakultas
                    </button>
                    <?php foreach ($faculties as $fac): ?>
                        <button type="button" data-filter="fac-<?= (int) $fac['id'] ?>" onclick="setFacultyFilter('fac-<?= (int) $fac['id'] ?>', this)"
                                class="filter-tab px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A] cursor-pointer transition-colors">
                            <?= e($fac['faculty_code'] ?: $fac['faculty_name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Filter Jenjang & Pencarian -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                    <select id="filter-level" onchange="applyAllFilters()"
                            class="px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                        <option value="all">Semua Jenjang</option>
                        <?php foreach ($educationLevels as $lvl): ?>
                            <option value="<?= e(strtolower((string) $lvl['level_code'])) ?>">
                                <?= e($lvl['level_code']) ?> — <?= e($lvl['level_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="relative w-full sm:w-64">
                        <i class="fa-solid fa-magnifying-glass text-xs text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input type="text" id="search-prodi" oninput="applyAllFilters()"
                               placeholder="Cari program studi..."
                               class="w-full pl-9 pr-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Fakultas & Program Studi -->
    <section class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
        <?php if (!empty($faculties)): ?>
            <?php foreach ($faculties as $fac): ?>
                <?php
                    $fid       = (int) $fac['id'];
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
                                    <article class="prodi-item p-5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] hover:bg-white hover:border-[#2563EB] hover:shadow-sm transition-all flex flex-col justify-between gap-4"
                                             data-level="<?= e(strtolower((string) $sp['level_code'])) ?>"
                                             data-name="<?= e(strtolower($sp['program_name'] . ' ' . $sp['level_code'] . ' ' . $sp['level_name'] . ' ' . $fac['faculty_name'])) ?>">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="px-2.5 py-0.5 rounded-md text-xs font-extrabold bg-[#1E3A8A]/10 text-[#1E3A8A]">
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
                                                <p class="text-xs text-[#64748B] line-clamp-2 leading-relaxed">
                                                    <?= e($sp['description']) ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="pt-3 border-t border-[#E2E8F0] flex items-center justify-between">
                                            <span class="text-[11px] font-medium text-[#64748B]">
                                                Kode: <strong class="text-[#1E293B]"><?= e($sp['program_code'] ?: '-') ?></strong>
                                            </span>
                                            <a href="<?= e(url('register.php')) ?>"
                                               class="inline-flex items-center gap-1 text-xs font-bold text-[#2563EB] hover:text-[#1E3A8A]">
                                                Daftar Prodi Ini <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                            </a>
                                        </div>
                                    </article>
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

            <div id="empty-filter-result" class="hidden bg-white rounded-2xl p-10 border border-[#E2E8F0] text-center space-y-2">
                <h2 class="text-base font-bold text-[#1E3A8A]">Program Studi Tidak Ditemukan</h2>
                <p class="text-xs sm:text-sm text-[#64748B]">Coba ubah kata kunci pencarian, jenjang pendidikan, atau pilih tab "Semua Fakultas".</p>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl p-10 border border-[#E2E8F0] text-center space-y-2">
                <h2 class="text-base font-bold text-[#1E3A8A]">Data Fakultas Belum Tersedia</h2>
                <p class="text-xs sm:text-sm text-[#64748B]">Silakan hubungi panitia PMB atau kembali ke halaman beranda.</p>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
var currentFacultyFilter = 'all';

function setFacultyFilter(facKey, btnEl) {
    currentFacultyFilter = facKey;

    document.querySelectorAll('.filter-tab').forEach(function (btn) {
        btn.classList.remove('bg-[#1E3A8A]', 'text-white', 'font-bold');
        btn.classList.add('bg-[#F8FAFC]', 'text-[#64748B]', 'border', 'border-[#E2E8F0]', 'font-semibold');
    });

    if (btnEl) {
        btnEl.classList.remove('bg-[#F8FAFC]', 'text-[#64748B]', 'border', 'border-[#E2E8F0]', 'font-semibold');
        btnEl.classList.add('bg-[#1E3A8A]', 'text-white', 'font-bold');
    }

    applyAllFilters();
}

function applyAllFilters() {
    var levelVal = (document.getElementById('filter-level')?.value || 'all').toLowerCase();
    var kw = (document.getElementById('search-prodi')?.value || '').toLowerCase().trim();
    var totalVisibleCards = 0;

    document.querySelectorAll('.faculty-card').forEach(function (card) {
        var cardFac = card.getAttribute('data-faculty');
        var matchesFac = (currentFacultyFilter === 'all' || cardFac === currentFacultyFilter);

        if (!matchesFac) {
            card.classList.add('hidden');
            return;
        }

        var visibleItems = 0;
        card.querySelectorAll('.prodi-item').forEach(function (item) {
            var itemLevel = item.getAttribute('data-level') || '';
            var itemName = item.getAttribute('data-name') || '';

            var matchLevel = (levelVal === 'all' || itemLevel === levelVal);
            var matchKw = (kw === '' || itemName.indexOf(kw) !== -1);

            if (matchLevel && matchKw) {
                item.classList.remove('hidden');
                visibleItems++;
            } else {
                item.classList.add('hidden');
            }
        });

        if (visibleItems === 0 && (kw !== '' || levelVal !== 'all')) {
            card.classList.add('hidden');
        } else {
            card.classList.remove('hidden');
            totalVisibleCards++;
        }
    });

    var emptyBox = document.getElementById('empty-filter-result');
    if (emptyBox) {
        if (totalVisibleCards === 0) {
            emptyBox.classList.remove('hidden');
        } else {
            emptyBox.classList.add('hidden');
        }
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>