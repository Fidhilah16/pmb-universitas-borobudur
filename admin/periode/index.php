<<<<<<< HEAD
<?php
declare(strict_types=1);

// Lokasi file: admin/periode/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Periode & Gelombang PMB — ' . APP_NAME;
$adminPageHeading    = 'Periode & Gelombang PMB';
$adminPageSubheading = 'Atur jadwal gelombang pendaftaran, kuota kursi, dan biaya pendaftaran per program studi';

$flash    = get_flash();
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        try {
            if ($action === 'create_period') {
                $periodName   = trim((string) ($_POST['period_name'] ?? ''));
                $academicYear = trim((string) ($_POST['academic_year'] ?? ''));
                $semester     = (string) ($_POST['semester'] ?? 'Ganjil');
                $regStart     = (string) ($_POST['registration_start'] ?? '');
                $regEnd       = (string) ($_POST['registration_end'] ?? '');
                $announceDate = (string) ($_POST['announcement_date'] ?? '');
                $status       = (string) ($_POST['status'] ?? 'draft');

                if ($periodName === '' or $academicYear === '' or $regStart === '' or $regEnd === '') {
                    $errorMsg = 'Nama gelombang, tahun akademik, dan tanggal pendaftaran wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO admission_periods
                            (period_name, academic_year, semester, registration_start, registration_end, announcement_date, status, created_at)
                        VALUES
                            (:pname, :ayear, :sem, :rstart, :rend, :adate, :status, NOW())
                    ");
                    $stmt->execute([
                        ':pname'  => $periodName,
                        ':ayear'  => $academicYear,
                        ':sem'    => $semester,
                        ':rstart' => $regStart,
                        ':rend'   => $regEnd,
                        ':adate'  => $announceDate !== '' ? $announceDate : null,
                        ':status' => in_array($status, ['draft', 'open', 'closed'], true) ? $status : 'draft',
                    ]);

                    set_flash('success', 'Gelombang pendaftaran baru berhasil ditambahkan.');
                    header('Location: ' . url('admin/periode/index.php'));
                    exit;
                }
            } elseif ($action === 'update_period_status') {
                $periodId  = isset($_POST['period_id']) ? (int) $_POST['period_id'] : 0;
                $newStatus = (string) ($_POST['status'] ?? '');

                if ($periodId > 0 and in_array($newStatus, ['draft', 'open', 'closed'], true)) {
                    $stmt = $pdo->prepare("UPDATE admission_periods SET status = :status WHERE id = :id");
                    $stmt->execute([':status' => $newStatus, ':id' => $periodId]);

                    set_flash('success', 'Status gelombang pendaftaran berhasil diperbarui.');
                    header('Location: ' . url('admin/periode/index.php'));
                    exit;
                }
            } elseif ($action === 'save_period_program') {
                $periodId  = isset($_POST['period_id']) ? (int) $_POST['period_id'] : 0;
                $programId = isset($_POST['study_program_id']) ? (int) $_POST['study_program_id'] : 0;
                $quota     = isset($_POST['quota']) && $_POST['quota'] !== '' ? (int) $_POST['quota'] : null;
                $regFee    = isset($_POST['registration_fee']) ? (float) $_POST['registration_fee'] : 0;
                $isOpen    = isset($_POST['is_open']) ? 1 : 0;

                if ($periodId > 0 and $programId > 0) {
                    $stmtCheck = $pdo->prepare("
                        SELECT id FROM period_programs
                        WHERE admission_period_id = :pid AND study_program_id = :spid
                        LIMIT 1
                    ");
                    $stmtCheck->execute([':pid' => $periodId, ':spid' => $programId]);
                    $existingId = $stmtCheck->fetchColumn();

                    if ($existingId) {
                        $stmtUpd = $pdo->prepare("
                            UPDATE period_programs
                            SET quota = :quota, registration_fee = :fee, is_open = :is_open
                            WHERE id = :id
                        ");
                        $stmtUpd->execute([
                            ':quota'   => $quota,
                            ':fee'     => $regFee,
                            ':is_open' => $isOpen,
                            ':id'      => (int) $existingId,
                        ]);
                    } else {
                        $stmtIns = $pdo->prepare("
                            INSERT INTO period_programs (admission_period_id, study_program_id, quota, registration_fee, is_open)
                            VALUES (:pid, :spid, :quota, :fee, :is_open)
                        ");
                        $stmtIns->execute([
                            ':pid'     => $periodId,
                            ':spid'    => $programId,
                            ':quota'   => $quota,
                            ':fee'     => $regFee,
                            ':is_open' => $isOpen,
                        ]);
                    }

                    set_flash('success', 'Pengaturan kuota & biaya program studi berhasil disimpan.');
                    header('Location: ' . url('admin/periode/index.php?manage_period=' . $periodId));
                    exit;
                }
            } elseif ($action === 'delete_period_program') {
                $ppId     = isset($_POST['period_program_id']) ? (int) $_POST['period_program_id'] : 0;
                $periodId = isset($_POST['period_id']) ? (int) $_POST['period_id'] : 0;

                if ($ppId > 0) {
                    $stmtDel = $pdo->prepare("DELETE FROM period_programs WHERE id = :id");
                    $stmtDel->execute([':id' => $ppId]);

                    set_flash('success', 'Pengaturan kuota & biaya program studi berhasil dihapus.');
                    header('Location: ' . url('admin/periode/index.php?manage_period=' . $periodId));
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/periode/index.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan saat menyimpan data periode.';
=======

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
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
        }
    }
}

<<<<<<< HEAD
$periods       = [];
$studyPrograms = [];
$periodProgs   = [];
$managePeriodId = isset($_GET['manage_period']) ? (int) $_GET['manage_period'] : 0;

try {
    $periods = $pdo->query("
        SELECT * FROM admission_periods
        ORDER BY id DESC
    ")->fetchAll();

    if ($managePeriodId === 0 and !empty($periods)) {
        $managePeriodId = (int) $periods[0]['id'];
    }

    $studyPrograms = $pdo->query("
        SELECT sp.id, sp.program_name, el.level_code, f.faculty_code
        FROM study_programs sp
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        INNER JOIN faculties f ON sp.faculty_id = f.id
        WHERE sp.is_active = 1
        ORDER BY el.id ASC, sp.program_name ASC
    ")->fetchAll();

    if ($managePeriodId > 0) {
        $stmtPP = $pdo->prepare("
            SELECT pp.*, sp.program_name, el.level_code, f.faculty_code
            FROM period_programs pp
            INNER JOIN study_programs sp ON pp.study_program_id = sp.id
            INNER JOIN education_levels el ON sp.education_level_id = el.id
            INNER JOIN faculties f ON sp.faculty_id = f.id
            WHERE pp.admission_period_id = :pid
            ORDER BY el.id ASC, sp.program_name ASC
        ");
        $stmtPP->execute([':pid' => $managePeriodId]);
        $periodProgs = $stmtPP->fetchAll();
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/periode/index.php fetch] ' . $e->getMessage());
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
require_once dirname(__DIR__, 2) . '/includes/sidebar.php';
?>

<?php if ($flash): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-[#16A34A]">
        <i class="fa-solid fa-circle-check mr-1.5"></i> <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<?php if ($errorMsg !== ''): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm text-[#DC2626]">
        <i class="fa-solid fa-circle-exclamation mr-1.5"></i> <?= e($errorMsg) ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Form Tambah Gelombang -->
    <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Tambah Gelombang Pendaftaran</h2>

        <form method="POST" action="" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_period">

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Gelombang / Periode *</label>
                <input type="text" name="period_name" required placeholder="Contoh: Gelombang 1 Reguler"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Tahun Akademik *</label>
                    <input type="text" name="academic_year" required placeholder="2026/2027"
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Semester</label>
                    <select name="semester" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Mulai Daftar *</label>
                    <input type="date" name="registration_start" required
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Akhir Daftar *</label>
                    <input type="date" name="registration_end" required
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Tanggal Pengumuman</label>
                    <input type="date" name="announcement_date"
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Status Awal</label>
                    <select name="status" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                        <option value="open">Dibuka (Open)</option>
                        <option value="draft">Draft</option>
                        <option value="closed">Ditutup (Closed)</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                Simpan Gelombang
            </button>
        </form>
    </div>

    <!-- Daftar Gelombang -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Gelombang Pendaftaran</h2>
        </div>

        <?php if (!empty($periods)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                            <th class="py-3 px-4">Gelombang</th>
                            <th class="py-3 px-4">Jadwal</th>
                            <th class="py-3 px-4">Ubah Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <?php foreach ($periods as $per): ?>
                            <tr>
                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-[#1E293B] block"><?= e($per['period_name']) ?></span>
                                    <span class="text-[11px] text-[#64748B]"><?= e($per['academic_year']) ?> (<?= e($per['semester']) ?>)</span>
                                </td>
                                <td class="py-3.5 px-4 text-xs">
                                    <span class="block text-[#1E293B]"><?= format_tanggal_indo($per['registration_start']) ?> s.d. <?= format_tanggal_indo($per['registration_end']) ?></span>
                                    <span class="text-[11px] text-[#64748B]">Pengumuman: <?= format_tanggal_indo($per['announcement_date']) ?></span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="" class="flex items-center gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_period_status">
                                        <input type="hidden" name="period_id" value="<?= (int) $per['id'] ?>">
                                        <select name="status" class="px-2.5 py-1.5 rounded-lg text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                                            <option value="draft" <?= $per['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                                            <option value="open" <?= $per['status'] === 'open' ? 'selected' : '' ?>>Dibuka</option>
                                            <option value="closed" <?= $per['status'] === 'closed' ? 'selected' : '' ?>>Ditutup</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#2563EB] text-white hover:bg-[#1E3A8A] cursor-pointer">
                                            Ubah
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="p-8 text-center text-sm text-[#64748B]">Belum ada gelombang pendaftaran.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Pengaturan Kuota & Biaya Prodi per Gelombang -->
<div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E2E8F0]">
        <div>
            <h2 class="text-base font-bold text-[#1E3A8A]">Kuota & Biaya Pendaftaran Program Studi</h2>
            <p class="text-xs text-[#64748B]">Atur kuota kursi dan biaya formulir masing-masing prodi pada gelombang terpilih.</p>
        </div>

        <form method="GET" action="" class="flex items-center gap-2">
            <select name="manage_period" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                <?php foreach ($periods as $per): ?>
                    <option value="<?= (int) $per['id'] ?>" <?= $managePeriodId === (int) $per['id'] ? 'selected' : '' ?>>
                        <?= e($per['period_name']) ?> (<?= e($per['academic_year']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($managePeriodId > 0): ?>
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end bg-[#F8FAFC] p-4 rounded-xl border border-[#E2E8F0]">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_period_program">
            <input type="hidden" name="period_id" value="<?= $managePeriodId ?>">

            <div class="md:col-span-5">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Program Studi</label>
                <select name="study_program_id" required class="w-full px-3 py-2 rounded-lg text-xs sm:text-sm bg-white border border-[#E2E8F0]">
                    <?php foreach ($studyPrograms as $sp): ?>
                        <option value="<?= (int) $sp['id'] ?>">
                            [<?= e($sp['level_code']) ?>] <?= e($sp['program_name']) ?> (<?= e($sp['faculty_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kuota Kursi</label>
                <input type="number" name="quota" min="0" placeholder="100"
                       class="w-full px-3 py-2 rounded-lg text-xs sm:text-sm bg-white border border-[#E2E8F0]">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Biaya Daftar (Rp)</label>
                <input type="number" name="registration_fee" min="0" step="1000" value="250000"
                       class="w-full px-3 py-2 rounded-lg text-xs sm:text-sm bg-white border border-[#E2E8F0]">
            </div>

            <div class="md:col-span-1 flex items-center pb-2">
                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-[#1E293B] cursor-pointer">
                    <input type="checkbox" name="is_open" value="1" checked class="rounded"> Buka
                </label>
            </div>

            <div class="md:col-span-2">
                <button type="submit" class="w-full py-2 px-3 rounded-lg text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                    Simpan Prodi
                </button>
            </div>
        </form>

        <?php if (!empty($periodProgs)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                            <th class="py-2.5 px-3">Program Studi</th>
                            <th class="py-2.5 px-3">Kuota</th>
                            <th class="py-2.5 px-3">Biaya Pendaftaran</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <?php foreach ($periodProgs as $pp): ?>
                            <tr>
                                <td class="py-2.5 px-3 font-semibold text-[#1E293B]">
                                    [<?= e($pp['level_code']) ?>] <?= e($pp['program_name']) ?>
                                </td>
                                <td class="py-2.5 px-3"><?= $pp['quota'] !== null ? (int) $pp['quota'] . ' Kursi' : 'Tidak dibatasi' ?></td>
                                <td class="py-2.5 px-3">Rp <?= number_format((float) $pp['registration_fee'], 0, ',', '.') ?></td>
                                <td class="py-2.5 px-3">
                                    <?php if ((int) $pp['is_open'] === 1): ?>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-[#16A34A]">Dibuka</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-[#DC2626]">Ditutup</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <form method="POST" action="" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_period_program">
                                        <input type="hidden" name="period_program_id" value="<?= (int) $pp['id'] ?>">
                                        <input type="hidden" name="period_id" value="<?= $managePeriodId ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 text-[#DC2626] hover:bg-[#DC2626] hover:text-white transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>
=======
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
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
