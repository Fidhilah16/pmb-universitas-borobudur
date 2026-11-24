<?php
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