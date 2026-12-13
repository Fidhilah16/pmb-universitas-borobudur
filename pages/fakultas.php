<?php
<<<<<<< HEAD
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
=======
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Fakultas & Program Studi | Universitas Borobudur';
$pageDescription = 'Informasi fakultas, program studi, jenjang pendidikan, dan akreditasi Universitas Borobudur.';
$headerTitle = 'Fakultas & Program Studi';
$activeMenu = 'fakultas';

// Mitra untuk footer
$mitra = [];
$stmtMitra = $pdo->query("
    SELECT id, nama, domain, logo_url, tautan
    FROM pmb_mitra
    WHERE aktif = 1
    ORDER BY urutan ASC, nama ASC
");
$mitra = $stmtMitra->fetchAll();

// Ambil fakultas dan program studi dari database
$stmt = $pdo->query("
    SELECT
        f.id AS faculty_id,
        f.faculty_name,
        f.faculty_code,
        f.description AS faculty_description,

        sp.id AS program_id,
        sp.program_name,
        sp.program_code,
        sp.accreditation,

        el.level_code,
        el.level_name,
        el.degree_name

    FROM faculties f

    LEFT JOIN study_programs sp
        ON sp.faculty_id = f.id
        AND sp.is_active = 1

    LEFT JOIN education_levels el
        ON el.id = sp.education_level_id

    WHERE f.is_active = 1

    ORDER BY
        f.id ASC,
        el.id ASC,
        sp.program_name ASC
");

$rows = $stmt->fetchAll();

// Kelompokkan program studi berdasarkan fakultas
$faculties = [];

foreach ($rows as $row) {
    $facultyId = $row['faculty_id'];

    if (!isset($faculties[$facultyId])) {
        $faculties[$facultyId] = [
            'name' => $row['faculty_name'],
            'code' => $row['faculty_code'],
            'description' => $row['faculty_description'],
            'programs' => []
        ];
    }

    if (!empty($row['program_id'])) {
        $faculties[$facultyId]['programs'][] = [
            'name' => $row['program_name'],
            'code' => $row['program_code'],
            'accreditation' => $row['accreditation'],
            'level' => $row['level_name'],
            'level_code' => $row['level_code'],
            'degree' => $row['degree_name']
        ];
    }
}

$totalFaculty = count($faculties);
$totalProgram = 0;

foreach ($faculties as $faculty) {
    $totalProgram += count($faculty['programs']);
}
?>

<?php include __DIR__ . '/../components/head.php'; ?>
<?php include __DIR__ . '/../components/sidebar.php'; ?>

<div id="sidebar-overlay" class="sidebar-overlay"></div>

<div class="app-shell">

    <?php include __DIR__ . '/../components/header.php'; ?>

    <main class="main-content">

        <style>
        .public-hero {
            padding: 32px;
            margin-bottom: 25px;
            border-radius: 18px;
            color: #fff;
            background: linear-gradient(120deg, #173451, #254f70);
        }

        .public-hero .section-kicker {
            color: #facc15;
        }

        .public-hero h2 {
            margin: 0 0 12px;
            color: #fff;
            font-size: clamp(24px, 3vw, 34px);
            font-weight: 800;
        }

        .public-hero p {
            max-width: 720px;
            margin: 0;
            color: #e2e8f0;
            line-height: 1.8;
        }

        .faculty-summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }

        .faculty-summary-card {
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
        }

        .faculty-summary-card span {
            display: block;
            color: #64748b;
            font-size: 12px;
        }

        .faculty-summary-card strong {
            display: block;
            margin-top: 5px;
            color: #1e293b;
            font-size: 28px;
            font-weight: 800;
        }

        .faculty-list {
            display: grid;
            gap: 18px;
        }

        .faculty-card {
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .035);
        }

        .faculty-card-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 20px 22px;
            border-bottom: 1px solid #f1f5f9;
            background: #fffcf3;
        }

        .faculty-card-icon {
            display: grid;
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            place-items: center;
            border-radius: 13px;
            background: #fef3c7;
            color: #92400e;
            font-size: 20px;
        }

        .faculty-card-header h3 {
            margin: 0;
            color: #1e293b;
            font-size: 17px;
            font-weight: 800;
        }

        .faculty-card-header p {
            margin: 4px 0 0;
            color: #64748b;
            font-size: 12px;
        }

        .program-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 18px 22px 22px;
        }

        .program-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 14px;
            border: 1px solid #e5e7eb;
            border-radius: 11px;
            background: #fff;
        }

        .program-item h4 {
            margin: 0 0 6px;
            color: #334155;
            font-size: 13px;
            font-weight: 800;
        }

        .program-item p {
            margin: 0;
            color: #64748b;
            font-size: 11px;
        }

        .accreditation-badge {
            display: inline-block;
            flex: 0 0 auto;
            padding: 6px 9px;
            border-radius: 7px;
            background: #ecfdf5;
            color: #047857;
            font-size: 10px;
            font-weight: 800;
            text-align: center;
        }

        .accreditation-empty {
            display: inline-block;
            flex: 0 0 auto;
            max-width: 125px;
            padding: 6px 9px;
            border-radius: 7px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
        }

        .faculty-empty {
            padding: 25px;
            color: #64748b;
            text-align: center;
        }

        .faculty-note {
            margin-top: 22px;
            padding: 15px 18px;
            border-left: 4px solid #eab308;
            border-radius: 8px;
            background: #fffbeb;
            color: #78350f;
            font-size: 12px;
            line-height: 1.7;
        }

        @media (max-width: 650px) {
            .public-hero {
                padding: 24px 20px;
            }

            .faculty-summary {
                gap: 10px;
            }

            .faculty-summary-card {
                padding: 15px;
            }

            .faculty-summary-card strong {
                font-size: 23px;
            }

            .program-list {
                grid-template-columns: 1fr;
                padding: 14px;
            }

            .faculty-card-header {
                padding: 16px;
            }

            .program-item {
                padding: 12px;
            }
        }
        </style>

        <section class="public-hero">
            <span class="section-kicker">PILIHAN PENDIDIKAN</span>

            <h2>Temukan Program Studi Impianmu</h2>

            <p>
                Universitas Borobudur menyediakan berbagai pilihan
                bidang pendidikan dari jenjang diploma, sarjana,
                profesi, magister, hingga doktor. Kenali fakultas
                dan program studi yang sesuai dengan minatmu.
            </p>
        </section>

        <section class="faculty-summary">

            <div class="faculty-summary-card">
                <span>Fakultas dan Unit Akademik</span>
                <strong><?= $totalFaculty ?></strong>
            </div>

            <div class="faculty-summary-card">
                <span>Program Studi Aktif</span>
                <strong><?= $totalProgram ?></strong>
            </div>

        </section>

        <section>

            <div class="section-heading">
                <div>
                    <span class="section-kicker">JELAJAHI PILIHANMU</span>
                    <h2>Fakultas & Program Studi</h2>
                    <p>
                        Informasi berikut ditampilkan berdasarkan
                        data program studi yang tersimpan di sistem PMB.
                    </p>
                </div>
            </div>

            <div class="faculty-list">

                <?php if (!empty($faculties)): ?>

                <?php foreach ($faculties as $faculty): ?>

                <article class="faculty-card">

                    <div class="faculty-card-header">

                        <div class="faculty-card-icon">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>

                        <div>
                            <h3>
                                <?= htmlspecialchars(
                                            $faculty['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars(
                                            $faculty['code'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                &nbsp;·&nbsp;
                                <?= count($faculty['programs']) ?>
                                Program Studi
                            </p>
                        </div>

                    </div>

                    <?php if (!empty($faculty['programs'])): ?>

                    <div class="program-list">

                        <?php foreach ($faculty['programs'] as $program): ?>

                        <div class="program-item">

                            <div>
                                <h4>
                                    <?= htmlspecialchars(
                                                        $program['name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                </h4>

                                <p>
                                    <?= htmlspecialchars(
                                                        $program['level'] ?? '-',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>

                                    <?php if (!empty($program['degree'])): ?>
                                    · <?= htmlspecialchars(
                                                            $program['degree'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <?php if (!empty($program['accreditation'])): ?>

                            <span class="accreditation-badge">
                                <?= htmlspecialchars(
                                                        $program['accreditation'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                            </span>

                            <?php else: ?>

                            <span class="accreditation-empty">
                                Akreditasi belum tersedia
                            </span>

                            <?php endif; ?>

                        </div>

                        <?php endforeach; ?>

                    </div>

                    <?php else: ?>

                    <div class="faculty-empty">
                        Informasi program studi belum tersedia.
                    </div>

                    <?php endif; ?>

                </article>

                <?php endforeach; ?>

                <?php else: ?>

                <div class="faculty-empty">
                    Data fakultas belum tersedia.
                </div>

                <?php endif; ?>

            </div>

        </section>

        <div class="faculty-note">
            <strong>Informasi akreditasi:</strong>
            Status akreditasi ditampilkan berdasarkan data yang
            tersedia di database PMB. Untuk program studi yang belum
            memiliki data akreditasi, silakan menghubungi pihak
            Universitas Borobudur untuk memperoleh informasi terbaru.
        </div>

    </main>

    <?php include __DIR__ . '/../components/footer.php'; ?>

</div>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
