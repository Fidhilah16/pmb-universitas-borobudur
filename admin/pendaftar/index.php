<?php
<<<<<<< HEAD
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Data Pendaftar — ' . APP_NAME;
$adminPageHeading    = 'Data Pendaftar PMB';
$adminPageSubheading = 'Kelola, filter, dan pantau status pendaftaran seluruh calon mahasiswa';

$flash         = get_flash();
$statusFilter  = trim((string) ($_GET['status'] ?? 'all'));
$periodFilter  = isset($_GET['period_id']) ? (int) $_GET['period_id'] : 0;
$keywordFilter = trim((string) ($_GET['q'] ?? ''));

$periods      = [];
$applications = [];

try {
    $periods = $pdo->query("
        SELECT id, period_name, academic_year
        FROM admission_periods
        ORDER BY id DESC
    ")->fetchAll();

    $sql = "
        SELECT app.id, app.registration_number AS application_number, app.status, app.submitted_at, app.created_at,
               COALESCE(NULLIF(a.full_name, ''), u.full_name) AS full_name,
               COALESCE(NULLIF(a.email, ''), u.email) AS email,
               COALESCE(NULLIF(a.phone, ''), u.phone) AS phone,
               a.registration_number, a.gender, a.city,
               ap.period_name, ap.academic_year,
               rp.path_name,
               sp1.program_name AS prodi_1, el1.level_code AS level_1,
               sp2.program_name AS prodi_2, el2.level_code AS level_2,
               (SELECT COUNT(*) FROM application_documents ad WHERE ad.application_id = app.id) AS total_docs,
               (SELECT COUNT(*) FROM application_documents ad WHERE ad.application_id = app.id AND ad.verification_status = 'verified') AS verified_docs
        FROM applications app
        INNER JOIN applicants a ON app.applicant_id = a.id
        INNER JOIN users u ON a.user_id = u.id
        LEFT JOIN admission_periods ap ON app.admission_period_id = ap.id
        LEFT JOIN registration_paths rp ON app.registration_path_id = rp.id
        LEFT JOIN application_choices ac1 ON ac1.application_id = app.id AND ac1.choice_priority = 1
        LEFT JOIN study_programs sp1 ON ac1.study_program_id = sp1.id
        LEFT JOIN education_levels el1 ON sp1.education_level_id = el1.id
        LEFT JOIN application_choices ac2 ON ac2.application_id = app.id AND ac2.choice_priority = 2
        LEFT JOIN study_programs sp2 ON ac2.study_program_id = sp2.id
        LEFT JOIN education_levels el2 ON sp2.education_level_id = el2.id
        WHERE 1=1
    ";

    $params = [];

    if ($statusFilter !== 'all' and $statusFilter !== '') {
        $sql .= " AND app.status = :status";
        $params[':status'] = $statusFilter;
    }

    if ($periodFilter > 0) {
        $sql .= " AND app.admission_period_id = :period_id";
        $params[':period_id'] = $periodFilter;
    }

    if ($keywordFilter !== '') {
        $sql .= " AND (u.full_name LIKE :kw1 OR u.email LIKE :kw2 OR app.registration_number LIKE :kw3 OR a.registration_number LIKE :kw4)";
        $likeVal = '%' . $keywordFilter . '%';
        $params[':kw1'] = $likeVal;
        $params[':kw2'] = $likeVal;
        $params[':kw3'] = $likeVal;
        $params[':kw4'] = $likeVal;
    }

    $sql .= " ORDER BY app.created_at DESC, app.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $applications = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/pendaftar/index.php] ' . $e->getMessage());
}

$statusBadges = [
    'draft'        => ['label' => 'Draft', 'class' => 'bg-slate-100 text-[#64748B]'],
    'submitted'    => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-[#D97706]'],
    'under_review' => ['label' => 'Sedang Diperiksa', 'class' => 'bg-blue-100 text-[#2563EB]'],
    'revision'     => ['label' => 'Perlu Revisi', 'class' => 'bg-orange-100 text-[#EA580C]'],
    'approved'     => ['label' => 'Diterima', 'class' => 'bg-emerald-100 text-[#16A34A]'],
    'rejected'     => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-[#DC2626]'],
];

require_once dirname(__DIR__, 2) . '/includes/header.php';
require_once dirname(__DIR__, 2) . '/includes/sidebar.php';
?>

<?php if ($flash): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-[#16A34A]">
        <i class="fa-solid fa-circle-check mr-1.5"></i> <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<!-- Filter & Pencarian -->
<form method="GET" action="" class="bg-white p-5 rounded-2xl border border-[#E2E8F0]">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-3">
            <label for="status" class="block text-xs font-semibold text-[#1E293B] mb-1.5">Status Pendaftaran</label>
            <select id="status" name="status" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="submitted" <?= $statusFilter === 'submitted' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="under_review" <?= $statusFilter === 'under_review' ? 'selected' : '' ?>>Sedang Diperiksa</option>
                <option value="revision" <?= $statusFilter === 'revision' ? 'selected' : '' ?>>Perlu Revisi</option>
                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Diterima</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </div>

        <div class="md:col-span-3">
            <label for="period_id" class="block text-xs font-semibold text-[#1E293B] mb-1.5">Gelombang / Periode</label>
            <select id="period_id" name="period_id" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                <option value="0">Semua Periode</option>
                <?php foreach ($periods as $per): ?>
                    <option value="<?= (int) $per['id'] ?>" <?= $periodFilter === (int) $per['id'] ? 'selected' : '' ?>>
                        <?= e($per['period_name']) ?> (<?= e($per['academic_year']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="md:col-span-4">
            <label for="q" class="block text-xs font-semibold text-[#1E293B] mb-1.5">Cari Nama / Email / No. Daftar</label>
            <input type="text" id="q" name="q" value="<?= e($keywordFilter) ?>"
                   placeholder="Ketik kata kunci..."
                   class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
        </div>

        <div class="md:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors cursor-pointer">
                Filter
            </button>
            <a href="<?= e(url('admin/pendaftar/index.php')) ?>" class="py-2.5 px-3 rounded-xl text-xs sm:text-sm font-medium bg-slate-100 text-[#64748B] hover:text-[#1E293B]" title="Reset Filter">
                <i class="fa-solid fa-rotate-left"></i>
            </a>
        </div>
    </div>
</form>

<!-- Tabel Data Pendaftar -->
<div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
    <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
        <h2 class="text-sm sm:text-base font-bold text-[#1E3A8A]">
            Daftar Calon Mahasiswa (<?= count($applications) ?> Data)
        </h2>
    </div>

    <?php if (!empty($applications)): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                        <th class="py-3.5 px-4">No. Pendaftaran & Nama</th>
                        <th class="py-3.5 px-4">Gelombang & Jalur</th>
                        <th class="py-3.5 px-4">Pilihan Program Studi</th>
                        <th class="py-3.5 px-4">Berkas</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <?php foreach ($applications as $row): ?>
                        <?php
                            $stKey   = (string) ($row['status'] ?? 'draft');
                            $stBadge = $statusBadges[$stKey] ?? ['label' => ucfirst($stKey), 'class' => 'bg-slate-100 text-[#64748B]'];
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-4">
                                <span class="text-[11px] font-bold text-[#2563EB] block">
                                    <?= e($row['application_number'] ?: $row['registration_number']) ?>
                                </span>
                                <span class="font-semibold text-[#1E293B] block"><?= e($row['full_name']) ?></span>
                                <span class="text-[11px] text-[#64748B]"><?= e($row['email']) ?></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-medium text-[#1E293B] block"><?= e($row['period_name'] ?: '-') ?></span>
                                <span class="text-[11px] text-[#64748B]"><?= e($row['path_name'] ?: '-') ?></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <?php if (!empty($row['prodi_1'])): ?>
                                    <span class="block text-xs font-semibold text-[#1E293B]">
                                        1. <?= e($row['level_1']) ?> <?= e($row['prodi_1']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs text-[#64748B] italic">Belum dipilih</span>
                                <?php endif; ?>
                                <?php if (!empty($row['prodi_2'])): ?>
                                    <span class="block text-[11px] text-[#64748B] mt-0.5">
                                        2. <?= e($row['level_2']) ?> <?= e($row['prodi_2']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-[#1E293B]">
                                    <i class="fa-regular fa-folder-open text-[#2563EB]"></i>
                                    <?= (int) $row['verified_docs'] ?>/<?= (int) $row['total_docs'] ?> Valid
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold <?= e($stBadge['class']) ?>">
                                    <?= e($stBadge['label']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="<?= e(url('admin/pendaftar/detail.php?id=' . (int) $row['id'])) ?>"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors">
                                    <i class="fa-solid fa-magnifying-glass"></i> Periksa
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="p-10 text-center text-sm text-[#64748B]">
            Tidak ditemukan data pendaftar yang sesuai dengan kriteria pencarian.
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>
=======
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$pageTitle = 'Data Pendaftar';
$activeMenu = 'pendaftar';
$baseUrl = auth_project_base();

$allowedStatuses = [
    'draft', 'submitted', 'under_review',
    'revision', 'approved', 'rejected'
];

$keyword = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = ["r.role_name = 'applicant'"];
$params = [];

if ($keyword !== '') {
    $where[] = "(
        a.full_name LIKE :keyword1
        OR a.email LIKE :keyword2
        OR a.nik LIKE :keyword3
        OR u.email LIKE :keyword4
        OR ap.registration_number LIKE :keyword5
    )";

    $searchValue = '%' . $keyword . '%';

    $params['keyword1'] = $searchValue;
    $params['keyword2'] = $searchValue;
    $params['keyword3'] = $searchValue;
    $params['keyword4'] = $searchValue;
    $params['keyword5'] = $searchValue;
}

if ($status !== '') {
    $where[] = "ap.status = :status";
    $params['status'] = $status;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$sql = "
    SELECT
        a.id AS applicant_id,
        a.full_name,
        a.email AS applicant_email,
        a.phone,
        a.nik,
        u.email AS account_email,
        ap.id AS application_id,
        ap.registration_number,
        ap.status AS application_status,
        ap.application_date,
        p.period_name,
        p.academic_year,
        rp.path_name
    FROM applicants a
    INNER JOIN users u ON u.id = a.user_id
    INNER JOIN roles r ON r.id = u.role_id
    LEFT JOIN applications ap ON ap.id = (
        SELECT ap2.id
        FROM applications ap2
        WHERE ap2.applicant_id = a.id
        ORDER BY ap2.created_at DESC, ap2.id DESC
        LIMIT 1
    )
    LEFT JOIN admission_periods p ON p.id = ap.admission_period_id
    LEFT JOIN registration_paths rp ON rp.id = ap.registration_path_id
    $whereSql
    ORDER BY a.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalApplicants = (int) $pdo->query("
    SELECT COUNT(*)
    FROM applicants a
    INNER JOIN users u ON u.id = a.user_id
    INNER JOIN roles r ON r.id = u.role_id
    WHERE r.role_name = 'applicant'
")->fetchColumn();

$totalApplications = (int) $pdo->query("
    SELECT COUNT(*) FROM applications
")->fetchColumn();

$totalSubmitted = (int) $pdo->query("
    SELECT COUNT(*) FROM applications
    WHERE status IN ('submitted', 'under_review')
")->fetchColumn();

function applicant_status_label($status): string {
    $labels = [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'under_review' => 'Sedang Ditinjau',
        'revision' => 'Perlu Revisi',
        'approved' => 'Diterima',
        'rejected' => 'Ditolak',
    ];

    return $labels[$status] ?? 'Belum Mendaftar';
}

function applicant_status_class($status): string {
    return $status ? 'badge-' . $status : 'badge-draft';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auth_escape($pageTitle) ?> | PMB UNBOR</title>
    <link rel="stylesheet" href="../admin.css">
</head>

<body>

    <?php include __DIR__ . '/../../components/admin-sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
                <div>
                    <div class="admin-topbar-title">Data Pendaftar</div>
                    <div class="admin-topbar-subtitle">Pengelolaan calon mahasiswa baru</div>
                </div>
            </div>
            <strong style="font-size:12px;color:#6d28d9">
                <?= auth_escape($_SESSION['user']['full_name'] ?? 'Admin') ?>
            </strong>
        </header>

        <main class="admin-content">
            <div class="admin-page-heading">
                <small>ADMINISTRATION / PENDAFTAR</small>
                <h1>Data Pendaftar</h1>
                <p>Kelola akun calon mahasiswa dan proses pengajuan PMB.</p>
            </div>

            <div class="admin-detail-grid" style="margin-bottom:20px">
                <div class="admin-panel">
                    <div class="admin-muted">Total profil pendaftar</div>
                    <div style="font-size:27px;font-weight:800;margin-top:7px">
                        <?= number_format($totalApplicants) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Total pengajuan PMB</div>
                    <div style="font-size:27px;font-weight:800;margin-top:7px">
                        <?= number_format($totalApplications) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Diajukan / sedang ditinjau</div>
                    <div style="font-size:27px;font-weight:800;color:#2563eb;margin-top:7px">
                        <?= number_format($totalSubmitted) ?>
                    </div>
                </div>
            </div>

            <section class="admin-panel">
                <form method="GET" class="admin-filter">
                    <input type="search" name="q" placeholder="Cari nama, email, NIK, nomor registrasi..."
                        value="<?= auth_escape($keyword) ?>">

                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach ($allowedStatuses as $item): ?>
                        <option value="<?= $item ?>" <?= $status === $item ? 'selected' : '' ?>>
                            <?= auth_escape(applicant_status_label($item)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <button class="admin-btn" type="submit">Cari Data</button>
                    <a href="index.php" class="admin-btn secondary">Reset</a>
                </form>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Pendaftar</th>
                                <th>Nomor Registrasi</th>
                                <th>Periode / Jalur</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$applicants): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="admin-empty">Belum ada data yang sesuai pencarian.</div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($applicants as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= auth_escape($row['full_name']) ?></strong><br>
                                    <span class="admin-muted">
                                        <?= auth_escape($row['account_email']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $row['registration_number']
                                        ? auth_escape($row['registration_number'])
                                        : '<span class="admin-muted">Belum mengajukan</span>' ?>
                                </td>
                                <td>
                                    <?= auth_escape($row['period_name'] ?? '-') ?><br>
                                    <span class="admin-muted">
                                        <?= auth_escape($row['path_name'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="admin-badge <?= applicant_status_class($row['application_status']) ?>">
                                        <?= auth_escape(
                                            applicant_status_label($row['application_status'])
                                        ) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $row['application_date']
                                        ? date('d/m/Y', strtotime($row['application_date']))
                                        : '-' ?>
                                </td>
                                <td>
                                    <a class="admin-btn" href="detail.php?id=<?= (int) $row['applicant_id'] ?>">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
    function toggleAdminSidebar() {
        document.getElementById('adminSidebar').classList.toggle('open');
    }
    </script>
</body>

</html>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
