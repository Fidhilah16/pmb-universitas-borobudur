<?php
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
        }
    }
}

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