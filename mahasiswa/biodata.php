<?php
declare(strict_types=1);

// Lokasi file: mahasiswa/biodata.php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth_mahasiswa.php';

$pageTitle     = 'Biodata Calon Mahasiswa — ' . APP_NAME;
$mhsHeading    = 'Biodata & Riwayat Pendidikan';
$mhsSubheading = 'Pastikan seluruh identitas diri sesuai dengan KTP, Kartu Keluarga, dan Ijazah';

$flash    = get_flash();
$errorMsg = '';

// Deteksi otomatis kolom tabel pendukung (applicant_educations & applicant_parents) jika tersedia di db_pmb_unbor
$eduCols    = [];
$parentCols = [];
try {
    $eduCols    = $pdo->query("SHOW COLUMNS FROM applicant_educations")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $eduCols = [];
}
try {
    $parentCols = $pdo->query("SHOW COLUMNS FROM applicant_parents")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $parentCols = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $fullName       = trim((string) ($_POST['full_name'] ?? ''));
        $phone          = trim((string) ($_POST['phone'] ?? ''));
        $nik            = trim((string) ($_POST['nik'] ?? ''));
        $nisn           = trim((string) ($_POST['national_student_number'] ?? ''));
        $birthPlace     = trim((string) ($_POST['birth_place'] ?? ''));
        $birthDate      = trim((string) ($_POST['birth_date'] ?? ''));
        $gender         = (string) ($_POST['gender'] ?? '');
        $religion       = trim((string) ($_POST['religion'] ?? ''));
        $maritalStatus  = trim((string) ($_POST['marital_status'] ?? 'Belum Menikah'));
        $nationality    = trim((string) ($_POST['nationality'] ?? 'Indonesia'));
        $province       = trim((string) ($_POST['province'] ?? ''));
        $city           = trim((string) ($_POST['city'] ?? ''));
        $district       = trim((string) ($_POST['district'] ?? ''));
        $village        = trim((string) ($_POST['village'] ?? ''));
        $postalCode     = trim((string) ($_POST['postal_code'] ?? ''));
        $address        = trim((string) ($_POST['address'] ?? ''));

        // Riwayat pendidikan
        $schoolOrigin   = trim((string) ($_POST['school_origin'] ?? ''));
        $schoolMajor    = trim((string) ($_POST['school_major'] ?? ''));
        $graduationYear = trim((string) ($_POST['graduation_year'] ?? ''));
        $averageScore   = trim((string) ($_POST['average_score'] ?? ''));

        // Orang tua & Wali
        $fatherDeceased   = isset($_POST['father_deceased']);
        $motherDeceased   = isset($_POST['mother_deceased']);
        $fatherName       = trim((string) ($_POST['father_name'] ?? ''));
        $fatherOccupation = $fatherDeceased ? 'Sudah Meninggal (Alm.)' : trim((string) ($_POST['father_occupation'] ?? ''));
        $motherName       = trim((string) ($_POST['mother_name'] ?? ''));
        $motherOccupation = $motherDeceased ? 'Sudah Meninggal (Almh.)' : trim((string) ($_POST['mother_occupation'] ?? ''));
        $parentPhone      = trim((string) ($_POST['parent_phone'] ?? ''));

        $guardianName     = trim((string) ($_POST['guardian_name'] ?? ''));
        $guardianRelation = trim((string) ($_POST['guardian_relation'] ?? ''));
        $guardianOcc      = trim((string) ($_POST['guardian_occupation'] ?? ''));
        $guardianPhone    = trim((string) ($_POST['guardian_phone'] ?? ''));

        if ($fullName === '' or $nik === '' or $birthPlace === '' or $birthDate === '' or !in_array($gender, ['L', 'P'], true) or $address === '') {
            $errorMsg = 'Nama lengkap, NIK, tempat/tanggal lahir, jenis kelamin, dan alamat domisili wajib diisi.';
        } elseif (($fatherDeceased and $motherDeceased) and ($guardianName === '' or $guardianPhone === '')) {
            $errorMsg = 'Karena kedua orang tua telah meninggal, Nama Wali dan No. Telepon Wali wajib diisi.';
        } else {
            $photoPath = $currentApplicant['photo_path'] ?? null;

            // Validasi ketat upload pas foto (maksimal 2MB)
            if (isset($_FILES['photo']) and $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $uploadErr = (int) $_FILES['photo']['error'];

                if ($uploadErr === UPLOAD_ERR_INI_SIZE or $uploadErr === UPLOAD_ERR_FORM_SIZE) {
                    $errorMsg = 'Ukuran file pas foto melebihi batas maksimal 2 MB. Silakan kompres atau pilih foto yang lebih kecil.';
                } elseif ($uploadErr !== UPLOAD_ERR_OK) {
                    $errorMsg = 'Terjadi kendala saat mengunggah pas foto (Kode error: ' . $uploadErr . ').';
                } else {
                    $allowedExt  = ['jpg', 'jpeg', 'png', 'webp'];
                    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
                    $origName    = (string) $_FILES['photo']['name'];
                    $ext         = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    $fileSize    = (int) $_FILES['photo']['size'];
                    $mimeType    = mime_content_type($_FILES['photo']['tmp_name']) ?: '';

                    if (!in_array($ext, $allowedExt, true) or !in_array($mimeType, $allowedMime, true)) {
                        $errorMsg = 'Format pas foto harus berupa gambar JPG, JPEG, PNG, atau WEBP.';
                    } elseif ($fileSize > 2 * 1024 * 1024) {
                        $errorMsg = 'Ukuran pas foto melebihi 2 MB (' . round($fileSize / 1048576, 2) . ' MB). Maksimal adalah 2 MB.';
                    } else {
                        $uploadDir = dirname(__DIR__) . '/uploads/photos';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $newFileName = 'foto_' . $currentUserId . '_' . time() . '.' . $ext;
                        $destPath    = $uploadDir . '/' . $newFileName;

                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $destPath)) {
                            $photoPath = 'uploads/photos/' . $newFileName;
                        } else {
                            $errorMsg = 'Gagal menyimpan file pas foto ke server.';
                        }
                    }
                }
            }

            if ($errorMsg === '') {
                try {
                    $pdo->beginTransaction();

                    // 1. Update users
                    $stmtUser = $pdo->prepare("UPDATE users SET full_name = :fname, phone = :phone, updated_at = NOW() WHERE id = :uid");
                    $stmtUser->execute([
                        ':fname' => $fullName,
                        ':phone' => $phone !== '' ? $phone : null,
                        ':uid'   => $currentUserId,
                    ]);

                    // 2. Update applicants sesuai persis dengan 23 kolom tabel applicants di db_pmb_unbor
                    $stmtApp = $pdo->prepare("
                        UPDATE applicants
                        SET nik = :nik,
                            national_student_number = :nisn,
                            full_name = :fname,
                            birth_place = :bplace,
                            birth_date = :bdate,
                            gender = :gender,
                            religion = :religion,
                            marital_status = :mstatus,
                            nationality = :nation,
                            phone = :phone,
                            email = :email,
                            province = :prov,
                            city = :city,
                            district = :dist,
                            village = :vill,
                            postal_code = :pcode,
                            address = :addr,
                            photo_path = :photo,
                            updated_at = NOW()
                        WHERE id = :aid
                    ");
                    $stmtApp->execute([
                        ':nik'     => $nik,
                        ':nisn'    => $nisn !== '' ? $nisn : null,
                        ':fname'   => $fullName,
                        ':bplace'  => $birthPlace,
                        ':bdate'   => $birthDate,
                        ':gender'  => $gender,
                        ':religion'=> $religion !== '' ? $religion : null,
                        ':mstatus' => $maritalStatus !== '' ? $maritalStatus : null,
                        ':nation'  => $nationality !== '' ? $nationality : 'Indonesia',
                        ':phone'   => $phone !== '' ? $phone : null,
                        ':email'   => $currentUserMail !== '' ? $currentUserMail : null,
                        ':prov'    => $province !== '' ? $province : null,
                        ':city'    => $city !== '' ? $city : null,
                        ':dist'    => $district !== '' ? $district : null,
                        ':vill'    => $village !== '' ? $village : null,
                        ':pcode'   => $postalCode !== '' ? $postalCode : null,
                        ':addr'    => $address,
                        ':photo'   => $photoPath,
                        ':aid'     => (int) $currentApplicant['id'],
                    ]);

                    // 3. Simpan ke tabel applicant_educations jika tabelnya tersedia di database
                    if (!empty($eduCols) and $schoolOrigin !== '') {
                        $applicantId = (int) $currentApplicant['id'];
                        $pdo->prepare("DELETE FROM applicant_educations WHERE applicant_id = :aid")->execute([':aid' => $applicantId]);

                        $dataEdu = ['applicant_id' => $applicantId];
                        if (in_array('education_level', $eduCols, true)) {
                            $dataEdu['education_level'] = 'SMA/SMK/MA';
                        }
                        if (in_array('school_name', $eduCols, true)) {
                            $dataEdu['school_name'] = $schoolOrigin;
                        } elseif (in_array('institution_name', $eduCols, true)) {
                            $dataEdu['institution_name'] = $schoolOrigin;
                        }
                        if (in_array('major', $eduCols, true)) {
                            $dataEdu['major'] = $schoolMajor !== '' ? $schoolMajor : null;
                        }
                        if (in_array('graduation_year', $eduCols, true)) {
                            $dataEdu['graduation_year'] = $graduationYear !== '' ? (int) $graduationYear : null;
                        }
                        if (in_array('final_score', $eduCols, true)) {
                            $dataEdu['final_score'] = $averageScore !== '' ? (float) $averageScore : null;
                        } elseif (in_array('gpa', $eduCols, true)) {
                            $dataEdu['gpa'] = $averageScore !== '' ? (float) $averageScore : null;
                        }

                        $colsSql = implode(', ', array_keys($dataEdu));
                        $valsSql = ':' . implode(', :', array_keys($dataEdu));
                        $stmtEduIns = $pdo->prepare("INSERT INTO applicant_educations ({$colsSql}) VALUES ({$valsSql})");
                        $stmtEduIns->execute($dataEdu);
                    }

                    // 4. Simpan ke tabel applicant_parents jika tabelnya tersedia di database
                    if (!empty($parentCols)) {
                        $applicantId = (int) $currentApplicant['id'];
                        $pdo->prepare("DELETE FROM applicant_parents WHERE applicant_id = :aid")->execute([':aid' => $applicantId]);

                        $relCol  = in_array('relation_type', $parentCols, true) ? 'relation_type' : (in_array('relationship', $parentCols, true) ? 'relationship' : '');
                        $nameCol = in_array('full_name', $parentCols, true) ? 'full_name' : (in_array('name', $parentCols, true) ? 'name' : '');

                        if ($relCol !== '' and $nameCol !== '') {
                            $rowsToInsert = [];
                            if ($fatherName !== '') {
                                $rowsToInsert[] = [
                                    'rel'   => 'ayah',
                                    'name'  => $fatherName,
                                    'occ'   => $fatherOccupation,
                                    'phone' => $parentPhone,
                                ];
                            }
                            if ($motherName !== '') {
                                $rowsToInsert[] = [
                                    'rel'   => 'ibu',
                                    'name'  => $motherName,
                                    'occ'   => $motherOccupation,
                                    'phone' => $parentPhone,
                                ];
                            }
                            if ($guardianName !== '') {
                                $rowsToInsert[] = [
                                    'rel'   => 'wali',
                                    'name'  => $guardianName . ($guardianRelation !== '' ? ' (' . $guardianRelation . ')' : ''),
                                    'occ'   => $guardianOcc,
                                    'phone' => $guardianPhone,
                                ];
                            }

                            foreach ($rowsToInsert as $pItem) {
                                $dPar = [
                                    'applicant_id' => $applicantId,
                                    $relCol        => $pItem['rel'],
                                    $nameCol       => $pItem['name'],
                                ];
                                if (in_array('occupation', $parentCols, true)) {
                                    $dPar['occupation'] = $pItem['occ'] !== '' ? $pItem['occ'] : null;
                                }
                                if (in_array('phone', $parentCols, true)) {
                                    $dPar['phone'] = $pItem['phone'] !== '' ? $pItem['phone'] : null;
                                }
                                $pColsSql = implode(', ', array_keys($dPar));
                                $pValsSql = ':' . implode(', :', array_keys($dPar));
                                $pdo->prepare("INSERT INTO applicant_parents ({$pColsSql}) VALUES ({$pValsSql})")->execute($dPar);
                            }
                        }
                    }

                    $pdo->commit();
                    $_SESSION['full_name'] = $fullName;

                    set_flash('success', 'Biodata diri, alamat wilayah, dan data pendukung berhasil disimpan.');
                    header('Location: ' . url('mahasiswa/pendaftaran.php'));
                    exit;
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[PMB-UNBOR mahasiswa/biodata.php] ' . $e->getMessage());
                    $errorMsg = 'Terjadi kesalahan saat menyimpan biodata: ' . $e->getMessage();
                }
            }
        }
    }
}

// Ambil data pendidikan & orang tua tersimpan (jika tabelnya ada)
$savedEdu = [];
if (!empty($eduCols)) {
    try {
        $stmtE = $pdo->prepare("SELECT * FROM applicant_educations WHERE applicant_id = :aid ORDER BY id DESC LIMIT 1");
        $stmtE->execute([':aid' => (int) $currentApplicant['id']]);
        $savedEdu = $stmtE->fetch() ?: [];
    } catch (PDOException $e) {
        $savedEdu = [];
    }
}

$savedFather = [];
$savedMother = [];
$savedWali   = [];
if (!empty($parentCols)) {
    try {
        $stmtP = $pdo->prepare("SELECT * FROM applicant_parents WHERE applicant_id = :aid");
        $stmtP->execute([':aid' => (int) $currentApplicant['id']]);
        foreach ($stmtP->fetchAll() as $pRow) {
            $rType = strtolower((string) ($pRow['relation_type'] ?? $pRow['relationship'] ?? ''));
            if ($rType === 'ayah') {
                $savedFather = $pRow;
            } elseif ($rType === 'ibu') {
                $savedMother = $pRow;
            } elseif ($rType === 'wali') {
                $savedWali = $pRow;
            }
        }
    } catch (PDOException $e) {
        // abaikan
    }
}

$isFatherDec = str_contains((string) ($savedFather['occupation'] ?? ''), 'Meninggal');
$isMotherDec = str_contains((string) ($savedMother['occupation'] ?? ''), 'Meninggal');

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

<form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

    <!-- Bagian 1: Identitas Pribadi -->
    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
        <h2 class="text-base font-bold text-[#1E3A8A] pb-3 border-b border-[#E2E8F0]">1. Identitas Pribadi Calon Mahasiswa</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Lengkap (Sesuai Ijazah) *</label>
                <input type="text" name="full_name" required value="<?= e($currentApplicant['full_name'] ?: $currentUserName) ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">NIK (16 Digit KTP/KK) *</label>
                <input type="text" name="nik" required maxlength="20" value="<?= e($currentApplicant['nik'] ?? '') ?>"
                       placeholder="3175xxxxxxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">NISN (Opsional)</label>
                <input type="text" name="national_student_number" maxlength="20" value="<?= e($currentApplicant['national_student_number'] ?? '') ?>"
                       placeholder="00xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Tempat Lahir *</label>
                <input type="text" name="birth_place" required value="<?= e($currentApplicant['birth_place'] ?? '') ?>"
                       placeholder="Jakarta"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Tanggal Lahir *</label>
                <input type="date" name="birth_date" required value="<?= e($currentApplicant['birth_date'] ?? '') ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Jenis Kelamin *</label>
                <select name="gender" required class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <option value="">-- Pilih --</option>
                    <option value="L" <?= ($currentApplicant['gender'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= ($currentApplicant['gender'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Agama</label>
                <select name="religion" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <?php $curRel = $currentApplicant['religion'] ?? ''; ?>
                    <option value="">-- Pilih Agama --</option>
                    <?php foreach (['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $rel): ?>
                        <option value="<?= e($rel) ?>" <?= $curRel === $rel ? 'selected' : '' ?>><?= e($rel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Status Pernikahan</label>
                <select name="marital_status" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <?php $curMar = $currentApplicant['marital_status'] ?? 'Belum Menikah'; ?>
                    <option value="Belum Menikah" <?= $curMar === 'Belum Menikah' ? 'selected' : '' ?>>Belum Menikah</option>
                    <option value="Menikah" <?= $curMar === 'Menikah' ? 'selected' : '' ?>>Menikah</option>
                    <option value="Cerai" <?= $curMar === 'Cerai' ? 'selected' : '' ?>>Cerai</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nomor HP / WhatsApp *</label>
                <input type="text" name="phone" required value="<?= e($currentApplicant['phone'] ?? '') ?>" placeholder="0812xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kewarganegaraan</label>
                <input type="text" name="nationality" value="<?= e($currentApplicant['nationality'] ?? 'Indonesia') ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Pas Foto (JPG/PNG/WEBP, Maks. 2MB)</label>
                <input type="file" id="photo-input" name="photo" accept="image/jpeg,image/png,image/webp"
                       class="w-full px-3 py-2 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                <p id="photo-error" class="text-[11px] font-semibold text-[#DC2626] mt-1 hidden"></p>
            </div>
        </div>

        <!-- Alamat Lengkap sesuai Kolom db_pmb_unbor -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Provinsi</label>
                <input type="text" name="province" value="<?= e($currentApplicant['province'] ?? '') ?>" placeholder="DKI Jakarta"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kota / Kabupaten</label>
                <input type="text" name="city" value="<?= e($currentApplicant['city'] ?? '') ?>" placeholder="Jakarta Timur"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kecamatan</label>
                <input type="text" name="district" value="<?= e($currentApplicant['district'] ?? '') ?>" placeholder="Makasar"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kelurahan / Desa</label>
                <input type="text" name="village" value="<?= e($currentApplicant['village'] ?? '') ?>" placeholder="Cipinang Melayu"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Alamat Jalan / RT / RW Lengkap *</label>
                <input type="text" name="address" required value="<?= e($currentApplicant['address'] ?? '') ?>"
                       placeholder="Jl. Raya Kalimalang No. 1, RT 001 / RW 002"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Kode Pos</label>
                <input type="text" name="postal_code" maxlength="10" value="<?= e($currentApplicant['postal_code'] ?? '') ?>"
                       placeholder="13620"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
        </div>
    </div>

    <!-- Bagian 2: Asal Pendidikan -->
    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
        <h2 class="text-base font-bold text-[#1E3A8A] pb-3 border-b border-[#E2E8F0]">2. Riwayat Pendidikan Terakhir</h2>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Sekolah / Perguruan Tinggi Asal</label>
                <input type="text" name="school_origin" value="<?= e($savedEdu['school_name'] ?? $savedEdu['institution_name'] ?? '') ?>"
                       placeholder="Contoh: SMAN 1 Jakarta"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Jurusan / Peminatan</label>
                <input type="text" name="school_major" value="<?= e($savedEdu['major'] ?? '') ?>"
                       placeholder="IPA / IPS / TKJ / Akuntansi"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Tahun Lulus</label>
                    <input type="number" name="graduation_year" min="1990" max="2030" value="<?= e($savedEdu['graduation_year'] ?? date('Y')) ?>"
                           class="w-full px-3 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nilai / IPK</label>
                    <input type="number" step="0.01" min="0" max="100" name="average_score" value="<?= e($savedEdu['final_score'] ?? $savedEdu['gpa'] ?? '') ?>"
                           placeholder="85.50"
                           class="w-full px-3 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
            </div>
        </div>
    </div>

    <!-- Bagian 3: Data Orang Tua & Wali -->
    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-5">
        <div class="pb-3 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">3. Data Orang Tua / Wali</h2>
            <p class="text-xs text-[#64748B] mt-0.5">
                Nama Ayah dan Ibu kandung tetap diisi sesuai Akta Kelahiran / Kartu Keluarga. Centang kotak status apabila orang tua telah meninggal dunia.
            </p>
        </div>

        <!-- Baris Ayah -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-semibold text-[#1E293B]">Nama Ayah Kandung</label>
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#DC2626] cursor-pointer">
                        <input type="checkbox" id="father_deceased" name="father_deceased" value="1" <?= $isFatherDec ? 'checked' : '' ?> onchange="toggleDeceasedFields()" class="rounded">
                        Ayah Sudah Meninggal (Alm.)
                    </label>
                </div>
                <input type="text" name="father_name" value="<?= e($savedFather['full_name'] ?? $savedFather['name'] ?? '') ?>"
                       placeholder="Nama lengkap ayah sesuai KK"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Pekerjaan Ayah</label>
                <input type="text" id="father_occupation" name="father_occupation"
                       value="<?= e($isFatherDec ? 'Sudah Meninggal (Alm.)' : ($savedFather['occupation'] ?? '')) ?>"
                       <?= $isFatherDec ? 'readonly' : '' ?>
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">No. Telepon Orang Tua</label>
                <input type="text" name="parent_phone" value="<?= e($savedFather['phone'] ?? $savedMother['phone'] ?? '') ?>"
                       placeholder="0812xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
        </div>

        <!-- Baris Ibu -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-semibold text-[#1E293B]">Nama Ibu Kandung</label>
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#DC2626] cursor-pointer">
                        <input type="checkbox" id="mother_deceased" name="mother_deceased" value="1" <?= $isMotherDec ? 'checked' : '' ?> onchange="toggleDeceasedFields()" class="rounded">
                        Ibu Sudah Meninggal (Almh.)
                    </label>
                </div>
                <input type="text" name="mother_name" value="<?= e($savedMother['full_name'] ?? $savedMother['name'] ?? '') ?>"
                       placeholder="Nama lengkap ibu sesuai KK"
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Pekerjaan Ibu</label>
                <input type="text" id="mother_occupation" name="mother_occupation"
                       value="<?= e($isMotherDec ? 'Sudah Meninggal (Almh.)' : ($savedMother['occupation'] ?? '')) ?>"
                       <?= $isMotherDec ? 'readonly' : '' ?>
                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
        </div>

        <!-- Panel Data Wali -->
        <div id="guardian-box" class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-3 <?= ($isFatherDec or $isMotherDec or !empty($savedWali)) ? '' : 'hidden' ?>">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs sm:text-sm font-bold text-[#1E3A8A]">
                    <i class="fa-solid fa-user-shield mr-1.5"></i> Data Wali Pengganti / Penanggung Jawab
                </h3>
                <span class="text-[11px] text-[#64748B]">
                    Catatan: Surat Keterangan Kematian opsional (dapat dilampirkan di menu Unggah Berkas jika diperlukan).
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Lengkap Wali</label>
                    <input type="text" name="guardian_name" value="<?= e($savedWali['full_name'] ?? $savedWali['name'] ?? '') ?>"
                           placeholder="Nama paman / kakak / wali"
                           class="w-full px-3 py-2 rounded-xl text-sm bg-white border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Hubungan Keluarga</label>
                    <input type="text" name="guardian_relation" value=""
                           placeholder="Contoh: Paman / Kakak Kandung"
                           class="w-full px-3 py-2 rounded-xl text-sm bg-white border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Pekerjaan Wali</label>
                    <input type="text" name="guardian_occupation" value="<?= e($savedWali['occupation'] ?? '') ?>"
                           placeholder="Wiraswasta / Karyawan"
                           class="w-full px-3 py-2 rounded-xl text-sm bg-white border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">No. HP / WhatsApp Wali</label>
                    <input type="text" name="guardian_phone" value="<?= e($savedWali['phone'] ?? '') ?>"
                           placeholder="0812xxxxxxxx"
                           class="w-full px-3 py-2 rounded-xl text-sm bg-white border border-[#E2E8F0]">
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <button type="submit" id="btn-submit-biodata" class="px-6 py-3 rounded-xl text-sm font-bold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors cursor-pointer">
            Simpan Biodata & Lanjut ke Pilihan Prodi <i class="fa-solid fa-arrow-right ml-1.5"></i>
        </button>
    </div>
</form>

<script>
document.getElementById('photo-input').addEventListener('change', function () {
    var errEl = document.getElementById('photo-error');
    errEl.classList.add('hidden');
    errEl.textContent = '';

    if (this.files && this.files[0]) {
        var maxBytes = 2 * 1024 * 1024;
        if (this.files[0].size > maxBytes) {
            var mbSize = (this.files[0].size / (1024 * 1024)).toFixed(2);
            errEl.textContent = 'Ukuran file terlalu besar (' + mbSize + ' MB). Maksimal ukuran pas foto adalah 2 MB!';
            errEl.classList.remove('hidden');
            this.value = '';
        }
    }
});

function toggleDeceasedFields() {
    var fDec = document.getElementById('father_deceased').checked;
    var mDec = document.getElementById('mother_deceased').checked;
    var fOcc = document.getElementById('father_occupation');
    var mOcc = document.getElementById('mother_occupation');
    var gBox = document.getElementById('guardian-box');

    if (fDec) {
        fOcc.value = 'Sudah Meninggal (Alm.)';
        fOcc.readOnly = true;
    } else if (fOcc.value === 'Sudah Meninggal (Alm.)') {
        fOcc.value = '';
        fOcc.readOnly = false;
    }

    if (mDec) {
        mOcc.value = 'Sudah Meninggal (Almh.)';
        mOcc.readOnly = true;
    } else if (mOcc.value === 'Sudah Meninggal (Almh.)') {
        mOcc.value = '';
        mOcc.readOnly = false;
    }

    if (fDec || mDec) {
        gBox.classList.remove('hidden');
    } else {
        gBox.classList.add('hidden');
    }
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer_admin.php'; ?>