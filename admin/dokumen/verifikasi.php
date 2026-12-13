<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$documentId = (int) ($_GET['id'] ?? $_POST['document_id'] ?? 0);
$adminId = (int) $_SESSION['user']['id'];
$error = '';

function fetch_admin_document(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT
            ad.*,
            dt.document_name,
            a.full_name,
            ap.registration_number
        FROM application_documents ad
        INNER JOIN document_types dt ON dt.id = ad.document_type_id
        INNER JOIN applications ap ON ap.id = ad.application_id
        INNER JOIN applicants a ON a.id = ap.applicant_id
        WHERE ad.id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $id]);

    $row = $stmt->fetch();
    return $row ?: null;
}

$document = fetch_admin_document($pdo, $documentId);

if (!$document) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $newStatus = $_POST['verification_status'] ?? '';
        $notes = trim($_POST['verification_notes'] ?? '');

        if (!in_array($newStatus, ['verified', 'rejected'], true)) {
            $error = 'Status verifikasi tidak valid.';
        } elseif ($newStatus === 'rejected' && $notes === '') {
            $error = 'Catatan wajib diisi jika dokumen ditolak.';
        } else {
            $stmt = $pdo->prepare("
                UPDATE application_documents
                SET
                    verification_status = :status,
                    verification_notes = :notes,
                    verified_by = :admin_id,
                    verified_at = NOW()
                WHERE id = :id
            ");

            $stmt->execute([
                'status' => $newStatus,
                'notes' => $notes !== '' ? $notes : null,
                'admin_id' => $adminId,
                'id' => $documentId,
            ]);

            header('Location: index.php?updated=1');
            exit;
        }
    }

    $document = fetch_admin_document($pdo, $documentId);
}

$csrfToken = auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Periksa Dokumen | PMB UNBOR</title>
    <link rel="stylesheet" href="../admin.css">
</head>

<body>

    <?php
$activeMenu = 'dokumen';
include __DIR__ . '/../../components/admin-sidebar.php';
?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
                <div>
                    <div class="admin-topbar-title">Pemeriksaan Dokumen</div>
                    <div class="admin-topbar-subtitle">Verifikasi berkas pendaftar</div>
                </div>
            </div>
            <a href="index.php" class="admin-btn secondary">Kembali</a>
        </header>

        <main class="admin-content">
            <div class="admin-page-heading">
                <small>ADMINISTRATION / DOKUMEN / PEMERIKSAAN</small>
                <h1><?= auth_escape($document['document_name']) ?></h1>
                <p>Periksa berkas sebelum menentukan hasil verifikasi.</p>
            </div>

            <?php if ($error): ?>
            <div class="admin-alert error"><?= auth_escape($error) ?></div>
            <?php endif; ?>

            <section class="admin-panel">
                <h2>Informasi Dokumen</h2>

                <div class="admin-detail-grid">
                    <div class="admin-detail-item">
                        <small>Nama Pendaftar</small>
                        <strong><?= auth_escape($document['full_name']) ?></strong>
                    </div>
                    <div class="admin-detail-item">
                        <small>Nomor Registrasi</small>
                        <strong><?= auth_escape($document['registration_number']) ?></strong>
                    </div>
                    <div class="admin-detail-item">
                        <small>Jenis Dokumen</small>
                        <strong><?= auth_escape($document['document_name']) ?></strong>
                    </div>
                    <div class="admin-detail-item">
                        <small>Nama File</small>
                        <strong><?= auth_escape($document['file_name']) ?></strong>
                    </div>
                    <div class="admin-detail-item">
                        <small>Ukuran File</small>
                        <strong><?= number_format(((int) $document['file_size']) / 1024, 1) ?> KB</strong>
                    </div>
                    <div class="admin-detail-item">
                        <small>Status Saat Ini</small>
                        <strong><?= auth_escape($document['verification_status']) ?></strong>
                    </div>
                </div>

                <div style="margin-top:18px">
                    <a class="admin-btn secondary" href="lihat.php?id=<?= (int) $document['id'] ?>" target="_blank">
                        Buka / Lihat Dokumen
                    </a>
                </div>
            </section>

            <section class="admin-panel">
                <h2>Keputusan Verifikasi</h2>

                <form method="POST" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?= auth_escape($csrfToken) ?>">
                    <input type="hidden" name="document_id" value="<?= (int) $document['id'] ?>">

                    <label for="verification_notes">
                        Catatan Pemeriksaan
                    </label>
                    <textarea id="verification_notes" name="verification_notes"
                        placeholder="Tuliskan alasan jika dokumen perlu diperbaiki atau ditolak..."><?= auth_escape($document['verification_notes']) ?></textarea>

                    <p class="admin-muted">
                        Catatan wajib diisi apabila dokumen ditolak.
                    </p>

                    <div style="display:flex;gap:9px;flex-wrap:wrap">
                        <button type="submit" name="verification_status" value="verified" class="admin-btn success"
                            onclick="return confirm('Verifikasi dokumen ini sebagai valid?')">
                            Setujui Dokumen
                        </button>

                        <button type="submit" name="verification_status" value="rejected" class="admin-btn danger"
                            onclick="return confirm('Tolak dokumen ini? Pastikan catatan sudah diisi.')">
                            Tolak Dokumen
                        </button>

                        <a href="index.php" class="admin-btn secondary">
                            Batal
                        </a>
                    </div>
                </form>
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