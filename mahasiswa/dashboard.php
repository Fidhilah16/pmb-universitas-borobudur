<?php
declare(strict_types=1);

// Lokasi file: mahasiswa/dashboard.php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth_mahasiswa.php';

$pageTitle     = 'Dashboard Mahasiswa — ' . APP_NAME;
$mhsHeading    = 'Selamat Datang, ' . $currentUserName;
$mhsSubheading = 'Pantau progres pendaftaran dan status seleksi Anda di Universitas Borobudur';

$flash = get_flash();

// Cek kelengkapan 4 tahapan pendaftaran sesuai kolom tabel applicants di db_pmb_unbor
$biodataComplete = !empty($currentApplicant['nik'])
    and !empty($currentApplicant['birth_place'])
    and !empty($currentApplicant['birth_date'])
    and !empty($currentApplicant['gender'])
    and !empty($currentApplicant['address']);

$choicesCount    = 0;
$docsUploaded    = 0;
$docsVerified    = 0;
$requiredDocsCnt = 0;
$choicesList     = [];
$announcements   = [];

try {
    $stmtReq = $pdo->query("SELECT COUNT(*) FROM document_types WHERE is_active = 1 AND is_required = 1");
    $requiredDocsCnt = (int) $stmtReq->fetchColumn();

    if ($activeApplication) {
        $appId = (int) $activeApplication['id'];

        $stmtCh = $pdo->prepare("
            SELECT ac.choice_priority, sp.program_name, el.level_code, f.faculty_name
            FROM application_choices ac
            INNER JOIN study_programs sp ON ac.study_program_id = sp.id
            INNER JOIN education_levels el ON sp.education_level_id = el.id
            INNER JOIN faculties f ON sp.faculty_id = f.id
            WHERE ac.application_id = :app_id
            ORDER BY ac.choice_priority ASC
        ");
        $stmtCh->execute([':app_id' => $appId]);
        $choicesList  = $stmtCh->fetchAll();
        $choicesCount = count($choicesList);

        $stmtDocStat = $pdo->prepare("
            SELECT
                COUNT(*) AS total_up,
                SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) AS total_ver
            FROM application_documents
            WHERE application_id = :app_id
        ");
        $stmtDocStat->execute([':app_id' => $appId]);
        $dRow = $stmtDocStat->fetch();
        if ($dRow) {
            $docsUploaded = (int) $dRow['total_up'];
            $docsVerified = (int) $dRow['total_ver'];
        }
    }

    // Ambil pengumuman & panduan khusus mahasiswa / umum
    $announcements = $pdo->query("
        SELECT id, content_type, title, excerpt, published_at, created_at
        FROM pmb_contents
        WHERE status = 'published' AND audience IN ('student', 'both')
        ORDER BY is_featured DESC, published_at DESC, id DESC
        LIMIT 4
    ")->fetchAll();

} catch (PDOException $e) {
    error_log('[PMB-UNBOR mahasiswa/dashboard.php] ' . $e->getMessage());
}

$statusMap = [
    'draft'        => ['label' => 'Draft (Belum Dikirim)', 'class' => 'bg-slate-100 text-[#64748B]', 'icon' => 'fa-pen-to-square'],
    'submitted'    => ['label' => 'Menunggu Verifikasi Panitia', 'class' => 'bg-amber-100 text-[#D97706]', 'icon' => 'fa-clock'],
    'under_review' => ['label' => 'Sedang Diperiksa', 'class' => 'bg-blue-100 text-[#2563EB]', 'icon' => 'fa-magnifying-glass'],
    'revision'     => ['label' => 'Perlu Revisi Berkas', 'class' => 'bg-orange-100 text-[#EA580C]', 'icon' => 'fa-triangle-exclamation'],
    'approved'     => ['label' => 'SELAMAT! ANDA DITERIMA', 'class' => 'bg-emerald-100 text-[#16A34A]', 'icon' => 'fa-circle-check'],
    'rejected'     => ['label' => 'Belum Lulus Seleksi', 'class' => 'bg-red-100 text-[#DC2626]', 'icon' => 'fa-circle-xmark'],
];

$curAppStatus = $activeApplication['status'] ?? 'draft';
$badgeInfo    = $statusMap[$curAppStatus] ?? $statusMap['draft'];

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar_mahasiswa.php';
?>

<?php if ($flash): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-[#16A34A]">
        <i class="fa-solid fa-circle-check mr-1.5"></i> <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<!-- Banner Status Pendaftaran -->
<div class="bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] rounded-2xl p-6 sm:p-7 text-white flex flex-col md:flex-row md:items-center justify-between gap-5">
    <div class="space-y-1.5">
        <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-white/15 text-amber-300">
            No. Registrasi: <?= e($currentApplicant['registration_number'] ?? '-') ?>
        </span>
        <h2 class="text-lg sm:text-2xl font-bold">
            <?= $activeApplication ? e($activeApplication['period_name'] . ' (' . $activeApplication['academic_year'] . ')') : 'Anda Belum Memilih Gelombang Pendaftaran' ?>
        </h2>
        <p class="text-xs sm:text-sm text-blue-100">
            <?php if ($activeApplication): ?>
                No. Registrasi: <strong><?= e($currentApplicant['registration_number'] ?: '-') ?></strong> • Jalur <?= e($activeApplication['path_name'] ?: '-') ?>
            <?php else: ?>
                Mulai lengkapi biodata diri dan pilih program studi impian Anda sekarang.
            <?php endif; ?>
        </p>
    </div>

    <div class="shrink-0 flex flex-col items-start md:items-end gap-2">
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold <?= e($badgeInfo['class']) ?>">
            <i class="fa-solid <?= e($badgeInfo['icon']) ?>"></i>
            <?= e($badgeInfo['label']) ?>
        </span>
        <?php if (!$activeApplication): ?>
            <a href="<?= e(url('mahasiswa/biodata.php')) ?>"
               class="px-4 py-2 rounded-xl text-xs font-bold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-colors">
                Mulai Isi Biodata <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        <?php elseif ($curAppStatus === 'approved'): ?>
            <a href="<?= e(url('mahasiswa/pengumuman.php')) ?>"
               class="px-4 py-2 rounded-xl text-xs font-bold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-colors">
                Cetak Bukti Kelulusan <i class="fa-solid fa-print ml-1"></i>
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- 4 Langkah Alur Pendaftaran -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Step 1 -->
    <a href="<?= e(url('mahasiswa/biodata.php')) ?>" class="bg-white p-5 rounded-2xl border border-[#E2E8F0] hover:border-[#2563EB] transition-colors block">
        <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center">1</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $biodataComplete ? 'bg-emerald-100 text-[#16A34A]' : 'bg-amber-100 text-[#D97706]' ?>">
                <?= $biodataComplete ? 'Lengkap' : 'Belum Lengkap' ?>
            </span>
        </div>
        <h3 class="text-sm font-bold text-[#1E293B]">Biodata & Pendidikan</h3>
        <p class="text-xs text-[#64748B] mt-1">Data pribadi, asal sekolah, dan orang tua/wali.</p>
    </a>

    <!-- Step 2 -->
    <a href="<?= e(url('mahasiswa/pendaftaran.php')) ?>" class="bg-white p-5 rounded-2xl border border-[#E2E8F0] hover:border-[#2563EB] transition-colors block">
        <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center">2</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $choicesCount > 0 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-amber-100 text-[#D97706]' ?>">
                <?= $choicesCount > 0 ? $choicesCount . ' Prodi Dipilih' : 'Belum Dipilih' ?>
            </span>
        </div>
        <h3 class="text-sm font-bold text-[#1E293B]">Pilihan Program Studi</h3>
        <p class="text-xs text-[#64748B] mt-1">Pilih gelombang, jalur masuk, dan maks. 2 prodi.</p>
    </a>

    <!-- Step 3 -->
    <a href="<?= e(url('mahasiswa/dokumen.php')) ?>" class="bg-white p-5 rounded-2xl border border-[#E2E8F0] hover:border-[#2563EB] transition-colors block">
        <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center">3</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= ($requiredDocsCnt > 0 and $docsUploaded >= $requiredDocsCnt) ? 'bg-emerald-100 text-[#16A34A]' : 'bg-amber-100 text-[#D97706]' ?>">
                <?= $docsUploaded ?> Berkas Diunggah
            </span>
        </div>
        <h3 class="text-sm font-bold text-[#1E293B]">Unggah Persyaratan</h3>
        <p class="text-xs text-[#64748B] mt-1"><?= $docsVerified ?> dokumen telah diverifikasi panitia.</p>
    </a>

    <!-- Step 4 -->
    <a href="<?= e(url('mahasiswa/pengumuman.php')) ?>" class="bg-white p-5 rounded-2xl border border-[#E2E8F0] hover:border-[#2563EB] transition-colors block">
        <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center">4</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $curAppStatus === 'approved' ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                <?= $curAppStatus === 'approved' ? 'Lulus' : 'Cek Hasil' ?>
            </span>
        </div>
        <h3 class="text-sm font-bold text-[#1E293B]">Pengumuman & Kartu</h3>
        <p class="text-xs text-[#64748B] mt-1">Lihat hasil seleksi dan cetak kartu peserta.</p>
    </a>
</div>

<!-- Grid Ringkasan Pilihan Prodi & Pengumuman -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-6 bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-[#1E3A8A]">Pilihan Program Studi Anda</h3>
            <a href="<?= e(url('mahasiswa/pendaftaran.php')) ?>" class="text-xs font-semibold text-[#2563EB] hover:underline">
                Kelola Pilihan
            </a>
        </div>

        <?php if (!empty($choicesList)): ?>
            <div class="space-y-3">
                <?php foreach ($choicesList as $ch): ?>
                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between gap-3">
                        <div>
                            <span class="text-[11px] font-bold text-[#2563EB]">Pilihan <?= (int) $ch['choice_priority'] ?></span>
                            <h4 class="text-sm font-bold text-[#1E293B]"><?= e($ch['level_code']) ?> <?= e($ch['program_name']) ?></h4>
                            <p class="text-xs text-[#64748B]"><?= e($ch['faculty_name']) ?></p>
                        </div>
                        <?php if ($curAppStatus === 'approved' and (int) $ch['choice_priority'] === 1): ?>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-[#16A34A]">Diterima</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-6 rounded-xl bg-[#F8FAFC] text-center space-y-2">
                <p class="text-xs sm:text-sm text-[#64748B]">Anda belum menentukan pilihan program studi.</p>
                <a href="<?= e(url('mahasiswa/pendaftaran.php')) ?>" class="inline-block px-4 py-2 rounded-xl text-xs font-semibold bg-[#1E3A8A] text-white">
                    Pilih Program Studi Sekarang
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($activeApplication['admin_notes'])): ?>
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs sm:text-sm text-[#1E293B]">
                <strong class="text-[#D97706] block mb-1"><i class="fa-solid fa-comment-dots mr-1"></i> Catatan Panitia PMB:</strong>
                <?= nl2br(e($activeApplication['admin_notes'])) ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Info & Panduan PMB -->
    <div class="lg:col-span-6 bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
        <h3 class="text-base font-bold text-[#1E3A8A]">Informasi & Panduan Terbaru</h3>

        <?php if (!empty($announcements)): ?>
            <div class="divide-y divide-[#E2E8F0]">
                <?php foreach ($announcements as $ann): ?>
                    <div class="py-3 first:pt-0 last:pb-0">
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-[#1E3A8A] uppercase">
                            <?= e($ann['content_type'] === 'guide' ? 'Panduan' : 'Pengumuman') ?>
                        </span>
                        <h4 class="text-xs sm:text-sm font-bold text-[#1E293B] mt-1"><?= e($ann['title']) ?></h4>
                        <?php if (!empty($ann['excerpt'])): ?>
                            <p class="text-xs text-[#64748B] mt-0.5 line-clamp-2"><?= e($ann['excerpt']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-xs sm:text-sm text-[#64748B]">Belum ada pengumuman terbaru.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer_admin.php'; ?>