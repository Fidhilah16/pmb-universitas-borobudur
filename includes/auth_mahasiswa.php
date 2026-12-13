<?php
declare(strict_types=1);

// Lokasi file: includes/auth_mahasiswa.php
// Proteksi akses khusus halaman calon mahasiswa (role: applicant)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id']) or ($_SESSION['role_name'] ?? '') !== 'applicant') {
    set_flash('info', 'Silakan daftar atau masuk menggunakan akun calon mahasiswa terlebih dahulu.');
    header('Location: ' . url('register.php'));
    exit;
}

$currentUserId   = (int) $_SESSION['user_id'];
$currentUserName = (string) ($_SESSION['full_name'] ?? 'Calon Mahasiswa');
$currentUserMail = (string) ($_SESSION['email'] ?? '');

$currentApplicant = null;
$activeApplication = null;

try {
    // Pastikan profil di tabel applicants tersedia
    $stmtApp = $pdo->prepare("SELECT * FROM applicants WHERE user_id = :uid LIMIT 1");
    $stmtApp->execute([':uid' => $currentUserId]);
    $currentApplicant = $stmtApp->fetch() ?: null;

    if (!$currentApplicant) {
        $regNum = 'PMB-' . date('Y') . '-' . str_pad((string) $currentUserId, 5, '0', STR_PAD_LEFT);
        $stmtIns = $pdo->prepare("
            INSERT INTO applicants (user_id, registration_number, full_name, email, nationality, created_at)
            VALUES (:uid, :reg, :fname, :email, 'Indonesia', NOW())
        ");
        $stmtIns->execute([
            ':uid'   => $currentUserId,
            ':reg'   => $regNum,
            ':fname' => $currentUserName,
            ':email' => $currentUserMail !== '' ? $currentUserMail : null,
        ]);

        $stmtApp->execute([':uid' => $currentUserId]);
        $currentApplicant = $stmtApp->fetch() ?: null;
    }

    // Ambil pendaftaran terbaru milik calon mahasiswa ini
    if ($currentApplicant) {
        $stmtPmb = $pdo->prepare("
            SELECT app.*, ap.period_name, ap.academic_year, ap.semester, ap.announcement_date,
                   rp.path_name
            FROM applications app
            LEFT JOIN admission_periods ap ON app.admission_period_id = ap.id
            LEFT JOIN registration_paths rp ON app.registration_path_id = rp.id
            WHERE app.applicant_id = :aid
            ORDER BY app.id DESC
            LIMIT 1
        ");
        $stmtPmb->execute([':aid' => (int) $currentApplicant['id']]);
        $activeApplication = $stmtPmb->fetch() ?: null;
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR includes/auth_mahasiswa.php] ' . $e->getMessage());
}