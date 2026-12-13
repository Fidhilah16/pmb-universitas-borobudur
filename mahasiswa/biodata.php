<?php
<<<<<<< HEAD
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
=======
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

auth_require_login();

$userId = (int) $_SESSION['user']['id'];
$errors = [];
$success = '';

function bio_e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function bio_old($key, $data, $default = '') {
    return $_POST[$key] ?? ($data[$key] ?? $default);
}

function bio_csrf_check(): bool {
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ambil data akun dan biodata
$stmt = $pdo->prepare("
    SELECT
        u.id AS user_id,
        u.full_name AS account_name,
        u.email AS account_email,
        u.phone AS account_phone,
        a.*
    FROM users u
    LEFT JOIN applicants a ON a.user_id = u.id
    WHERE u.id = :user_id
    LIMIT 1
");
$stmt->execute(['user_id' => $userId]);
$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$applicant || empty($applicant['id'])) {
    exit('Profil pendaftar belum tersedia. Silakan hubungi administrator PMB.');
}

$applicantId = (int) $applicant['id'];

// Riwayat pendidikan terakhir
$stmt = $pdo->prepare("
    SELECT * FROM academic_histories
    WHERE applicant_id = :id
    ORDER BY id DESC LIMIT 1
");
$stmt->execute(['id' => $applicantId]);
$education = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Data orang tua/wali
$stmt = $pdo->prepare("
    SELECT * FROM applicant_guardians
    WHERE applicant_id = :id
");
$stmt->execute(['id' => $applicantId]);

$guardians = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $guardian) {
    $guardians[$guardian['guardian_type']] = $guardian;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bio_csrf_check()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $nik = trim($_POST['nik'] ?? '');
        $nisn = trim($_POST['national_student_number'] ?? '');
        $birthPlace = trim($_POST['birth_place'] ?? '');
        $birthDate = trim($_POST['birth_date'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $religion = trim($_POST['religion'] ?? '');
        $maritalStatus = trim($_POST['marital_status'] ?? '');
        $nationality = trim($_POST['nationality'] ?? 'Indonesia');
        $phone = trim($_POST['phone'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $village = trim($_POST['village'] ?? '');
        $postalCode = trim($_POST['postal_code'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $schoolName = trim($_POST['school_name'] ?? '');
        $schoolType = trim($_POST['school_type'] ?? '');
        $major = trim($_POST['major'] ?? '');
        $graduationYear = trim($_POST['graduation_year'] ?? '');
        $graduationNumber = trim($_POST['graduation_number'] ?? '');

        if ($fullName === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }

        if ($phone === '') {
            $errors[] = 'Nomor telepon wajib diisi.';
        }

        if ($nik !== '' && !preg_match('/^[0-9]{16}$/', $nik)) {
            $errors[] = 'NIK harus terdiri dari 16 angka.';
        }

        if ($nisn !== '' && !preg_match('/^[0-9]{10}$/', $nisn)) {
            $errors[] = 'NISN harus terdiri dari 10 angka.';
        }

        if ($gender !== '' && !in_array($gender, ['L', 'P'], true)) {
            $errors[] = 'Jenis kelamin tidak valid.';
        }

        if ($birthDate !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $birthDate);
            if (!$date || $date->format('Y-m-d') !== $birthDate || $birthDate > date('Y-m-d')) {
                $errors[] = 'Tanggal lahir tidak valid.';
            }
        }

        if ($schoolName !== '' && $graduationYear !== ''
            && (!preg_match('/^\d{4}$/', $graduationYear)
                || (int)$graduationYear < 1900
                || (int)$graduationYear > (int)date('Y') + 1)) {
            $errors[] = 'Tahun lulus tidak valid.';
        }

        // Pastikan NIK belum dipakai pendaftar lain
        if ($nik !== '') {
            $stmt = $pdo->prepare("
                SELECT id FROM applicants
                WHERE nik = :nik AND id <> :id
                LIMIT 1
            ");
            $stmt->execute(['nik' => $nik, 'id' => $applicantId]);

            if ($stmt->fetch()) {
                $errors[] = 'NIK tersebut sudah digunakan akun lain.';
            }
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    UPDATE applicants SET
                        nik = :nik,
                        national_student_number = :nisn,
                        full_name = :full_name,
                        birth_place = :birth_place,
                        birth_date = :birth_date,
                        gender = :gender,
                        religion = :religion,
                        marital_status = :marital_status,
                        nationality = :nationality,
                        phone = :phone,
                        province = :province,
                        city = :city,
                        district = :district,
                        village = :village,
                        postal_code = :postal_code,
                        address = :address
                    WHERE id = :id
                ");

                $stmt->execute([
                    'nik' => $nik ?: null,
                    'nisn' => $nisn ?: null,
                    'full_name' => $fullName,
                    'birth_place' => $birthPlace ?: null,
                    'birth_date' => $birthDate ?: null,
                    'gender' => $gender ?: null,
                    'religion' => $religion ?: null,
                    'marital_status' => $maritalStatus ?: null,
                    'nationality' => $nationality ?: 'Indonesia',
                    'phone' => $phone,
                    'province' => $province ?: null,
                    'city' => $city ?: null,
                    'district' => $district ?: null,
                    'village' => $village ?: null,
                    'postal_code' => $postalCode ?: null,
                    'address' => $address ?: null,
                    'id' => $applicantId
                ]);

                // Sinkronkan nama dan telepon di tabel akun
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET full_name = :name, phone = :phone
                    WHERE id = :id
                ");
                $stmt->execute([
                    'name' => $fullName,
                    'phone' => $phone,
                    'id' => $userId
                ]);

                // Simpan riwayat pendidikan jika nama sekolah diisi
                if ($schoolName !== '') {
                    $stmt = $pdo->prepare("
                        SELECT id FROM academic_histories
                        WHERE applicant_id = :id
                        ORDER BY id DESC LIMIT 1
                    ");
                    $stmt->execute(['id' => $applicantId]);
                    $historyId = $stmt->fetchColumn();

                    if ($historyId) {
                        $stmt = $pdo->prepare("
                            UPDATE academic_histories SET
                                school_name = :school_name,
                                school_type = :school_type,
                                major = :major,
                                graduation_year = :graduation_year,
                                graduation_number = :graduation_number
                            WHERE id = :id
                        ");
                        $stmt->execute([
                            'school_name' => $schoolName,
                            'school_type' => $schoolType ?: null,
                            'major' => $major ?: null,
                            'graduation_year' => $graduationYear ?: null,
                            'graduation_number' => $graduationNumber ?: null,
                            'id' => $historyId
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO academic_histories
                            (applicant_id, school_name, school_type, major, graduation_year, graduation_number)
                            VALUES
                            (:applicant_id, :school_name, :school_type, :major, :graduation_year, :graduation_number)
                        ");
                        $stmt->execute([
                            'applicant_id' => $applicantId,
                            'school_name' => $schoolName,
                            'school_type' => $schoolType ?: null,
                            'major' => $major ?: null,
                            'graduation_year' => $graduationYear ?: null,
                            'graduation_number' => $graduationNumber ?: null
                        ]);
                    }
                }

                // Simpan data ayah, ibu, dan wali bila nama diisi
                foreach (['Ayah', 'Ibu', 'Wali'] as $type) {
                    $guardianName = trim($_POST['guardian_name'][$type] ?? '');

                    if ($guardianName === '') {
                        continue;
                    }

                    $stmt = $pdo->prepare("
                        INSERT INTO applicant_guardians
                        (applicant_id, guardian_type, full_name, nik, phone, occupation, education, income, address)
                        VALUES
                        (:applicant_id, :guardian_type, :full_name, :nik, :phone, :occupation, :education, :income, :address)
                        ON DUPLICATE KEY UPDATE
                            full_name = VALUES(full_name),
                            nik = VALUES(nik),
                            phone = VALUES(phone),
                            occupation = VALUES(occupation),
                            education = VALUES(education),
                            income = VALUES(income),
                            address = VALUES(address)
                    ");

                    $income = trim($_POST['guardian_income'][$type] ?? '');

                    $stmt->execute([
                        'applicant_id' => $applicantId,
                        'guardian_type' => $type,
                        'full_name' => $guardianName,
                        'nik' => trim($_POST['guardian_nik'][$type] ?? '') ?: null,
                        'phone' => trim($_POST['guardian_phone'][$type] ?? '') ?: null,
                        'occupation' => trim($_POST['guardian_occupation'][$type] ?? '') ?: null,
                        'education' => trim($_POST['guardian_education'][$type] ?? '') ?: null,
                        'income' => ($income !== '' && is_numeric($income)) ? $income : null,
                        'address' => trim($_POST['guardian_address'][$type] ?? '') ?: null
                    ]);
                }

                $pdo->commit();

                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: biodata.php?saved=1');
                exit;

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Data belum berhasil disimpan. Silakan coba kembali.';
                error_log('Biodata save error: ' . $e->getMessage());
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
            }
        }
    }
}

<<<<<<< HEAD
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
=======
// Ambil ulang data setelah proses POST gagal / halaman dibuka
$stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = :id");
$stmt->execute(['id' => $applicantId]);
$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM academic_histories WHERE applicant_id = :id ORDER BY id DESC LIMIT 1");
$stmt->execute(['id' => $applicantId]);
$education = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$stmt = $pdo->prepare("SELECT * FROM applicant_guardians WHERE applicant_id = :id");
$stmt->execute(['id' => $applicantId]);
$guardians = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
    $guardians[$g['guardian_type']] = $g;
}

if (isset($_GET['saved'])) {
    $success = 'Biodata berhasil disimpan.';
}

$currentUser = [
    'full_name' => $applicant['full_name']
];

$pageTitle = 'Biodata Calon Mahasiswa';
$activeMenu = 'biodata';

include __DIR__ . '/../components/mahasiswa-layout-start.php';
?>

<style>
.bio-wrap {
    max-width: 1000px;
    margin: auto
}

.bio-intro {
    margin-bottom: 24px
}

.bio-intro h1 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 24px;
    font-weight: 800
}

.bio-intro p {
    margin: 0;
    color: #718096;
    font-size: 13px;
    line-height: 1.7
}

.bio-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px
}

.bio-alert.success {
    background: #ecfdf5;
    color: #047857
}

.bio-alert.error {
    background: #fef2f2;
    color: #b91c1c
}

.bio-card {
    margin-bottom: 20px;
    padding: 23px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff
}

.bio-card-title {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px
}

.bio-card-title i {
    color: #b58a36;
    font-size: 19px
}

.bio-card-title h2 {
    margin: 0;
    color: #1e293b;
    font-size: 15px;
    font-weight: 800
}

.bio-card-title p {
    margin: 4px 0 0;
    color: #94a3b8;
    font-size: 11px
}

.bio-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px
}

.bio-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0
}

.bio-field.full {
    grid-column: 1/-1
}

.bio-field label {
    color: #475569;
    font-size: 12px;
    font-weight: 700
}

.bio-field input,
.bio-field select,
.bio-field textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #dce3eb;
    border-radius: 8px;
    background: #fff;
    color: #1e293b;
    font: inherit;
    font-size: 12px;
    outline: none
}

.bio-field input:focus,
.bio-field select:focus,
.bio-field textarea:focus {
    border-color: #b58a36;
    box-shadow: 0 0 0 3px rgba(181, 138, 54, .12)
}

.bio-field textarea {
    min-height: 90px;
    resize: vertical
}

.bio-hint {
    color: #94a3b8;
    font-size: 10px
}

.bio-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin: 22px 0 35px
}

.bio-submit {
    border: 0;
    border-radius: 8px;
    padding: 12px 20px;
    background: #b58a36;
    color: #fff;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer
}

.bio-submit:hover {
    background: #98712b
}

@media(max-width:600px) {
    .bio-grid {
        grid-template-columns: 1fr
    }

    .bio-field.full {
        grid-column: auto
    }

    .bio-card {
        padding: 18px
    }

    .bio-actions .bio-submit {
        width: 100%
    }
}
</style>

<div class="bio-wrap">
    <div class="bio-intro">
        <h1>Biodata Calon Mahasiswa</h1>
        <p>Lengkapi informasi diri, pendidikan, dan orang tua/wali dengan data yang benar.</p>
    </div>

    <?php if ($success): ?>
    <div class="bio-alert success"><i class="fa-solid fa-circle-check"></i> <?= bio_e($success) ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div class="bio-alert error">
        <strong>Periksa kembali:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?= bio_e($error) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" action="biodata.php">
        <input type="hidden" name="csrf_token" value="<?= bio_e($_SESSION['csrf_token']) ?>">

        <section class="bio-card">
            <div class="bio-card-title">
                <i class="fa-regular fa-id-card"></i>
                <div>
                    <h2>Identitas Pribadi</h2>
                    <p>Informasi dasar calon mahasiswa</p>
                </div>
            </div>

            <div class="bio-grid">
                <div class="bio-field full">
                    <label>Nama lengkap *</label>
                    <input name="full_name" required maxlength="150"
                        value="<?= bio_e(bio_old('full_name', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>NIK</label>
                    <input name="nik" inputmode="numeric" maxlength="16"
                        value="<?= bio_e(bio_old('nik', $applicant)) ?>" placeholder="16 digit NIK">
                </div>
                <div class="bio-field">
                    <label>NISN</label>
                    <input name="national_student_number" inputmode="numeric" maxlength="10"
                        value="<?= bio_e(bio_old('national_student_number', $applicant)) ?>"
                        placeholder="10 digit NISN">
                </div>
                <div class="bio-field">
                    <label>Tempat lahir</label>
                    <input name="birth_place" maxlength="100" value="<?= bio_e(bio_old('birth_place', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>Tanggal lahir</label>
                    <input type="date" name="birth_date" max="<?= date('Y-m-d') ?>"
                        value="<?= bio_e(bio_old('birth_date', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>Jenis kelamin</label>
                    <select name="gender">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="L" <?= bio_old('gender', $applicant)==='L'?'selected':'' ?>>Laki-laki</option>
                        <option value="P" <?= bio_old('gender', $applicant)==='P'?'selected':'' ?>>Perempuan</option>
                    </select>
                </div>
                <div class="bio-field">
                    <label>Agama</label>
                    <select name="religion">
                        <option value="">Pilih agama</option>
                        <?php foreach (['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya'] as $v): ?>
                        <option value="<?= bio_e($v) ?>" <?= bio_old('religion', $applicant)===$v?'selected':'' ?>>
                            <?= bio_e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bio-field">
                    <label>Status perkawinan</label>
                    <select name="marital_status">
                        <option value="">Pilih status</option>
                        <?php foreach (['Belum Menikah','Menikah','Cerai Hidup','Cerai Mati'] as $v): ?>
                        <option value="<?= bio_e($v) ?>"
                            <?= bio_old('marital_status', $applicant)===$v?'selected':'' ?>><?= bio_e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bio-field">
                    <label>Kewarganegaraan</label>
                    <input name="nationality" maxlength="50"
                        value="<?= bio_e(bio_old('nationality', $applicant, 'Indonesia')) ?>">
                </div>
                <div class="bio-field">
                    <label>Nomor telepon / WhatsApp *</label>
                    <input name="phone" required maxlength="20" value="<?= bio_e(bio_old('phone', $applicant)) ?>">
                </div>
            </div>
        </section>

        <section class="bio-card">
            <div class="bio-card-title">
                <i class="fa-solid fa-location-dot"></i>
                <div>
                    <h2>Alamat Domisili</h2>
                    <p>Alamat tempat tinggal saat ini</p>
                </div>
            </div>
            <div class="bio-grid">
                <div class="bio-field">
                    <label>Provinsi</label>
                    <input name="province" maxlength="100" value="<?= bio_e(bio_old('province', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>Kota / Kabupaten</label>
                    <input name="city" maxlength="100" value="<?= bio_e(bio_old('city', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>Kecamatan</label>
                    <input name="district" maxlength="100" value="<?= bio_e(bio_old('district', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>Kelurahan / Desa</label>
                    <input name="village" maxlength="100" value="<?= bio_e(bio_old('village', $applicant)) ?>">
                </div>
                <div class="bio-field">
                    <label>Kode pos</label>
                    <input name="postal_code" maxlength="10" value="<?= bio_e(bio_old('postal_code', $applicant)) ?>">
                </div>
                <div class="bio-field full">
                    <label>Alamat lengkap</label>
                    <textarea name="address"><?= bio_e(bio_old('address', $applicant)) ?></textarea>
                </div>
            </div>
        </section>

        <section class="bio-card">
            <div class="bio-card-title">
                <i class="fa-solid fa-school"></i>
                <div>
                    <h2>Pendidikan Terakhir</h2>
                    <p>Informasi sekolah atau perguruan tinggi asal</p>
                </div>
            </div>
            <div class="bio-grid">
                <div class="bio-field full">
                    <label>Nama sekolah / perguruan tinggi</label>
                    <input name="school_name" maxlength="200" value="<?= bio_e(bio_old('school_name', $education)) ?>">
                </div>
                <div class="bio-field">
                    <label>Jenis pendidikan</label>
                    <select name="school_type">
                        <option value="">Pilih jenis</option>
                        <?php foreach (['SMA','SMK','MA','Paket C','Diploma','Sarjana','Lainnya'] as $v): ?>
                        <option value="<?= bio_e($v) ?>" <?= bio_old('school_type', $education)===$v?'selected':'' ?>>
                            <?= bio_e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bio-field">
                    <label>Jurusan</label>
                    <input name="major" maxlength="100" value="<?= bio_e(bio_old('major', $education)) ?>">
                </div>
                <div class="bio-field">
                    <label>Tahun lulus</label>
                    <input type="number" name="graduation_year" min="1900" max="<?= date('Y')+1 ?>"
                        value="<?= bio_e(bio_old('graduation_year', $education)) ?>">
                </div>
                <div class="bio-field">
                    <label>Nomor ijazah</label>
                    <input name="graduation_number" maxlength="100"
                        value="<?= bio_e(bio_old('graduation_number', $education)) ?>">
                </div>
            </div>
        </section>

        <?php foreach (['Ayah','Ibu','Wali'] as $type):
            $g = $guardians[$type] ?? [];
        ?>
        <section class="bio-card">
            <div class="bio-card-title">
                <i class="fa-solid fa-user-group"></i>
                <div>
                    <h2>Data <?= bio_e($type) ?></h2>
                    <p>Isi jika data orang tua/wali tersedia</p>
                </div>
            </div>
            <div class="bio-grid">
                <div class="bio-field">
                    <label>Nama lengkap</label>
                    <input name="guardian_name[<?= bio_e($type) ?>]" maxlength="150"
                        value="<?= bio_e($_POST['guardian_name'][$type] ?? ($g['full_name'] ?? '')) ?>">
                </div>
                <div class="bio-field">
                    <label>NIK</label>
                    <input name="guardian_nik[<?= bio_e($type) ?>]" maxlength="20"
                        value="<?= bio_e($_POST['guardian_nik'][$type] ?? ($g['nik'] ?? '')) ?>">
                </div>
                <div class="bio-field">
                    <label>Nomor telepon</label>
                    <input name="guardian_phone[<?= bio_e($type) ?>]" maxlength="20"
                        value="<?= bio_e($_POST['guardian_phone'][$type] ?? ($g['phone'] ?? '')) ?>">
                </div>
                <div class="bio-field">
                    <label>Pekerjaan</label>
                    <input name="guardian_occupation[<?= bio_e($type) ?>]" maxlength="100"
                        value="<?= bio_e($_POST['guardian_occupation'][$type] ?? ($g['occupation'] ?? '')) ?>">
                </div>
                <div class="bio-field">
                    <label>Pendidikan terakhir</label>
                    <input name="guardian_education[<?= bio_e($type) ?>]" maxlength="50"
                        value="<?= bio_e($_POST['guardian_education'][$type] ?? ($g['education'] ?? '')) ?>">
                </div>
                <div class="bio-field">
                    <label>Penghasilan per bulan (Rp)</label>
                    <input type="number" min="0" step="1000" name="guardian_income[<?= bio_e($type) ?>]"
                        value="<?= bio_e($_POST['guardian_income'][$type] ?? ($g['income'] ?? '')) ?>">
                </div>
                <div class="bio-field full">
                    <label>Alamat</label>
                    <textarea
                        name="guardian_address[<?= bio_e($type) ?>]"><?= bio_e($_POST['guardian_address'][$type] ?? ($g['address'] ?? '')) ?></textarea>
                </div>
            </div>
        </section>
        <?php endforeach; ?>

        <div class="bio-actions">
            <button type="submit" class="bio-submit">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Biodata
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../components/mahasiswa-layout-end.php'; ?>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
