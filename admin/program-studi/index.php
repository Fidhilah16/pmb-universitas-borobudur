<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$activeMenu = 'program-studi';
$error = '';
$editId = (int) ($_GET['edit'] ?? 0);

$stmt = $pdo->query("
    SELECT id, faculty_name
    FROM faculties
    WHERE is_active = 1
    ORDER BY faculty_name
");
$faculties = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT id, level_name
    FROM education_levels
    WHERE is_active = 1
    ORDER BY id
");
$levels = $stmt->fetchAll();

$editing = null;

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM study_programs WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();

    if (!$editing) {
        $editId = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $facultyId = (int) ($_POST['faculty_id'] ?? 0);
            $levelId = (int) ($_POST['education_level_id'] ?? 0);
            $code = trim($_POST['program_code'] ?? '');
            $name = trim($_POST['program_name'] ?? '');
            $accreditation = trim($_POST['accreditation'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if (!$facultyId || !$levelId || $name === '') {
                $error = 'Fakultas, jenjang pendidikan, dan nama program wajib diisi.';
            } else {
                try {
                    if ($id > 0) {
                        $stmt = $pdo->prepare("
                            UPDATE study_programs
                            SET faculty_id = ?,
                                education_level_id = ?,
                                program_code = ?,
                                program_name = ?,
                                accreditation = ?,
                                description = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $facultyId,
                            $levelId,
                            $code ?: null,
                            $name,
                            $accreditation ?: null,
                            $description ?: null,
                            $id
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO study_programs
                            (
                                faculty_id,
                                education_level_id,
                                program_code,
                                program_name,
                                accreditation,
                                description,
                                is_active
                            )
                            VALUES (?, ?, ?, ?, ?, ?, 1)
                        ");

                        $stmt->execute([
                            $facultyId,
                            $levelId,
                            $code ?: null,
                            $name,
                            $accreditation ?: null,
                            $description ?: null
                        ]);
                    }

                    header('Location: index.php?saved=1');
                    exit;
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $error = $e->getCode() === '23000'
                        ? 'Kode program studi sudah digunakan.'
                        : 'Data program studi gagal disimpan.';
                }
            }
        }

        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);

            $stmt = $pdo->prepare("
                UPDATE study_programs
                SET is_active = IF(is_active = 1, 0, 1)
                WHERE id = ?
            ");
            $stmt->execute([$id]);

            header('Location: index.php?updated=1');
            exit;
        }
    }
}

$facultyFilter = (int) ($_GET['faculty'] ?? 0);
$levelFilter = (int) ($_GET['level'] ?? 0);
$keyword = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($facultyFilter > 0) {
    $where[] = 'sp.faculty_id = ?';
    $params[] = $facultyFilter;
}

if ($levelFilter > 0) {
    $where[] = 'sp.education_level_id = ?';
    $params[] = $levelFilter;
}

if ($keyword !== '') {
    $where[] = '(sp.program_name LIKE ? OR sp.program_code LIKE ?)';
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT
        sp.*,
        f.faculty_name,
        el.level_name
    FROM study_programs sp
    INNER JOIN faculties f ON f.id = sp.faculty_id
    INNER JOIN education_levels el ON el.id = sp.education_level_id
    $whereSql
    ORDER BY f.faculty_name, el.id, sp.program_name
");
$stmt->execute($params);
$programs = $stmt->fetchAll();

$totalPrograms = (int) $pdo->query("
    SELECT COUNT(*) FROM study_programs
")->fetchColumn();

$activePrograms = (int) $pdo->query("
    SELECT COUNT(*) FROM study_programs WHERE is_active = 1
")->fetchColumn();

$csrf = auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Program Studi | PMB UNBOR</title>
    <link rel="stylesheet" href="../admin.css">
</head>

<body>

    <?php include __DIR__ . '/../../components/admin-sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
                <div>
                    <div class="admin-topbar-title">Program Studi</div>
                    <div class="admin-topbar-subtitle">Pengelolaan fakultas dan program akademik</div>
                </div>
            </div>
            <strong style="color:#6d28d9;font-size:12px">
                <?= auth_escape($_SESSION['user']['full_name'] ?? 'Akmal') ?>
            </strong>
        </header>

        <main class="admin-content">
            <div class="admin-page-heading">
                <small>ADMINISTRATION / PROGRAM STUDI</small>
                <h1>Data Program Studi</h1>
                <p>Kelola program studi, fakultas, jenjang, dan informasi akademik.</p>
            </div>

            <?php if ($error): ?>
            <div class="admin-alert error"><?= auth_escape($error) ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['saved']) || isset($_GET['updated'])): ?>
            <div class="admin-alert success">Data program studi berhasil diperbarui.</div>
            <?php endif; ?>

            <div class="admin-detail-grid">
                <div class="admin-panel">
                    <div class="admin-muted">Total Program Studi</div>
                    <div style="font-size:28px;font-weight:800;margin-top:8px">
                        <?= number_format($totalPrograms) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Program Studi Aktif</div>
                    <div style="font-size:28px;font-weight:800;color:#15803d;margin-top:8px">
                        <?= number_format($activePrograms) ?>
                    </div>
                </div>
            </div>

            <section class="admin-panel">
                <h2><?= $editing ? 'Ubah Program Studi' : 'Tambah Program Studi' ?></h2>

                <form method="POST" class="admin-form" style="margin-top:18px">
                    <input type="hidden" name="csrf_token" value="<?= auth_escape($csrf) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                    <div class="admin-detail-grid">
                        <div class="admin-form">
                            <label>Nama Program Studi</label>
                            <input name="program_name" required maxlength="150" placeholder="Contoh: Teknik Informatika"
                                value="<?= auth_escape($editing['program_name'] ?? '') ?>">
                        </div>

                        <div class="admin-form">
                            <label>Kode Program Studi</label>
                            <input name="program_code" maxlength="20" placeholder="Opsional"
                                value="<?= auth_escape($editing['program_code'] ?? '') ?>">
                        </div>

                        <div class="admin-form">
                            <label>Fakultas</label>
                            <select name="faculty_id" required>
                                <option value="">Pilih fakultas</option>
                                <?php foreach ($faculties as $faculty): ?>
                                <option value="<?= (int) $faculty['id'] ?>"
                                    <?= (int) ($editing['faculty_id'] ?? 0) === (int) $faculty['id'] ? 'selected' : '' ?>>
                                    <?= auth_escape($faculty['faculty_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="admin-form">
                            <label>Jenjang Pendidikan</label>
                            <select name="education_level_id" required>
                                <option value="">Pilih jenjang</option>
                                <?php foreach ($levels as $level): ?>
                                <option value="<?= (int) $level['id'] ?>"
                                    <?= (int) ($editing['education_level_id'] ?? 0) === (int) $level['id'] ? 'selected' : '' ?>>
                                    <?= auth_escape($level['level_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="admin-form">
                            <label>Akreditasi</label>
                            <input name="accreditation" maxlength="50" placeholder="Isi jika sudah ada data resmi"
                                value="<?= auth_escape($editing['accreditation'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="admin-form">
                        <label>Deskripsi Program Studi</label>
                        <textarea name="description"
                            placeholder="Deskripsi singkat program studi..."><?= auth_escape($editing['description'] ?? '') ?></textarea>
                    </div>

                    <div style="display:flex;gap:9px;flex-wrap:wrap">
                        <button class="admin-btn" type="submit">
                            <?= $editing ? 'Simpan Perubahan' : 'Tambah Program Studi' ?>
                        </button>

                        <?php if ($editing): ?>
                        <a href="index.php" class="admin-btn secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-panel" id="daftar-program-studi">
                <h2>Daftar Program Studi</h2>

                <form method="GET" action="#daftar-program-studi" class="admin-filter" style="margin-top:17px">
                    <input type="search" name="q" placeholder="Cari nama atau kode program..."
                        value="<?= auth_escape($keyword) ?>">

                    <select name="faculty">
                        <option value="">Semua Fakultas</option>
                        <?php foreach ($faculties as $faculty): ?>
                        <option value="<?= (int) $faculty['id'] ?>"
                            <?= $facultyFilter === (int) $faculty['id'] ? 'selected' : '' ?>>
                            <?= auth_escape($faculty['faculty_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="level">
                        <option value="">Semua Jenjang</option>
                        <?php foreach ($levels as $level): ?>
                        <option value="<?= (int) $level['id'] ?>"
                            <?= $levelFilter === (int) $level['id'] ? 'selected' : '' ?>>
                            <?= auth_escape($level['level_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <button class="admin-btn">Filter</button>
                    <a href="<?= htmlspecialchars(
                        parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>#daftar-program-studi" class="admin-btn admin-btn-secondary">
                        Reset
                    </a>
                </form>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Program Studi</th>
                                <th>Fakultas</th>
                                <th>Jenjang</th>
                                <th>Akreditasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$programs): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="admin-empty">Tidak ada program studi yang ditemukan.</div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($programs as $program): ?>
                            <tr>
                                <td>
                                    <strong><?= auth_escape($program['program_name']) ?></strong><br>
                                    <span class="admin-muted">
                                        <?= auth_escape($program['program_code'] ?: 'Tanpa kode') ?>
                                    </span>
                                </td>
                                <td><?= auth_escape($program['faculty_name']) ?></td>
                                <td><?= auth_escape($program['level_name']) ?></td>
                                <td><?= auth_escape($program['accreditation'] ?: 'Belum diisi') ?></td>
                                <td>
                                    <span
                                        class="admin-badge <?= $program['is_active'] ? 'badge-verified' : 'badge-rejected' ?>">
                                        <?= $program['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <a href="index.php?edit=<?= (int) $program['id'] ?>"
                                            class="admin-btn secondary">Ubah</a>

                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= auth_escape($csrf) ?>">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= (int) $program['id'] ?>">
                                            <button
                                                class="admin-btn <?= $program['is_active'] ? 'danger' : 'success' ?>"
                                                onclick="return confirm('Ubah status program studi ini?')">
                                                <?= $program['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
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