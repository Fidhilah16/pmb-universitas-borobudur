<?php
<<<<<<< HEAD
declare(strict_types=1);

// Lokasi file: mahasiswa/dokumen.php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth_mahasiswa.php';

$pageTitle     = 'Unggah Berkas Persyaratan — ' . APP_NAME;
$mhsHeading    = 'Unggah Dokumen Persyaratan';
$mhsSubheading = 'Unggah hasil scan dokumen asli dalam format PDF, JPG, atau PNG (Maksimal 2 MB per berkas)';

$flash    = get_flash();
$errorMsg = '';

$isLocked = in_array($activeApplication['status'] ?? 'draft', ['approved', 'rejected'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif (!$activeApplication) {
        $errorMsg = 'Silakan pilih gelombang dan program studi terlebih dahulu sebelum mengunggah dokumen.';
    } elseif ($isLocked) {
        $errorMsg = 'Pendaftaran sudah dikunci karena keputusan seleksi telah diterbitkan.';
    } else {
        $applicationId = (int) $activeApplication['id'];

        if ($action === 'upload_document') {
            $docTypeId = isset($_POST['document_type_id']) ? (int) $_POST['document_type_id'] : 0;

            if ($docTypeId <= 0 or !isset($_FILES['doc_file'])) {
                $errorMsg = 'Pilih jenis dokumen dan berkas yang akan diunggah.';
            } else {
                $upErr = (int) $_FILES['doc_file']['error'];

                if ($upErr === UPLOAD_ERR_NO_FILE) {
                    $errorMsg = 'Silakan pilih file dokumen terlebih dahulu.';
                } elseif ($upErr === UPLOAD_ERR_INI_SIZE or $upErr === UPLOAD_ERR_FORM_SIZE) {
                    $errorMsg = 'Ukuran berkas melebihi batas maksimal 2 MB. Silakan kompres berkas Anda terlebih dahulu.';
                } elseif ($upErr !== UPLOAD_ERR_OK) {
                    $errorMsg = 'Gagal mengunggah berkas (Kode error: ' . $upErr . ').';
                } else {
                    $allowedExt  = ['pdf', 'jpg', 'jpeg', 'png'];
                    $allowedMime = ['application/pdf', 'image/jpeg', 'image/png'];
                    $origName    = (string) $_FILES['doc_file']['name'];
                    $ext         = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    $fileSize    = (int) $_FILES['doc_file']['size'];
                    $mimeType    = mime_content_type($_FILES['doc_file']['tmp_name']) ?: '';

                    if (!in_array($ext, $allowedExt, true) or !in_array($mimeType, $allowedMime, true)) {
                        $errorMsg = 'Format berkas harus berupa PDF, JPG, JPEG, atau PNG.';
                    } elseif ($fileSize > 2 * 1024 * 1024) {
                        $errorMsg = 'Ukuran berkas terlalu besar (' . round($fileSize / 1048576, 2) . ' MB). Batas maksimal adalah 2 MB.';
                    } else {
                        $uploadDir = dirname(__DIR__) . '/uploads/documents';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $newFileName = 'doc_' . $applicationId . '_' . $docTypeId . '_' . time() . '.' . $ext;
                        $destPath    = $uploadDir . '/' . $newFileName;

                        if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $destPath)) {
                            $relPath = 'uploads/documents/' . $newFileName;

                            try {
                                $stmtExist = $pdo->prepare("
                                    SELECT id FROM application_documents
                                    WHERE application_id = :app_id AND document_type_id = :dt_id
                                    LIMIT 1
                                ");
                                $stmtExist->execute([
                                    ':app_id' => $applicationId,
                                    ':dt_id'  => $docTypeId,
                                ]);
                                $existDocId = $stmtExist->fetchColumn();

                                if ($existDocId) {
                                    $stmtUpd = $pdo->prepare("
                                        UPDATE application_documents
                                        SET file_name = :fname,
                                            file_path = :fpath,
                                            file_extension = :fext,
                                            file_size = :fsize,
                                            verification_status = 'pending',
                                            verification_notes = NULL,
                                            verified_by = NULL,
                                            verified_at = NULL,
                                            uploaded_at = NOW()
                                        WHERE id = :id
                                    ");
                                    $stmtUpd->execute([
                                        ':fname' => $origName,
                                        ':fpath' => $relPath,
                                        ':fext'  => $ext,
                                        ':fsize' => $fileSize,
                                        ':id'    => (int) $existDocId,
                                    ]);
                                } else {
                                    $stmtIns = $pdo->prepare("
                                        INSERT INTO application_documents
                                            (application_id, document_type_id, file_name, file_path, file_extension, file_size, verification_status, uploaded_at)
                                        VALUES
                                            (:app_id, :dt_id, :fname, :fpath, :fext, :fsize, 'pending', NOW())
                                    ");
                                    $stmtIns->execute([
                                        ':app_id' => $applicationId,
                                        ':dt_id'  => $docTypeId,
                                        ':fname'  => $origName,
                                        ':fpath'  => $relPath,
                                        ':fext'   => $ext,
                                        ':fsize'  => $fileSize,
                                    ]);
                                }

                                set_flash('success', 'Dokumen "' . $origName . '" berhasil diunggah dan siap diperiksa panitia.');
                                header('Location: ' . url('mahasiswa/dokumen.php'));
                                exit;
                            } catch (PDOException $e) {
                                error_log('[PMB-UNBOR mahasiswa/dokumen.php upload] ' . $e->getMessage());
                                $errorMsg = 'Terjadi kesalahan saat menyimpan catatan berkas ke database.';
                            }
                        } else {
                            $errorMsg = 'Gagal menyimpan berkas ke folder server.';
                        }
                    }
                }
            }
        } elseif ($action === 'submit_final') {
            try {
                // Cek kelengkapan seluruh dokumen wajib
                $stmtMissing = $pdo->prepare("
                    SELECT dt.document_name
                    FROM document_types dt
                    LEFT JOIN application_documents ad
                           ON ad.document_type_id = dt.id AND ad.application_id = :app_id
                    WHERE dt.is_active = 1 AND dt.is_required = 1 AND ad.id IS NULL
                ");
                $stmtMissing->execute([':app_id' => $applicationId]);
                $missingDocs = $stmtMissing->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($missingDocs)) {
                    $errorMsg = 'Belum dapat mengirim formulir final. Dokumen wajib berikut belum diunggah: ' . implode(', ', $missingDocs) . '.';
                } else {
                    $stmtSub = $pdo->prepare("
                        UPDATE applications
                        SET status = 'submitted',
                            submitted_at = IF(submitted_at IS NULL, NOW(), submitted_at),
                            updated_at = NOW()
                        WHERE id = :app_id
                    ");
                    $stmtSub->execute([':app_id' => $applicationId]);

                    set_flash('success', 'Selamat! Formulir pendaftaran dan seluruh berkas Anda telah resmi dikirim ke Panitia PMB untuk diverifikasi.');
                    header('Location: ' . url('mahasiswa/pengumuman.php'));
                    exit;
                }
            } catch (PDOException $e) {
                error_log('[PMB-UNBOR mahasiswa/dokumen.php submit] ' . $e->getMessage());
                $errorMsg = 'Terjadi kesalahan saat mengirim formulir pendaftaran.';
            }
=======
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

auth_require_login();

$userId = (int) $_SESSION['user']['id'];
$errors = [];
$success = '';

function doc_e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['document_csrf'])) {
    $_SESSION['document_csrf'] = bin2hex(random_bytes(32));
}

// Ambil profil pendaftar
$stmt = $pdo->prepare("
    SELECT id, full_name
    FROM applicants
    WHERE user_id = :user_id
    LIMIT 1
");
$stmt->execute(['user_id' => $userId]);
$applicant = $stmt->fetch();

if (!$applicant) {
    exit('Profil pendaftar tidak ditemukan.');
}

$applicantId = (int) $applicant['id'];

// Ambil pengajuan milik pendaftar
$stmt = $pdo->prepare("
    SELECT
        ap.id,
        ap.registration_number,
        ap.status,
        p.period_name,
        p.academic_year
    FROM applications ap
    JOIN admission_periods p ON p.id = ap.admission_period_id
    WHERE ap.applicant_id = :applicant_id
    ORDER BY ap.created_at DESC
");
$stmt->execute(['applicant_id' => $applicantId]);
$applications = $stmt->fetchAll();

// Jenis dokumen aktif
$stmt = $pdo->query("
    SELECT id, document_name, description, is_required
    FROM document_types
    WHERE is_active = 1
    ORDER BY is_required DESC, id ASC
");
$documentTypes = $stmt->fetchAll();

// Proses upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !isset($_SESSION['document_csrf']) ||
        !hash_equals($_SESSION['document_csrf'], $token)
    ) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $applicationId = (int) ($_POST['application_id'] ?? 0);
        $documentTypeId = (int) ($_POST['document_type_id'] ?? 0);

        // Pastikan pengajuan milik pengguna yang sedang login
        $stmt = $pdo->prepare("
            SELECT id, status
            FROM applications
            WHERE id = :id
              AND applicant_id = :applicant_id
            LIMIT 1
        ");
        $stmt->execute([
            'id' => $applicationId,
            'applicant_id' => $applicantId
        ]);
        $application = $stmt->fetch();

        if (!$application) {
            $errors[] = 'Pengajuan pendaftaran tidak ditemukan.';
        } elseif (!in_array($application['status'], ['draft', 'revision'], true)) {
            $errors[] = 'Dokumen tidak dapat diubah karena pengajuan sedang diproses atau sudah selesai.';
        }

        // Pastikan jenis dokumen aktif
        $stmt = $pdo->prepare("
            SELECT id, document_name
            FROM document_types
            WHERE id = :id AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute(['id' => $documentTypeId]);
        $documentType = $stmt->fetch();

        if (!$documentType) {
            $errors[] = 'Jenis dokumen tidak valid.';
        }

        if (
            !isset($_FILES['document_file']) ||
            $_FILES['document_file']['error'] !== UPLOAD_ERR_OK
        ) {
            $errors[] = 'Pilih file yang akan diunggah.';
        }

        $file = $_FILES['document_file'] ?? null;

        if (!$errors && $file) {
            $maxSize = 5 * 1024 * 1024;

            if ($file['size'] <= 0 || $file['size'] > $maxSize) {
                $errors[] = 'Ukuran file maksimal 5 MB.';
            }

            $originalName = basename($file['name']);
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            $allowed = [
                'pdf'  => ['application/pdf'],
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png'  => ['image/png']
            ];

            if (!isset($allowed[$extension])) {
                $errors[] = 'Format file harus PDF, JPG, JPEG, atau PNG.';
            }

            if (!$errors) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                if (!in_array($mime, $allowed[$extension], true)) {
                    $errors[] = 'Isi file tidak sesuai dengan format yang dipilih.';
                }
            }

            if (!$errors && !is_uploaded_file($file['tmp_name'])) {
                $errors[] = 'File upload tidak valid.';
            }
        }

        if (!$errors && $file) {
            $uploadDirectory = __DIR__ . '/../uploads/dokumen';

            if (
                !is_dir($uploadDirectory) &&
                !mkdir($uploadDirectory, 0755, true) &&
                !is_dir($uploadDirectory)
            ) {
                $errors[] = 'Folder penyimpanan dokumen tidak dapat dibuat.';
            }

            // Cegah eksekusi file PHP di folder upload
            $htaccess = $uploadDirectory . '/.htaccess';

            if (!file_exists($htaccess)) {
                file_put_contents(
                    $htaccess,
                    "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php[0-9]?|phar)$\">\nRequire all denied\n</FilesMatch>\n"
                );
            }

            if (!$errors) {
                $storedName = bin2hex(random_bytes(20)) . '.' . $extension;
                $absolutePath = $uploadDirectory . '/' . $storedName;
                $relativePath = 'uploads/dokumen/' . $storedName;

                if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
                    $errors[] = 'File gagal disimpan. Periksa izin folder uploads.';
                } else {
                    try {
                        $pdo->beginTransaction();

                        $stmt = $pdo->prepare("
                            INSERT INTO application_documents (
                                application_id,
                                document_type_id,
                                file_name,
                                file_path,
                                file_extension,
                                file_size,
                                verification_status
                            ) VALUES (
                                :application_id,
                                :document_type_id,
                                :file_name,
                                :file_path,
                                :file_extension,
                                :file_size,
                                'pending'
                            )
                        ");

                        $stmt->execute([
                            'application_id' => $applicationId,
                            'document_type_id' => $documentTypeId,
                            'file_name' => $originalName,
                            'file_path' => $relativePath,
                            'file_extension' => $extension,
                            'file_size' => $file['size']
                        ]);

                        $pdo->commit();

                        $_SESSION['document_csrf'] = bin2hex(random_bytes(32));

                        header('Location: dokumen.php?uploaded=1');
                        exit;

                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        if (is_file($absolutePath)) {
                            unlink($absolutePath);
                        }

                        error_log('Document upload error: ' . $e->getMessage());
                        $errors[] = 'Dokumen gagal disimpan ke database.';
                    }
                }
            }
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
        }
    }
}

<<<<<<< HEAD
$docTypes    = [];
$uploadedMap = [];

try {
    $docTypes = $pdo->query("
        SELECT * FROM document_types
        WHERE is_active = 1
        ORDER BY is_required DESC, id ASC
    ")->fetchAll();

    if ($activeApplication) {
        $stmtDocs = $pdo->prepare("
            SELECT * FROM application_documents
            WHERE application_id = :app_id
        ");
        $stmtDocs->execute([':app_id' => (int) $activeApplication['id']]);
        foreach ($stmtDocs->fetchAll() as $d) {
            $uploadedMap[(int) $d['document_type_id']] = $d;
        }
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR mahasiswa/dokumen.php fetch] ' . $e->getMessage());
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar_mahasiswa.php';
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

<?php if (!$activeApplication): ?>
    <div class="p-6 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="text-xs sm:text-sm text-[#92400E]">
            <strong class="block font-bold mb-0.5">Pilihan Program Studi Belum Diisi</strong>
            Silakan pilih gelombang pendaftaran dan program studi terlebih dahulu sebelum mengunggah berkas persyaratan.
        </div>
        <a href="<?= e(url('mahasiswa/pendaftaran.php')) ?>"
           class="px-4 py-2.5 rounded-xl text-xs font-bold bg-[#1E3A8A] text-white shrink-0">
            Pilih Program Studi
        </a>
    </div>
<?php else: ?>
    <!-- Daftar Dokumen Persyaratan -->
    <div class="space-y-4">
        <?php foreach ($docTypes as $dt): ?>
            <?php
                $dtId   = (int) $dt['id'];
                $upDoc  = $uploadedMap[$dtId] ?? null;
                $vStat  = $upDoc['verification_status'] ?? '';
                $stInfo = [
                    'pending'  => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-[#D97706]'],
                    'verified' => ['label' => 'Valid / Disetujui', 'class' => 'bg-emerald-100 text-[#16A34A]'],
                    'rejected' => ['label' => 'Ditolak (Unggah Ulang)', 'class' => 'bg-red-100 text-[#DC2626]'],
                ];
            ?>
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-[#E2E8F0] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-[#1E293B]"><?= e($dt['document_name']) ?></h3>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= (int) $dt['is_required'] === 1 ? 'bg-red-50 text-[#DC2626]' : 'bg-slate-100 text-[#64748B]' ?>">
                            <?= (int) $dt['is_required'] === 1 ? 'WAJIB' : 'OPSIONAL' ?>
                        </span>
                        <?php if ($upDoc and isset($stInfo[$vStat])): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= e($stInfo[$vStat]['class']) ?>">
                                <?= e($stInfo[$vStat]['label']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-[#64748B]"><?= e($dt['description'] ?: 'Format PDF/JPG/PNG maksimal 2 MB') ?></p>

                    <?php if ($upDoc): ?>
                        <div class="pt-1 flex flex-wrap items-center gap-3 text-xs">
                            <span class="text-[#1E3A8A] font-medium">
                                <i class="fa-regular fa-file-lines mr-1"></i> <?= e($upDoc['file_name'] ?: 'Berkas terunggah') ?>
                            </span>
                            <a href="<?= e(asset_or_url($upDoc['file_path'])) ?>" target="_blank" rel="noopener noreferrer"
                               class="font-semibold text-[#2563EB] hover:underline">
                                Lihat File
                            </a>
                        </div>
                        <?php if (!empty($upDoc['verification_notes'])): ?>
                            <p class="text-xs text-[#DC2626] font-medium pt-0.5">
                                Catatan Panitia: <?= e($upDoc['verification_notes']) ?>
                            </p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if (!$isLocked): ?>
                    <form method="POST" action="" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
                        <input type="hidden" name="action" value="upload_document">
                        <input type="hidden" name="document_type_id" value="<?= $dtId ?>">

                        <input type="file" name="doc_file" required accept=".pdf,image/jpeg,image/png"
                               onchange="validateDocSize(this)"
                               class="px-3 py-2 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0] max-w-xs">

                        <button type="submit"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-[#2563EB] text-white hover:bg-[#1E3A8A] transition-colors cursor-pointer">
                            <i class="fa-solid fa-upload mr-1"></i> <?= $upDoc ? 'Ganti Berkas' : 'Unggah' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Panel Kirim Pendaftaran Final -->
    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-[#1E3A8A]">Konfirmasi & Kirim Pendaftaran</h3>
            <p class="text-xs text-[#64748B] mt-0.5">
                <?php if (($activeApplication['status'] ?? 'draft') === 'draft'): ?>
                    Setelah seluruh berkas wajib diunggah, klik tombol di samping untuk mengirimkan pendaftaran Anda ke Panitia PMB.
                <?php else: ?>
                    Formulir Anda sudah terkirim (Status: <strong><?= e(strtoupper((string) $activeApplication['status'])) ?></strong>). Jika ada berkas yang diminta diperbaiki, Anda tetap dapat menggantinya di atas.
                <?php endif; ?>
            </p>
        </div>

        <?php if (!$isLocked): ?>
            <form method="POST" action="" class="shrink-0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit_final">
                <button type="submit"
                        class="px-6 py-3 rounded-xl text-xs sm:text-sm font-bold bg-[#16A34A] text-white hover:bg-emerald-700 transition-colors cursor-pointer">
                    <i class="fa-solid fa-paper-plane mr-1.5"></i>
                    <?= ($activeApplication['status'] ?? 'draft') === 'draft' ? 'Kirim Pendaftaran Final' : 'Perbarui Pengiriman Berkas' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
function validateDocSize(input) {
    if (input.files && input.files[0]) {
        var maxBytes = 2 * 1024 * 1024;
        if (input.files[0].size > maxBytes) {
            var mb = (input.files[0].size / (1024 * 1024)).toFixed(2);
            var warn = document.createElement('div');
            warn.className = 'fixed bottom-5 right-5 z-50 max-w-sm p-4 rounded-xl bg-[#DC2626] text-white text-xs font-semibold shadow-lg';
            warn.textContent = 'Ukuran file terlalu besar (' + mb + ' MB). Maksimal ukuran dokumen adalah 2 MB!';
            document.body.appendChild(warn);
            setTimeout(function () { warn.remove(); }, 4500);
            input.value = '';
        }
    }
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer_admin.php'; ?>
=======
// Ambil dokumen terbaru untuk setiap jenis dokumen
$uploadedDocuments = [];

if ($applications) {
    $applicationIds = array_map(
        'intval',
        array_column($applications, 'id')
    );

    $marks = implode(',', array_fill(0, count($applicationIds), '?'));

    $sql = "
        SELECT d.*
        FROM application_documents d
        INNER JOIN (
            SELECT
                application_id,
                document_type_id,
                MAX(id) AS latest_id
            FROM application_documents
            WHERE application_id IN ($marks)
            GROUP BY application_id, document_type_id
        ) latest ON latest.latest_id = d.id
        ORDER BY d.uploaded_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($applicationIds);

    foreach ($stmt->fetchAll() as $document) {
        $uploadedDocuments[
            $document['application_id']
        ][$document['document_type_id']] = $document;
    }
}

if (isset($_GET['uploaded'])) {
    $success = 'Dokumen berhasil diunggah dan menunggu verifikasi.';
}

$currentUser = ['full_name' => $applicant['full_name']];
$pageTitle = 'Dokumen Persyaratan';
$activeMenu = 'dokumen';

include __DIR__ . '/../components/mahasiswa-layout-start.php';
?>

<style>
.doc-wrap {
    max-width: 1050px;
    margin: auto
}

.doc-intro {
    margin-bottom: 24px
}

.doc-intro h1 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 24px;
    font-weight: 800
}

.doc-intro p {
    margin: 0;
    color: #718096;
    font-size: 13px;
    line-height: 1.7
}

.doc-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 12px;
    line-height: 1.7
}

.doc-alert.success {
    background: #ecfdf5;
    color: #047857
}

.doc-alert.error {
    background: #fef2f2;
    color: #b91c1c
}

.doc-alert.info {
    background: #eff6ff;
    color: #1e40af
}

.doc-card {
    padding: 23px;
    margin-bottom: 20px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff
}

.doc-card h2 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 15px;
    font-weight: 800
}

.doc-card>p {
    margin: 0 0 18px;
    color: #718096;
    font-size: 12px;
    line-height: 1.7
}

.doc-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px
}

.doc-field {
    display: flex;
    flex-direction: column;
    gap: 7px
}

.doc-field.full {
    grid-column: 1/-1
}

.doc-field label {
    font-size: 12px;
    font-weight: 700;
    color: #475569
}

.doc-field select,
.doc-field input {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #dce3eb;
    border-radius: 8px;
    background: #fff;
    font-size: 12px;
    color: #1e293b
}

.doc-hint {
    font-size: 10px;
    color: #94a3b8;
    line-height: 1.6
}

.doc-submit {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 17px;
    border: 0;
    border-radius: 8px;
    background: #b58a36;
    color: white;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer
}

.doc-submit:hover {
    background: #98712b
}

.doc-table {
    width: 100%;
    border-collapse: collapse
}

.doc-table th,
.doc-table td {
    padding: 13px 10px;
    border-bottom: 1px solid #edf0f4;
    text-align: left;
    font-size: 11px;
    vertical-align: middle
}

.doc-table th {
    color: #94a3b8;
    font-size: 10px;
    font-weight: 800
}

.doc-table td {
    color: #475569
}

.doc-status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap
}

.doc-status.pending {
    background: #fff7e6;
    color: #a77922
}

.doc-status.verified {
    background: #ecfdf5;
    color: #047857
}

.doc-status.rejected {
    background: #fef2f2;
    color: #b91c1c
}

.doc-link {
    color: #a77922;
    text-decoration: none;
    font-weight: 700
}

.doc-empty {
    text-align: center;
    padding: 30px 15px;
    color: #94a3b8;
    font-size: 12px
}

.doc-empty i {
    display: block;
    margin-bottom: 12px;
    font-size: 27px;
    color: #c49a43
}

.doc-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 18px
}

@media(max-width:700px) {
    .doc-form-grid {
        grid-template-columns: 1fr
    }

    .doc-field.full {
        grid-column: auto
    }

    .doc-card {
        padding: 18px
    }

    .doc-table-wrap {
        overflow-x: auto
    }

    .doc-table {
        min-width: 650px
    }
}
</style>

<div class="doc-wrap">

    <div class="doc-intro">
        <h1>Dokumen Persyaratan</h1>
        <p>Unggah dokumen yang diperlukan untuk melengkapi pengajuan PMB Universitas Borobudur.</p>
    </div>

    <?php if ($success): ?>
    <div class="doc-alert success">
        <i class="fa-solid fa-circle-check"></i>
        <?= doc_e($success) ?>
    </div>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div class="doc-alert error">
        <strong>Dokumen belum berhasil diunggah:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
            <li><?= doc_e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if (!$applications): ?>

    <section class="doc-card doc-empty">
        <i class="fa-regular fa-folder-open"></i>
        <strong>Belum ada pengajuan pendaftaran</strong>
        <p>Buat pengajuan terlebih dahulu sebelum mengunggah dokumen persyaratan.</p>
        <a class="doc-link" href="pendaftaran.php">Buka halaman pendaftaran →</a>
    </section>

    <?php else: ?>

    <section class="doc-card">
        <h2>Unggah Dokumen</h2>
        <p>Pilih pengajuan dan jenis dokumen, kemudian unggah file yang sesuai.</p>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= doc_e($_SESSION['document_csrf']) ?>">

            <div class="doc-form-grid">

                <div class="doc-field full">
                    <label for="application_id">Pengajuan pendaftaran *</label>
                    <select name="application_id" id="application_id" required>
                        <option value="">Pilih pengajuan</option>
                        <?php foreach ($applications as $application): ?>
                        <option value="<?= (int)$application['id'] ?>">
                            <?= doc_e($application['registration_number']) ?>
                            — <?= doc_e($application['period_name']) ?>
                            (<?= doc_e($application['status']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="doc-field">
                    <label for="document_type_id">Jenis dokumen *</label>
                    <select name="document_type_id" id="document_type_id" required>
                        <option value="">Pilih jenis dokumen</option>
                        <?php foreach ($documentTypes as $type): ?>
                        <option value="<?= (int)$type['id'] ?>">
                            <?= doc_e($type['document_name']) ?>
                            <?= $type['is_required'] ? '(Wajib)' : '(Opsional)' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="doc-field">
                    <label for="document_file">Pilih file *</label>
                    <input type="file" name="document_file" id="document_file" accept=".pdf,.jpg,.jpeg,.png" required>
                    <span class="doc-hint">PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.</span>
                </div>

            </div>

            <div class="doc-actions">
                <button type="submit" class="doc-submit">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    Unggah Dokumen
                </button>
            </div>
        </form>
    </section>

    <section class="doc-card">
        <h2>Status Dokumen</h2>
        <p>Dokumen terbaru untuk setiap jenis akan ditampilkan di sini.</p>

        <?php if (!$documentTypes): ?>
        <div class="doc-empty">Belum ada jenis dokumen yang diaktifkan.</div>
        <?php else: ?>

        <?php foreach ($applications as $application): ?>
        <h3 style="margin:20px 0 8px;font-size:12px;color:#334155">
            <?= doc_e($application['registration_number']) ?>
            — <?= doc_e($application['period_name']) ?>
        </h3>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th>Dokumen</th>
                        <th>Keterangan</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Catatan Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documentTypes as $type):
                                    $document = $uploadedDocuments[$application['id']][$type['id']] ?? null;
                                    $status = $document['verification_status'] ?? '';
                                ?>
                    <tr>
                        <td>
                            <strong><?= doc_e($type['document_name']) ?></strong><br>
                            <span style="color:#94a3b8">
                                <?= $type['is_required'] ? 'Wajib' : 'Opsional' ?>
                            </span>
                        </td>
                        <td><?= doc_e($type['description']) ?></td>
                        <td>
                            <?php if ($document): ?>
                            <a class="doc-link" href="../<?= doc_e($document['file_path']) ?>" target="_blank"
                                rel="noopener">
                                <i class="fa-regular fa-file"></i>
                                Lihat file
                            </a>
                            <?php else: ?>
                            <span style="color:#94a3b8">Belum diunggah</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$document): ?>
                            <span class="doc-status rejected">Belum ada</span>
                            <?php else: ?>
                            <span class="doc-status <?= doc_e($status) ?>">
                                <?php
                                                    echo match ($status) {
                                                        'verified' => 'Terverifikasi',
                                                        'rejected' => 'Perlu revisi',
                                                        default => 'Menunggu verifikasi'
                                                    };
                                                    ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $document && $document['verification_notes']
                                                ? doc_e($document['verification_notes'])
                                                : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>

        <?php endif; ?>
    </section>

    <?php endif; ?>

    <div class="doc-alert info">
        <i class="fa-solid fa-shield-halved"></i>
        Pastikan dokumen yang diunggah jelas, dapat dibaca, dan sesuai dengan identitas pendaftar.
    </div>

</div>

<?php include __DIR__ . '/../components/mahasiswa-layout-end.php'; ?>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
