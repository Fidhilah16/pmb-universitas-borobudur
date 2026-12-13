<?php
declare(strict_types=1);

// Lokasi file: admin/pengaturan/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Jalur & Persyaratan Dokumen — ' . APP_NAME;
$adminPageHeading    = 'Jalur Seleksi & Persyaratan Dokumen';
$adminPageSubheading = 'Kelola jalur pendaftaran PMB dan daftar jenis berkas wajib/opsional';

$flash    = get_flash();
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid.';
    } else {
        try {
            if ($action === 'add_path') {
                $pathName = trim((string) ($_POST['path_name'] ?? ''));
                $pathDesc = trim((string) ($_POST['description'] ?? ''));

                if ($pathName === '') {
                    $errorMsg = 'Nama jalur pendaftaran wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO registration_paths (path_name, description, is_active)
                        VALUES (:pname, :pdesc, 1)
                    ");
                    $stmt->execute([
                        ':pname' => $pathName,
                        ':pdesc' => $pathDesc !== '' ? $pathDesc : null,
                    ]);
                    set_flash('success', 'Jalur pendaftaran baru berhasil ditambahkan.');
                    header('Location: ' . url('admin/pengaturan/index.php'));
                    exit;
                }
            } elseif ($action === 'toggle_path') {
                $pid = isset($_POST['path_id']) ? (int) $_POST['path_id'] : 0;
                if ($pid > 0) {
                    $stmt = $pdo->prepare("UPDATE registration_paths SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $pid]);
                    set_flash('success', 'Status jalur pendaftaran diperbarui.');
                    header('Location: ' . url('admin/pengaturan/index.php'));
                    exit;
                }
            } elseif ($action === 'add_doctype') {
                $docName    = trim((string) ($_POST['document_name'] ?? ''));
                $docDesc    = trim((string) ($_POST['description'] ?? ''));
                $isRequired = isset($_POST['is_required']) ? 1 : 0;

                if ($docName === '') {
                    $errorMsg = 'Nama jenis dokumen wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO document_types (document_name, description, is_required, is_active)
                        VALUES (:dname, :ddesc, :req, 1)
                    ");
                    $stmt->execute([
                        ':dname' => $docName,
                        ':ddesc' => $docDesc !== '' ? $docDesc : null,
                        ':req'   => $isRequired,
                    ]);
                    set_flash('success', 'Jenis dokumen persyaratan berhasil ditambahkan.');
                    header('Location: ' . url('admin/pengaturan/index.php'));
                    exit;
                }
            } elseif ($action === 'toggle_doctype') {
                $did = isset($_POST['doc_id']) ? (int) $_POST['doc_id'] : 0;
                if ($did > 0) {
                    $stmt = $pdo->prepare("UPDATE document_types SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $did]);
                    set_flash('success', 'Status dokumen persyaratan diperbarui.');
                    header('Location: ' . url('admin/pengaturan/index.php'));
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/pengaturan/index.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan saat menyimpan pengaturan.';
        }
    }
}

$paths    = [];
$docTypes = [];

try {
    $paths    = $pdo->query("SELECT * FROM registration_paths ORDER BY id ASC")->fetchAll();
    $docTypes = $pdo->query("SELECT * FROM document_types ORDER BY is_required DESC, id ASC")->fetchAll();
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/pengaturan/index.php fetch] ' . $e->getMessage());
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

<!-- Layout 2 Kolom Terpisah: Kiri = 2 Form Sticky Diam, Kanan = 2 Daftar yang Bisa Di-scroll -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Kolom Kiri (4 Kolom): Kedua Form Diam Tidak Bergerak -->
    <div class="lg:col-span-4 lg:sticky lg:top-24 space-y-4">
        <!-- Form 1: Tambah Jalur Pendaftaran -->
        <div class="bg-white rounded-2xl p-5 border border-[#E2E8F0]">
            <h2 class="text-sm sm:text-base font-bold text-[#1E3A8A] mb-3">Tambah Jalur Pendaftaran</h2>
            <form method="POST" action="" class="space-y-2.5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_path">

                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Nama Jalur *</label>
                    <input type="text" name="path_name" required placeholder="Contoh: Jalur Beasiswa Prestasi"
                           class="w-full px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Keterangan Jalur</label>
                    <input type="text" name="description" placeholder="Deskripsi singkat jalur..."
                           class="w-full px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <button type="submit" class="w-full py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                    Simpan Jalur
                </button>
            </form>
        </div>

        <!-- Form 2: Tambah Syarat Dokumen -->
        <div class="bg-white rounded-2xl p-5 border border-[#E2E8F0]">
            <h2 class="text-sm sm:text-base font-bold text-[#1E3A8A] mb-3">Tambah Syarat Dokumen</h2>
            <form method="POST" action="" class="space-y-2.5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_doctype">

                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Nama Dokumen *</label>
                    <input type="text" name="document_name" required placeholder="Contoh: Transkrip Nilai D3/S1"
                           class="w-full px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Ketentuan Berkas</label>
                    <input type="text" name="description" placeholder="Format PDF/JPG maksimal 2MB"
                           class="w-full px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_required" value="1" checked class="rounded">
                        Dokumen Wajib
                    </label>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                        Simpan Dokumen
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Kolom Kanan (8 Kolom): Daftar Jalur & Daftar Jenis Dokumen -->
    <div class="lg:col-span-8 space-y-6">
        <!-- Daftar Jalur Pendaftaran -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Jalur Pendaftaran</h2>
            </div>
            <div class="divide-y divide-[#E2E8F0]">
                <?php foreach ($paths as $p): ?>
                    <div class="p-4 sm:px-6 flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-bold text-[#1E293B]"><?= e($p['path_name']) ?></h3>
                            <p class="text-xs text-[#64748B] mt-0.5"><?= e($p['description'] ?: '-') ?></p>
                        </div>
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_path">
                            <input type="hidden" name="path_id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer <?= (int) $p['is_active'] === 1 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                                <?= (int) $p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Daftar Jenis Dokumen Persyaratan -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Jenis Dokumen Persyaratan</h2>
            </div>
            <div class="divide-y divide-[#E2E8F0]">
                <?php foreach ($docTypes as $dt): ?>
                    <div class="p-4 sm:px-6 flex items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-[#1E293B]"><?= e($dt['document_name']) ?></h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= (int) $dt['is_required'] === 1 ? 'bg-red-50 text-[#DC2626]' : 'bg-slate-100 text-[#64748B]' ?>">
                                    <?= (int) $dt['is_required'] === 1 ? 'WAJIB' : 'OPSIONAL' ?>
                                </span>
                            </div>
                            <p class="text-xs text-[#64748B] mt-0.5"><?= e($dt['description'] ?: '-') ?></p>
                        </div>
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_doctype">
                            <input type="hidden" name="doc_id" value="<?= (int) $dt['id'] ?>">
                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer <?= (int) $dt['is_active'] === 1 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                                <?= (int) $dt['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>