<?php
<<<<<<< HEAD
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$applicationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($applicationId <= 0) {
    header('Location: ' . url('admin/pendaftar/index.php'));
    exit;
}

$errorMsg = '';
$flash    = get_flash();

// Proses Aksi POST (Update Status Kelulusan atau Verifikasi Dokumen Satuan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        try {
            if ($action === 'update_application_status') {
                $newStatus  = (string) ($_POST['status'] ?? '');
                $adminNotes = trim((string) ($_POST['admin_notes'] ?? ''));

                $allowedStatuses = ['draft', 'submitted', 'under_review', 'revision', 'approved', 'rejected'];
                if (!in_array($newStatus, $allowedStatuses, true)) {
                    $errorMsg = 'Status pendaftaran tidak valid.';
                } else {
                    $stmtUpd = $pdo->prepare("
                        UPDATE applications
                        SET status = :status,
                            admin_notes = :notes,
                            reviewed_at = NOW()
                        WHERE id = :id
                    ");
                    $stmtUpd->execute([
                        ':status' => $newStatus,
                        ':notes'  => $adminNotes !== '' ? $adminNotes : null,
                        ':id'     => $applicationId,
                    ]);

                    set_flash('success', 'Status seleksi pendaftar berhasil diperbarui.');
                    header('Location: ' . url('admin/pendaftar/detail.php?id=' . $applicationId));
                    exit;
                }
            } elseif ($action === 'verify_document') {
                $docId     = isset($_POST['document_id']) ? (int) $_POST['document_id'] : 0;
                $docStatus = (string) ($_POST['verification_status'] ?? 'pending');
                $docNote   = trim((string) ($_POST['verification_note'] ?? ''));

                if (!in_array($docStatus, ['pending', 'verified', 'rejected'], true)) {
                    $docStatus = 'pending';
                }

                if ($docId > 0) {
                    $stmtDoc = $pdo->prepare("
                        UPDATE application_documents
                        SET verification_status = :vstatus,
                            verification_notes = :vnote,
                            verified_by = :vby,
                            verified_at = NOW()
                        WHERE id = :doc_id AND application_id = :app_id
                    ");
                    $stmtDoc->execute([
                        ':vstatus' => $docStatus,
                        ':vnote'   => $docNote !== '' ? $docNote : null,
                        ':vby'     => (int) $_SESSION['user_id'],
                        ':doc_id'  => $docId,
                        ':app_id'  => $applicationId,
                    ]);

                    set_flash('success', 'Status verifikasi dokumen berhasil disimpan.');
                    header('Location: ' . url('admin/pendaftar/detail.php?id=' . $applicationId));
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/pendaftar/detail.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan database saat menyimpan perubahan.';
        }
    }
}

// Ambil Detail Lengkap Pendaftaran
$appData   = null;
$choices   = [];
$documents = [];

try {
    $stmtDetail = $pdo->prepare("
        SELECT app.*,
               COALESCE(NULLIF(a.full_name, ''), u.full_name) AS full_name,
               COALESCE(NULLIF(a.email, ''), u.email) AS email,
               COALESCE(NULLIF(a.phone, ''), u.phone) AS phone,
               a.registration_number AS applicant_reg_number,
               a.nik, a.national_student_number, a.birth_place, a.birth_date,
               a.gender, a.religion, a.marital_status, a.nationality,
               a.address, a.village, a.district, a.city, a.province, a.postal_code,
               a.photo_path,
               ap.period_name, ap.academic_year, ap.semester,
               rp.path_name
        FROM applications app
        INNER JOIN applicants a ON app.applicant_id = a.id
        INNER JOIN users u ON a.user_id = u.id
        LEFT JOIN admission_periods ap ON app.admission_period_id = ap.id
        LEFT JOIN registration_paths rp ON app.registration_path_id = rp.id
        WHERE app.id = :id
        LIMIT 1
    ");
    $stmtDetail->execute([':id' => $applicationId]);
    $appData = $stmtDetail->fetch() ?: null;

    if ($appData) {
        // Ambil riwayat pendidikan jika tabel applicant_educations tersedia
        $eduData = null;
        try {
            $stmtEdu = $pdo->prepare("SELECT * FROM applicant_educations WHERE applicant_id = :aid ORDER BY id DESC LIMIT 1");
            $stmtEdu->execute([':aid' => (int) $appData['applicant_id']]);
            $eduData = $stmtEdu->fetch() ?: null;
        } catch (PDOException $e) {
            $eduData = null;
        }

        // Ambil data orang tua/wali jika tabel applicant_parents tersedia
        $parentsData = [];
        try {
            $stmtPar = $pdo->prepare("SELECT * FROM applicant_parents WHERE applicant_id = :aid ORDER BY id ASC");
            $stmtPar->execute([':aid' => (int) $appData['applicant_id']]);
            $parentsData = $stmtPar->fetchAll();
        } catch (PDOException $e) {
            $parentsData = [];
        }

        // Pilihan Program Studi
        $stmtChoices = $pdo->prepare("
            SELECT ac.id, ac.choice_priority,
                   sp.program_code, sp.program_name, sp.accreditation,
                   f.faculty_name, el.level_code, el.level_name
            FROM application_choices ac
            INNER JOIN study_programs sp ON ac.study_program_id = sp.id
            INNER JOIN faculties f ON sp.faculty_id = f.id
            INNER JOIN education_levels el ON sp.education_level_id = el.id
            WHERE ac.application_id = :app_id
            ORDER BY ac.choice_priority ASC
        ");
        $stmtChoices->execute([':app_id' => $applicationId]);
        $choices = $stmtChoices->fetchAll();

        // Dokumen yang Diunggah
        $stmtDocs = $pdo->prepare("
            SELECT ad.*, dt.document_name, dt.is_required
            FROM application_documents ad
            INNER JOIN document_types dt ON ad.document_type_id = dt.id
            WHERE ad.application_id = :app_id
            ORDER BY dt.is_required DESC, dt.id ASC
        ");
        $stmtDocs->execute([':app_id' => $applicationId]);
        $documents = $stmtDocs->fetchAll();
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/pendaftar/detail.php fetch] ' . $e->getMessage());
}

if (!$appData) {
    set_flash('info', 'Data pendaftaran tidak ditemukan.');
    header('Location: ' . url('admin/pendaftar/index.php'));
    exit;
}

$pageTitle           = 'Detail Pendaftar: ' . $appData['full_name'] . ' — ' . APP_NAME;
$adminPageHeading    = 'Detail & Seleksi Pendaftar';
$adminPageSubheading = 'Pemeriksaan biodata, verifikasi berkas, dan penetapan hasil kelulusan';

require_once dirname(__DIR__, 2) . '/includes/header.php';
require_once dirname(__DIR__, 2) . '/includes/sidebar.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="<?= e(url('admin/pendaftar/index.php')) ?>" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#1E3A8A] hover:text-[#2563EB]">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Pendaftar
    </a>
    <span class="text-xs font-semibold px-3 py-1.5 rounded-xl bg-blue-50 text-[#1E3A8A]">
        No. Pendaftaran: <?= e($appData['registration_number'] ?: '-') ?>
    </span>
</div>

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
    <!-- Kolom Kiri (8 Kolom): Biodata & Dokumen -->
    <div class="lg:col-span-8 space-y-6">
        <!-- Kartu Biodata Lengkap -->
        <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-5">
            <div class="flex items-center gap-4 pb-4 border-b border-[#E2E8F0]">
                <?php
                    $rawPhoto  = trim((string) ($appData['photo_path'] ?? ''));
                    $hasPhoto  = false;
                    $photoUrl  = '';
                    $firstInit = mb_strtoupper(mb_substr(trim((string) $appData['full_name']), 0, 1)) ?: 'P';

                    if ($rawPhoto !== '') {
                        if (preg_match('#^https?://#i', $rawPhoto)) {
                            $hasPhoto = true;
                            $photoUrl = $rawPhoto;
                        } else {
                            $localPhotoFile = dirname(__DIR__, 2) . '/' . ltrim($rawPhoto, '/');
                            if (is_file($localPhotoFile)) {
                                $hasPhoto = true;
                                $photoUrl = asset_or_url($rawPhoto);
                            }
                        }
                    }
                ?>
                <?php if ($hasPhoto): ?>
                    <img src="<?= e($photoUrl) ?>" alt="<?= e($firstInit) ?>"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                         class="w-16 h-16 rounded-2xl object-cover border border-[#E2E8F0] shrink-0">
                    <div style="display:none;" class="w-16 h-16 rounded-2xl bg-[#1E3A8A] text-white items-center justify-center font-bold text-2xl shrink-0">
                        <?= e($firstInit) ?>
                    </div>
                <?php else: ?>
                    <div class="w-16 h-16 rounded-2xl bg-[#1E3A8A] text-white flex items-center justify-center font-bold text-2xl shrink-0">
                        <?= e($firstInit) ?>
                    </div>
                <?php endif; ?>
                <div>
                    <h2 class="text-lg font-bold text-[#1E293B]"><?= e($appData['full_name']) ?></h2>
                    <p class="text-xs text-[#64748B]"><?= e($appData['email']) ?> • <?= e($appData['phone'] ?: '-') ?></p>
                    <p class="text-xs font-medium text-[#2563EB] mt-1">
                        <?= e($appData['period_name'] ?: '-') ?> — Jalur <?= e($appData['path_name'] ?: '-') ?>
                    </p>
                </div>
            </div>

            <!-- Grid Informasi Pribadi -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#1E3A8A] mb-3">1. Data Pribadi</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                    <div class="p-3 rounded-xl bg-[#F8FAFC]">
                        <span class="text-[#64748B] block text-xs">NIK / NISN</span>
                        <span class="font-semibold text-[#1E293B]"><?= e($appData['nik'] ?: '-') ?> / <?= e($appData['national_student_number'] ?: '-') ?></span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8FAFC]">
                        <span class="text-[#64748B] block text-xs">Tempat, Tanggal Lahir</span>
                        <span class="font-semibold text-[#1E293B]">
                            <?= e($appData['birth_place'] ?: '-') ?>, <?= format_tanggal_indo($appData['birth_date']) ?>
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8FAFC]">
                        <span class="text-[#64748B] block text-xs">Jenis Kelamin / Agama / Status</span>
                        <span class="font-semibold text-[#1E293B]">
                            <?= $appData['gender'] === 'L' ? 'Laki-laki' : ($appData['gender'] === 'P' ? 'Perempuan' : '-') ?>
                            / <?= e($appData['religion'] ?: '-') ?>
                            / <?= e($appData['marital_status'] ?: '-') ?>
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8FAFC]">
                        <span class="text-[#64748B] block text-xs">Wilayah Domisili</span>
                        <span class="font-semibold text-[#1E293B]">
                            <?= e(implode(', ', array_filter([$appData['village'] ?? '', $appData['district'] ?? '', $appData['city'] ?? '', $appData['province'] ?? ''])) ?: '-') ?>
                        </span>
                    </div>
                    <div class="sm:col-span-2 p-3 rounded-xl bg-[#F8FAFC]">
                        <span class="text-[#64748B] block text-xs">Alamat Lengkap (<?= e($appData['nationality'] ?: 'Indonesia') ?>)</span>
                        <span class="font-medium text-[#1E293B]"><?= e($appData['address'] ?: '-') ?> <?= !empty($appData['postal_code']) ? '(' . e($appData['postal_code']) . ')' : '' ?></span>
                    </div>
                </div>
            </div>

            <!-- Grid Asal Sekolah & Orang Tua -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#1E3A8A] mb-3">2. Asal Pendidikan</h3>
                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] space-y-1.5 text-xs sm:text-sm">
                        <?php if ($eduData): ?>
                            <p><span class="text-[#64748B]">Sekolah/Kampus:</span> <strong class="text-[#1E293B]"><?= e($eduData['school_name'] ?? $eduData['institution_name'] ?? '-') ?></strong></p>
                            <p><span class="text-[#64748B]">Jurusan:</span> <strong class="text-[#1E293B]"><?= e($eduData['major'] ?? '-') ?></strong></p>
                            <p><span class="text-[#64748B]">Tahun Lulus:</span> <strong class="text-[#1E293B]"><?= e($eduData['graduation_year'] ?? '-') ?></strong></p>
                            <p><span class="text-[#64748B]">Nilai / IPK:</span> <strong class="text-[#1E293B]"><?= e($eduData['final_score'] ?? $eduData['gpa'] ?? '-') ?></strong></p>
                        <?php else: ?>
                            <p class="text-xs text-[#64748B]">Data riwayat pendidikan belum dilengkapi atau tersimpan terpisah.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#1E3A8A] mb-3">3. Data Orang Tua / Wali</h3>
                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] space-y-1.5 text-xs sm:text-sm">
                        <?php if (!empty($parentsData)): ?>
                            <?php foreach ($parentsData as $par): ?>
                                <p>
                                    <span class="text-[#64748B]"><?= e(ucfirst((string) ($par['relation_type'] ?? $par['relationship'] ?? 'Orang Tua'))) ?>:</span>
                                    <strong class="text-[#1E293B]"><?= e($par['full_name'] ?? $par['name'] ?? '-') ?></strong>
                                    <?php if (!empty($par['occupation'])): ?>
                                        <span class="text-xs text-[#64748B]">(<?= e($par['occupation']) ?>)</span>
                                    <?php endif; ?>
                                </p>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-xs text-[#64748B]">Data orang tua / wali belum dilengkapi.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Verifikasi Dokumen Persyaratan -->
        <div id="dokumen-section" class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
            <h3 class="text-base font-bold text-[#1E3A8A]">Verifikasi Dokumen Persyaratan</h3>

            <?php if (!empty($documents)): ?>
                <div class="space-y-4">
                    <?php foreach ($documents as $doc): ?>
                        <?php
                            $vStatus = (string) ($doc['verification_status'] ?? 'pending');
                            $badgeMap = [
                                'pending'  => ['label' => 'Menunggu', 'class' => 'bg-amber-100 text-[#D97706]'],
                                'verified' => ['label' => 'Valid / Disetujui', 'class' => 'bg-emerald-100 text-[#16A34A]'],
                                'rejected' => ['label' => 'Ditolak / Perlu Perbaikan', 'class' => 'bg-red-100 text-[#DC2626]'],
                            ];
                            $docBadge = $badgeMap[$vStatus] ?? $badgeMap['pending'];
                        ?>
                        <div id="doc-card-<?= (int) $doc['id'] ?>" class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-sm font-bold text-[#1E293B]"><?= e($doc['document_name']) ?></span>
                                    <span class="block text-[11px] text-[#64748B]">
                                        File: <?= e($doc['file_name'] ?: basename((string) $doc['file_path'])) ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold <?= e($docBadge['class']) ?>">
                                        <?= e($docBadge['label']) ?>
                                    </span>
                                    <?php if (!empty($doc['file_path'])): ?>
                                        <button type="button"
                                                onclick="openDocPreview(<?= htmlspecialchars(json_encode(asset_or_url($doc['file_path'])), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string) $doc['document_name']), ENT_QUOTES, 'UTF-8') ?>)"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-[#E2E8F0] text-[#1E3A8A] hover:bg-blue-50 cursor-pointer transition-colors">
                                            <i class="fa-solid fa-eye mr-1"></i> Lihat Berkas
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <form method="POST" action="" onsubmit="saveScrollPosition()" class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-2.5 border-t border-[#E2E8F0]">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="verify_document">
                                <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>">

                                <div class="flex items-center gap-2 shrink-0">
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border cursor-pointer select-none transition-colors <?= $vStatus === 'verified' ? 'bg-emerald-50 border-emerald-300 text-[#16A34A]' : 'bg-white border-[#E2E8F0] text-[#1E293B] hover:bg-emerald-50/50' ?>">
                                        <input type="checkbox" name="verification_status" value="verified"
                                               <?= $vStatus === 'verified' ? 'checked' : '' ?>
                                               onchange="syncStatusCheckbox(this)"
                                               class="rounded text-[#16A34A] focus:ring-0">
                                        <span>Valid</span>
                                    </label>

                                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border cursor-pointer select-none transition-colors <?= $vStatus === 'rejected' ? 'bg-red-50 border-red-300 text-[#DC2626]' : 'bg-white border-[#E2E8F0] text-[#1E293B] hover:bg-red-50/50' ?>">
                                        <input type="checkbox" name="verification_status" value="rejected"
                                               <?= $vStatus === 'rejected' ? 'checked' : '' ?>
                                               onchange="syncStatusCheckbox(this)"
                                               class="rounded text-[#DC2626] focus:ring-0">
                                        <span>Tolak</span>
                                    </label>
                                </div>

                                <div class="flex-1">
                                    <input type="text" name="verification_note" value="<?= e($doc['verification_notes'] ?? '') ?>"
                                           placeholder="Catatan verifikasi (opsional)..."
                                           class="w-full px-3 py-1.5 rounded-lg text-xs bg-white border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                                </div>

                                <button type="submit" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-[#2563EB] text-white hover:bg-[#1E3A8A] cursor-pointer shrink-0">
                                    Simpan
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-xs sm:text-sm text-[#64748B]">Calon mahasiswa belum mengunggah dokumen persyaratan.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kolom Kanan (4 Kolom): Panel Keputusan Seleksi -->
    <div class="lg:col-span-4 space-y-6">
        <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
            <h3 class="text-base font-bold text-[#1E3A8A]">Keputusan Seleksi PMB</h3>

            <!-- Daftar Pilihan Prodi -->
            <div class="space-y-2">
                <span class="text-xs font-semibold text-[#64748B] block">Pilihan Program Studi Pendaftar:</span>
                <?php if (!empty($choices)): ?>
                    <?php foreach ($choices as $ch): ?>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="font-bold text-[#2563EB]">Pilihan <?= (int) $ch['choice_priority'] ?></span>
                                <p class="font-semibold text-[#1E293B]"><?= e($ch['level_code']) ?> <?= e($ch['program_name']) ?></p>
                                <span class="text-[11px] text-[#64748B]"><?= e($ch['faculty_name']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-xs text-[#64748B] italic">Belum memilih program studi.</p>
                <?php endif; ?>
            </div>

            <!-- Form Keputusan -->
            <form method="POST" action="" class="space-y-4 pt-3 border-t border-[#E2E8F0]">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_application_status">

                <div>
                    <label for="status" class="block text-xs font-semibold text-[#1E293B] mb-1.5">Status Pendaftaran</label>
                    <select id="status" name="status" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]">
                        <option value="submitted" <?= $appData['status'] === 'submitted' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                        <option value="under_review" <?= $appData['status'] === 'under_review' ? 'selected' : '' ?>>Sedang Diperiksa</option>
                        <option value="revision" <?= $appData['status'] === 'revision' ? 'selected' : '' ?>>Perlu Revisi Berkas</option>
                        <option value="approved" <?= $appData['status'] === 'approved' ? 'selected' : '' ?>>Diterima (Lulus)</option>
                        <option value="rejected" <?= $appData['status'] === 'rejected' ? 'selected' : '' ?>>Ditolak (Tidak Lulus)</option>
                        <option value="draft" <?= $appData['status'] === 'draft' ? 'selected' : '' ?>>Kembalikan ke Draft</option>
                    </select>
                </div>

                <div>
                    <label for="admin_notes" class="block text-xs font-semibold text-[#1E293B] mb-1.5">
                        Catatan / Pesan untuk Pendaftar
                    </label>
                    <textarea id="admin_notes" name="admin_notes" rows="3"
                              placeholder="Contoh: Selamat Anda dinyatakan lulus seleksi gelombang 1..."
                              class="w-full px-3.5 py-2.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0] focus:outline-none focus:border-[#2563EB]"><?= e($appData['admin_notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors cursor-pointer">
                    Simpan Keputusan Seleksi
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Floating Modal Pratinjau Berkas -->
<div id="doc-preview-modal" onclick="if (event.target === this) closeDocPreview();"
     class="fixed inset-0 z-50 hidden bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white rounded-2xl border border-[#E2E8F0] w-full max-w-6xl h-[92vh] flex flex-col overflow-hidden shadow-2xl">
        <div class="px-5 py-3.5 border-b border-[#E2E8F0] flex items-center justify-between gap-3 bg-[#F8FAFC] shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E3A8A] flex items-center justify-center shrink-0">
                    <i class="fa-regular fa-file-lines"></i>
                </span>
                <h4 id="doc-preview-title" class="text-sm font-bold text-[#1E293B] truncate">Pratinjau Dokumen</h4>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="doc-preview-newtab" href="#" target="_blank" rel="noopener noreferrer"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-[#E2E8F0] text-[#1E293B] hover:bg-slate-100 transition-colors">
                    <i class="fa-solid fa-up-right-from-square mr-1"></i> Tab Baru
                </a>
                <a id="doc-preview-download" href="#" download
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition-colors">
                    <i class="fa-solid fa-download mr-1"></i> Unduh
                </a>
                <button type="button" onclick="closeDocPreview()"
                        class="w-8 h-8 rounded-lg bg-slate-100 text-[#64748B] hover:bg-red-50 hover:text-[#DC2626] flex items-center justify-center cursor-pointer transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
        <div id="doc-preview-body" class="flex-1 overflow-hidden bg-slate-800 flex items-center justify-center">
            <!-- Konten gambar / PDF dimuat lewat JavaScript -->
        </div>
    </div>
</div>

<script>
function saveScrollPosition() {
    try {
        sessionStorage.setItem('pmb_detail_scroll_' + window.location.search, String(window.scrollY));
    } catch (e) {}
}

(function restoreScrollPosition() {
    try {
        var key = 'pmb_detail_scroll_' + window.location.search;
        var savedY = sessionStorage.getItem(key);
        if (savedY !== null) {
            sessionStorage.removeItem(key);
            window.scrollTo({ top: parseInt(savedY, 10) || 0, behavior: 'instant' });
        }
    } catch (e) {}
})();

function syncStatusCheckbox(changedBox) {
    var form = changedBox.closest('form');
    if (!form) return;
    var boxes = form.querySelectorAll('input[type="checkbox"][name="verification_status"]');
    boxes.forEach(function (box) {
        if (box !== changedBox && changedBox.checked) {
            box.checked = false;
        }
        var lbl = box.closest('label');
        if (!lbl) return;
        lbl.classList.remove('bg-emerald-50', 'border-emerald-300', 'text-[#16A34A]', 'bg-red-50', 'border-red-300', 'text-[#DC2626]', 'bg-white', 'border-[#E2E8F0]', 'text-[#1E293B]');
        if (box.checked && box.value === 'verified') {
            lbl.classList.add('bg-emerald-50', 'border-emerald-300', 'text-[#16A34A]');
        } else if (box.checked && box.value === 'rejected') {
            lbl.classList.add('bg-red-50', 'border-red-300', 'text-[#DC2626]');
        } else {
            lbl.classList.add('bg-white', 'border-[#E2E8F0]', 'text-[#1E293B]');
        }
    });
}

function openDocPreview(fileUrl, title) {
    var modal = document.getElementById('doc-preview-modal');
    var titleEl = document.getElementById('doc-preview-title');
    var dlEl = document.getElementById('doc-preview-download');
    var tabEl = document.getElementById('doc-preview-newtab');
    var bodyEl = document.getElementById('doc-preview-body');

    titleEl.textContent = title || 'Pratinjau Dokumen';
    dlEl.href = fileUrl;
    tabEl.href = fileUrl;
    bodyEl.innerHTML = '';

    var cleanPath = fileUrl.split('?')[0].split('#')[0].toLowerCase();
    if (cleanPath.endsWith('.pdf')) {
        bodyEl.className = 'flex-1 overflow-hidden bg-slate-800 flex items-stretch justify-center p-0';
        var pdfViewerUrl = fileUrl.split('#')[0] + '#toolbar=1&navpanes=0&scrollbar=1&view=FitH';
        var iframe = document.createElement('iframe');
        iframe.src = pdfViewerUrl;
        iframe.className = 'w-full h-full border-0 bg-white';
        bodyEl.appendChild(iframe);
    } else {
        bodyEl.className = 'flex-1 overflow-auto bg-slate-100 flex items-center justify-center p-4';
        var img = document.createElement('img');
        img.src = fileUrl;
        img.alt = title || 'Berkas Pendaftar';
        img.className = 'max-w-full max-h-full rounded-xl shadow-md object-contain bg-white';
        bodyEl.appendChild(img);
    }

    modal.classList.remove('hidden');
}

function closeDocPreview() {
    var modal = document.getElementById('doc-preview-modal');
    var bodyEl = document.getElementById('doc-preview-body');
    modal.classList.add('hidden');
    bodyEl.innerHTML = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeDocPreview();
    }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>
=======
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$activeMenu = 'pendaftar';
$baseUrl = auth_project_base();
$applicantId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT a.*, u.email AS account_email, u.phone AS account_phone,
           u.is_active
    FROM applicants a
    INNER JOIN users u ON u.id = a.user_id
    INNER JOIN roles r ON r.id = u.role_id
    WHERE a.id = :id
      AND r.role_name = 'applicant'
    LIMIT 1
");
$stmt->execute(['id' => $applicantId]);
$applicant = $stmt->fetch();

if (!$applicant) {
    http_response_code(404);
    exit('Data pendaftar tidak ditemukan.');
}

$stmt = $pdo->prepare("
    SELECT ap.*, p.period_name, p.academic_year, p.semester,
           rp.path_name
    FROM applications ap
    LEFT JOIN admission_periods p ON p.id = ap.admission_period_id
    LEFT JOIN registration_paths rp ON rp.id = ap.registration_path_id
    WHERE ap.applicant_id = :applicant_id
    ORDER BY ap.created_at DESC
");
$stmt->execute(['applicant_id' => $applicantId]);
$applications = $stmt->fetchAll();

$choicesByApplication = [];
$documentsByApplication = [];

if ($applications) {
    $applicationIds = array_map(
        'intval',
        array_column($applications, 'id')
    );

    $marks = implode(',', array_fill(0, count($applicationIds), '?'));

    $stmt = $pdo->prepare("
        SELECT ac.application_id, ac.choice_priority,
               sp.program_name, f.faculty_name
        FROM application_choices ac
        INNER JOIN study_programs sp ON sp.id = ac.study_program_id
        INNER JOIN faculties f ON f.id = sp.faculty_id
        WHERE ac.application_id IN ($marks)
        ORDER BY ac.choice_priority
    ");
    $stmt->execute($applicationIds);

    foreach ($stmt->fetchAll() as $choice) {
        $choicesByApplication[$choice['application_id']][] = $choice;
    }

    $stmt = $pdo->prepare("
        SELECT ad.*, dt.document_name
        FROM application_documents ad
        INNER JOIN document_types dt ON dt.id = ad.document_type_id
        WHERE ad.application_id IN ($marks)
        ORDER BY ad.uploaded_at DESC
    ");
    $stmt->execute($applicationIds);

    foreach ($stmt->fetchAll() as $document) {
        $documentsByApplication[$document['application_id']][] = $document;
    }
}

function detail_status_label($status): string {
    $labels = [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'under_review' => 'Sedang Ditinjau',
        'revision' => 'Perlu Revisi',
        'approved' => 'Diterima',
        'rejected' => 'Ditolak',
        'pending' => 'Menunggu',
        'verified' => 'Terverifikasi',
    ];

    return $labels[$status] ?? ucfirst((string) $status);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pendaftar | PMB UNBOR</title>
    <link rel="stylesheet" href="../admin.css">
</head>

<body>

    <?php include __DIR__ . '/../../components/admin-sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
                <div>
                    <div class="admin-topbar-title">Detail Pendaftar</div>
                    <div class="admin-topbar-subtitle">Informasi profil dan pengajuan PMB</div>
                </div>
            </div>
            <a href="index.php" class="admin-btn secondary">Kembali</a>
        </header>

        <main class="admin-content">
            <div class="admin-page-heading">
                <small>ADMINISTRATION / PENDAFTAR / DETAIL</small>
                <h1><?= auth_escape($applicant['full_name']) ?></h1>
                <p>Informasi akun, biodata, pengajuan, dan dokumen pendaftar.</p>
            </div>

            <section class="admin-panel">
                <h2>Informasi Akun dan Biodata</h2>
                <div class="admin-detail-grid">
                    <?php
                $fields = [
                    'Nama lengkap' => $applicant['full_name'],
                    'Email akun' => $applicant['account_email'],
                    'Nomor telepon' => $applicant['phone'] ?: $applicant['account_phone'],
                    'NIK' => $applicant['nik'],
                    'Tempat lahir' => $applicant['birth_place'],
                    'Tanggal lahir' => $applicant['birth_date'],
                    'Jenis kelamin' => $applicant['gender'],
                    'Agama' => $applicant['religion'],
                    'Kewarganegaraan' => $applicant['nationality'],
                    'Provinsi' => $applicant['province'],
                    'Kota/Kabupaten' => $applicant['city'],
                    'Kecamatan' => $applicant['district'],
                    'Kelurahan/Desa' => $applicant['village'],
                    'Kode pos' => $applicant['postal_code'],
                    'Alamat' => $applicant['address'],
                ];
                foreach ($fields as $label => $value):
                ?>
                    <div class="admin-detail-item">
                        <small><?= auth_escape($label) ?></small>
                        <strong><?= auth_escape($value ?: '-') ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-panel">
                <h2>Riwayat Pengajuan PMB</h2>

                <?php if (!$applications): ?>
                <div class="admin-empty">
                    Pendaftar ini belum membuat pengajuan PMB.
                </div>
                <?php else: ?>
                <?php foreach ($applications as $application): ?>
                <div style="padding:17px 0;border-bottom:1px solid #eeeaf4">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                        <div>
                            <strong><?= auth_escape($application['registration_number']) ?></strong>
                            <div class="admin-muted" style="margin-top:5px">
                                <?= auth_escape($application['period_name'] ?? '-') ?>
                                · <?= auth_escape($application['academic_year'] ?? '-') ?>
                                · <?= auth_escape($application['path_name'] ?? '-') ?>
                            </div>
                        </div>
                        <span class="admin-badge badge-<?= auth_escape($application['status']) ?>">
                            <?= auth_escape(detail_status_label($application['status'])) ?>
                        </span>
                    </div>

                    <div style="margin-top:14px">
                        <strong style="font-size:12px">Pilihan Program Studi</strong>
                        <?php $choices = $choicesByApplication[$application['id']] ?? []; ?>

                        <?php if (!$choices): ?>
                        <p class="admin-muted">Belum ada pilihan program studi.</p>
                        <?php else: ?>
                        <ol style="padding-left:20px;font-size:12px;line-height:2">
                            <?php foreach ($choices as $choice): ?>
                            <li>
                                <?= auth_escape($choice['program_name']) ?>
                                <span class="admin-muted">
                                    — <?= auth_escape($choice['faculty_name']) ?>
                                </span>
                            </li>
                            <?php endforeach; ?>
                        </ol>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top:14px">
                        <a class="admin-btn" href="../dokumen/index.php?application_id=<?= (int) $application['id'] ?>">
                            Lihat Dokumen Pengajuan
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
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
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
