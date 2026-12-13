<?php
declare(strict_types=1);

// Lokasi file: admin/akademik/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Fakultas & Program Studi — ' . APP_NAME;
$adminPageHeading    = 'Data Master Fakultas & Prodi';
$adminPageSubheading = 'Kelola daftar fakultas, jenjang pendidikan, akreditasi, dan status program studi';

$flash    = get_flash();
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid.';
    } else {
        try {
            if ($action === 'add_faculty') {
                $fcode = strtoupper(trim((string) ($_POST['faculty_code'] ?? '')));
                $fname = trim((string) ($_POST['faculty_name'] ?? ''));
                $fdesc = trim((string) ($_POST['description'] ?? ''));

                if ($fname === '') {
                    $errorMsg = 'Nama fakultas wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO faculties (faculty_code, faculty_name, description, is_active, created_at)
                        VALUES (:fcode, :fname, :fdesc, 1, NOW())
                    ");
                    $stmt->execute([
                        ':fcode' => $fcode !== '' ? $fcode : null,
                        ':fname' => $fname,
                        ':fdesc' => $fdesc !== '' ? $fdesc : null,
                    ]);
                    set_flash('success', 'Fakultas baru berhasil ditambahkan.');
                    header('Location: ' . url('admin/akademik/index.php'));
                    exit;
                }
            } elseif ($action === 'toggle_faculty') {
                $fid = isset($_POST['faculty_id']) ? (int) $_POST['faculty_id'] : 0;
                if ($fid > 0) {
                    $stmt = $pdo->prepare("UPDATE faculties SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $fid]);
                    set_flash('success', 'Status aktif fakultas diperbarui.');
                    header('Location: ' . url('admin/akademik/index.php'));
                    exit;
                }
            } elseif ($action === 'add_program') {
                $facultyId = isset($_POST['faculty_id']) ? (int) $_POST['faculty_id'] : 0;
                $levelId   = isset($_POST['education_level_id']) ? (int) $_POST['education_level_id'] : 0;
                $pcode     = strtoupper(trim((string) ($_POST['program_code'] ?? '')));
                $pname     = trim((string) ($_POST['program_name'] ?? ''));
                $accred    = trim((string) ($_POST['accreditation'] ?? ''));
                $pdesc     = trim((string) ($_POST['description'] ?? ''));

                if ($facultyId <= 0 or $levelId <= 0 or $pname === '') {
                    $errorMsg = 'Fakultas, jenjang pendidikan, dan nama program studi wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO study_programs
                            (faculty_id, education_level_id, program_code, program_name, accreditation, description, is_active, created_at)
                        VALUES
                            (:fid, :lid, :pcode, :pname, :accred, :pdesc, 1, NOW())
                    ");
                    $stmt->execute([
                        ':fid'    => $facultyId,
                        ':lid'    => $levelId,
                        ':pcode'  => $pcode !== '' ? $pcode : null,
                        ':pname'  => $pname,
                        ':accred' => $accred !== '' ? $accred : null,
                        ':pdesc'  => $pdesc !== '' ? $pdesc : null,
                    ]);
                    set_flash('success', 'Program studi baru berhasil ditambahkan.');
                    header('Location: ' . url('admin/akademik/index.php'));
                    exit;
                }
            } elseif ($action === 'toggle_program') {
                $spid = isset($_POST['program_id']) ? (int) $_POST['program_id'] : 0;
                if ($spid > 0) {
                    $stmt = $pdo->prepare("UPDATE study_programs SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $spid]);
                    set_flash('success', 'Status aktif program studi diperbarui.');
                    header('Location: ' . url('admin/akademik/index.php'));
                    exit;
                }
            } elseif ($action === 'update_accreditation') {
                $spid   = isset($_POST['program_id']) ? (int) $_POST['program_id'] : 0;
                $accred = trim((string) ($_POST['accreditation'] ?? ''));

                if ($spid > 0) {
                    $stmt = $pdo->prepare("UPDATE study_programs SET accreditation = :accred WHERE id = :id");
                    $stmt->execute([
                        ':accred' => $accred !== '' ? $accred : null,
                        ':id'     => $spid,
                    ]);
                    set_flash('success', 'Akreditasi program studi berhasil diperbarui.');
                    header('Location: ' . url('admin/akademik/index.php'));
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/akademik/index.php] ' . $e->getMessage());
            $errorMsg = 'Gagal menyimpan data akademik. Periksa kemungkinan duplikasi kode.';
        }
    }
}

$faculties = [];
$levels    = [];
$programs  = [];

try {
    $faculties = $pdo->query("SELECT * FROM faculties ORDER BY id ASC")->fetchAll();
    $levels    = $pdo->query("SELECT * FROM education_levels WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
    $programs  = $pdo->query("
        SELECT sp.*, f.faculty_name, f.faculty_code, el.level_code, el.level_name
        FROM study_programs sp
        INNER JOIN faculties f ON sp.faculty_id = f.id
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        ORDER BY f.id ASC, el.id ASC, sp.program_name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/akademik/index.php fetch] ' . $e->getMessage());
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

<!-- Bagian 1: Fakultas -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 lg:sticky lg:top-24 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Tambah Fakultas</h2>
        <form method="POST" action="" class="space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_faculty">

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kode Fakultas</label>
                <input type="text" name="faculty_code" placeholder="Contoh: FIK"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Fakultas *</label>
                <input type="text" name="faculty_name" required placeholder="Fakultas Ilmu Komputer"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Deskripsi Singkat</label>
                <textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                Simpan Fakultas
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Fakultas (<?= count($faculties) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Fakultas</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <?php foreach ($faculties as $fac): ?>
                        <tr>
                            <td class="py-3 px-4 font-bold text-[#2563EB]"><?= e($fac['faculty_code'] ?: '-') ?></td>
                            <td class="py-3 px-4 font-semibold text-[#1E293B]"><?= e($fac['faculty_name']) ?></td>
                            <td class="py-3 px-4">
                                <?php if ((int) $fac['is_active'] === 1): ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-[#16A34A]">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-[#64748B]">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <form method="POST" action="" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_faculty">
                                    <input type="hidden" name="faculty_id" value="<?= (int) $fac['id'] ?>">
                                    <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-[#1E293B] cursor-pointer">
                                        Ubah Status
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bagian 2: Program Studi -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 lg:sticky lg:top-24 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Tambah Program Studi</h2>
        <form method="POST" action="" class="space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_program">

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Fakultas *</label>
                <select name="faculty_id" required class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <?php foreach ($faculties as $fac): ?>
                        <option value="<?= (int) $fac['id'] ?>"><?= e($fac['faculty_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Jenjang *</label>
                    <select name="education_level_id" required class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                        <?php foreach ($levels as $lvl): ?>
                            <option value="<?= (int) $lvl['id'] ?>"><?= e($lvl['level_code']) ?> — <?= e($lvl['level_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Akreditasi</label>
                    <input type="text" name="accreditation" placeholder="Baik Sekali / Unggul"
                           class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Program Studi *</label>
                <input type="text" name="program_name" required placeholder="Contoh: Sistem Informasi"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kode Prodi</label>
                <input type="text" name="program_code" placeholder="Contoh: SI-S1"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                Simpan Program Studi
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Program Studi (<?= count($programs) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                        <th class="py-3 px-4">Jenjang & Prodi</th>
                        <th class="py-3 px-4">Fakultas</th>
                        <th class="py-3 px-4">Akreditasi</th>
                        <th class="py-3 px-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <?php foreach ($programs as $sp): ?>
                        <tr>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-[#1E3A8A] mr-1">
                                    <?= e($sp['level_code']) ?>
                                </span>
                                <span class="font-semibold text-[#1E293B]"><?= e($sp['program_name']) ?></span>
                            </td>
                            <td class="py-3 px-4 text-xs text-[#64748B]"><?= e($sp['faculty_name']) ?></td>
                            <td class="py-3 px-4">
                                <form method="POST" action="" class="inline-flex items-center gap-1.5">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_accreditation">
                                    <input type="hidden" name="program_id" value="<?= (int) $sp['id'] ?>">
                                    <input type="text" name="accreditation" value="<?= e($sp['accreditation'] ?? '') ?>"
                                           placeholder="Contoh: Unggul"
                                           class="px-2.5 py-1 rounded-lg text-xs bg-[#F8FAFC] border border-[#E2E8F0] w-28 focus:outline-none focus:border-[#2563EB]">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition-colors cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <form method="POST" action="" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_program">
                                    <input type="hidden" name="program_id" value="<?= (int) $sp['id'] ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer <?= (int) $sp['is_active'] === 1 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                                        <?= (int) $sp['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>