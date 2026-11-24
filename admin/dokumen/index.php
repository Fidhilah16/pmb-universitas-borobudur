<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$activeMenu = 'dokumen';
$keyword = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$applicationId = (int) ($_GET['application_id'] ?? 0);

$allowedStatuses = ['pending', 'verified', 'rejected'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(
        a.full_name LIKE :keyword1
        OR ap.registration_number LIKE :keyword2
        OR dt.document_name LIKE :keyword3
        OR ad.file_name LIKE :keyword4
    )";

    $searchValue = '%' . $keyword . '%';

    $params['keyword1'] = $searchValue;
    $params['keyword2'] = $searchValue;
    $params['keyword3'] = $searchValue;
    $params['keyword4'] = $searchValue;
}

if ($status !== '') {
    $where[] = 'ad.verification_status = :status';
    $params['status'] = $status;
}

if ($applicationId > 0) {
    $where[] = 'ad.application_id = :application_id';
    $params['application_id'] = $applicationId;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT
        ad.id,
        ad.application_id,
        ad.file_name,
        ad.file_extension,
        ad.file_size,
        ad.verification_status,
        ad.verification_notes,
        ad.uploaded_at,
        dt.document_name,
        a.full_name,
        ap.registration_number
    FROM application_documents ad
    INNER JOIN document_types dt ON dt.id = ad.document_type_id
    INNER JOIN applications ap ON ap.id = ad.application_id
    INNER JOIN applicants a ON a.id = ap.applicant_id
    $whereSql
    ORDER BY
        CASE ad.verification_status
            WHEN 'pending' THEN 1
            WHEN 'rejected' THEN 2
            WHEN 'verified' THEN 3
        END,
        ad.uploaded_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(verification_status = 'pending') AS pending,
        SUM(verification_status = 'verified') AS verified,
        SUM(verification_status = 'rejected') AS rejected
    FROM application_documents
")->fetch();

$labels = [
    'pending' => 'Menunggu Verifikasi',
    'verified' => 'Terverifikasi',
    'rejected' => 'Ditolak',
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Dokumen | PMB UNBOR</title>
    <link rel="stylesheet" href="../admin.css">
</head>

<body>

    <?php include __DIR__ . '/../../components/admin-sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
                <div>
                    <div class="admin-topbar-title">Verifikasi Dokumen</div>
                    <div class="admin-topbar-subtitle">Pemeriksaan berkas calon mahasiswa</div>
                </div>
            </div>
            <strong style="font-size:12px;color:#6d28d9">
                <?= auth_escape($_SESSION['user']['full_name'] ?? 'Admin') ?>
            </strong>
        </header>

        <main class="admin-content">
            <div class="admin-page-heading">
                <small>ADMINISTRATION / DOKUMEN</small>
                <h1>Verifikasi Dokumen</h1>
                <p>Periksa dokumen persyaratan yang telah diunggah oleh pendaftar.</p>
            </div>

            <?php if (isset($_GET['updated'])): ?>
            <div class="admin-alert success">
                Status verifikasi dokumen berhasil diperbarui.
            </div>
            <?php endif; ?>

            <div class="admin-detail-grid" style="margin-bottom:20px">
                <div class="admin-panel">
                    <div class="admin-muted">Total dokumen</div>
                    <div style="font-size:26px;font-weight:800;margin-top:7px">
                        <?= number_format((int) ($counts['total'] ?? 0)) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Menunggu verifikasi</div>
                    <div style="font-size:26px;font-weight:800;color:#c2410c;margin-top:7px">
                        <?= number_format((int) ($counts['pending'] ?? 0)) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Terverifikasi</div>
                    <div style="font-size:26px;font-weight:800;color:#047857;margin-top:7px">
                        <?= number_format((int) ($counts['verified'] ?? 0)) ?>
                    </div>
                </div>
            </div>

            <section class="admin-panel">
                <form method="GET" class="admin-filter">
                    <?php if ($applicationId > 0): ?>
                    <input type="hidden" name="application_id" value="<?= $applicationId ?>">
                    <?php endif; ?>

                    <input type="search" name="q" placeholder="Cari nama, nomor registrasi, jenis dokumen..."
                        value="<?= auth_escape($keyword) ?>">

                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach ($allowedStatuses as $item): ?>
                        <option value="<?= $item ?>" <?= $status === $item ? 'selected' : '' ?>>
                            <?= auth_escape($labels[$item]) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="admin-btn">Filter</button>
                    <a href="index.php" class="admin-btn secondary">Reset</a>
                </form>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Pendaftar</th>
                                <th>Nomor Registrasi</th>
                                <th>Jenis Dokumen</th>
                                <th>Nama File</th>
                                <th>Diunggah</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$documents): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="admin-empty">
                                        Belum ada dokumen yang sesuai filter.
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td>
                                    <strong><?= auth_escape($doc['full_name']) ?></strong>
                                </td>
                                <td><?= auth_escape($doc['registration_number']) ?></td>
                                <td><?= auth_escape($doc['document_name']) ?></td>
                                <td>
                                    <?= auth_escape($doc['file_name']) ?><br>
                                    <span class="admin-muted">
                                        <?= number_format(((int) $doc['file_size']) / 1024, 1) ?> KB
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($doc['uploaded_at'])) ?></td>
                                <td>
                                    <span class="admin-badge badge-<?= auth_escape($doc['verification_status']) ?>">
                                        <?= auth_escape($labels[$doc['verification_status']] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <a class="admin-btn secondary" href="lihat.php?id=<?= (int) $doc['id'] ?>"
                                            target="_blank">
                                            Lihat
                                        </a>
                                        <a class="admin-btn" href="verifikasi.php?id=<?= (int) $doc['id'] ?>">
                                            Periksa
                                        </a>
                                    </div>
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