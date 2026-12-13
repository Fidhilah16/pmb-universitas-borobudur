<?php
<<<<<<< HEAD
declare(strict_types=1);

// Lokasi file: register.php (Root folder project)
require_once __DIR__ . '/config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login sebagai calon mahasiswa, langsung ke dashboard mahasiswa
if (!empty($_SESSION['user_id']) and ($_SESSION['role_name'] ?? '') === 'applicant') {
    header('Location: ' . url('mahasiswa/dashboard.php'));
    exit;
}

$pageTitle = 'Daftar Akun Calon Mahasiswa — ' . APP_NAME;
$flash     = get_flash();
$errorMsg  = '';

$oldFullName = '';
$oldEmail    = '';
$oldPhone    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token           = $_POST['csrf_token'] ?? '';
    $oldFullName     = trim((string) ($_POST['full_name'] ?? ''));
    $oldEmail        = strtolower(trim((string) ($_POST['email'] ?? '')));
    $oldPhone        = trim((string) ($_POST['phone'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif ($oldFullName === '' or !filter_var($oldEmail, FILTER_VALIDATE_EMAIL) or $oldPhone === '') {
        $errorMsg = 'Nama lengkap, alamat email valid, dan nomor HP/WhatsApp wajib diisi.';
    } elseif (strlen($password) < 6) {
        $errorMsg = 'Kata sandi minimal terdiri dari 6 karakter.';
    } elseif ($password !== $passwordConfirm) {
        $errorMsg = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        try {
            // Cek apakah email sudah terdaftar
            $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $stmtCheck->execute([':email' => $oldEmail]);

            if ($stmtCheck->fetch()) {
                $errorMsg = 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau masuk melalui halaman Login.';
            } else {
                // Ambil ID role 'applicant' (buat otomatis jika belum ada)
                $stmtRole = $pdo->prepare("SELECT id FROM roles WHERE role_name = 'applicant' LIMIT 1");
                $stmtRole->execute();
                $applicantRoleId = (int) $stmtRole->fetchColumn();

                if ($applicantRoleId <= 0) {
                    $pdo->exec("INSERT INTO roles (role_name, description) VALUES ('applicant', 'Calon Mahasiswa Baru')");
                    $applicantRoleId = (int) $pdo->lastInsertId();
                }

                $pdo->beginTransaction();

                // 1. Simpan akun ke tabel users
                $stmtUser = $pdo->prepare("
                    INSERT INTO users (role_id, full_name, email, phone, password_hash, is_active, created_at)
                    VALUES (:rid, :fname, :email, :phone, :phash, 1, NOW())
                ");
                $stmtUser->execute([
                    ':rid'   => $applicantRoleId,
                    ':fname' => $oldFullName,
                    ':email' => $oldEmail,
                    ':phone' => $oldPhone,
                    ':phash' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                // 2. Buat profil awal di tabel applicants sesuai struktur db_pmb_unbor
                $stmtApp = $pdo->prepare("
                    INSERT INTO applicants (user_id, registration_number, full_name, phone, email, nationality, created_at)
                    VALUES (:uid, :reg, :fname, :phone, :email, 'Indonesia', NOW())
                ");
                $stmtApp->execute([
                    ':uid'   => $newUserId,
                    ':reg'   => $regNumber,
                    ':fname' => $oldFullName,
                    ':phone' => $oldPhone,
                    ':email' => $oldEmail,
=======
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
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
                ]);

                $pdo->commit();

<<<<<<< HEAD
                // 3. Langsung set session login sebagai calon mahasiswa (menggantikan session lama jika ada)
                session_regenerate_id(true);
                $_SESSION['user_id']   = $newUserId;
                $_SESSION['role_id']   = $applicantRoleId;
                $_SESSION['role_name'] = 'applicant';
                $_SESSION['full_name'] = $oldFullName;
                $_SESSION['email']     = $oldEmail;

                set_flash('success', 'Pendaftaran akun berhasil! Nomor registrasi Anda adalah ' . $regNumber . '. Silakan lengkapi biodata Anda.');
                header('Location: ' . url('mahasiswa/dashboard.php'));
=======
                $_SESSION['flash_success'] = 'Akun berhasil dibuat. Silakan login menggunakan email dan password kamu.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: login.php?registered=1');
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
<<<<<<< HEAD
            error_log('[PMB-UNBOR register.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan saat memproses pendaftaran akun. Silakan coba kembali.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="min-h-screen bg-[#F8FAFC] flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full mx-auto space-y-6">
        <!-- Logo & Judul -->
        <div class="text-center space-y-2">
            <a href="<?= e(url('index.php')) ?>" class="inline-flex items-center gap-3 justify-center">
                <div class="w-11 h-11 rounded-2xl bg-[#1E3A8A] text-[#F59E0B] flex items-center justify-center font-bold text-xl shadow">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="text-left">
                    <span class="block text-base font-extrabold text-[#1E3A8A] leading-tight">PMB UNBOR</span>
                    <span class="block text-[11px] font-semibold text-[#64748B]">Universitas Borobudur</span>
                </div>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-[#1E293B] pt-2">Buat Akun Calon Mahasiswa</h1>
            <p class="text-xs sm:text-sm text-[#64748B]">
                Daftarkan diri Anda untuk memulai proses seleksi Penerimaan Mahasiswa Baru
            </p>
        </div>

        <?php if (!empty($_SESSION['user_id']) and ($_SESSION['role_name'] ?? '') === 'admin'): ?>
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-[#92400E]">
                <i class="fa-solid fa-circle-info mr-1"></i>
                Anda saat ini masih login sebagai <strong>Admin</strong>. Mendaftar akun baru di bawah ini akan otomatis mengalihkan sesi Anda ke akun Calon Mahasiswa.
            </div>
        <?php endif; ?>

        <?php if ($flash): ?>
            <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs sm:text-sm text-[#1E3A8A]">
                <i class="fa-solid fa-circle-info mr-1.5"></i> <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg !== ''): ?>
            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm text-[#DC2626]">
                <i class="fa-solid fa-circle-exclamation mr-1.5"></i> <?= e($errorMsg) ?>
            </div>
        <?php endif; ?>

        <!-- Form Registrasi -->
        <div class="bg-white rounded-2xl p-6 sm:p-8 border border-[#E2E8F0] shadow-sm">
            <form method="POST" action="" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="full_name" class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Lengkap (Sesuai Ijazah) *</label>
                    <input type="text" id="full_name" name="full_name" required value="<?= e($oldFullName) ?>"
                           placeholder="Contoh: Budi Santoso"
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-[#1E293B] mb-1">Alamat Email Aktif *</label>
                    <input type="email" id="email" name="email" required value="<?= e($oldEmail) ?>"
                           placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold text-[#1E293B] mb-1">Nomor HP / WhatsApp *</label>
                    <input type="text" id="phone" name="phone" required value="<?= e($oldPhone) ?>"
                           placeholder="0812xxxxxxxx"
                           class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#1E293B] mb-1">Kata Sandi *</label>
                        <input type="password" id="password" name="password" required minlength="6"
                               placeholder="Min. 6 karakter"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="password_confirm" class="block text-xs font-semibold text-[#1E293B] mb-1">Ulangi Sandi *</label>
                        <input type="password" id="password_confirm" name="password_confirm" required minlength="6"
                               placeholder="Ketik ulang sandi"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl text-sm font-bold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors cursor-pointer">
                    Daftar & Masuk ke Portal PMB <i class="fa-solid fa-arrow-right ml-1.5"></i>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-[#E2E8F0] text-center space-y-2 text-xs text-[#64748B]">
                <p>
                    Sudah memiliki akun pendaftar?
                    <a href="<?= e(url('login.php')) ?>" class="font-bold text-[#2563EB] hover:underline">Masuk di sini</a>
                </p>
                <p>
                    <a href="<?= e(url('index.php')) ?>" class="hover:text-[#1E3A8A]">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Beranda
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

</body>
</html>
=======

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
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
