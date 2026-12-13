<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth_admin.php';

$pageTitle           = 'Dashboard Admin — ' . APP_NAME;
$adminPageHeading    = 'Dashboard Administrator';
$adminPageSubheading = 'Ringkasan data penerimaan mahasiswa baru dan status verifikasi terkini';

$flash = get_flash();

$metrics = [
    'total_applications' => 0,
    'pending_review'     => 0,
    'accepted'           => 0,
    'pending_docs'       => 0,
    'active_programs'    => 0,
];
$activePeriod       = null;
$recentApplications = [];
$prodiSummary       = [];

try {
    // 1. Periode Aktif
    $activePeriod = $pdo->query("
        SELECT id, period_name, academic_year, semester, registration_start, registration_end
        FROM admission_periods
        WHERE status = 'open'
        ORDER BY registration_end ASC
        LIMIT 1
    ")->fetch() ?: null;

    // 2. Metrik Utama
    $metrics['total_applications'] = (int) $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();

    $metrics['pending_review'] = (int) $pdo->query("
        SELECT COUNT(*) FROM applications
        WHERE status IN ('submitted', 'under_review', 'pending')
    ")->fetchColumn();

    $metrics['accepted'] = (int) $pdo->query("
        SELECT COUNT(*) FROM applications
        WHERE status = 'accepted'
    ")->fetchColumn();

    $metrics['pending_docs'] = (int) $pdo->query("
        SELECT COUNT(*) FROM application_documents
        WHERE verification_status = 'pending'
    ")->fetchColumn();

    $metrics['active_programs'] = (int) $pdo->query("
        SELECT COUNT(*) FROM study_programs WHERE is_active = 1
    ")->fetchColumn();

    // 3. Pendaftar Terbaru (8 Data Terakhir)
    $recentApplications = $pdo->query("
        SELECT app.id, app.application_number, app.status, app.submitted_at, app.created_at,
               u.full_name, u.email,
               a.registration_number,
               rp.path_name,
               sp.program_name, el.level_code
        FROM applications app
        INNER JOIN applicants a ON app.applicant_id = a.id
        INNER JOIN users u ON a.user_id = u.id
        LEFT JOIN registration_paths rp ON app.registration_path_id = rp.id
        LEFT JOIN application_choices ac ON ac.application_id = app.id AND ac.choice_order = 1
        LEFT JOIN study_programs sp ON ac.study_program_id = sp.id
        LEFT JOIN education_levels el ON sp.education_level_id = el.id
        ORDER BY app.created_at DESC, app.id DESC
        LIMIT 8
    ")->fetchAll();

    // 4. Rekap Peminat per Program Studi (Pilihan 1)
    $prodiSummary = $pdo->query("
        SELECT sp.program_name, el.level_code, f.faculty_code,
               COUNT(ac.id) AS total_peminat
        FROM study_programs sp
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        INNER JOIN faculties f ON sp.faculty_id = f.id
        LEFT JOIN application_choices ac ON ac.study_program_id = sp.id AND ac.choice_order = 1
        WHERE sp.is_active = 1
        GROUP BY sp.id, sp.program_name, el.level_code, f.faculty_code
        ORDER BY total_peminat DESC, sp.program_name ASC
        LIMIT 6
    ")->fetchAll();

} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/dashboard.php] ' . $e->getMessage());
}

$statusBadges = [
    'draft'        => ['label' => 'Draft', 'class' => 'bg-slate-100 text-[#64748B]'],
    'submitted'    => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-[#D97706]'],
    'under_review' => ['label' => 'Sedang Diperiksa', 'class' => 'bg-blue-100 text-[#2563EB]'],
    'accepted'     => ['label' => 'Diterima', 'class' => 'bg-emerald-100 text-[#16A34A]'],
    'rejected'     => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-[#DC2626]'],
];

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<?php if ($flash): ?>
    <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-xs sm:text-sm text-[#1E3A8A]">
        <i class="fa-solid fa-circle-info mr-1.5"></i> <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<!-- Banner Periode Aktif -->
<div class="bg-gradient-to-r from-[#172554] via-[#1E3A8A] to-[#1D4ED8] rounded-2xl p-6 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/15 text-[#F59E0B] mb-2">
            <i class="fa-solid fa-calendar-check"></i> Status Gelombang PMB
        </span>
        <?php if ($activePeriod): ?>
            <h2 class="text-lg sm:text-xl font-bold">
                <?= e($activePeriod['period_name']) ?> — Tahun Akademik <?= e($activePeriod['academic_year']) ?>
            </h2>
            <p class="text-xs sm:text-sm text-slate-200 mt-1">
                Masa pendaftaran: <?= format_tanggal_indo($activePeriod['registration_start']) ?> s.d. <?= format_tanggal_indo($activePeriod['registration_end']) ?>
            </p>
        <?php else: ?>
            <h2 class="text-lg sm:text-xl font-bold">Belum Ada Periode PMB yang Dibuka</h2>
            <p class="text-xs sm:text-sm text-slate-200 mt-1">Silakan buka gelombang pendaftaran baru pada menu Periode & Gelombang.</p>
        <?php endif; ?>
    </div>
    <div class="flex flex-wrap gap-2.5 shrink-0">
        <a href="<?= e(url('admin/pendaftar/index.php')) ?>" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-[#F59E0B] text-[#172554] hover:bg-amber-400 transition-colors">
            Kelola Pendaftar
        </a>
        <a href="<?= e(url('admin/periode/index.php')) ?>" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-white/15 hover:bg-white/25 text-white transition-colors">
            Atur Periode
        </a>
    </div>
</div>

<!-- 4 Kartu Metrik Utama -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl p-5 border border-[#E2E8F0] flex items-center justify-between">
        <div>
            <span class="text-xs font-medium text-[#64748B]">Total Pendaftaran</span>
            <p class="text-2xl font-bold text-[#1E3A8A] mt-1"><?= $metrics['total_applications'] ?></p>
            <span class="text-[11px] text-[#64748B] mt-1 block">Seluruh formulir masuk</span>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#1E3A8A] flex items-center justify-center text-xl">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#E2E8F0] flex items-center justify-between">
        <div>
            <span class="text-xs font-medium text-[#64748B]">Menunggu Seleksi</span>
            <p class="text-2xl font-bold text-[#D97706] mt-1"><?= $metrics['pending_review'] ?></p>
            <span class="text-[11px] text-[#64748B] mt-1 block">Perlu ditinjau admin</span>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-[#D97706] flex items-center justify-center text-xl">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#E2E8F0] flex items-center justify-between">
        <div>
            <span class="text-xs font-medium text-[#64748B]">Berkas Belum Diverifikasi</span>
            <p class="text-2xl font-bold text-[#2563EB] mt-1"><?= $metrics['pending_docs'] ?></p>
            <span class="text-[11px] text-[#64748B] mt-1 block">Dokumen status pending</span>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-[#2563EB] flex items-center justify-center text-xl">
            <i class="fa-solid fa-file-circle-question"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#E2E8F0] flex items-center justify-between">
        <div>
            <span class="text-xs font-medium text-[#64748B]">Calon Mahasiswa Lulus</span>
            <p class="text-2xl font-bold text-[#16A34A] mt-1"><?= $metrics['accepted'] ?></p>
            <span class="text-[11px] text-[#64748B] mt-1 block">Status diterima</span>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-[#16A34A] flex items-center justify-center text-xl">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>
</div>

<!-- Grid Tabel Pendaftar Terbaru & Rekap Prodi -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Pendaftar Terbaru -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
            <h2 class="text-sm sm:text-base font-bold text-[#1E3A8A]">Pendaftaran Terbaru</h2>
            <a href="<?= e(url('admin/pendaftar/index.php')) ?>" class="text-xs font-semibold text-[#2563EB] hover:underline">
                Lihat Semua &rarr;
            </a>
        </div>

        <?php if (!empty($recentApplications)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                            <th class="py-3 px-4">Calon Mahasiswa</th>
                            <th class="py-3 px-4">Pilihan 1</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <?php foreach ($recentApplications as $row): ?>
                            <?php
                                $stKey   = (string) ($row['status'] ?? 'draft');
                                $stBadge = $statusBadges[$stKey] ?? ['label' => ucfirst($stKey), 'class' => 'bg-slate-100 text-[#64748B]'];
                            ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4">
                                    <span class="font-semibold text-[#1E293B] block"><?= e($row['full_name']) ?></span>
                                    <span class="text-[11px] text-[#64748B]"><?= e($row['application_number'] ?: $row['registration_number']) ?></span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if (!empty($row['program_name'])): ?>
                                        <span class="font-medium text-[#1E293B]"><?= e($row['level_code']) ?> <?= e($row['program_name']) ?></span>
                                        <span class="block text-[11px] text-[#64748B]"><?= e($row['path_name'] ?: '-') ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-[#64748B] italic">Belum memilih prodi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold <?= e($stBadge['class']) ?>">
                                        <?= e($stBadge['label']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="<?= e(url('admin/pendaftar/detail.php?id=' . (int) $row['id'])) ?>"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition-colors">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="p-8 text-center text-xs sm:text-sm text-[#64748B]">
                Belum ada data pendaftaran yang masuk.
            </div>
        <?php endif; ?>
    </div>

    <!-- Peminat Terbanyak per Prodi -->
    <div class="lg:col-span-4 bg-white rounded-2xl border border-[#E2E8F0] p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm sm:text-base font-bold text-[#1E3A8A]">Peminat per Prodi</h2>
                <span class="text-[11px] text-[#64748B]">Pilihan 1</span>
            </div>

            <?php if (!empty($prodiSummary)): ?>
                <div class="space-y-3.5">
                    <?php foreach ($prodiSummary as $item): ?>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold text-[#2563EB]"><?= e($item['level_code']) ?> • <?= e($item['faculty_code']) ?></span>
                                <p class="text-xs sm:text-sm font-semibold text-[#1E293B] truncate"><?= e($item['program_name']) ?></p>
                            </div>
                            <span class="shrink-0 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#1E3A8A]/10 text-[#1E3A8A]">
                                <?= (int) $item['total_peminat'] ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-xs text-[#64748B]">Belum ada data program studi.</p>
            <?php endif; ?>
        </div>

        <div class="mt-6 pt-4 border-t border-[#E2E8F0]">
            <a href="<?= e(url('admin/laporan/index.php')) ?>" class="block text-center py-2.5 rounded-xl text-xs font-semibold bg-[#F8FAFC] hover:bg-slate-100 text-[#1E3A8A] border border-[#E2E8F0] transition-colors">
                Buka Rekap Laporan Lengkap
            </a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer_admin.php'; ?>