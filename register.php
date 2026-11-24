<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';
auth_redirect_if_logged_in();

$pageTitle = 'Buat Akun | PMB Universitas Borobudur';
$pageDescription = 'Buat akun calon mahasiswa baru Universitas Borobudur.';
$headerTitle = 'Buat Akun';
$mitra = [];

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!auth_verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    }

    if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 150) {
        $errors[] = 'Nama lengkap wajib diisi (3–150 karakter).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Format email tidak valid.';
    }

    if ($phone !== '' && !preg_match('/^[0-9+\-\s().]{6,20}$/', $phone)) {
        $errors[] = 'Nomor WhatsApp/telepon tidak valid (maksimal 20 karakter).';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }

    if ($password !== $passwordConfirmation) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $roleStmt = $pdo->prepare("
                SELECT id
                FROM roles
                WHERE role_name = :role_name
                LIMIT 1
            ");
            $roleStmt->execute(['role_name' => 'applicant']);
            $roleId = $roleStmt->fetchColumn();

            if (!$roleId) {
                throw new RuntimeException('Role applicant belum tersedia pada tabel roles.');
            }

            $emailStmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = :email
                LIMIT 1
            ");
            $emailStmt->execute(['email' => $email]);

            if ($emailStmt->fetch()) {
                $pdo->rollBack();
                $errors[] = 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau login.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $userStmt = $pdo->prepare("
                    INSERT INTO users
                        (role_id, full_name, email, phone, password_hash)
                    VALUES
                        (:role_id, :full_name, :email, :phone, :password_hash)
                ");
                $userStmt->execute([
                    'role_id' => $roleId,
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password_hash' => $passwordHash,
                ]);

                $userId = (int) $pdo->lastInsertId();

                $applicantStmt = $pdo->prepare("
                    INSERT INTO applicants
                        (user_id, full_name, email, phone)
                    VALUES
                        (:user_id, :full_name, :email, :phone)
                ");
                $applicantStmt->execute([
                    'user_id' => $userId,
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                ]);

                $pdo->commit();

                $_SESSION['flash_success'] = 'Akun berhasil dibuat. Silakan login menggunakan email dan password kamu.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: login.php?registered=1');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Registrasi PMB: ' . $e->getMessage());

            if ($e->getCode() === '23000') {
                $errors[] = 'Email sudah digunakan. Silakan gunakan email lain.';
            } else {
                $errors[] = 'Pendaftaran akun belum berhasil diproses. Silakan coba beberapa saat lagi.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Registrasi PMB: ' . $e->getMessage());
            $errors[] = 'Terjadi kendala saat membuat akun. Silakan hubungi administrator PMB.';
        }
    }
}
?>

<?php include __DIR__ . '/components/auth-head.php'; ?>

    <main class="auth-main">
        <section class="auth-layout">
            <div class="auth-intro">
                <span class="auth-kicker">PENERIMAAN MAHASISWA BARU</span>
                <h2>Mulai perjalanan akademikmu bersama Universitas Borobudur.</h2>
                <p>Buat akun pendaftaran untuk melanjutkan ke proses pengisian data calon mahasiswa.</p>

                <div class="auth-benefits">
                    <div><i class="fa-solid fa-circle-check"></i><span>Proses pendaftaran lebih mudah</span></div>
                    <div><i class="fa-solid fa-circle-check"></i><span>Data pendaftaran tersimpan dalam akun</span></div>
                    <div><i class="fa-solid fa-circle-check"></i><span>Pantau tahapan PMB berikutnya</span></div>
                </div>
            </div>

            <div class="auth-card">
                <div class="auth-card-heading">
                    <span class="auth-icon"><i class="fa-solid fa-user-plus"></i></span>
                    <div>
                        <h2>Buat Akun Pendaftar</h2>
                        <p>Isi data awal berikut dengan benar.</p>
                    </div>
                </div>

                <?php if ($errors): ?>
                    <div class="auth-alert auth-alert-error" role="alert">
                        <strong>Periksa kembali data kamu:</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= auth_escape($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="register.php" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">

                    <label for="full_name">Nama lengkap</label>
                    <div class="auth-input-wrap">
                        <i class="fa-regular fa-user"></i>
                        <input id="full_name" name="full_name" type="text" maxlength="150"
                            autocomplete="name" placeholder="Masukkan nama lengkap"
                            value="<?= auth_escape($fullName) ?>" required>
                    </div>

                    <label for="email">Email aktif</label>
                    <div class="auth-input-wrap">
                        <i class="fa-regular fa-envelope"></i>
                        <input id="email" name="email" type="email" maxlength="150"
                            autocomplete="email" placeholder="nama@email.com"
                            value="<?= auth_escape($email) ?>" required>
                    </div>

                    <label for="phone">Nomor WhatsApp <span>(opsional)</span></label>
                    <div class="auth-input-wrap">
                        <i class="fa-brands fa-whatsapp"></i>
                        <input id="phone" name="phone" type="tel" maxlength="20"
                            autocomplete="tel" placeholder="08xxxxxxxxxx"
                            value="<?= auth_escape($phone) ?>">
                    </div>

                    <label for="password">Password</label>
                    <div class="auth-input-wrap">
                        <i class="fa-solid fa-lock"></i>
                        <input id="password" name="password" type="password" minlength="8"
                            autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                        <button class="auth-toggle-password" type="button" data-password-toggle="password"
                            aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                    </div>

                    <label for="password_confirmation">Konfirmasi password</label>
                    <div class="auth-input-wrap">
                        <i class="fa-solid fa-shield-halved"></i>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                            minlength="8" autocomplete="new-password" placeholder="Ulangi password" required>
                        <button class="auth-toggle-password" type="button"
                            data-password-toggle="password_confirmation" aria-label="Tampilkan konfirmasi password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                    <p class="auth-password-note">Gunakan password minimal 8 karakter dan jangan bagikan kepada siapa pun.</p>

                    <button type="submit" class="auth-submit">
                        Buat Akun <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                <p class="auth-switch">Sudah punya akun? <a href="login.php">Login di sini</a></p>
            </div>
        </section>
    </main>

<?php include __DIR__ . '/components/auth-foot.php'; ?>
