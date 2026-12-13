<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

$pageTitle       = 'Fakultas — ' . APP_NAME;
$pageDescription = 'Daftar Fakultas di Universitas Borobudur beserta program studi dan jenjang pendidikan yang tersedia.';

$faculties = [];
$programsByFaculty = [];

try {
    // Ambil seluruh fakultas aktif
    $faculties = $pdo->query("
        SELECT id, faculty_code, faculty_name, description
        FROM faculties
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();

    // Ambil seluruh program studi aktif beserta jenjangnya
    $allPrograms = $pdo->query("
        SELECT sp.id, sp.faculty_id, sp.program_code, sp.program_name, sp.accreditation,
               el.level_code, el.level_name
        FROM study_programs sp
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        WHERE sp.is_active = 1
        ORDER BY el.id ASC, sp.program_name ASC
    ")->fetchAll();

    foreach ($allPrograms as $prog) {
        $fid = (int) $prog['faculty_id'];
        $programsByFaculty[$fid][] = $prog;
    }

} catch (PDOException $e) {
    error_log('[PMB-UNBOR public/fakultas.php] ' . $e->getMessage());
}

// Ikon representatif per kode fakultas
$facultyIcons = [
    'FT'    => 'fa-compass-drafting',
    'FP'    => 'fa-seedling',
    'FE'    => 'fa-chart-line',
    'FH'    => 'fa-scale-balanced',
    'FIK'   => 'fa-laptop-code',
    'FPSI'  => 'fa-brain',
    'FIKES' => 'fa-heart-pulse',
    'PASCA' => 'fa-user-graduate',
];

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="flex-1">
    <!-- Page Header -->
    <section class="bg-gradient-to-r from-[#172554] via-[#1E3A8A] to-[#1D4ED8] text-white py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-slate-300 mb-3 flex items-center gap-2">
                <a href="<?= e(url('public/index.php')) ?>" class="hover:text-white">Beranda</a>
                <span>/</span>
                <span class="text-[#F59E0B] font-medium">Fakultas</span>
            </nav>
            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight">Fakultas di <?= e(CAMPUS_NAME) ?></h1>
            <p class="mt-3 text-sm sm:text-base text-slate-200 max-w-2xl leading-relaxed">
                Pilihan fakultas multidisiplin yang menaungi program studi jenjang Diploma, Sarjana, Profesi, Magister, dan Doktor.
            </p>
        </div>
    </section>

    <!-- Grid Daftar Fakultas -->
    <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (!empty($faculties)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($faculties as $fac): ?>
                    <?php
                        $fid      = (int) $fac['id'];
                        $code     = (string) ($fac['faculty_code'] ?? '');
                        $icon     = $facultyIcons[$code] ?? 'fa-building-columns';
                        $prodiList = $programsByFaculty[$fid] ?? [];
                    ?>
                    <article class="bg-white rounded-2xl p-6 sm:p-7 border border-[#E2E8F0] hover:border-[#2563EB]/40 hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-4 mb-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-[#1E3A8A] text-white flex items-center justify-center text-xl shrink-0">
                                        <i class="fa-solid <?= e($icon) ?>"></i>
                                    </div>
                                    <div>
                                        <?php if ($code !== ''): ?>
                                            <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-[#2563EB] bg-blue-50 px-2.5 py-0.5 rounded-md mb-1">
                                                <?= e($code) ?>
                                            </span>
                                        <?php endif; ?>
                                        <h2 class="text-lg sm:text-xl font-bold text-[#1E293B]"><?= e($fac['faculty_name']) ?></h2>
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-100 text-[#1E3A8A]">
                                    <?= count($prodiList) ?> Prodi
                                </span>
                            </div>

                            <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed mb-5">
                                <?= e(!empty($fac['description']) ? $fac['description'] : 'Menyelenggarakan pendidikan tinggi berkualitas dan pengembangan kompetensi keilmuan di bidang ' . $fac['faculty_name'] . '.') ?>
                            </p>

                            <!-- Daftar Program Studi di Fakultas Ini -->
                            <div class="space-y-2">
                                <span class="block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Program Studi Tersedia:</span>
                                <?php if (!empty($prodiList)): ?>
                                    <ul class="divide-y divide-[#E2E8F0] border border-[#E2E8F0] rounded-xl bg-[#F8FAFC] overflow-hidden">
                                        <?php foreach ($prodiList as $prodi): ?>
                                            <li class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs sm:text-sm">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-[#1E3A8A]/10 text-[#1E3A8A]">
                                                        <?= e($prodi['level_code']) ?>
                                                    </span>
                                                    <span class="font-medium text-[#1E293B]"><?= e($prodi['program_name']) ?></span>
                                                </div>
                                                <?php if (!empty($prodi['accreditation'])): ?>
                                                    <span class="shrink-0 text-[11px] font-medium px-2 py-0.5 rounded bg-amber-100 text-[#D97706]">
                                                        <?= e($prodi['accreditation']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-xs text-[#64748B] italic">Belum ada program studi aktif pada fakultas ini.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-[#E2E8F0] flex items-center justify-between text-xs sm:text-sm">
                            <a href="<?= e(url('public/program-studi.php?fakultas=' . $fid)) ?>" class="font-semibold text-[#2563EB] hover:text-[#1E3A8A]">
                                Lihat Detail Prodi & Kuota
                            </a>
                            <a href="<?= e(url('register.php')) ?>" class="inline-flex items-center gap-1.5 font-semibold text-[#1E3A8A] hover:text-[#2563EB]">
                                Daftar <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl p-10 border border-[#E2E8F0] text-center text-sm text-[#64748B]">
                Data fakultas belum tersedia.
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>