<?php
<<<<<<< HEAD
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role_name'] ?? '';
    header('Location: ' . ($role === 'admin' ? url('admin/dashboard.php') : url('mahasiswa/dashboard.php')));
    exit;
}

$pageTitle       = 'Masuk Portal — ' . APP_NAME;
$pageDescription = 'Masuk ke portal PMB Universitas Borobudur untuk mengelola pendaftaran mahasiswa baru.';

$flash    = get_flash();
$errorMsg = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token    = $_POST['csrf_token'] ?? '';
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $oldEmail = $email;

    if (!verify_csrf($token)) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($email === '' or $password === '') {
        $errorMsg = 'Email dan kata sandi wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT u.id, u.role_id, u.full_name, u.email, u.password_hash, u.is_active,
                       r.role_name
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.email = :email
                LIMIT 1
            ");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if (!$user or !password_verify($password, (string) $user['password_hash'])) {
                $errorMsg = 'Email atau kata sandi yang Anda masukkan salah.';
            } elseif ((int) $user['is_active'] !== 1) {
                $errorMsg = 'Akun Anda saat ini dinonaktifkan. Silakan hubungi Sekretariat PMB.';
            } else {
                // Regenerasi session ID untuk keamanan
                session_regenerate_id(true);

                $_SESSION['user_id']   = (int) $user['id'];
                $_SESSION['role_id']   = (int) $user['role_id'];
                $_SESSION['role_name'] = (string) $user['role_name'];
                $_SESSION['full_name'] = (string) $user['full_name'];
                $_SESSION['email']     = (string) $user['email'];

                // Perbarui waktu login terakhir
                $stmtUpdate = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
                $stmtUpdate->execute([':id' => (int) $user['id']]);

                $targetUrl = ($user['role_name'] === 'admin')
                    ? url('admin/dashboard.php')
                    : url('mahasiswa/dashboard.php');

                header('Location: ' . $targetUrl);
                exit;
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR login.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi gangguan koneksi database. Silakan coba beberapa saat lagi.';
=======
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';
auth_redirect_if_logged_in();

$pageTitle = 'Login Pendaftar | PMB Universitas Borobudur';
$pageDescription = 'Login ke akun Penerimaan Mahasiswa Baru Universitas Borobudur.';
$headerTitle = 'Login Pendaftar';
$mitra = [];

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!auth_verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Masukkan email dan password yang valid.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT
                    u.id,
                    u.full_name,
                    u.email,
                    u.phone,
                    u.password_hash,
                    u.is_active,
                    r.role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.email = :email
                LIMIT 1
            ");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if (
                !$user ||
                !password_verify($password, $user['password_hash']) ||
                (int) $user['is_active'] !== 1 ||
                !in_array($user['role_name'], ['admin', 'applicant'], true)
            ) {
                $error = 'Email atau password salah, atau akun tidak aktif.';
            } else {
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? null,
                    'role' => $user['role_name'],
                ];

                $updateLogin = $pdo->prepare("
                    UPDATE users
                    SET last_login_at = NOW()
                    WHERE id = :id
                ");
                $updateLogin->execute(['id' => $user['id']]);

                $_SESSION['flash_success'] = 'Login berhasil. Selamat datang kembali, ' . $user['full_name'] . '.';

                $destination = auth_role_home($user['role_name']);

                header('Location: ' . $destination);
                exit;
            }
        } catch (PDOException $e) {
            error_log('Login PMB: ' . $e->getMessage());
            $error = 'Login belum dapat diproses. Silakan coba kembali.';
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
        }
    }
}

<<<<<<< HEAD
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-1 py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-[#E2E8F0] p-6 sm:p-8">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-2xl bg-[#1E3A8A] text-white flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                <i class="fa-solid fa-right-to-bracket"></i>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-[#1E3A8A]">Masuk ke Portal PMB</h1>
            <p class="text-xs sm:text-sm text-[#64748B] mt-1">
                Gunakan email dan kata sandi akun Anda untuk melanjutkan.
            </p>
        </div>

        <?php if ($flash): ?>
            <?php
                $isSuccess = ($flash['type'] === 'success');
                $boxClass  = $isSuccess
                    ? 'bg-emerald-50 border-emerald-200 text-[#16A34A]'
                    : 'bg-blue-50 border-blue-200 text-[#1E3A8A]';
            ?>
            <div class="mb-5 p-4 rounded-xl border text-xs sm:text-sm <?= $boxClass ?>">
                <i class="fa-solid <?= $isSuccess ? 'fa-circle-check' : 'fa-circle-info' ?> mr-1.5"></i>
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg !== ''): ?>
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm text-[#DC2626]">
                <i class="fa-solid fa-circle-exclamation mr-1.5"></i>
                <?= e($errorMsg) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4" novalidate>
            <?= csrf_field() ?>

            <div>
                <label for="email" class="block text-xs font-semibold text-[#1E293B] mb-1.5">
                    Alamat Email
                </label>
                <div class="relative">
                    <i class="fa-regular fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-[#64748B] text-sm"></i>
                    <input type="email" id="email" name="email" required autofocus
                           value="<?= e($oldEmail) ?>"
                           placeholder="nama@email.com"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB] focus:bg-white">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-[#1E293B] mb-1.5">
                    Kata Sandi
                </label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-[#64748B] text-sm"></i>
                    <input type="password" id="password" name="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB] focus:bg-white">
                    <button type="button" id="toggle-password" aria-label="Tampilkan kata sandi"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[#64748B] hover:text-[#1E293B] text-sm cursor-pointer">
                        <i class="fa-regular fa-eye" id="toggle-password-icon"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full mt-2 py-3 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors shadow-xs cursor-pointer">
                Masuk Sekarang
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-[#E2E8F0] text-center text-xs sm:text-sm text-[#64748B]">
            Belum punya akun calon mahasiswa?
            <a href="<?= e(url('register.php')) ?>" class="font-semibold text-[#2563EB] hover:text-[#1E3A8A]">
                Daftar di sini
            </a>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn  = document.getElementById('toggle-password');
    const pwdInput   = document.getElementById('password');
    const toggleIcon = document.getElementById('toggle-password-icon');

    if (toggleBtn && pwdInput) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = pwdInput.type === 'password';
            pwdInput.type = isHidden ? 'text' : 'password';
            if (toggleIcon) {
                toggleIcon.classList.toggle('fa-eye', !isHidden);
                toggleIcon.classList.toggle('fa-eye-slash', isHidden);
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
=======
$successMessage = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
$loggedOut = isset($_GET['logout']);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<?php include __DIR__ . '/components/auth-head.php'; ?>

<main class="auth-main auth-main-login">
    <section class="auth-layout auth-layout-login">
        <div class="auth-intro">
            <span class="auth-kicker">SELAMAT DATANG KEMBALI</span>
            <h2>Lanjutkan proses pendaftaranmu.</h2>
            <p>Masuk menggunakan email dan password yang telah kamu daftarkan.</p>
            <div class="auth-benefits">
                <div><i class="fa-solid fa-circle-check"></i><span>Akses akun pendaftar</span></div>
                <div><i class="fa-solid fa-circle-check"></i><span>Lanjutkan tahapan PMB</span></div>
                <div><i class="fa-solid fa-circle-check"></i><span>Perbarui data calon mahasiswa</span></div>
            </div>
        </div>

        <div class="auth-card">
            <div class="auth-card-heading">
                <span class="auth-icon"><i class="fa-solid fa-right-to-bracket"></i></span>
                <div>
                    <h2>Login Pendaftar</h2>
                    <p>Masukkan informasi akun kamu.</p>
                </div>
            </div>

            <?php if ($loggedOut): ?>
            <div class="auth-alert auth-alert-success" role="status">Kamu berhasil keluar dari akun.</div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
            <div class="auth-alert auth-alert-error" role="alert"><?= auth_escape($flashError) ?></div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
            <div class="auth-alert auth-alert-success" role="status"><?= auth_escape($successMessage) ?></div>
            <?php elseif (isset($_GET['registered'])): ?>
            <div class="auth-alert auth-alert-success" role="status">
                Akun berhasil dibuat. Silakan login untuk melanjutkan.
            </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
            <div class="auth-alert auth-alert-error" role="alert"><?= auth_escape($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">

                <label for="email">Email</label>
                <div class="auth-input-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input id="email" name="email" type="email" maxlength="150" autocomplete="username"
                        placeholder="nama@email.com" value="<?= auth_escape($email) ?>" required>
                </div>

                <label for="password">Password</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input id="password" name="password" type="password" autocomplete="current-password"
                        placeholder="Masukkan password" required>
                    <button class="auth-toggle-password" type="button" data-password-toggle="password"
                        aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                </div>

                <button type="submit" class="auth-submit">
                    Login <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <p class="auth-switch">Belum punya akun? <a href="register.php">Buat akun sekarang</a></p>
        </div>
    </section>
</main>

<?php include __DIR__ . '/components/auth-foot.php'; ?>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
