<?php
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
            }
        }
    }
}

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