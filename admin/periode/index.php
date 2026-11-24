
<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$pageTitle = 'Periode PMB';
$activeMenu = 'periode';
$error = '';

$semesterOptions = ['Ganjil', 'Genap'];
$statusOptions = ['draft', 'open', 'closed'];

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM admission_periods WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();

    if (!$editing) {
        $editId = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['period_name'] ?? '');
            $year = trim($_POST['academic_year'] ?? '');
            $semester = $_POST['semester'] ?? '';
            $start = $_POST['registration_start'] ?? '';
            $end = $_POST['registration_end'] ?? '';
            $announcement = $_POST['announcement_date'] ?? '';
            $status = $_POST['status'] ?? 'draft';

            if ($name === '' || $year === '') {
                $error = 'Nama periode dan tahun akademik wajib diisi.';
            } elseif (!in_array($semester, $semesterOptions, true)) {
                $error = 'Semester tidak valid.';
            } elseif (!in_array($status, $statusOptions, true)) {
                $error = 'Status periode tidak valid.';
            } elseif (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) ||
                $start > $end
            ) {
                $error = 'Tanggal pendaftaran tidak valid. Tanggal mulai harus sebelum tanggal selesai.';
            } elseif (
                $announcement !== '' &&
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $announcement)
            ) {
                $error = 'Tanggal pengumuman tidak valid.';
            } else {
                if ($id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE admission_periods
                        SET period_name = ?,
                            academic_year = ?,
                            semester = ?,
                            registration_start = ?,
                            registration_end = ?,
                            announcement_date = ?,
                            status = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $name,
                        $year,
                        $semester,
                        $start,
                        $end,
                        $announcement ?: null,
                        $status,
                        $id
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO admission_periods
                        (
                            period_name,
                            academic_year,
                            semester,
                            registration_start,
                            registration_end,
                            announcement_date,
                            status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $name,
                        $year,
                        $semester,
                        $start,
                        $end,
                        $announcement ?: null,
                        $status
                    ]);
                }

                header('Location: index.php?saved=1');
                exit;
            }
        }

        if ($action === 'status') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';

            if (
                $id > 0 &&
                in_array($status, $statusOptions, true)
            ) {
                $stmt = $pdo->prepare("
                    UPDATE admission_periods
                    SET status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$status, $id]);

                header('Location: index.php?updated=1');
                exit;
            }
        }
    }
}

$stmt = $pdo->query("
    SELECT
        p.*,
        COUNT(pp.id) AS total_programs
    FROM admission_periods p
    LEFT JOIN period_programs pp
        ON pp.admission_period_id = p.id
    GROUP BY p.id
    ORDER BY p.created_at DESC, p.id DESC
");

$periods = $stmt->fetchAll();

$csrf = auth_csrf_token();

function period_label(string $status): string {
    return [
        'draft' => 'Draft',
        'open' => 'Dibuka',
        'closed' => 'Ditutup'
    ][$status] ?? $status;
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
                <div class="admin-topbar-title">Periode PMB</div>
                <div class="admin-topbar-subtitle">Pengaturan penerimaan mahasiswa baru</div>
            </div>
        </div>
        <strong style="color:#6d28d9;font-size:12px">
            <?= auth_escape($_SESSION['user']['full_name'] ?? 'Akmal') ?>
        </strong>
    </header>

    <main class="admin-content">
        <div class="admin-page-heading">
            <small>ADMINISTRATION / PERIODE PMB</small>
            <h1>Periode Penerimaan</h1>
            <p>Atur jadwal, tahun akademik, dan status penerimaan mahasiswa baru.</p>
        </div>

        <?php if ($error): ?>
            <div class="admin-alert error"><?= auth_escape($error) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['saved']) || isset($_GET['updated'])): ?>
            <div class="admin-alert success">Data periode berhasil diperbarui.</div>
        <?php endif; ?>

        <section class="admin-panel">
            <h2><?= $editing ? 'Ubah Periode PMB' : 'Tambah Periode PMB' ?></h2>

            <form method="POST" class="admin-form" style="margin-top:18px">
                <input type="hidden" name="csrf_token" value="<?= auth_escape($csrf) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="admin-detail-grid">
                    <div class="admin-form">
                        <label>Nama Periode</label>
                        <input name="period_name" required maxlength="100"
                            placeholder="Contoh: Penerimaan Mahasiswa Baru"
                            value="<?= auth_escape($editing['period_name'] ?? '') ?>">
                    </div>

                    <div class="admin-form">
                        <label>Tahun Akademik</label>
                        <input name="academic_year" required maxlength="20"
                            placeholder="Contoh: 2026/2027"
                            value="<?= auth_escape($editing['academic_year'] ?? '') ?>">
                    </div>

                    <div class="admin-form">
                        <label>Semester</label>
                        <select name="semester" required>
                            <?php foreach ($semesterOptions as $option): ?>
                                <option value="<?= $option ?>"
                                    <?= ($editing['semester'] ?? 'Ganjil') === $option ? 'selected' : '' ?>>
                                    <?= $option ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-form">
                        <label>Status Periode</label>
                        <select name="status" required>
                            <?php foreach ($statusOptions as $option): ?>
                                <option value="<?= $option ?>"
                                    <?= ($editing['status'] ?? 'draft') === $option ? 'selected' : '' ?>>
                                    <?= auth_escape(period_label($option)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-form">
                        <label>Tanggal Mulai Pendaftaran</label>
                        <input type="date" name="registration_start" required
                            value="<?= auth_escape($editing['registration_start'] ?? '') ?>">
                    </div>

                    <div class="admin-form">
                        <label>Tanggal Akhir Pendaftaran</label>
                        <input type="date" name="registration_end" required
                            value="<?= auth_escape($editing['registration_end'] ?? '') ?>">
                    </div>

                    <div class="admin-form">
                        <label>Tanggal Pengumuman</label>
                        <input type="date" name="announcement_date"
                            value="<?= auth_escape($editing['announcement_date'] ?? '') ?>">
                    </div>
                </div>

                <div style="display:flex;gap:9px;flex-wrap:wrap;margin-top:8px">
                    <button class="admin-btn" type="submit">
                        <?= $editing ? 'Simpan Perubahan' : 'Simpan Periode' ?>
                    </button>

                    <?php if ($editing): ?>
                        <a href="index.php" class="admin-btn secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="admin-panel">
            <h2>Daftar Periode PMB</h2>
            <p>Daftar periode penerimaan yang tersimpan di database.</p>

            <div class="admin-table-wrap" style="margin-top:18px">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nama Periode</th>
                            <th>Tahun Akademik</th>
                            <th>Jadwal Pendaftaran</th>
                            <th>Program Studi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$periods): ?>
                        <tr>
                            <td colspan="6">
                                <div class="admin-empty">Belum ada periode PMB. Silakan tambahkan periode baru.</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($periods as $period): ?>
                            <tr>
                                <td>
                                    <strong><?= auth_escape($period['period_name']) ?></strong><br>
                                    <span class="admin-muted"><?= auth_escape($period['semester']) ?></span>
                                </td>
                                <td><?= auth_escape($period['academic_year']) ?></td>
                                <td>
                                    <?= date('d M Y', strtotime($period['registration_start'])) ?>
                                    <br>
                                    <span class="admin-muted">
                                        s.d. <?= date('d M Y', strtotime($period['registration_end'])) ?>
                                    </span>
                                </td>
                                <td><?= (int) $period['total_programs'] ?> program</td>
                                <td>
                                    <span class="admin-badge badge-<?= auth_escape($period['status']) ?>">
                                        <?= auth_escape(period_label($period['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <a class="admin-btn secondary"
                                           href="index.php?edit=<?= (int) $period['id'] ?>">
                                            Ubah
                                        </a>
                                        <a class="admin-btn"
                                           href="program.php?id=<?= (int) $period['id'] ?>">
                                            Atur Prodi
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
