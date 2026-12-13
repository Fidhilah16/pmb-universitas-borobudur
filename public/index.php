<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

$pageTitle       = 'Beranda — ' . APP_NAME;
$pageDescription = 'Informasi resmi pendaftaran mahasiswa baru Universitas Borobudur: jadwal gelombang, jalur seleksi, fakultas, program studi, dan persyaratan berkas.';
$extraCss        = ['assets/css/public-index.css'];
$extraJs         = ['assets/js/public-index.js'];

$sliders           = [];
$activePeriods     = [];
$faculties         = [];
$studyPrograms     = [];
$registrationPaths = [];
$documentTypes     = [];
$contents          = [];
$mitras            = [];

try {
    // 1. Slider Aktif (kolom asli: judul, deskripsi, gambar, tombol_teks, tombol_link, urutan, aktif)
    $sliders = $pdo->query("
        SELECT id, judul, deskripsi, gambar, tombol_teks, tombol_link
        FROM pmb_sliders
        WHERE aktif = 1
        ORDER BY urutan ASC, id ASC
    ")->fetchAll();

    // 2. Periode PMB Aktif (status = 'open')
    $activePeriods = $pdo->query("
        SELECT id, period_name, academic_year, semester, registration_start, registration_end, announcement_date, status
        FROM admission_periods
        WHERE status = 'open'
        ORDER BY registration_end ASC
    ")->fetchAll();

    // 3. Fakultas Aktif + Jumlah Program Studi (kolom asli: faculty_name, faculty_code)
    $faculties = $pdo->query("
        SELECT f.id, f.faculty_code, f.faculty_name, f.description,
               COUNT(sp.id) AS total_prodi
        FROM faculties f
        LEFT JOIN study_programs sp ON sp.faculty_id = f.id AND sp.is_active = 1
        WHERE f.is_active = 1
        GROUP BY f.id, f.faculty_code, f.faculty_name, f.description
        ORDER BY f.id ASC
    ")->fetchAll();

    // 4. Program Studi Aktif (kolom asli: program_code, program_name, level_code, level_name)
    $studyPrograms = $pdo->query("
        SELECT sp.id, sp.program_code, sp.program_name, sp.accreditation, sp.description,
               f.id AS faculty_id, f.faculty_name,
               el.level_code, el.level_name
        FROM study_programs sp
        INNER JOIN faculties f ON sp.faculty_id = f.id
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        WHERE sp.is_active = 1 AND f.is_active = 1
        ORDER BY el.id ASC, sp.program_name ASC
    ")->fetchAll();

    // 5. Jalur Pendaftaran Aktif (kolom asli: path_name)
    $registrationPaths = $pdo->query("
        SELECT id, path_name, description
        FROM registration_paths
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();

    // 6. Persyaratan Dokumen Aktif (kolom asli: document_name)
    $documentTypes = $pdo->query("
        SELECT id, document_name, description, is_required
        FROM document_types
        WHERE is_active = 1
        ORDER BY is_required DESC, id ASC
    ")->fetchAll();

    // 7. Konten Berita, Pengumuman & Panduan Publik (kolom asli: body, audience)
    $contents = $pdo->query("
        SELECT id, content_type, title, slug, excerpt, body, featured_image, category, published_at, is_featured
        FROM pmb_contents
        WHERE status = 'published'
          AND audience IN ('public', 'both')
        ORDER BY is_featured DESC, published_at DESC, id DESC
        LIMIT 3
    ")->fetchAll();

    // 8. Mitra Aktif (kolom asli: nama, domain, logo_url, tautan, urutan, aktif)
    $mitras = $pdo->query("
        SELECT id, nama, domain, logo_url, tautan
        FROM pmb_mitra
        WHERE aktif = 1
        ORDER BY urutan ASC, id ASC
    ")->fetchAll();

} catch (PDOException $e) {
    error_log('[PMB-UNBOR public/index.php] ' . $e->getMessage());
}

$primaryPeriod = $activePeriods[0] ?? null;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="flex-1">
    <!-- HERO SECTION & SLIDER -->
    <section id="beranda" class="hero-section relative overflow-hidden text-white bg-[#172554]">
        <?php if (!empty($sliders)): ?>
            <?php foreach ($sliders as $idx => $slide): ?>
                <div class="hero-bg-layer absolute inset-0 bg-cover bg-center transition-opacity duration-700 <?= $idx === 0 ? 'opacity-25' : 'opacity-0' ?>"
                     data-bg-index="<?= $idx ?>"
                     style="background-image: url('<?= e(asset_or_url($slide['gambar'])) ?>');"></div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div class="hero-gradient-overlay absolute inset-0"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

                <!-- Kolom Kiri: Konten Slider Dinamis -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs sm:text-sm font-medium text-[#F59E0B]">
                        <i class="fa-solid fa-award"></i>
                        <span>Penerimaan Mahasiswa Baru <?= e(CAMPUS_NAME) ?></span>
                    </div>

                    <?php if (!empty($sliders)): ?>
                        <div id="hero-slider-container">
                            <?php foreach ($sliders as $idx => $slide): ?>
                                <div class="hero-slide <?= $idx === 0 ? 'block' : 'hidden' ?>" data-slide-index="<?= $idx ?>">
                                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight tracking-tight">
                                        <?= e($slide['judul']) ?>
                                    </h1>
                                    <p class="mt-4 text-sm sm:text-base text-slate-200 leading-relaxed max-w-2xl">
                                        <?= e($slide['deskripsi']) ?>
                                    </p>
                                    <div class="mt-7 flex flex-wrap items-center gap-3.5">
                                        <a href="<?= e(asset_or_url($slide['tombol_link'], 'register.php')) ?>"
                                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl text-sm sm:text-base font-semibold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-all shadow-md">
                                            <?= e(!empty($slide['tombol_teks']) ? $slide['tombol_teks'] : 'Daftar Sekarang') ?>
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                        <a href="<?= e(url('public/program-studi.php')) ?>"
                                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl text-sm sm:text-base font-semibold bg-white/10 hover:bg-white/20 border border-white/25 text-white transition-all">
                                            Jelajahi Program Studi
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php if (count($sliders) > 1): ?>
                                <div class="mt-7 flex items-center gap-2.5" id="slider-controls">
                                    <?php foreach ($sliders as $idx => $slide): ?>
                                        <button type="button" aria-label="Slide <?= $idx + 1 ?>"
                                            class="slider-dot h-2.5 rounded-full transition-all cursor-pointer <?= $idx === 0 ? 'w-8 bg-[#F59E0B]' : 'w-2.5 bg-white/40 hover:bg-white/75' ?>"
                                            data-target="<?= $idx ?>"></button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight tracking-tight">
                            Wujudkan Masa Depan Unggul Bersama <span class="text-[#F59E0B]"><?= e(CAMPUS_NAME) ?></span>
                        </h1>
                        <p class="text-sm sm:text-base text-slate-200 leading-relaxed max-w-2xl">
                            Pendaftaran mahasiswa baru kini lebih mudah, cepat, dan terintegrasi secara online untuk jenjang Diploma, Sarjana, Profesi, hingga Pascasarjana.
                        </p>
                        <div class="flex flex-wrap items-center gap-3.5 pt-2">
                            <a href="<?= e(url('register.php')) ?>" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl text-sm sm:text-base font-semibold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-all shadow-md">
                                Daftar Sekarang <i class="fa-solid fa-arrow-right"></i>
                            </a>
                            <a href="<?= e(url('public/program-studi.php')) ?>" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl text-sm sm:text-base font-semibold bg-white/10 hover:bg-white/20 border border-white/25 text-white transition-all">
                                Lihat Program Studi
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Kolom Kanan: Kartu Periode PMB Aktif -->
                <div class="lg:col-span-5">
                    <div class="bg-white text-[#1E293B] rounded-2xl p-6 sm:p-7 shadow-xl border border-[#E2E8F0]">
                        <?php if ($primaryPeriod): ?>
                            <div class="flex items-start justify-between gap-2 pb-4 border-b border-[#E2E8F0]">
                                <div>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Gelombang Aktif</span>
                                    <h2 class="text-lg sm:text-xl font-bold text-[#1E3A8A] mt-0.5">
                                        <?= e($primaryPeriod['period_name']) ?>
                                    </h2>
                                </div>
                                <span class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-[#16A34A]">
                                    Dibuka
                                </span>
                            </div>

                            <div class="mt-4 space-y-3 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-[#64748B]"><i class="fa-regular fa-calendar mr-2 text-[#2563EB]"></i>Tahun Akademik</span>
                                    <span class="font-semibold"><?= e($primaryPeriod['academic_year']) ?> (<?= e($primaryPeriod['semester']) ?>)</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[#64748B]"><i class="fa-regular fa-clock mr-2 text-[#2563EB]"></i>Mulai Daftar</span>
                                    <span class="font-medium"><?= format_tanggal_indo($primaryPeriod['registration_start']) ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[#64748B]"><i class="fa-solid fa-hourglass-end mr-2 text-[#D97706]"></i>Batas Akhir</span>
                                    <span class="font-semibold text-[#D97706]"><?= format_tanggal_indo($primaryPeriod['registration_end']) ?></span>
                                </div>
                                <?php if (!empty($primaryPeriod['announcement_date'])): ?>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#64748B]"><i class="fa-solid fa-bullhorn mr-2 text-[#16A34A]"></i>Pengumuman</span>
                                        <span class="font-medium"><?= format_tanggal_indo($primaryPeriod['announcement_date']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Countdown Timer -->
                            <div id="period-countdown" data-end-date="<?= e($primaryPeriod['registration_end']) ?>T23:59:59"
                                 class="mt-5 p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-center">
                                <span class="block text-[11px] font-medium text-[#64748B] uppercase tracking-wider mb-2">Hitung Mundur Penutupan</span>
                                <div class="grid grid-cols-4 gap-2 text-center">
                                    <div class="bg-white rounded-lg py-2 border border-[#E2E8F0]">
                                        <span class="block text-base sm:text-lg font-bold text-[#1E3A8A]" id="cd-days">00</span>
                                        <span class="text-[10px] text-[#64748B]">Hari</span>
                                    </div>
                                    <div class="bg-white rounded-lg py-2 border border-[#E2E8F0]">
                                        <span class="block text-base sm:text-lg font-bold text-[#1E3A8A]" id="cd-hours">00</span>
                                        <span class="text-[10px] text-[#64748B]">Jam</span>
                                    </div>
                                    <div class="bg-white rounded-lg py-2 border border-[#E2E8F0]">
                                        <span class="block text-base sm:text-lg font-bold text-[#1E3A8A]" id="cd-minutes">00</span>
                                        <span class="text-[10px] text-[#64748B]">Menit</span>
                                    </div>
                                    <div class="bg-white rounded-lg py-2 border border-[#E2E8F0]">
                                        <span class="block text-base sm:text-lg font-bold text-[#F59E0B]" id="cd-seconds">00</span>
                                        <span class="text-[10px] text-[#64748B]">Detik</span>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 space-y-2.5">
                                <div class="w-12 h-12 rounded-full bg-amber-100 text-[#D97706] flex items-center justify-center mx-auto text-xl">
                                    <i class="fa-solid fa-calendar-check"></i>
                                </div>
                                <h2 class="text-lg font-bold text-[#1E3A8A]">Jadwal Penerimaan</h2>
                                <p class="text-xs sm:text-sm text-[#64748B]">Silakan buat akun calon mahasiswa untuk memantau pembukaan gelombang pendaftaran berikutnya.</p>
                            </div>
                        <?php endif; ?>

                        <div class="mt-5 pt-4 border-t border-[#E2E8F0] grid grid-cols-3 gap-2 text-center">
                            <div>
                                <span class="block text-lg sm:text-xl font-bold text-[#1E3A8A]"><?= count($faculties) ?></span>
                                <span class="text-xs text-[#64748B]">Fakultas</span>
                            </div>
                            <div class="border-x border-[#E2E8F0]">
                                <span class="block text-lg sm:text-xl font-bold text-[#2563EB]"><?= count($studyPrograms) ?></span>
                                <span class="text-xs text-[#64748B]">Program Studi</span>
                            </div>
                            <div>
                                <span class="block text-lg sm:text-xl font-bold text-[#16A34A]"><?= count($registrationPaths) ?></span>
                                <span class="text-xs text-[#64748B]">Jalur Masuk</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ALUR PENDAFTARAN 4 LANGKAH -->
    <section class="py-14 bg-white border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Panduan Singkat</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-[#1E3A8A] mt-1">Alur Pendaftaran Online</h2>
                <p class="text-sm text-[#64748B] mt-2">Selesaikan proses pendaftaran mahasiswa baru dalam empat langkah mudah.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="step-card p-6 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
                    <span class="w-9 h-9 rounded-xl bg-[#1E3A8A] text-white font-bold text-sm flex items-center justify-center mb-4">1</span>
                    <h3 class="font-semibold text-base text-[#1E293B]">Registrasi Akun</h3>
                    <p class="text-xs sm:text-sm text-[#64748B] mt-1.5 leading-relaxed">Buat akun pendaftar menggunakan email aktif dan nomor telepon untuk mengakses portal.</p>
                </div>
                <div class="step-card p-6 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
                    <span class="w-9 h-9 rounded-xl bg-[#2563EB] text-white font-bold text-sm flex items-center justify-center mb-4">2</span>
                    <h3 class="font-semibold text-base text-[#1E293B]">Lengkapi Biodata</h3>
                    <p class="text-xs sm:text-sm text-[#64748B] mt-1.5 leading-relaxed">Isi data pribadi, riwayat pendidikan asal sekolah, serta data orang tua atau wali.</p>
                </div>
                <div class="step-card p-6 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
                    <span class="w-9 h-9 rounded-xl bg-[#F59E0B] text-[#172554] font-bold text-sm flex items-center justify-center mb-4">3</span>
                    <h3 class="font-semibold text-base text-[#1E293B]">Pilih Prodi & Berkas</h3>
                    <p class="text-xs sm:text-sm text-[#64748B] mt-1.5 leading-relaxed">Tentukan jalur seleksi, program studi pilihan, serta unggah dokumen persyaratan.</p>
                </div>
                <div class="step-card p-6 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
                    <span class="w-9 h-9 rounded-xl bg-[#16A34A] text-white font-bold text-sm flex items-center justify-center mb-4">4</span>
                    <h3 class="font-semibold text-base text-[#1E293B]">Verifikasi & Hasil</h3>
                    <p class="text-xs sm:text-sm text-[#64748B] mt-1.5 leading-relaxed">Pantau status verifikasi dokumen dan pengumuman kelulusan langsung di dashboard.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- JALUR PENDAFTARAN & PERIODE AKTIF -->
    <section id="jalur-pendaftaran" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Jalur Penerimaan</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-[#1E3A8A] mt-1">Jalur Pendaftaran Tersedia</h2>
            </div>
            <p class="text-sm text-[#64748B] max-w-md">
                Pilih jalur masuk yang sesuai dengan latar belakang pendidikan dan kualifikasi Anda.
            </p>
        </div>

        <?php if (!empty($registrationPaths)): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($registrationPaths as $path): ?>
                    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] hover:border-[#2563EB]/50 hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-11 h-11 rounded-xl bg-blue-50 text-[#1E3A8A] flex items-center justify-center text-lg mb-4">
                                <i class="fa-solid fa-route"></i>
                            </div>
                            <h3 class="text-lg font-bold text-[#1E293B]"><?= e($path['path_name']) ?></h3>
                            <p class="text-sm text-[#64748B] mt-2 leading-relaxed">
                                <?= e(!empty($path['description']) ? $path['description'] : 'Jalur pendaftaran resmi Universitas Borobudur.') ?>
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-[#E2E8F0] flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#16A34A]">
                                <i class="fa-solid fa-circle-check"></i> Aktif
                            </span>
                            <a href="<?= e(url('register.php')) ?>" class="text-sm font-semibold text-[#2563EB] hover:text-[#1E3A8A] inline-flex items-center gap-1">
                                Daftar <i class="fa-solid fa-chevron-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (count($activePeriods) > 1): ?>
            <div class="mt-10 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
                <h3 class="text-base font-bold text-[#1E3A8A] mb-4">Daftar Gelombang Pendaftaran Dibuka</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-[#E2E8F0] text-xs uppercase text-[#64748B]">
                                <th class="py-3 px-3">Periode / Gelombang</th>
                                <th class="py-3 px-3">Tahun Akademik</th>
                                <th class="py-3 px-3">Jadwal Pendaftaran</th>
                                <th class="py-3 px-3">Pengumuman</th>
                                <th class="py-3 px-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <?php foreach ($activePeriods as $per): ?>
                                <tr>
                                    <td class="py-3 px-3 font-semibold text-[#1E293B]"><?= e($per['period_name']) ?></td>
                                    <td class="py-3 px-3 text-[#64748B]"><?= e($per['academic_year']) ?> (<?= e($per['semester']) ?>)</td>
                                    <td class="py-3 px-3 text-[#1E293B]">
                                        <?= format_tanggal_indo($per['registration_start']) ?> — <?= format_tanggal_indo($per['registration_end']) ?>
                                    </td>
                                    <td class="py-3 px-3 text-[#64748B]"><?= format_tanggal_indo($per['announcement_date']) ?></td>
                                    <td class="py-3 px-3 text-right">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-[#16A34A]">Dibuka</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- PROGRAM STUDI INTERAKTIF -->
    <section id="program-studi" class="py-16 bg-white border-y border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Pilihan Akademik</span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#1E3A8A] mt-1">Fakultas & Program Studi</h2>
                </div>
                <a href="<?= e(url('public/program-studi.php')) ?>" class="text-sm font-semibold text-[#2563EB] hover:text-[#1E3A8A] inline-flex items-center gap-1.5">
                    Detail Semua Program Studi <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

            <!-- Filter Fakultas + Search -->
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 mb-8">
                <div class="flex items-center gap-2 overflow-x-auto pb-2 md:pb-0" id="faculty-filter-tabs">
                    <button type="button" data-faculty="all"
                        class="filter-tab active whitespace-nowrap px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white transition-colors cursor-pointer">
                        Semua (<?= count($studyPrograms) ?>)
                    </button>
                    <?php foreach ($faculties as $fac): ?>
                        <button type="button" data-faculty="<?= (int) $fac['id'] ?>"
                            class="filter-tab whitespace-nowrap px-4 py-2 rounded-lg text-xs sm:text-sm font-medium bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A] transition-colors cursor-pointer">
                            <?= e($fac['faculty_name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="relative w-full md:w-72 shrink-0">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#64748B] text-sm"></i>
                    <input type="text" id="prodi-search-input" placeholder="Cari program studi..."
                        class="w-full pl-10 pr-4 py-2 rounded-lg text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB] focus:bg-white transition-colors">
                </div>
            </div>

            <!-- Grid Program Studi -->
            <?php if (!empty($studyPrograms)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="prodi-grid">
                    <?php foreach ($studyPrograms as $prodi): ?>
                        <article class="prodi-card bg-[#F8FAFC] rounded-2xl p-5 border border-[#E2E8F0] hover:bg-white hover:shadow-md transition-all flex flex-col justify-between"
                                 data-faculty-id="<?= (int) $prodi['faculty_id'] ?>"
                                 data-prodi-name="<?= e(strtolower($prodi['program_name'] . ' ' . $prodi['faculty_name'] . ' ' . $prodi['level_code'])) ?>">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-[#1E3A8A]/10 text-[#1E3A8A]">
                                        <?= e($prodi['level_code']) ?> — <?= e($prodi['level_name']) ?>
                                    </span>
                                    <?php if (!empty($prodi['accreditation'])): ?>
                                        <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-amber-100 text-[#D97706]">
                                            Akreditasi <?= e($prodi['accreditation']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-base sm:text-lg font-bold text-[#1E293B]"><?= e($prodi['program_name']) ?></h3>
                                <p class="text-xs font-medium text-[#2563EB] mt-1"><?= e($prodi['faculty_name']) ?></p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-[#E2E8F0] flex items-center justify-between text-xs">
                                <span class="text-[#64748B]">
                                    <?= !empty($prodi['program_code']) ? 'Kode: <strong class="text-[#1E293B]">' . e($prodi['program_code']) . '</strong>' : 'Program Reguler' ?>
                                </span>
                                <a href="<?= e(url('register.php')) ?>" class="font-semibold text-[#1E3A8A] hover:text-[#2563EB]">
                                    Daftar Prodi &rarr;
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div id="prodi-empty-state" class="hidden text-center py-10 text-sm text-[#64748B]">
                    Program studi yang Anda cari tidak ditemukan.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- PERSYARATAN DOKUMEN -->
    <section id="persyaratan" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-4">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Kelengkapan Berkas</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-[#1E3A8A]">Persyaratan Dokumen Pendaftaran</h2>
                <p class="text-sm text-[#64748B] leading-relaxed">
                    Siapkan hasil pindai (scan) atau foto dokumen berikut dalam format <strong>PDF, JPG, atau PNG</strong> untuk diunggah pada portal calon mahasiswa setelah registrasi akun.
                </p>
                <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-xs sm:text-sm text-[#1E3A8A] space-y-1">
                    <p class="font-semibold"><i class="fa-solid fa-circle-info mr-1.5"></i>Tips Verifikasi Cepat</p>
                    <p class="text-[#64748B]">Pastikan dokumen tidak buram, tidak terpotong, dan sesuai dengan identitas yang diinputkan.</p>
                </div>
            </div>

            <div class="lg:col-span-7 space-y-3">
                <?php foreach ($documentTypes as $doc): ?>
                    <div class="bg-white p-4 sm:p-5 rounded-xl border border-[#E2E8F0] flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] text-[#1E3A8A] flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-regular fa-file-lines"></i>
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-semibold text-[#1E293B]"><?= e($doc['document_name']) ?></h3>
                                <?php if (!empty($doc['description'])): ?>
                                    <p class="text-xs text-[#64748B] mt-1"><?= e($doc['description']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ((int) $doc['is_required'] === 1): ?>
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-50 text-[#DC2626] border border-red-200">
                                Wajib
                            </span>
                        <?php else: ?>
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-[#64748B]">
                                Opsional
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- BERITA, PENGUMUMAN & PANDUAN -->
    <section id="informasi" class="py-16 bg-white border-t border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10 gap-4">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Informasi Terkini</span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#1E3A8A] mt-1">Pengumuman & Panduan PMB</h2>
                </div>
                <a href="<?= e(url('public/berita.php')) ?>" class="text-sm font-semibold text-[#2563EB] hover:text-[#1E3A8A] inline-flex items-center gap-1.5">
                    Lihat Semua Informasi <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

            <?php if (!empty($contents)): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <?php foreach ($contents as $item): ?>
                        <?php
                            $typeLabels = [
                                'news'         => 'Berita',
                                'profile'      => 'Profil',
                                'announcement' => 'Pengumuman',
                                'guide'        => 'Panduan',
                            ];
                            $badgeLabel = $typeLabels[$item['content_type']] ?? 'Informasi';
                            $summary    = !empty($item['excerpt'])
                                ? $item['excerpt']
                                : mb_strimwidth(strip_tags((string) $item['body']), 0, 145, '...');
                        ?>
                        <article class="bg-[#F8FAFC] rounded-2xl overflow-hidden border border-[#E2E8F0] hover:shadow-md transition-all flex flex-col justify-between">
                            <div>
                                <div class="aspect-video bg-slate-200 relative overflow-hidden">
                                    <?php if (!empty($item['featured_image'])): ?>
                                        <img src="<?= e(asset_or_url($item['featured_image'])) ?>" alt="<?= e($item['title']) ?>"
                                             class="w-full h-full object-cover" loading="lazy">
                                    <?php else: ?>
                                        <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-[#1E3A8A]/10 to-[#2563EB]/10 text-[#1E3A8A] p-4">
                                            <i class="fa-regular fa-newspaper text-3xl mb-1.5"></i>
                                            <span class="text-[11px] font-medium text-[#64748B]"><?= e($item['category'] ?: $badgeLabel) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#1E3A8A] text-white">
                                        <?= e($badgeLabel) ?>
                                    </span>
                                </div>
                                <div class="p-5">
                                    <span class="text-xs text-[#64748B] block mb-1.5">
                                        <i class="fa-regular fa-calendar mr-1"></i>
                                        <?= format_tanggal_indo($item['published_at']) ?>
                                    </span>
                                    <h3 class="text-base font-bold text-[#1E293B] line-clamp-2">
                                        <a href="<?= e(url('public/berita.php?slug=' . urlencode((string) $item['slug']))) ?>" class="hover:text-[#2563EB]">
                                            <?= e($item['title']) ?>
                                        </a>
                                    </h3>
                                    <p class="text-xs sm:text-sm text-[#64748B] mt-2 line-clamp-3 leading-relaxed">
                                        <?= e($summary) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="px-5 pb-5">
                                <a href="<?= e(url('public/berita.php?slug=' . urlencode((string) $item['slug']))) ?>"
                                   class="text-xs sm:text-sm font-semibold text-[#2563EB] hover:text-[#1E3A8A]">
                                    Baca Selengkapnya &rarr;
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- MITRA KERJASAMA -->
    <?php if (!empty($mitras)): ?>
        <section class="py-14 bg-[#F8FAFC] border-t border-[#E2E8F0]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-8">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Jejaring & Kolaborasi</span>
                    <h2 class="text-xl sm:text-2xl font-bold text-[#1E3A8A] mt-1">Mitra Kerjasama <?= e(CAMPUS_NAME) ?></h2>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    <?php foreach ($mitras as $mitra): ?>
                        <?php
                            $hasLink  = !empty($mitra['tautan']);
                            $mitraUrl = $hasLink ? $mitra['tautan'] : '#';
                        ?>
                        <a href="<?= e($mitraUrl) ?>"
                           <?= $hasLink ? 'target="_blank" rel="noopener noreferrer"' : 'onclick="return false;"' ?>
                           class="bg-white p-4 rounded-xl border border-[#E2E8F0] hover:border-[#2563EB]/40 hover:shadow-sm transition-all flex flex-col items-center justify-center text-center gap-2.5 min-h-[96px]">
                            <?php if (!empty($mitra['logo_url'])): ?>
                                <img src="<?= e(asset_or_url($mitra['logo_url'])) ?>" alt="<?= e($mitra['nama']) ?>"
                                     class="h-8 w-8 object-contain opacity-80" loading="lazy">
                            <?php else: ?>
                                <div class="w-8 h-8 rounded-lg bg-[#1E3A8A]/10 text-[#1E3A8A] flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-building-columns"></i>
                                </div>
                            <?php endif; ?>
                            <span class="text-xs font-semibold text-[#1E293B] line-clamp-2 leading-snug">
                                <?= e($mitra['nama']) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- CTA BANNER -->
    <section class="py-14 bg-[#1E3A8A] text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-5">
            <h2 class="text-2xl sm:text-3xl font-bold">Siap Memulai Perjalanan Akademik Anda?</h2>
            <p class="text-sm sm:text-base text-slate-200 max-w-2xl mx-auto">
                Daftarkan diri Anda secara online sekarang dan pantau seluruh proses verifikasi berkas dari dashboard calon mahasiswa.
            </p>
            <div class="pt-2 flex flex-wrap justify-center gap-3.5">
                <a href="<?= e(url('register.php')) ?>" class="px-6 py-3.5 rounded-xl text-sm sm:text-base font-semibold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-all shadow-md">
                    Buat Akun Pendaftar
                </a>
                <a href="<?= e(url('login.php')) ?>" class="px-6 py-3.5 rounded-xl text-sm sm:text-base font-semibold bg-white/10 hover:bg-white/20 border border-white/25 text-white transition-all">
                    Masuk ke Portal
                </a>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>