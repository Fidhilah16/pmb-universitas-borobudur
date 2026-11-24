<?php
require_once __DIR__ . '/../config/database.php';

// Pengaturan halaman
$pageTitle = 'Informasi PMB | Universitas Borobudur';
$pageDescription = 'Informasi periode penerimaan, jalur pendaftaran, persyaratan dokumen, dan tahapan PMB Universitas Borobudur.';
$headerTitle = 'Informasi Penerimaan Mahasiswa Baru';
$activeMenu = 'informasi';

// Helper untuk mengamankan output HTML
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

// Format tanggal ke bahasa Indonesia
$formatTanggal = static function ($tanggal): string {
    if (empty($tanggal)) {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return '-';
    }

    $hari = date('j', $timestamp);
    $namaBulan = $bulan[(int) date('n', $timestamp)];
    $tahun = date('Y', $timestamp);

    return $hari . ' ' . $namaBulan . ' ' . $tahun;
};

// Data mitra untuk footer
$mitra = [];

$stmtMitra = $pdo->query("
    SELECT id, nama, domain, logo_url, tautan
    FROM pmb_mitra
    WHERE aktif = 1
    ORDER BY urutan ASC, nama ASC
");

$mitra = $stmtMitra->fetchAll();

// Ambil periode PMB yang sudah dipublikasikan
$stmtPeriod = $pdo->query("
    SELECT
        id,
        period_name,
        academic_year,
        semester,
        registration_start,
        registration_end,
        announcement_date,
        status
    FROM admission_periods
    WHERE status IN ('open', 'closed')
    ORDER BY
        CASE
            WHEN status = 'open' THEN 1
            ELSE 2
        END,
        registration_start DESC
");

$periods = $stmtPeriod->fetchAll();

// Ambil jalur pendaftaran aktif
$stmtPaths = $pdo->query("
    SELECT
        id,
        path_name,
        description
    FROM registration_paths
    WHERE is_active = 1
    ORDER BY id ASC
");

$registrationPaths = $stmtPaths->fetchAll();

// Ambil dokumen persyaratan aktif
$stmtDocuments = $pdo->query("
    SELECT
        id,
        document_name,
        description,
        is_required
    FROM document_types
    WHERE is_active = 1
    ORDER BY is_required DESC, id ASC
");

$documents = $stmtDocuments->fetchAll();

// Ambil program studi yang dibuka pada periode PMB berstatus open
$openPrograms = [];

$stmtPrograms = $pdo->query("
    SELECT
        pp.admission_period_id,
        pp.quota,
        pp.registration_fee,

        sp.program_name,
        sp.accreditation,

        f.faculty_name,

        el.level_name

    FROM period_programs pp

    INNER JOIN admission_periods ap
        ON ap.id = pp.admission_period_id

    INNER JOIN study_programs sp
        ON sp.id = pp.study_program_id

    INNER JOIN faculties f
        ON f.id = sp.faculty_id

    INNER JOIN education_levels el
        ON el.id = sp.education_level_id

    WHERE
        ap.status = 'open'
        AND pp.is_open = 1
        AND sp.is_active = 1
        AND f.is_active = 1
        AND el.is_active = 1

    ORDER BY
        ap.registration_start DESC,
        f.faculty_name ASC,
        sp.program_name ASC
");

$programRows = $stmtPrograms->fetchAll();

foreach ($programRows as $program) {
    $periodId = $program['admission_period_id'];

    if (!isset($openPrograms[$periodId])) {
        $openPrograms[$periodId] = [];
    }

    $openPrograms[$periodId][] = $program;
}

// Hitung periode yang sedang dibuka
$openPeriodCount = 0;

foreach ($periods as $period) {
    if ($period['status'] === 'open') {
        $openPeriodCount++;
    }
}
?>

<?php include __DIR__ . '/../components/head.php'; ?>
<?php include __DIR__ . '/../components/sidebar.php'; ?>

<div id="sidebar-overlay" class="sidebar-overlay"></div>

<div class="app-shell">

    <?php include __DIR__ . '/../components/header.php'; ?>

    <main class="main-content">

        <style>
        /* ==============================
               HERO INFORMASI PMB
            ============================== */

        .pmb-hero {
            position: relative;
            overflow: hidden;
            padding: 35px;
            border-radius: 18px;
            background: linear-gradient(115deg, #173451, #285574);
            color: #fff;
        }

        .pmb-hero::after {
            content: "";
            position: absolute;
            width: 230px;
            height: 230px;
            right: -70px;
            top: -85px;
            border: 35px solid rgba(255, 255, 255, .06);
            border-radius: 50%;
        }

        .pmb-hero .section-kicker {
            color: #facc15;
        }

        .pmb-hero h2 {
            position: relative;
            z-index: 1;
            max-width: 720px;
            margin: 0 0 12px;
            color: #fff;
            font-size: clamp(25px, 3vw, 35px);
            font-weight: 800;
            line-height: 1.25;
        }

        .pmb-hero p {
            position: relative;
            z-index: 1;
            max-width: 680px;
            margin: 0;
            color: #dbeafe;
            font-size: 13px;
            line-height: 1.9;
        }

        .pmb-hero-actions {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .pmb-btn-primary,
        .pmb-btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 11px 16px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 800;
            transition: .2s ease;
        }

        .pmb-btn-primary {
            background: #eab308;
            color: #422006;
        }

        .pmb-btn-primary:hover {
            background: #facc15;
            transform: translateY(-2px);
        }

        .pmb-btn-outline {
            border: 1px solid rgba(255, 255, 255, .35);
            color: #fff;
        }

        .pmb-btn-outline:hover {
            background: rgba(255, 255, 255, .1);
        }

        /* ==============================
               RINGKASAN
            ============================== */

        .pmb-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin: 22px 0 32px;
        }

        .pmb-summary-card {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 18px;
            border: 1px solid #e5e7eb;
            border-radius: 13px;
            background: #fff;
        }

        .pmb-summary-icon {
            display: grid;
            width: 43px;
            height: 43px;
            flex: 0 0 43px;
            place-items: center;
            border-radius: 12px;
            background: #fef3c7;
            color: #92400e;
            font-size: 17px;
        }

        .pmb-summary-card span {
            display: block;
            color: #64748b;
            font-size: 11px;
        }

        .pmb-summary-card strong {
            display: block;
            margin-top: 3px;
            color: #1e293b;
            font-size: 20px;
            font-weight: 800;
        }

        /* ==============================
               SECTION
            ============================== */

        .pmb-section {
            margin-top: 34px;
            scroll-margin-top: 100px;
        }

        .pmb-section-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 17px;
        }

        .pmb-section-heading h2 {
            margin: 3px 0 5px;
            color: #1e293b;
            font-size: 21px;
            font-weight: 800;
        }

        .pmb-section-heading p {
            max-width: 700px;
            margin: 0;
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
        }

        /* ==============================
               PERIODE PMB
            ============================== */

        .period-list {
            display: grid;
            gap: 14px;
        }

        .period-card {
            padding: 21px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
        }

        .period-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .period-card h3 {
            margin: 0;
            color: #1e293b;
            font-size: 16px;
            font-weight: 800;
        }

        .period-meta {
            margin-top: 5px;
            color: #64748b;
            font-size: 11px;
        }

        .period-status {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
            font-size: 10px;
            font-weight: 800;
        }

        .period-status.closed {
            background: #f1f5f9;
            color: #64748b;
        }

        .period-dates {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-top: 19px;
        }

        .period-date-box {
            padding: 12px;
            border-radius: 10px;
            background: #f8fafc;
        }

        .period-date-box span {
            display: block;
            color: #64748b;
            font-size: 10px;
        }

        .period-date-box strong {
            display: block;
            margin-top: 5px;
            color: #334155;
            font-size: 12px;
        }

        .period-programs {
            margin-top: 17px;
            padding-top: 15px;
            border-top: 1px solid #f1f5f9;
        }

        .period-programs h4 {
            margin: 0 0 10px;
            color: #334155;
            font-size: 12px;
            font-weight: 800;
        }

        .period-program-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .period-program-tag {
            padding: 6px 9px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            background: #fff;
            color: #475569;
            font-size: 10px;
        }

        /* ==============================
               EMPTY STATE
            ============================== */

        .pmb-empty {
            padding: 27px 22px;
            border: 1px dashed #cbd5e1;
            border-radius: 13px;
            background: #fff;
            text-align: center;
        }

        .pmb-empty-icon {
            display: grid;
            width: 48px;
            height: 48px;
            margin: 0 auto 12px;
            place-items: center;
            border-radius: 50%;
            background: #fef3c7;
            color: #92400e;
            font-size: 20px;
        }

        .pmb-empty h3 {
            margin: 0 0 6px;
            color: #334155;
            font-size: 14px;
            font-weight: 800;
        }

        .pmb-empty p {
            max-width: 550px;
            margin: 0 auto;
            color: #64748b;
            font-size: 12px;
            line-height: 1.8;
        }

        /* ==============================
               JALUR PENDAFTARAN
            ============================== */

        .path-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .path-card {
            padding: 19px;
            border: 1px solid #e5e7eb;
            border-radius: 13px;
            background: #fff;
        }

        .path-icon {
            display: grid;
            width: 42px;
            height: 42px;
            margin-bottom: 13px;
            place-items: center;
            border-radius: 11px;
            background: #fef3c7;
            color: #92400e;
            font-size: 17px;
        }

        .path-card h3 {
            margin: 0 0 7px;
            color: #1e293b;
            font-size: 14px;
            font-weight: 800;
        }

        .path-card p {
            margin: 0;
            color: #64748b;
            font-size: 11px;
            line-height: 1.8;
        }

        /* ==============================
               PERSYARATAN
            ============================== */

        .document-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .document-item {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 14px;
            border: 1px solid #e5e7eb;
            border-radius: 11px;
            background: #fff;
        }

        .document-check {
            display: grid;
            width: 30px;
            height: 30px;
            flex: 0 0 30px;
            place-items: center;
            border-radius: 9px;
            background: #ecfdf5;
            color: #047857;
            font-size: 12px;
        }

        .document-item h3 {
            margin: 0 0 4px;
            color: #334155;
            font-size: 12px;
            font-weight: 800;
        }

        .document-item p {
            margin: 0;
            color: #64748b;
            font-size: 10px;
            line-height: 1.7;
        }

        .document-label {
            display: inline-block;
            margin-top: 7px;
            color: #047857;
            font-size: 9px;
            font-weight: 800;
        }

        .document-label.optional {
            color: #64748b;
        }

        /* ==============================
               ALUR PENDAFTARAN
            ============================== */

        .steps-list {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
        }

        .step-card {
            padding: 16px 13px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
        }

        .step-number {
            display: grid;
            width: 32px;
            height: 32px;
            margin-bottom: 12px;
            place-items: center;
            border-radius: 9px;
            background: #fef3c7;
            color: #92400e;
            font-size: 12px;
            font-weight: 800;
        }

        .step-card h3 {
            margin: 0 0 6px;
            color: #334155;
            font-size: 11px;
            font-weight: 800;
        }

        .step-card p {
            margin: 0;
            color: #64748b;
            font-size: 10px;
            line-height: 1.7;
        }

        /* ==============================
               CATATAN & CTA
            ============================== */

        .pmb-note {
            margin-top: 20px;
            padding: 15px 17px;
            border-left: 4px solid #eab308;
            border-radius: 8px;
            background: #fffbeb;
            color: #78350f;
            font-size: 11px;
            line-height: 1.8;
        }

        .pmb-cta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-top: 32px;
            padding: 23px;
            border-radius: 14px;
            background: #1e3a56;
            color: #fff;
        }

        .pmb-cta h2 {
            margin: 0 0 5px;
            color: #fff;
            font-size: 17px;
            font-weight: 800;
        }

        .pmb-cta p {
            margin: 0;
            color: #cbd5e1;
            font-size: 11px;
        }

        /* ==============================
               RESPONSIVE
            ============================== */

        @media (max-width: 900px) {
            .steps-list {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .pmb-hero {
                padding: 25px 20px;
            }

            .pmb-summary {
                grid-template-columns: 1fr;
                gap: 9px;
            }

            .pmb-summary-card {
                padding: 13px;
            }

            .period-dates {
                grid-template-columns: 1fr;
            }

            .path-grid {
                grid-template-columns: 1fr;
            }

            .document-list {
                grid-template-columns: 1fr;
            }

            .steps-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .pmb-cta {
                align-items: flex-start;
                flex-direction: column;
            }

            .period-card-top {
                flex-direction: column;
            }
        }

        @media (max-width: 380px) {
            .steps-list {
                grid-template-columns: 1fr;
            }
        }
        </style>

        <!-- HERO -->
        <section class="pmb-hero">

            <span class="section-kicker">
                PENERIMAAN MAHASISWA BARU
            </span>

            <h2>
                Langkah Awal Menuju Masa Depanmu Dimulai di Sini
            </h2>

            <p>
                Temukan informasi periode penerimaan, pilihan jalur
                pendaftaran, persyaratan dokumen, dan tahapan
                pendaftaran mahasiswa baru Universitas Borobudur.
            </p>

            <div class="pmb-hero-actions">

                <a href="#jalur-pendaftaran" class="pmb-btn-primary">
                    <i class="fa-solid fa-route"></i>
                    Lihat Jalur Pendaftaran
                </a>

                <a href="#persyaratan" class="pmb-btn-outline">
                    <i class="fa-solid fa-file-lines"></i>
                    Persyaratan
                </a>

            </div>

        </section>

        <!-- RINGKASAN -->
        <section class="pmb-summary">

            <div class="pmb-summary-card">

                <div class="pmb-summary-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>

                <div>
                    <span>Periode dibuka</span>
                    <strong><?= $openPeriodCount ?></strong>
                </div>

            </div>

            <div class="pmb-summary-card">

                <div class="pmb-summary-icon">
                    <i class="fa-solid fa-route"></i>
                </div>

                <div>
                    <span>Jalur pendaftaran aktif</span>
                    <strong><?= count($registrationPaths) ?></strong>
                </div>

            </div>

            <div class="pmb-summary-card">

                <div class="pmb-summary-icon">
                    <i class="fa-solid fa-file-circle-check"></i>
                </div>

                <div>
                    <span>Jenis dokumen</span>
                    <strong><?= count($documents) ?></strong>
                </div>

            </div>

        </section>

        <!-- PERIODE PMB -->
        <section class="pmb-section" id="periode">

            <div class="pmb-section-heading">

                <div>
                    <span class="section-kicker">JADWAL PENERIMAAN</span>
                    <h2>Periode Pendaftaran</h2>
                    <p>
                        Periksa jadwal pendaftaran dan pengumuman
                        berdasarkan periode PMB yang telah dipublikasikan.
                    </p>
                </div>

            </div>

            <?php if (!empty($periods)): ?>

            <div class="period-list">

                <?php foreach ($periods as $period): ?>

                <article class="period-card">

                    <div class="period-card-top">

                        <div>

                            <h3>
                                <?= $e($period['period_name']) ?>
                            </h3>

                            <div class="period-meta">
                                Tahun Akademik
                                <?= $e($period['academic_year']) ?>
                                · Semester
                                <?= $e($period['semester']) ?>
                            </div>

                        </div>

                        <?php if ($period['status'] === 'open'): ?>

                        <span class="period-status">
                            <i class="fa-solid fa-circle-check"></i>
                            Pendaftaran Dibuka
                        </span>

                        <?php else: ?>

                        <span class="period-status closed">
                            <i class="fa-solid fa-circle-minus"></i>
                            Pendaftaran Ditutup
                        </span>

                        <?php endif; ?>

                    </div>

                    <div class="period-dates">

                        <div class="period-date-box">
                            <span>Pendaftaran dimulai</span>
                            <strong>
                                <?= $formatTanggal($period['registration_start']) ?>
                            </strong>
                        </div>

                        <div class="period-date-box">
                            <span>Batas pendaftaran</span>
                            <strong>
                                <?= $formatTanggal($period['registration_end']) ?>
                            </strong>
                        </div>

                        <div class="period-date-box">
                            <span>Pengumuman</span>
                            <strong>
                                <?= $formatTanggal($period['announcement_date']) ?>
                            </strong>
                        </div>

                    </div>

                    <?php
                            $periodPrograms = $openPrograms[$period['id']] ?? [];
                            ?>

                    <?php if ($period['status'] === 'open' && !empty($periodPrograms)): ?>

                    <div class="period-programs">

                        <h4>Program studi yang tersedia</h4>

                        <div class="period-program-tags">

                            <?php foreach ($periodPrograms as $program): ?>

                            <span class="period-program-tag">
                                <?= $e($program['program_name']) ?>
                                · <?= $e($program['level_name']) ?>
                            </span>

                            <?php endforeach; ?>

                        </div>

                    </div>

                    <?php elseif ($period['status'] === 'open'): ?>

                    <div class="period-programs">
                        <h4>Program studi</h4>
                        <p style="margin:0;color:#64748b;font-size:11px;">
                            Informasi program studi untuk periode ini
                            belum tersedia.
                        </p>
                    </div>

                    <?php endif; ?>

                </article>

                <?php endforeach; ?>

            </div>

            <?php else: ?>

            <div class="pmb-empty">

                <div class="pmb-empty-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>

                <h3>Jadwal Pendaftaran Belum Diumumkan</h3>

                <p>
                    Informasi periode penerimaan mahasiswa baru
                    belum tersedia. Silakan kunjungi halaman ini
                    secara berkala untuk memperoleh informasi
                    jadwal terbaru dari Universitas Borobudur.
                </p>

            </div>

            <?php endif; ?>

        </section>

        <!-- JALUR PENDAFTARAN -->
        <section class="pmb-section" id="jalur-pendaftaran">

            <div class="pmb-section-heading">

                <div>
                    <span class="section-kicker">PILIH JALURMU</span>
                    <h2>Jalur Pendaftaran</h2>
                    <p>
                        Pilih jalur pendaftaran yang sesuai dengan
                        latar belakang pendidikan dan kebutuhanmu.
                    </p>
                </div>

            </div>

            <?php if (!empty($registrationPaths)): ?>

            <div class="path-grid">

                <?php foreach ($registrationPaths as $index => $path): ?>

                <?php
                        $pathIcons = [
                            'fa-user-graduate',
                            'fa-right-left',
                            'fa-award'
                        ];

                        $pathIcon = $pathIcons[$index % count($pathIcons)];
                        ?>

                <article class="path-card">

                    <div class="path-icon">
                        <i class="fa-solid <?= $e($pathIcon) ?>"></i>
                    </div>

                    <h3>
                        <?= $e($path['path_name']) ?>
                    </h3>

                    <p>
                        <?= $e(
                                    $path['description']
                                    ?: 'Informasi jalur pendaftaran tersedia melalui bagian PMB Universitas Borobudur.'
                                ) ?>
                    </p>

                </article>

                <?php endforeach; ?>

            </div>

            <?php else: ?>

            <div class="pmb-empty">
                <h3>Informasi jalur belum tersedia</h3>
                <p>
                    Silakan hubungi bagian PMB untuk memperoleh
                    informasi jalur pendaftaran.
                </p>
            </div>

            <?php endif; ?>

        </section>

        <!-- PERSYARATAN DOKUMEN -->
        <section class="pmb-section" id="persyaratan">

            <div class="pmb-section-heading">

                <div>
                    <span class="section-kicker">PERSIAPKAN DOKUMEN</span>
                    <h2>Persyaratan Dokumen</h2>
                    <p>
                        Berikut daftar dokumen yang tercatat pada
                        sistem PMB. Perhatikan keterangan wajib
                        dan opsional pada setiap dokumen.
                    </p>
                </div>

            </div>

            <?php if (!empty($documents)): ?>

            <div class="document-list">

                <?php foreach ($documents as $document): ?>

                <article class="document-item">

                    <div class="document-check">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>

                    <div>

                        <h3>
                            <?= $e($document['document_name']) ?>
                        </h3>

                        <p>
                            <?= $e(
                                        $document['description']
                                        ?: 'Dokumen pendukung pendaftaran calon mahasiswa.'
                                    ) ?>
                        </p>

                        <?php if ((int) $document['is_required'] === 1): ?>

                        <span class="document-label">
                            <i class="fa-solid fa-asterisk"></i>
                            Dokumen wajib
                        </span>

                        <?php else: ?>

                        <span class="document-label optional">
                            Dokumen opsional
                        </span>

                        <?php endif; ?>

                    </div>

                </article>

                <?php endforeach; ?>

            </div>

            <?php else: ?>

            <div class="pmb-empty">
                <h3>Persyaratan dokumen belum tersedia</h3>
                <p>
                    Informasi dokumen pendaftaran belum dimasukkan
                    ke dalam sistem.
                </p>
            </div>

            <?php endif; ?>

            <div class="pmb-note">
                <strong>Perhatian:</strong>
                Daftar di atas mengikuti data dokumen yang tersimpan
                pada sistem PMB. Persyaratan tambahan atau ketentuan
                khusus dapat mengikuti kebijakan penerimaan pada
                periode yang bersangkutan.
            </div>

        </section>

        <!-- ALUR PENDAFTARAN -->
        <section class="pmb-section" id="alur">

            <div class="pmb-section-heading">

                <div>
                    <span class="section-kicker">LANGKAH PENDAFTARAN</span>
                    <h2>Bagaimana Cara Mendaftar?</h2>
                    <p>
                        Gambaran tahapan umum yang dapat kamu ikuti
                        untuk memulai proses pendaftaran.
                    </p>
                </div>

            </div>

            <div class="steps-list">

                <article class="step-card">
                    <span class="step-number">01</span>
                    <h3>Buat Akun</h3>
                    <p>
                        Daftarkan akun calon mahasiswa menggunakan
                        email dan nomor telepon aktif.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">02</span>
                    <h3>Lengkapi Biodata</h3>
                    <p>
                        Isi informasi pribadi dan data pendidikan
                        dengan benar.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">03</span>
                    <h3>Pilih Program</h3>
                    <p>
                        Tentukan jalur pendaftaran dan program studi
                        sesuai ketentuan periode.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">04</span>
                    <h3>Unggah Dokumen</h3>
                    <p>
                        Siapkan dan unggah dokumen yang diminta
                        melalui portal pendaftar.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">05</span>
                    <h3>Pantau Status</h3>
                    <p>
                        Periksa perkembangan proses pendaftaran
                        melalui dashboard pendaftar.
                    </p>
                </article>

            </div>

        </section>

        <!-- CTA -->
        <section class="pmb-cta">

            <div>
                <h2>Siap Memulai Perjalanan Akademikmu?</h2>

                <p>
                    Buat akun calon mahasiswa untuk memulai proses
                    pendaftaran melalui portal PMB.
                </p>
            </div>

            <a href="../register.php" class="pmb-btn-primary">
                Buat Akun Sekarang
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </section>

    </main>

    <?php include __DIR__ . '/../components/footer.php'; ?>

</div>