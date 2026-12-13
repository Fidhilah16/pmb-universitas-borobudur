<?php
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
                ]);

                $pdo->commit();

                // 3. Langsung set session login sebagai calon mahasiswa (menggantikan session lama jika ada)
                session_regenerate_id(true);
                $_SESSION['user_id']   = $newUserId;
                $_SESSION['role_id']   = $applicantRoleId;
                $_SESSION['role_name'] = 'applicant';
                $_SESSION['full_name'] = $oldFullName;
                $_SESSION['email']     = $oldEmail;

                set_flash('success', 'Pendaftaran akun berhasil! Nomor registrasi Anda adalah ' . $regNumber . '. Silakan lengkapi biodata Anda.');
                header('Location: ' . url('mahasiswa/dashboard.php'));
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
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