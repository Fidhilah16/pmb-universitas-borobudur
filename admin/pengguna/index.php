<?php
declare(strict_types=1);

// Lokasi file: admin/pengguna/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Manajemen Pengguna — ' . APP_NAME;
$adminPageHeading    = 'Manajemen Pengguna Sistem';
$adminPageSubheading = 'Kelola akun administrator dan calon mahasiswa yang terdaftar di portal PMB';

$flash    = get_flash();
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid.';
    } else {
        try {
            if ($action === 'create_user') {
                $roleId   = isset($_POST['role_id']) ? (int) $_POST['role_id'] : 1;
                $fullName = trim((string) ($_POST['full_name'] ?? ''));
                $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
                $phone    = trim((string) ($_POST['phone'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');

                if ($fullName === '' or !filter_var($email, FILTER_VALIDATE_EMAIL) or strlen($password) < 6) {
                    $errorMsg = 'Nama, email valid, dan kata sandi (minimal 6 karakter) wajib diisi.';
                } else {
                    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
                    $stmtCheck->execute([':email' => $email]);
                    if ($stmtCheck->fetch()) {
                        $errorMsg = 'Email sudah digunakan oleh pengguna lain.';
                    } else {
                        $stmtIns = $pdo->prepare("
                            INSERT INTO users (role_id, full_name, email, phone, password_hash, is_active, created_at)
                            VALUES (:rid, :fname, :email, :phone, :phash, 1, NOW())
                        ");
                        $stmtIns->execute([
                            ':rid'   => $roleId,
                            ':fname' => $fullName,
                            ':email' => $email,
                            ':phone' => $phone !== '' ? $phone : null,
                            ':phash' => password_hash($password, PASSWORD_DEFAULT),
                        ]);
                        set_flash('success', 'Akun pengguna baru berhasil dibuat.');
                        header('Location: ' . url('admin/pengguna/index.php'));
                        exit;
                    }
                }
            } elseif ($action === 'toggle_user') {
                $uid = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
                if ($uid > 0 and $uid !== (int) $_SESSION['user_id']) {
                    $stmt = $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $uid]);
                    set_flash('success', 'Status aktif akun pengguna diperbarui.');
                    header('Location: ' . url('admin/pengguna/index.php'));
                    exit;
                } elseif ($uid === (int) $_SESSION['user_id']) {
                    $errorMsg = 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.';
                }
            } elseif ($action === 'reset_password') {
                $uid    = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
                $newPwd = (string) ($_POST['new_password'] ?? '');

                if ($uid > 0 and strlen($newPwd) >= 6) {
                    $stmt = $pdo->prepare("UPDATE users SET password_hash = :phash WHERE id = :id");
                    $stmt->execute([
                        ':phash' => password_hash($newPwd, PASSWORD_DEFAULT),
                        ':id'    => $uid,
                    ]);
                    set_flash('success', 'Kata sandi pengguna berhasil diatur ulang.');
                    header('Location: ' . url('admin/pengguna/index.php'));
                    exit;
                } else {
                    $errorMsg = 'Kata sandi baru minimal 6 karakter.';
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/pengguna/index.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan database saat memproses pengguna.';
        }
    }
}

$roles = [];
$users = [];

try {
    $roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
    $users = $pdo->query("
        SELECT u.*, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        ORDER BY r.id ASC, u.created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/pengguna/index.php fetch] ' . $e->getMessage());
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
    <!-- Form Tambah Admin / Staf -->
    <div class="lg:col-span-4 lg:sticky lg:top-24 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Tambah Akun Baru</h2>
        <form method="POST" action="" class="space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_user">

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Hak Akses (Role)</label>
                <select name="role_id" class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id'] ?>"><?= e(ucfirst((string) $r['role_name'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Lengkap *</label>
                <input type="text" name="full_name" required placeholder="Nama Staf / Pengguna"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Email *</label>
                <input type="email" name="email" required placeholder="staf@borobudur.ac.id"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nomor HP</label>
                <input type="text" name="phone" placeholder="0812..."
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kata Sandi *</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                Simpan Pengguna
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Pengguna Terdaftar (<?= count($users) ?>)</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                        <th class="py-3 px-4">Nama & Email</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Reset Sandi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-[#1E293B] block"><?= e($u['full_name']) ?></span>
                                <span class="text-[11px] text-[#64748B]"><?= e($u['email']) ?></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-bold <?= $u['role_name'] === 'admin' ? 'bg-amber-100 text-[#D97706]' : 'bg-blue-50 text-[#1E3A8A]' ?>">
                                    <?= e(strtoupper((string) $u['role_name'])) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <form method="POST" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_user">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer <?= (int) $u['is_active'] === 1 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-red-100 text-[#DC2626]' ?>">
                                        <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <form method="POST" action="" class="inline-flex items-center gap-1.5">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="password" name="new_password" minlength="6" required placeholder="Sandi baru"
                                           class="px-2.5 py-1 rounded-lg text-xs bg-[#F8FAFC] border border-[#E2E8F0] w-28">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#2563EB] text-white hover:bg-[#1E3A8A] cursor-pointer">
                                        Reset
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