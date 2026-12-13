<?php
declare(strict_types=1);

// Lokasi file: admin/laporan/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$periodFilter = isset($_GET['period_id']) ? (int) $_GET['period_id'] : 0;

// Export CSV langsung jika diminta
if (isset($_GET['export']) and $_GET['export'] === 'csv') {
    try {
        $sqlExport = "
            SELECT app.registration_number AS application_number, a.registration_number,
                   COALESCE(NULLIF(a.full_name, ''), u.full_name) AS full_name,
                   COALESCE(NULLIF(a.email, ''), u.email) AS email,
                   COALESCE(NULLIF(a.phone, ''), u.phone) AS phone,
                   a.gender, a.city, ap.period_name, ap.academic_year, rp.path_name,
                   sp1.program_name AS pilihan_1, sp2.program_name AS pilihan_2,
                   app.status, app.submitted_at
            FROM applications app
            INNER JOIN applicants a ON app.applicant_id = a.id
            INNER JOIN users u ON a.user_id = u.id
            LEFT JOIN admission_periods ap ON app.admission_period_id = ap.id
            LEFT JOIN registration_paths rp ON app.registration_path_id = rp.id
            LEFT JOIN application_choices ac1 ON ac1.application_id = app.id AND ac1.choice_priority = 1
            LEFT JOIN study_programs sp1 ON ac1.study_program_id = sp1.id
            LEFT JOIN application_choices ac2 ON ac2.application_id = app.id AND ac2.choice_priority = 2
            LEFT JOIN study_programs sp2 ON ac2.study_program_id = sp2.id
            WHERE 1=1
        ";
        $paramsExport = [];
        if ($periodFilter > 0) {
            $sqlExport .= " AND app.admission_period_id = :pid";
            $paramsExport[':pid'] = $periodFilter;
        }
        $sqlExport .= " ORDER BY app.id ASC";

        $stmtExp = $pdo->prepare($sqlExport);
        $stmtExp->execute($paramsExport);
        $rows = $stmtExp->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=rekap-pmb-unbor-' . date('Ymd-His') . '.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'No Pendaftaran', 'No Registrasi', 'Nama Lengkap', 'Email', 'No HP',
            'JK', 'Kota/Kabupaten', 'Gelombang', 'Tahun Akademik', 'Jalur Masuk',
            'Pilihan Prodi 1', 'Pilihan Prodi 2', 'Status', 'Tanggal Submit'
        ]);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['application_number'],
                $r['registration_number'],
                $r['full_name'],
                $r['email'],
                $r['phone'],
                $r['gender'],
                $r['city'],
                $r['period_name'],
                $r['academic_year'],
                $r['path_name'],
                $r['pilihan_1'],
                $r['pilihan_2'],
                $r['status'],
                $r['submitted_at'],
            ]);
        }
        fclose($out);
        exit;
    } catch (PDOException $e) {
        error_log('[PMB-UNBOR admin/laporan/index.php export] ' . $e->getMessage());
    }
}

// Cetak / Simpan PDF Rapi dengan Layout Tabel border="0"
if (isset($_GET['export']) and $_GET['export'] === 'pdf') {
    try {
        $selectedPeriodLabel = 'Semua Gelombang Pendaftaran';
        if ($periodFilter > 0) {
            $stmtP = $pdo->prepare("SELECT period_name, academic_year, semester FROM admission_periods WHERE id = :id LIMIT 1");
            $stmtP->execute([':id' => $periodFilter]);
            $pRow = $stmtP->fetch();
            if ($pRow) {
                $selectedPeriodLabel = $pRow['period_name'] . ' — TA ' . $pRow['academic_year'] . ' (' . $pRow['semester'] . ')';
            }
        }

        $wherePdf  = $periodFilter > 0 ? ' WHERE app.admission_period_id = :pid ' : '';
        $joinPdf   = $periodFilter > 0 ? ' AND app.admission_period_id = :pid ' : '';
        $paramsPdf = $periodFilter > 0 ? [':pid' => $periodFilter] : [];

        $stmtStatPdf = $pdo->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN app.status = 'submitted' THEN 1 ELSE 0 END) AS submitted,
                SUM(CASE WHEN app.status = 'under_review' THEN 1 ELSE 0 END) AS under_review,
                SUM(CASE WHEN app.status = 'approved' THEN 1 ELSE 0 END) AS accepted,
                SUM(CASE WHEN app.status = 'rejected' THEN 1 ELSE 0 END) AS rejected
            FROM applications app
            {$wherePdf}
        ");
        $stmtStatPdf->execute($paramsPdf);
        $statPdf = $stmtStatPdf->fetch() ?: ['total' => 0, 'submitted' => 0, 'under_review' => 0, 'accepted' => 0, 'rejected' => 0];

        $stmtProdiPdf = $pdo->prepare("
            SELECT sp.program_name, el.level_code, f.faculty_name,
                   COUNT(DISTINCT ac1.application_id) AS peminat_1,
                   COUNT(DISTINCT ac2.application_id) AS peminat_2,
                   COUNT(DISTINCT CASE WHEN app.status = 'approved' THEN app.id END) AS diterima
            FROM study_programs sp
            INNER JOIN education_levels el ON sp.education_level_id = el.id
            INNER JOIN faculties f ON sp.faculty_id = f.id
            LEFT JOIN application_choices ac1 ON ac1.study_program_id = sp.id AND ac1.choice_priority = 1
            LEFT JOIN applications app ON app.id = ac1.application_id {$joinPdf}
            LEFT JOIN application_choices ac2 ON ac2.study_program_id = sp.id AND ac2.choice_priority = 2
            WHERE sp.is_active = 1
            GROUP BY sp.id, sp.program_name, el.level_code, f.faculty_name
            ORDER BY f.id ASC, el.id ASC, sp.program_name ASC
        ");
        $stmtProdiPdf->execute($paramsPdf);
        $prodiPdf = $stmtProdiPdf->fetchAll();

        $stmtJalurPdf = $pdo->prepare("
            SELECT rp.path_name, COUNT(app.id) AS total_pendaftar
            FROM registration_paths rp
            LEFT JOIN applications app ON app.registration_path_id = rp.id {$joinPdf}
            GROUP BY rp.id, rp.path_name
            ORDER BY total_pendaftar DESC
        ");
        $stmtJalurPdf->execute($paramsPdf);
        $jalurPdf = $stmtJalurPdf->fetchAll();
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Laporan Rekapitulasi PMB - <?= e(CAMPUS_NAME) ?></title>
            <style>
                @page { size: A4 portrait; margin: 16mm 14mm; }
                body { font-family: Arial, Helvetica, sans-serif; color: #1E293B; font-size: 11px; margin: 0; padding: 0; }
                .no-print { background: #1E3A8A; color: #FFFFFF; padding: 10px 16px; text-align: right; }
                .no-print button { background: #F59E0B; color: #172554; border: none; padding: 7px 14px; font-weight: bold; border-radius: 6px; cursor: pointer; font-size: 12px; }
                @media print { .no-print { display: none; } }
                table { border-collapse: collapse; width: 100%; }
                .header-line { border-bottom: 2px solid #1E3A8A; padding-bottom: 10px; margin-bottom: 14px; }
                .section-title { font-size: 12px; font-weight: bold; color: #1E3A8A; text-transform: uppercase; padding: 12px 0 6px 0; }
                .summary-box { background: #F8FAFC; padding: 8px 10px; }
                .row-even { background: #F8FAFC; }
                .row-head { background: #1E3A8A; color: #FFFFFF; font-weight: bold; }
                td, th { padding: 6px 8px; vertical-align: top; }
            </style>
        </head>
        <body onload="window.print()">
            <div class="no-print">
                <button type="button" onclick="window.print()">Cetak / Simpan Sebagai PDF</button>
            </div>

            <!-- KOP LAPORAN (TABEL BORDER 0) -->
            <table border="0" cellpadding="0" cellspacing="0" class="header-line">
                <tr>
                    <td style="width: 70%; padding-left: 0;">
                        <div style="font-size: 16px; font-weight: bold; color: #1E3A8A;"><?= e(strtoupper(CAMPUS_NAME)) ?></div>
                        <div style="font-size: 12px; font-weight: bold; color: #334155; margin-top: 2px;">PANITIA PENERIMAAN MAHASISWA BARU (PMB)</div>
                        <div style="font-size: 10px; color: #64748B; margin-top: 3px;"><?= e(CAMPUS_ADDRESS) ?> • Telp: <?= e(CAMPUS_PHONE) ?></div>
                    </td>
                    <td style="width: 30%; text-align: right; padding-right: 0; font-size: 10px; color: #475569;">
                        <strong>LAPORAN REKAPITULASI</strong><br>
                        Dicetak: <?= format_tanggal_indo(date('Y-m-d H:i:s'), true) ?><br>
                        Oleh: <?= e($_SESSION['full_name'] ?? 'Administrator') ?>
                    </td>
                </tr>
            </table>

            <!-- INFORMASI GELOMBANG (TABEL BORDER 0) -->
            <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 10px;">
                <tr>
                    <td style="width: 18%; padding-left: 0; font-weight: bold;">Periode Seleksi</td>
                    <td style="width: 2%;">:</td>
                    <td style="width: 80%;"><?= e($selectedPeriodLabel) ?></td>
                </tr>
            </table>

            <!-- RINGKASAN STATUS PENDAFTAR (TABEL BORDER 0) -->
            <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 14px;">
                <tr>
                    <td class="summary-box" style="width: 20%; text-align: center;">
                        <div style="font-size: 10px; color: #64748B;">Total Pendaftar</div>
                        <div style="font-size: 16px; font-weight: bold; color: #1E3A8A; margin-top: 2px;"><?= (int) $statPdf['total'] ?></div>
                    </td>
                    <td class="summary-box" style="width: 20%; text-align: center;">
                        <div style="font-size: 10px; color: #64748B;">Menunggu Verifikasi</div>
                        <div style="font-size: 16px; font-weight: bold; color: #D97706; margin-top: 2px;"><?= (int) $statPdf['submitted'] ?></div>
                    </td>
                    <td class="summary-box" style="width: 20%; text-align: center;">
                        <div style="font-size: 10px; color: #64748B;">Sedang Diperiksa</div>
                        <div style="font-size: 16px; font-weight: bold; color: #2563EB; margin-top: 2px;"><?= (int) $statPdf['under_review'] ?></div>
                    </td>
                    <td class="summary-box" style="width: 20%; text-align: center;">
                        <div style="font-size: 10px; color: #64748B;">Diterima (Lulus)</div>
                        <div style="font-size: 16px; font-weight: bold; color: #16A34A; margin-top: 2px;"><?= (int) $statPdf['accepted'] ?></div>
                    </td>
                    <td class="summary-box" style="width: 20%; text-align: center;">
                        <div style="font-size: 10px; color: #64748B;">Tidak Lulus</div>
                        <div style="font-size: 16px; font-weight: bold; color: #DC2626; margin-top: 2px;"><?= (int) $statPdf['rejected'] ?></div>
                    </td>
                </tr>
            </table>

            <!-- TABEL REKAP PROGRAM STUDI (TABEL BORDER 0) -->
            <div class="section-title">A. Rekapitulasi Pendaftar per Program Studi</div>
            <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 14px;">
                <tr class="row-head">
                    <th style="width: 6%; text-align: center;">No</th>
                    <th style="width: 36%; text-align: left;">Program Studi</th>
                    <th style="width: 28%; text-align: left;">Fakultas</th>
                    <th style="width: 10%; text-align: center;">Pilihan 1</th>
                    <th style="width: 10%; text-align: center;">Pilihan 2</th>
                    <th style="width: 10%; text-align: center;">Diterima</th>
                </tr>
                <?php foreach ($prodiPdf as $idx => $row): ?>
                    <tr class="<?= $idx % 2 === 1 ? 'row-even' : '' ?>">
                        <td style="text-align: center;"><?= $idx + 1 ?></td>
                        <td><strong>[<?= e($row['level_code']) ?>]</strong> <?= e($row['program_name']) ?></td>
                        <td><?= e($row['faculty_name']) ?></td>
                        <td style="text-align: center; font-weight: bold;"><?= (int) $row['peminat_1'] ?></td>
                        <td style="text-align: center;"><?= (int) $row['peminat_2'] ?></td>
                        <td style="text-align: center; font-weight: bold; color: #16A34A;"><?= (int) $row['diterima'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <!-- TABEL REKAP JALUR MASUK (TABEL BORDER 0) -->
            <div class="section-title">B. Distribusi Pendaftar per Jalur Seleksi</div>
            <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 24px;">
                <tr class="row-head">
                    <th style="width: 8%; text-align: center;">No</th>
                    <th style="width: 72%; text-align: left;">Nama Jalur Pendaftaran</th>
                    <th style="width: 20%; text-align: center;">Jumlah Pendaftar</th>
                </tr>
                <?php foreach ($jalurPdf as $idx => $jRow): ?>
                    <tr class="<?= $idx % 2 === 1 ? 'row-even' : '' ?>">
                        <td style="text-align: center;"><?= $idx + 1 ?></td>
                        <td><?= e($jRow['path_name']) ?></td>
                        <td style="text-align: center; font-weight: bold;"><?= (int) $jRow['total_pendaftar'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <!-- TANDA TANGAN PENGESAHAN (TABEL BORDER 0) -->
            <table border="0" cellpadding="0" cellspacing="0" style="margin-top: 20px;">
                <tr>
                    <td style="width: 65%;"></td>
                    <td style="width: 35%; text-align: center;">
                        Jakarta, <?= format_tanggal_indo(date('Y-m-d')) ?><br>
                        Ketua Panitia PMB <?= e(CAMPUS_NAME) ?>,<br><br><br><br>
                        <strong>( __________________________ )</strong>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        <?php
        exit;
    } catch (PDOException $e) {
        error_log('[PMB-UNBOR admin/laporan/index.php pdf] ' . $e->getMessage());
    }
}

$pageTitle           = 'Laporan & Rekap PMB — ' . APP_NAME;
$adminPageHeading    = 'Laporan & Rekapitulasi PMB';
$adminPageSubheading = 'Statistik pendaftar per program studi, jalur seleksi, dan ekspor data ke CSV';

$periods     = [];
$rekapProdi  = [];
$rekapJalur  = [];
$totalStatus = [
    'total'        => 0,
    'submitted'    => 0,
    'under_review' => 0,
    'accepted'     => 0,
    'rejected'     => 0,
];

try {
    $periods = $pdo->query("SELECT id, period_name, academic_year FROM admission_periods ORDER BY id DESC")->fetchAll();

    $whereClause = '';
    $params      = [];
    if ($periodFilter > 0) {
        $whereClause = ' WHERE app.admission_period_id = :pid ';
        $params[':pid'] = $periodFilter;
    }

    // Ringkasan status
    $stmtStat = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN app.status = 'submitted' THEN 1 ELSE 0 END) AS submitted,
            SUM(CASE WHEN app.status = 'under_review' THEN 1 ELSE 0 END) AS under_review,
            SUM(CASE WHEN app.status = 'approved' THEN 1 ELSE 0 END) AS accepted,
            SUM(CASE WHEN app.status = 'rejected' THEN 1 ELSE 0 END) AS rejected
        FROM applications app
        {$whereClause}
    ");
    $stmtStat->execute($params);
    $statRow = $stmtStat->fetch();
    if ($statRow) {
        $totalStatus['total']        = (int) $statRow['total'];
        $totalStatus['submitted']    = (int) $statRow['submitted'];
        $totalStatus['under_review'] = (int) $statRow['under_review'];
        $totalStatus['accepted']     = (int) $statRow['accepted'];
        $totalStatus['rejected']     = (int) $statRow['rejected'];
    }

    // Rekap per Program Studi
    $joinFilter = $periodFilter > 0 ? ' AND app.admission_period_id = :pid ' : '';
    $stmtProdi = $pdo->prepare("
        SELECT sp.program_name, el.level_code, f.faculty_name,
               COUNT(DISTINCT ac1.application_id) AS peminat_pilihan_1,
               COUNT(DISTINCT ac2.application_id) AS peminat_pilihan_2,
               COUNT(DISTINCT CASE WHEN app.status = 'approved' THEN app.id END) AS total_diterima
        FROM study_programs sp
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        INNER JOIN faculties f ON sp.faculty_id = f.id
        LEFT JOIN application_choices ac1 ON ac1.study_program_id = sp.id AND ac1.choice_priority = 1
        LEFT JOIN applications app ON app.id = ac1.application_id {$joinFilter}
        LEFT JOIN application_choices ac2 ON ac2.study_program_id = sp.id AND ac2.choice_priority = 2
        WHERE sp.is_active = 1
        GROUP BY sp.id, sp.program_name, el.level_code, f.faculty_name
        ORDER BY peminat_pilihan_1 DESC, sp.program_name ASC
    ");
    $stmtProdi->execute($params);
    $rekapProdi = $stmtProdi->fetchAll();

    // Rekap per Jalur Masuk
    $stmtJalur = $pdo->prepare("
        SELECT rp.path_name, COUNT(app.id) AS total_pendaftar
        FROM registration_paths rp
        LEFT JOIN applications app ON app.registration_path_id = rp.id {$joinFilter}
        GROUP BY rp.id, rp.path_name
        ORDER BY total_pendaftar DESC
    ");
    $stmtJalur->execute($params);
    $rekapJalur = $stmtJalur->fetchAll();

} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/laporan/index.php] ' . $e->getMessage());
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
require_once dirname(__DIR__, 2) . '/includes/sidebar.php';
?>

<!-- Filter & Tombol Export -->
<div class="bg-white p-5 rounded-2xl border border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <form method="GET" action="" class="flex flex-wrap items-center gap-3">
        <label for="period_id" class="text-xs font-semibold text-[#1E293B]">Filter Gelombang:</label>
        <select id="period_id" name="period_id" onchange="this.form.submit()"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            <option value="0">Semua Gelombang</option>
            <?php foreach ($periods as $per): ?>
                <option value="<?= (int) $per['id'] ?>" <?= $periodFilter === (int) $per['id'] ? 'selected' : '' ?>>
                    <?= e($per['period_name']) ?> (<?= e($per['academic_year']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <div class="flex flex-wrap items-center gap-2.5">
        <a href="<?= e(url('admin/laporan/index.php?export=pdf&period_id=' . $periodFilter)) ?>" target="_blank"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-[#DC2626] text-white hover:bg-red-700 transition-colors">
            <i class="fa-solid fa-file-pdf"></i> Cetak / Simpan PDF
        </a>
        <a href="<?= e(url('admin/laporan/index.php?export=csv&period_id=' . $periodFilter)) ?>"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-[#16A34A] text-white hover:bg-emerald-700 transition-colors">
            <i class="fa-solid fa-file-csv"></i> Unduh Rekap CSV (Excel)
        </a>
    </div>
</div>

<!-- Ringkasan Angka -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="bg-white p-5 rounded-2xl border border-[#E2E8F0]">
        <span class="text-xs text-[#64748B]">Total Pendaftar</span>
        <p class="text-2xl font-bold text-[#1E3A8A] mt-1"><?= $totalStatus['total'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E2E8F0]">
        <span class="text-xs text-[#64748B]">Menunggu Verifikasi</span>
        <p class="text-2xl font-bold text-[#D97706] mt-1"><?= $totalStatus['submitted'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E2E8F0]">
        <span class="text-xs text-[#64748B]">Sedang Diperiksa</span>
        <p class="text-2xl font-bold text-[#2563EB] mt-1"><?= $totalStatus['under_review'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E2E8F0]">
        <span class="text-xs text-[#64748B]">Diterima (Lulus)</span>
        <p class="text-2xl font-bold text-[#16A34A] mt-1"><?= $totalStatus['accepted'] ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E2E8F0]">
        <span class="text-xs text-[#64748B]">Tidak Lulus</span>
        <p class="text-2xl font-bold text-[#DC2626] mt-1"><?= $totalStatus['rejected'] ?></p>
    </div>
</div>

<!-- Tabel Rekap per Program Studi -->
<div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
    <div class="px-6 py-4 border-b border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A]">Rekapitulasi Pendaftar per Program Studi</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                    <th class="py-3 px-4">Program Studi</th>
                    <th class="py-3 px-4">Fakultas</th>
                    <th class="py-3 px-4 text-center">Pilihan 1</th>
                    <th class="py-3 px-4 text-center">Pilihan 2</th>
                    <th class="py-3 px-4 text-center">Diterima</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                <?php foreach ($rekapProdi as $rp): ?>
                    <tr>
                        <td class="py-3 px-4 font-semibold text-[#1E293B]">
                            [<?= e($rp['level_code']) ?>] <?= e($rp['program_name']) ?>
                        </td>
                        <td class="py-3 px-4 text-xs text-[#64748B]"><?= e($rp['faculty_name']) ?></td>
                        <td class="py-3 px-4 text-center font-bold text-[#1E3A8A]"><?= (int) $rp['peminat_pilihan_1'] ?></td>
                        <td class="py-3 px-4 text-center text-[#64748B]"><?= (int) $rp['peminat_pilihan_2'] ?></td>
                        <td class="py-3 px-4 text-center font-bold text-[#16A34A]"><?= (int) $rp['total_diterima'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Rekap per Jalur Masuk -->
<div class="bg-white rounded-2xl p-6 border border-[#E2E8F0]">
    <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Distribusi Pendaftar per Jalur Seleksi</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <?php foreach ($rekapJalur as $rj): ?>
            <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between">
                <span class="text-xs sm:text-sm font-semibold text-[#1E293B]"><?= e($rj['path_name']) ?></span>
                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-[#1E3A8A] text-white">
                    <?= (int) $rj['total_pendaftar'] ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>