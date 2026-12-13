<?php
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
        }
    }
}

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