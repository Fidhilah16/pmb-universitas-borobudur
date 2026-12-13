<?php
<<<<<<< HEAD
declare(strict_types=1);

// Lokasi file: mahasiswa/pengumuman.php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth_mahasiswa.php';

$choices       = [];
$acceptedProdi = null;

if ($activeApplication) {
    try {
        $stmtCh = $pdo->prepare("
            SELECT ac.choice_priority,
                   sp.program_code, sp.program_name, sp.accreditation,
                   f.faculty_name, el.level_code, el.level_name
            FROM application_choices ac
            INNER JOIN study_programs sp ON ac.study_program_id = sp.id
            INNER JOIN faculties f ON sp.faculty_id = f.id
            INNER JOIN education_levels el ON sp.education_level_id = el.id
            WHERE ac.application_id = :app_id
            ORDER BY ac.choice_priority ASC
        ");
        $stmtCh->execute([':app_id' => (int) $activeApplication['id']]);
        $choices = $stmtCh->fetchAll();

        if (($activeApplication['status'] ?? '') === 'approved' and !empty($choices)) {
            $acceptedProdi = $choices[0];
        }
    } catch (PDOException $e) {
        error_log('[PMB-UNBOR mahasiswa/pengumuman.php] ' . $e->getMessage());
    }
}

// Mode Cetak / Simpan PDF Kartu Peserta atau Bukti Kelulusan (Tabel border="0")
if (isset($_GET['print']) and $_GET['print'] === '1' and $activeApplication) {
    $isAccepted = ($activeApplication['status'] ?? '') === 'approved';
    $docHeading = $isAccepted ? 'SURAT KETERANGAN LULUS SELEKSI PMB' : 'KARTU TANDA PESERTA PENDAFTARAN PMB';
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title><?= e($docHeading) ?> - <?= e($currentUserName) ?></title>
        <style>
            @page { size: A4 portrait; margin: 16mm; }
            body { font-family: Arial, Helvetica, sans-serif; color: #1E293B; font-size: 11px; margin: 0; padding: 0; }
            .no-print { background: #1E3A8A; color: #FFFFFF; padding: 10px 16px; text-align: right; }
            .no-print button { background: #F59E0B; color: #172554; border: none; padding: 7px 14px; font-weight: bold; border-radius: 6px; cursor: pointer; font-size: 12px; }
            @media print { .no-print { display: none; } }
            table { border-collapse: collapse; width: 100%; }
            td { padding: 6px 8px; vertical-align: top; }
        </style>
    </head>
    <body onload="window.print()">
        <div class="no-print">
            <button type="button" onclick="window.print()">Cetak / Simpan Sebagai PDF</button>
        </div>

        <!-- Kop Dokumen (Tabel border="0") -->
        <table border="0" cellpadding="0" cellspacing="0" style="border-bottom: 2px solid #1E3A8A; padding-bottom: 10px; margin-bottom: 16px;">
            <tr>
                <td style="width: 72%; padding-left: 0;">
                    <div style="font-size: 16px; font-weight: bold; color: #1E3A8A;"><?= e(strtoupper(CAMPUS_NAME)) ?></div>
                    <div style="font-size: 12px; font-weight: bold; color: #334155; margin-top: 2px;">PANITIA PENERIMAAN MAHASISWA BARU (PMB)</div>
                    <div style="font-size: 10px; color: #64748B; margin-top: 3px;"><?= e(CAMPUS_ADDRESS) ?> • Telp: <?= e(CAMPUS_PHONE) ?></div>
                </td>
                <td style="width: 28%; text-align: right; padding-right: 0; font-size: 10px; color: #475569;">
                    <strong>Tahun Akademik</strong><br>
                    <?= e($activeApplication['academic_year'] ?? '-') ?> (<?= e($activeApplication['semester'] ?? '-') ?>)
                </td>
            </tr>
        </table>

        <div style="text-align: center; font-size: 14px; font-weight: bold; color: #1E3A8A; margin: 14px 0; text-decoration: underline;">
            <?= e($docHeading) ?>
        </div>

        <!-- Identitas Peserta (Tabel border="0") -->
        <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 16px; background: #F8FAFC;">
            <tr>
                <td style="width: 28%; font-weight: bold;">Nomor Pendaftaran</td>
                <td style="width: 2%;">:</td>
                <td style="width: 70%; font-weight: bold; color: #1E3A8A;"><?= e($activeApplication['registration_number'] ?: ($currentApplicant['registration_number'] ?: '-')) ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Nama Lengkap</td>
                <td>:</td>
                <td><?= e($currentApplicant['full_name'] ?: $currentUserName) ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold;">NIK / NISN</td>
                <td>:</td>
                <td><?= e($currentApplicant['nik'] ?: '-') ?> / <?= e($currentApplicant['national_student_number'] ?: '-') ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Tempat, Tanggal Lahir</td>
                <td>:</td>
                <td><?= e($currentApplicant['birth_place'] ?: '-') ?>, <?= format_tanggal_indo($currentApplicant['birth_date']) ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Alamat Domisili</td>
                <td>:</td>
                <td><?= e($currentApplicant['address'] ?: '-') ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Gelombang & Jalur</td>
                <td>:</td>
                <td><?= e($activeApplication['period_name'] ?: '-') ?> — Jalur <?= e($activeApplication['path_name'] ?: '-') ?></td>
            </tr>
        </table>

        <?php if ($isAccepted and $acceptedProdi): ?>
            <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 18px; background: #ECFDF5;">
                <tr>
                    <td style="padding: 12px;">
                        <div style="font-size: 12px; font-weight: bold; color: #16A34A; margin-bottom: 4px;">
                            STATUS SELEKSI: DINYATAKAN LULUS / DITERIMA
                        </div>
                        <div>
                            Program Studi Tujuan: <strong>[<?= e($acceptedProdi['level_code']) ?>] <?= e($acceptedProdi['program_name']) ?></strong> — <?= e($acceptedProdi['faculty_name']) ?>
                        </div>
                    </td>
                </tr>
            </table>
        <?php else: ?>
            <table border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 18px;">
                <tr>
                    <td style="padding-left: 0; font-weight: bold; color: #1E3A8A;">Pilihan Program Studi:</td>
                </tr>
                <?php foreach ($choices as $ch): ?>
                    <tr>
                        <td style="padding-left: 12px;">
                            Pilihan <?= (int) $ch['choice_priority'] ?>: <strong>[<?= e($ch['level_code']) ?>] <?= e($ch['program_name']) ?></strong> (<?= e($ch['faculty_name']) ?>)
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <!-- Tanda Tangan (Tabel border="0") -->
        <table border="0" cellpadding="0" cellspacing="0" style="margin-top: 24px;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Jakarta, <?= format_tanggal_indo(date('Y-m-d')) ?><br>
                    Panitia PMB <?= e(CAMPUS_NAME) ?>,<br><br><br><br>
                    <strong>( __________________________ )</strong>
                </td>
            </tr>
        </table>
    </body>
    </html>
    <?php
    exit;
}

$pageTitle     = 'Hasil Seleksi & Kartu Peserta — ' . APP_NAME;
$mhsHeading    = 'Hasil Seleksi & Kartu Peserta';
$mhsSubheading = 'Pengumuman resmi kelulusan dan cetak dokumen bukti pendaftaran PMB';

$flash = get_flash();

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar_mahasiswa.php';
?>

<?php if ($flash): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-[#16A34A]">
        <i class="fa-solid fa-circle-check mr-1.5"></i> <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<?php if (!$activeApplication): ?>
    <div class="bg-white rounded-2xl p-8 border border-[#E2E8F0] text-center space-y-3">
        <h2 class="text-base sm:text-lg font-bold text-[#1E3A8A]">Belum Ada Data Pendaftaran</h2>
        <p class="text-xs sm:text-sm text-[#64748B] max-w-md mx-auto">
            Silakan lengkapi biodata, pilih program studi, dan unggah dokumen persyaratan terlebih dahulu untuk melihat status seleksi Anda.
        </p>
        <a href="<?= e(url('mahasiswa/biodata.php')) ?>"
           class="inline-block px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#1E3A8A] text-white">
            Mulai Pendaftaran
        </a>
    </div>
<?php else: ?>
    <?php $st = (string) ($activeApplication['status'] ?? 'draft'); ?>

    <!-- Kartu Status Utama -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-[#E2E8F0] space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E2E8F0]">
            <div>
                <span class="text-xs font-bold text-[#2563EB] uppercase tracking-wider">
                    No. Registrasi: <?= e($currentApplicant['registration_number'] ?: '-') ?>
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-[#1E293B] mt-1">
                    <?= e($activeApplication['period_name'] ?: '-') ?> (<?= e($activeApplication['academic_year'] ?: '-') ?>)
                </h2>
                <p class="text-xs text-[#64748B] mt-0.5">
                    Jalur Seleksi: <strong><?= e($activeApplication['path_name'] ?: '-') ?></strong>
                    <?php if (!empty($activeApplication['announcement_date'])): ?>
                        • Jadwal Pengumuman: <strong><?= format_tanggal_indo($activeApplication['announcement_date']) ?></strong>
                    <?php endif; ?>
                </p>
            </div>

            <a href="<?= e(url('mahasiswa/pengumuman.php?print=1')) ?>" target="_blank"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors shrink-0">
                <i class="fa-solid fa-print"></i>
                <?= $st === 'approved' ? 'Cetak Surat Kelulusan (PDF)' : 'Cetak Kartu Peserta (PDF)' ?>
            </a>
        </div>

        <!-- Banner Keputusan -->
        <?php if ($st === 'approved'): ?>
            <div class="p-6 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2">
                <div class="flex items-center gap-2.5 text-[#16A34A] font-extrabold text-base sm:text-lg">
                    <i class="fa-solid fa-circle-check text-xl"></i>
                    <span>SELAMAT! ANDA DINYATAKAN DITERIMA (LULUS SELEKSI)</span>
                </div>
                <?php if ($acceptedProdi): ?>
                    <p class="text-xs sm:text-sm text-[#1E293B]">
                        Anda diterima pada Program Studi:
                        <strong class="text-[#1E3A8A]">[<?= e($acceptedProdi['level_code']) ?>] <?= e($acceptedProdi['program_name']) ?></strong>
                        (<?= e($acceptedProdi['faculty_name']) ?>).
                    </p>
                <?php endif; ?>
                <p class="text-xs text-[#64748B]">
                    Silakan cetak Surat Keterangan Lulus di atas sebagai syarat proses daftar ulang dan pembayaran registrasi awal di Universitas Borobudur.
                </p>
            </div>
        <?php elseif ($st === 'revision'): ?>
            <div class="p-6 rounded-2xl bg-orange-50 border border-orange-200 space-y-2">
                <div class="flex items-center gap-2.5 text-[#EA580C] font-extrabold text-base">
                    <i class="fa-solid fa-triangle-exclamation text-xl"></i>
                    <span>BERKAS MEMERLUKAN REVISI / PERBAIKAN</span>
                </div>
                <p class="text-xs sm:text-sm text-[#1E293B]">
                    Panitia PMB meminta Anda memperbaiki atau mengunggah ulang dokumen persyaratan. Silakan periksa catatan panitia di bawah ini dan perbarui melalui menu Unggah Berkas.
                </p>
            </div>
        <?php elseif ($st === 'rejected'): ?>
            <div class="p-6 rounded-2xl bg-red-50 border border-red-200 space-y-2">
                <div class="flex items-center gap-2.5 text-[#DC2626] font-extrabold text-base">
                    <i class="fa-solid fa-circle-xmark text-xl"></i>
                    <span>MOHON MAAF, ANDA BELUM LULUS PADA GELOMBANG INI</span>
                </div>
                <p class="text-xs sm:text-sm text-[#1E293B]">
                    Terima kasih telah berpartisipasi dalam seleksi PMB Universitas Borobudur. Anda dapat menghubungi bagian admisi untuk informasi gelombang berikutnya.
                </p>
            </div>
        <?php elseif ($st === 'submitted' or $st === 'under_review'): ?>
            <div class="p-6 rounded-2xl bg-amber-50 border border-amber-200 space-y-2">
                <div class="flex items-center gap-2.5 text-[#D97706] font-extrabold text-base">
                    <i class="fa-solid fa-hourglass-half text-xl"></i>
                    <span>BERKAS SEDANG DALAM PROSES VERIFIKASI & SELEKSI PANITIA</span>
                </div>
                <p class="text-xs sm:text-sm text-[#1E293B]">
                    Formulir dan dokumen persyaratan Anda telah diterima. Panitia PMB sedang memeriksa kelengkapan berkas Anda sebelum menetapkan hasil kelulusan.
                </p>
            </div>
        <?php else: ?>
            <div class="p-6 rounded-2xl bg-slate-50 border border-[#E2E8F0] space-y-2">
                <div class="flex items-center gap-2.5 text-[#64748B] font-extrabold text-base">
                    <i class="fa-solid fa-pen-to-square text-xl"></i>
                    <span>STATUS FORMULIR MASIH DRAFT (BELUM DIKIRIM)</span>
                </div>
                <p class="text-xs sm:text-sm text-[#1E293B]">
                    Silakan selesaikan pengunggahan seluruh berkas wajib dan klik tombol <strong>Kirim Pendaftaran Final</strong> pada menu Unggah Berkas.
                </p>
            </div>
        <?php endif; ?>

        <?php if (!empty($activeApplication['admin_notes'])): ?>
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-xs sm:text-sm text-[#1E293B]">
                <strong class="text-[#1E3A8A] block mb-1"><i class="fa-solid fa-envelope-open-text mr-1"></i> Pesan Resmi Panitia PMB:</strong>
                <?= nl2br(e($activeApplication['admin_notes'])) ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer_admin.php'; ?>
=======
require_once __DIR__ . '/../config/auth.php';
auth_require_login();
$pageTitle = 'Pengumuman | PMB Universitas Borobudur';
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= auth_escape($pageTitle) ?></title>
<link rel="stylesheet" href="../assets/css/auth-standalone.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"></head>
<body class="auth-page-body"><div class="auth-page-shell">
<header class="auth-topbar"><a class="auth-brand" href="./"><span class="auth-brand-icon"><i class="fa-solid fa-graduation-cap"></i></span><span><strong>UNIVERSITAS BOROBUDUR</strong><small>AREA PENDAFTAR</small></span></a><a class="auth-back-link" href="./">Dashboard</a></header>
<main style="width:min(900px,calc(100% - 32px));margin:50px auto;background:white;padding:32px;border-radius:18px">
<span class="auth-kicker">AREA PENDAFTAR</span><h1>Pengumuman</h1><p>Informasi hasil seleksi dan pengumuman PMB akan ditampilkan di halaman ini.</p><p><a href="./">Kembali ke dashboard</a></p></main>
<footer class="auth-page-footer">© <?= date('Y') ?> Universitas Borobudur</footer></div></body></html>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
