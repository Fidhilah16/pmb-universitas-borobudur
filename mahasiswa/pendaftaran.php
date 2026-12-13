<?php
<<<<<<< HEAD
declare(strict_types=1);

// Lokasi file: mahasiswa/pendaftaran.php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth_mahasiswa.php';

$pageTitle     = 'Formulir & Pilihan Prodi — ' . APP_NAME;
$mhsHeading    = 'Formulir Pendaftaran & Pilihan Prodi';
$mhsSubheading = 'Pilih gelombang pendaftaran, jalur seleksi, dan maksimal 2 program studi tujuan';

$flash    = get_flash();
$errorMsg = '';

// Cek apakah biodata wajib sudah diisi sesuai struktur tabel applicants di db_pmb_unbor
$biodataReady = !empty($currentApplicant['nik'])
    and !empty($currentApplicant['birth_place'])
    and !empty($currentApplicant['birth_date'])
    and !empty($currentApplicant['gender'])
    and !empty($currentApplicant['address']);

// Kunci perubahan jika status sudah disetujui/ditolak
$isLocked = in_array($activeApplication['status'] ?? 'draft', ['approved', 'rejected'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif ($isLocked) {
        $errorMsg = 'Formulir pendaftaran sudah dikunci karena keputusan seleksi telah ditetapkan.';
    } elseif (!$biodataReady) {
        $errorMsg = 'Silakan lengkapi Biodata & Riwayat Pendidikan terlebih dahulu sebelum memilih program studi.';
    } else {
        $periodId = isset($_POST['admission_period_id']) ? (int) $_POST['admission_period_id'] : 0;
        $pathId   = isset($_POST['registration_path_id']) ? (int) $_POST['registration_path_id'] : 0;
        $prodi1Id = isset($_POST['prodi_1']) ? (int) $_POST['prodi_1'] : 0;
        $prodi2Id = isset($_POST['prodi_2']) ? (int) $_POST['prodi_2'] : 0;

        if ($periodId <= 0 or $pathId <= 0 or $prodi1Id <= 0) {
            $errorMsg = 'Gelombang pendaftaran, jalur seleksi, dan Pilihan Program Studi 1 wajib dipilih.';
        } elseif ($prodi2Id > 0 and $prodi1Id === $prodi2Id) {
            $errorMsg = 'Pilihan Program Studi 1 dan Pilihan Program Studi 2 tidak boleh sama.';
        } else {
            try {
                // Validasi kesesuaian Prodi dengan pengaturan period_programs pada gelombang terpilih
                $stmtCfgCheck = $pdo->prepare("SELECT COUNT(*) FROM period_programs WHERE admission_period_id = :pid");
                $stmtCfgCheck->execute([':pid' => $periodId]);
                $hasPeriodConfig = ((int) $stmtCfgCheck->fetchColumn()) > 0;

                if ($hasPeriodConfig) {
                    $stmtAllowed = $pdo->prepare("
                        SELECT pp.study_program_id, pp.quota, pp.is_open, sp.program_name,
                               (
                                   SELECT COUNT(DISTINCT ac.application_id)
                                   FROM application_choices ac
                                   INNER JOIN applications a2 ON ac.application_id = a2.id
                                   WHERE ac.study_program_id = pp.study_program_id
                                     AND a2.admission_period_id = pp.admission_period_id
                                     AND a2.status = 'approved'
                                     AND a2.applicant_id != :aid
                               ) AS filled_count
                        FROM period_programs pp
                        INNER JOIN study_programs sp ON pp.study_program_id = sp.id
                        WHERE pp.admission_period_id = :pid
                    ");
                    $stmtAllowed->execute([
                        ':pid' => $periodId,
                        ':aid' => (int) $currentApplicant['id'],
                    ]);
                    $allowedMap = [];
                    foreach ($stmtAllowed->fetchAll() as $al) {
                        $allowedMap[(int) $al['study_program_id']] = $al;
                    }

                    foreach ([$prodi1Id, $prodi2Id] as $idx => $checkSpId) {
                        if ($checkSpId <= 0) {
                            continue;
                        }
                        $labelPilihan = 'Pilihan ' . ($idx + 1);
                        if (!isset($allowedMap[$checkSpId]) or (int) $allowedMap[$checkSpId]['is_open'] !== 1) {
                            $errorMsg = $labelPilihan . ' tidak dibuka pada gelombang pendaftaran yang Anda pilih.';
                            break;
                        }
                        $qLimit = $allowedMap[$checkSpId]['quota'];
                        if ($qLimit !== null and (int) $allowedMap[$checkSpId]['filled_count'] >= (int) $qLimit) {
                            $errorMsg = 'Kuota untuk ' . $allowedMap[$checkSpId]['program_name'] . ' pada gelombang ini sudah penuh.';
                            break;
                        }
                    }
                }

                if ($errorMsg === '') {
                    $pdo->beginTransaction();

                    // Cek apakah sudah ada baris pendaftaran milik applicant pada periode tersebut (mencegah bentrok UNIQUE KEY)
                    $stmtFindApp = $pdo->prepare("
                        SELECT id FROM applications
                        WHERE applicant_id = :aid AND admission_period_id = :pid
                        LIMIT 1
                    ");
                    $stmtFindApp->execute([
                        ':aid' => (int) $currentApplicant['id'],
                        ':pid' => $periodId,
                    ]);
                    $existingAppId = (int) $stmtFindApp->fetchColumn();

                    if ($existingAppId > 0) {
                        $applicationId = $existingAppId;
                        $stmtUpd = $pdo->prepare("
                            UPDATE applications
                            SET registration_path_id = :path_id,
                                updated_at = NOW()
                            WHERE id = :id
                        ");
                        $stmtUpd->execute([
                            ':path_id' => $pathId,
                            ':id'      => $applicationId,
                        ]);
                    } else {
                        $appNum = 'APP-' . date('Ymd') . '-' . str_pad((string) $currentUserId, 4, '0', STR_PAD_LEFT) . '-' . random_int(10, 99);
                        $stmtIns = $pdo->prepare("
                            INSERT INTO applications
                                (applicant_id, admission_period_id, registration_path_id, registration_number, application_date, status, created_at)
                            VALUES
                                (:aid, :pid, :path_id, :app_num, NOW(), 'draft', NOW())
                        ");
                        $stmtIns->execute([
                            ':aid'     => (int) $currentApplicant['id'],
                            ':pid'     => $periodId,
                            ':path_id' => $pathId,
                            ':app_num' => $appNum,
                        ]);
                        $applicationId = (int) $pdo->lastInsertId();
                    }

                    // Simpan ulang pilihan program studi menggunakan kolom choice_priority
                    $stmtDelCh = $pdo->prepare("DELETE FROM application_choices WHERE application_id = :app_id");
                    $stmtDelCh->execute([':app_id' => $applicationId]);

                    $stmtInsCh = $pdo->prepare("
                        INSERT INTO application_choices (application_id, study_program_id, choice_priority)
                        VALUES (:app_id, :sp_id, :cprio)
                    ");

                    $stmtInsCh->execute([
                        ':app_id' => $applicationId,
                        ':sp_id'  => $prodi1Id,
                        ':cprio'  => 1,
                    ]);

                    if ($prodi2Id > 0) {
                        $stmtInsCh->execute([
                            ':app_id' => $applicationId,
                            ':sp_id'  => $prodi2Id,
                            ':cprio'  => 2,
                        ]);
                    }

                    $pdo->commit();

                    set_flash('success', 'Pilihan gelombang, jalur seleksi, dan program studi berhasil disimpan.');
                    header('Location: ' . url('mahasiswa/dokumen.php'));
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[PMB-UNBOR mahasiswa/pendaftaran.php] ' . $e->getMessage());
                $errorMsg = 'Terjadi kesalahan saat menyimpan pilihan program studi: ' . $e->getMessage();
=======
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

auth_require_login();

$userId = (int) $_SESSION['user']['id'];
$errors = [];
$success = '';

function reg_e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['registration_csrf'])) {
    $_SESSION['registration_csrf'] = bin2hex(random_bytes(32));
}

// Ambil profil pendaftar
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name AS account_name
    FROM applicants a
    JOIN users u ON u.id = a.user_id
    WHERE a.user_id = :user_id
    LIMIT 1
");
$stmt->execute(['user_id' => $userId]);
$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$applicant) {
    exit('Profil pendaftar tidak ditemukan.');
}

$applicantId = (int) $applicant['id'];

// Periksa kelengkapan biodata minimum
$requiredFields = [
    'full_name' => 'Nama lengkap',
    'nik' => 'NIK',
    'birth_place' => 'Tempat lahir',
    'birth_date' => 'Tanggal lahir',
    'gender' => 'Jenis kelamin',
    'phone' => 'Nomor telepon',
    'province' => 'Provinsi',
    'city' => 'Kota/Kabupaten',
    'address' => 'Alamat lengkap'
];

$missingFields = [];

foreach ($requiredFields as $field => $label) {
    if (empty($applicant[$field])) {
        $missingFields[] = $label;
    }
}

// Ambil periode yang sedang dibuka
$stmt = $pdo->prepare("
    SELECT *
    FROM admission_periods
    WHERE status = 'open'
      AND registration_start <= CURDATE()
      AND registration_end >= CURDATE()
    ORDER BY registration_start ASC
");
$stmt->execute();
$periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil jalur aktif
$stmt = $pdo->query("
    SELECT id, path_name, description
    FROM registration_paths
    WHERE is_active = 1
    ORDER BY id ASC
");
$paths = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil program studi yang dibuka pada setiap periode
$programsByPeriod = [];

if ($periods) {
    $periodIds = array_map('intval', array_column($periods, 'id'));
    $placeholders = implode(',', array_fill(0, count($periodIds), '?'));

    $sql = "
        SELECT
            pp.admission_period_id,
            pp.quota,
            pp.registration_fee,
            sp.id AS study_program_id,
            sp.program_name,
            sp.accreditation,
            f.faculty_name,
            el.level_name
        FROM period_programs pp
        JOIN study_programs sp ON sp.id = pp.study_program_id
        JOIN faculties f ON f.id = sp.faculty_id
        JOIN education_levels el ON el.id = sp.education_level_id
        WHERE pp.admission_period_id IN ($placeholders)
          AND pp.is_open = 1
          AND sp.is_active = 1
        ORDER BY f.faculty_name, sp.program_name
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($periodIds);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $program) {
        $programsByPeriod[$program['admission_period_id']][] = $program;
    }
}

// Ambil pengajuan milik pendaftar
$stmt = $pdo->prepare("
    SELECT
        ap.*,
        p.period_name,
        p.academic_year,
        p.semester,
        rp.path_name
    FROM applications ap
    JOIN admission_periods p ON p.id = ap.admission_period_id
    JOIN registration_paths rp ON rp.id = ap.registration_path_id
    WHERE ap.applicant_id = :applicant_id
    ORDER BY ap.created_at DESC
");
$stmt->execute(['applicant_id' => $applicantId]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil pilihan program setiap pengajuan
$applicationChoices = [];

if ($applications) {
    $appIds = array_map('intval', array_column($applications, 'id'));
    $marks = implode(',', array_fill(0, count($appIds), '?'));

    $stmt = $pdo->prepare("
        SELECT
            ac.application_id,
            ac.choice_priority,
            sp.program_name,
            f.faculty_name
        FROM application_choices ac
        JOIN study_programs sp ON sp.id = ac.study_program_id
        JOIN faculties f ON f.id = sp.faculty_id
        WHERE ac.application_id IN ($marks)
        ORDER BY ac.choice_priority ASC
    ");
    $stmt->execute($appIds);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $choice) {
        $applicationChoices[$choice['application_id']][] = $choice;
    }
}

// Proses pengajuan baru
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token'], $_SESSION['registration_csrf']) ||
        !hash_equals($_SESSION['registration_csrf'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif ($missingFields) {
        $errors[] = 'Lengkapi biodata terlebih dahulu sebelum mendaftar.';
    } else {
        $periodId = (int) ($_POST['admission_period_id'] ?? 0);
        $pathId = (int) ($_POST['registration_path_id'] ?? 0);
        $choice1 = (int) ($_POST['choice_1'] ?? 0);
        $choice2 = (int) ($_POST['choice_2'] ?? 0);

        if (!$periodId || !$pathId || !$choice1) {
            $errors[] = 'Periode, jalur, dan pilihan program studi pertama wajib dipilih.';
        }

        if ($choice2 && $choice1 === $choice2) {
            $errors[] = 'Pilihan program studi pertama dan kedua tidak boleh sama.';
        }

        // Pastikan periode masih benar-benar terbuka
        $stmt = $pdo->prepare("
            SELECT id
            FROM admission_periods
            WHERE id = :id
              AND status = 'open'
              AND registration_start <= CURDATE()
              AND registration_end >= CURDATE()
            LIMIT 1
        ");
        $stmt->execute(['id' => $periodId]);
        $validPeriod = $stmt->fetchColumn();

        if (!$validPeriod) {
            $errors[] = 'Periode pendaftaran tidak tersedia atau sudah ditutup.';
        }

        // Pastikan jalur masih aktif
        $stmt = $pdo->prepare("
            SELECT id FROM registration_paths
            WHERE id = :id AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute(['id' => $pathId]);

        if (!$stmt->fetchColumn()) {
            $errors[] = 'Jalur pendaftaran tidak valid.';
        }

        // Pastikan program studi tersedia di periode tersebut
        $selectedChoices = array_filter([$choice1, $choice2]);

        if ($selectedChoices) {
            $marks = implode(',', array_fill(0, count($selectedChoices), '?'));

            $sql = "
                SELECT study_program_id
                FROM period_programs
                WHERE admission_period_id = ?
                  AND is_open = 1
                  AND study_program_id IN ($marks)
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_merge([$periodId], $selectedChoices));

            $validPrograms = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

            if (count($validPrograms) !== count($selectedChoices)) {
                $errors[] = 'Salah satu program studi tidak tersedia pada periode ini.';
            }
        }

        // Cegah pendaftaran ganda pada periode yang sama
        $stmt = $pdo->prepare("
            SELECT id FROM applications
            WHERE applicant_id = :applicant_id
              AND admission_period_id = :period_id
            LIMIT 1
        ");
        $stmt->execute([
            'applicant_id' => $applicantId,
            'period_id' => $periodId
        ]);

        if ($stmt->fetchColumn()) {
            $errors[] = 'Kamu sudah memiliki pengajuan pada periode tersebut.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                // Nomor pengajuan unik
                $registrationNumber = 'PMB'
                    . date('Y')
                    . str_pad((string)$applicantId, 5, '0', STR_PAD_LEFT)
                    . strtoupper(bin2hex(random_bytes(2)));

                $stmt = $pdo->prepare("
                    INSERT INTO applications (
                        applicant_id,
                        admission_period_id,
                        registration_path_id,
                        registration_number,
                        status
                    ) VALUES (
                        :applicant_id,
                        :period_id,
                        :path_id,
                        :registration_number,
                        'draft'
                    )
                ");

                $stmt->execute([
                    'applicant_id' => $applicantId,
                    'period_id' => $periodId,
                    'path_id' => $pathId,
                    'registration_number' => $registrationNumber
                ]);

                $applicationId = (int) $pdo->lastInsertId();

                // Simpan pilihan program studi
                $stmtChoice = $pdo->prepare("
                    INSERT INTO application_choices
                    (application_id, study_program_id, choice_priority)
                    VALUES (:application_id, :program_id, :priority)
                ");

                $stmtChoice->execute([
                    'application_id' => $applicationId,
                    'program_id' => $choice1,
                    'priority' => 1
                ]);

                if ($choice2) {
                    $stmtChoice->execute([
                        'application_id' => $applicationId,
                        'program_id' => $choice2,
                        'priority' => 2
                    ]);
                }

                // Simpan nomor yang sama pada profil pendaftar
                $stmt = $pdo->prepare("
                    UPDATE applicants
                    SET registration_number = :number
                    WHERE id = :id
                      AND registration_number IS NULL
                ");
                $stmt->execute([
                    'number' => $registrationNumber,
                    'id' => $applicantId
                ]);

                // Catat status awal
                $stmt = $pdo->prepare("
                    INSERT INTO application_status_history
                    (application_id, changed_by, old_status, new_status, notes)
                    VALUES (:application_id, :user_id, NULL, 'draft', 'Pengajuan pendaftaran dibuat oleh calon mahasiswa.')
                ");
                $stmt->execute([
                    'application_id' => $applicationId,
                    'user_id' => $userId
                ]);

                $pdo->commit();

                $_SESSION['registration_csrf'] = bin2hex(random_bytes(32));

                header('Location: pendaftaran.php?created=1');
                exit;

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Registration create error: ' . $e->getMessage());
                $errors[] = 'Pengajuan belum berhasil dibuat. Silakan coba kembali.';
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
            }
        }
    }
}

<<<<<<< HEAD
$openPeriods      = [];
$activePaths      = [];
$studyPrograms    = [];
$periodProgramMap = [];
$selectedProdi1   = 0;
$selectedProdi2   = 0;

try {
    $openPeriods = $pdo->query("
        SELECT * FROM admission_periods
        WHERE status = 'open'
        ORDER BY id DESC
    ")->fetchAll();

    // Jika periode yang pernah dipilih sudah ditutup tapi tetap milik user, tetap sertakan di dropdown
    if (!empty($activeApplication['admission_period_id'])) {
        $foundPeriod = false;
        foreach ($openPeriods as $op) {
            if ((int) $op['id'] === (int) $activeApplication['admission_period_id']) {
                $foundPeriod = true;
                break;
            }
        }
        if (!$foundPeriod) {
            $stmtCurP = $pdo->prepare("SELECT * FROM admission_periods WHERE id = :id LIMIT 1");
            $stmtCurP->execute([':id' => (int) $activeApplication['admission_period_id']]);
            $curP = $stmtCurP->fetch();
            if ($curP) {
                array_unshift($openPeriods, $curP);
            }
        }
    }

    $activePaths = $pdo->query("
        SELECT * FROM registration_paths
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();

    $studyPrograms = $pdo->query("
        SELECT sp.id, sp.program_name, sp.accreditation, el.level_code, f.faculty_name
        FROM study_programs sp
        INNER JOIN education_levels el ON sp.education_level_id = el.id
        INNER JOIN faculties f ON sp.faculty_id = f.id
        WHERE sp.is_active = 1
        ORDER BY f.id ASC, el.id ASC, sp.program_name ASC
    ")->fetchAll();

    // Ambil pemetaan kuota & status buka prodi per gelombang dari period_programs
    $ppRows = $pdo->query("
        SELECT pp.admission_period_id, pp.study_program_id, pp.quota, pp.registration_fee, pp.is_open,
               (
                   SELECT COUNT(DISTINCT ac.application_id)
                   FROM application_choices ac
                   INNER JOIN applications a2 ON ac.application_id = a2.id
                   WHERE ac.study_program_id = pp.study_program_id
                     AND a2.admission_period_id = pp.admission_period_id
                     AND a2.status = 'approved'
               ) AS approved_count
        FROM period_programs pp
    ")->fetchAll();

    foreach ($ppRows as $pp) {
        $pId  = (int) $pp['admission_period_id'];
        $spId = (int) $pp['study_program_id'];
        if (!isset($periodProgramMap[$pId])) {
            $periodProgramMap[$pId] = [];
        }
        $periodProgramMap[$pId][$spId] = [
            'quota'          => $pp['quota'] !== null ? (int) $pp['quota'] : null,
            'approved_count' => (int) $pp['approved_count'],
            'fee'            => (float) $pp['registration_fee'],
            'is_open'        => (int) $pp['is_open'],
        ];
    }

    if ($activeApplication) {
        $stmtCh = $pdo->prepare("
            SELECT choice_priority, study_program_id
            FROM application_choices
            WHERE application_id = :app_id
        ");
        $stmtCh->execute([':app_id' => (int) $activeApplication['id']]);
        foreach ($stmtCh->fetchAll() as $row) {
            if ((int) $row['choice_priority'] === 1) {
                $selectedProdi1 = (int) $row['study_program_id'];
            } elseif ((int) $row['choice_priority'] === 2) {
                $selectedProdi2 = (int) $row['study_program_id'];
            }
        }
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR mahasiswa/pendaftaran.php fetch] ' . $e->getMessage());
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

<?php if (!$biodataReady): ?>
    <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="text-xs sm:text-sm text-[#92400E]">
            <strong class="block font-bold mb-0.5"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Biodata Diri Belum Lengkap</strong>
            Anda harus melengkapi identitas pribadi (NIK, Tempat/Tanggal Lahir, Jenis Kelamin) dan Asal Sekolah terlebih dahulu sebelum memilih program studi.
        </div>
        <a href="<?= e(url('mahasiswa/biodata.php')) ?>"
           class="px-4 py-2.5 rounded-xl text-xs font-bold bg-[#1E3A8A] text-white shrink-0">
            Lengkapi Biodata Sekarang
        </a>
    </div>
<?php endif; ?>

<form method="POST" action="" class="space-y-6">
    <?= csrf_field() ?>

    <!-- Bagian 1: Gelombang & Jalur -->
    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
        <h2 class="text-base font-bold text-[#1E3A8A] pb-3 border-b border-[#E2E8F0]">1. Gelombang & Jalur Pendaftaran</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="admission_period_id" class="block text-xs font-semibold text-[#1E293B] mb-1">Gelombang / Periode Pendaftaran *</label>
                <select id="admission_period_id" name="admission_period_id" required <?= $isLocked ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <option value="">-- Pilih Gelombang Dibuka --</option>
                    <?php $curPeriodId = (int) ($activeApplication['admission_period_id'] ?? 0); ?>
                    <?php foreach ($openPeriods as $per): ?>
                        <option value="<?= (int) $per['id'] ?>" <?= $curPeriodId === (int) $per['id'] ? 'selected' : '' ?>>
                            <?= e($per['period_name']) ?> — TA <?= e($per['academic_year']) ?> (<?= e($per['semester']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="registration_path_id" class="block text-xs font-semibold text-[#1E293B] mb-1">Jalur Seleksi Masuk *</label>
                <select id="registration_path_id" name="registration_path_id" required <?= $isLocked ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <option value="">-- Pilih Jalur Masuk --</option>
                    <?php $curPathId = (int) ($activeApplication['registration_path_id'] ?? 0); ?>
                    <?php foreach ($activePaths as $pth): ?>
                        <option value="<?= (int) $pth['id'] ?>" <?= $curPathId === (int) $pth['id'] ? 'selected' : '' ?>>
                            <?= e($pth['path_name']) ?><?= !empty($pth['description']) ? ' — ' . e($pth['description']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Bagian 2: Pilihan Program Studi -->
    <div class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-4">
        <div class="pb-3 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">2. Pilihan Program Studi Tujuan</h2>
            <p class="text-xs text-[#64748B] mt-0.5">
                Pilihan 1 merupakan prioritas utama Anda. Pilihan 2 bersifat opsional sebagai alternatif program studi.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="prodi_1" class="block text-xs font-semibold text-[#1E293B] mb-1">Pilihan Program Studi 1 (Prioritas Utama) *</label>
                <select id="prodi_1" name="prodi_1" required <?= $isLocked ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <option value="">-- Pilih Program Studi 1 --</option>
                    <?php foreach ($studyPrograms as $sp): ?>
                        <option value="<?= (int) $sp['id'] ?>" <?= $selectedProdi1 === (int) $sp['id'] ? 'selected' : '' ?>>
                            [<?= e($sp['level_code']) ?>] <?= e($sp['program_name']) ?> — <?= e($sp['faculty_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p id="prodi_1_info" class="text-[11px] text-[#64748B] mt-1"></p>
            </div>

            <div>
                <label for="prodi_2" class="block text-xs font-semibold text-[#1E293B] mb-1">Pilihan Program Studi 2 (Alternatif / Opsional)</label>
                <select id="prodi_2" name="prodi_2" <?= $isLocked ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                    <option value="0">-- Tidak Memilih Pilihan 2 --</option>
                    <?php foreach ($studyPrograms as $sp): ?>
                        <option value="<?= (int) $sp['id'] ?>" <?= $selectedProdi2 === (int) $sp['id'] ? 'selected' : '' ?>>
                            [<?= e($sp['level_code']) ?>] <?= e($sp['program_name']) ?> — <?= e($sp['faculty_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p id="prodi_2_info" class="text-[11px] text-[#64748B] mt-1"></p>
            </div>
        </div>
    </div>

    <?php if (!$isLocked and $biodataReady): ?>
        <div class="flex items-center justify-end gap-3">
            <button type="submit" class="px-6 py-3 rounded-xl text-sm font-bold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors cursor-pointer">
                Simpan Pilihan Prodi & Lanjut Unggah Berkas <i class="fa-solid fa-arrow-right ml-1.5"></i>
            </button>
        </div>
    <?php endif; ?>
</form>

<script>
(function () {
    var allPrograms = <?= json_encode(array_map(function ($sp) {
        return [
            'id'    => (int) $sp['id'],
            'label' => '[' . $sp['level_code'] . '] ' . $sp['program_name'] . ' — ' . $sp['faculty_name'],
        ];
    }, $studyPrograms), JSON_UNESCAPED_UNICODE) ?>;

    var periodPrograms = <?= json_encode($periodProgramMap, JSON_UNESCAPED_UNICODE) ?>;
    var initialProdi1 = <?= (int) $selectedProdi1 ?>;
    var initialProdi2 = <?= (int) $selectedProdi2 ?>;

    var periodSelect = document.getElementById('admission_period_id');
    var prodi1Select = document.getElementById('prodi_1');
    var prodi2Select = document.getElementById('prodi_2');
    var prodi1Info   = document.getElementById('prodi_1_info');
    var prodi2Info   = document.getElementById('prodi_2_info');

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function updateInfoText(selectEl, infoEl) {
        if (!periodSelect || !selectEl || !infoEl) return;
        var pid = periodSelect.value;
        var spid = selectEl.value;
        var cfgMap = periodPrograms[pid];

        if (!pid || !spid || spid === '0' || !cfgMap || !cfgMap[spid]) {
            infoEl.textContent = '';
            return;
        }
        var cfg = cfgMap[spid];
        var sisaText = cfg.quota === null
            ? 'Kuota tidak dibatasi'
            : 'Sisa kuota: ' + Math.max(0, cfg.quota - cfg.approved_count) + ' dari ' + cfg.quota + ' kursi';
        infoEl.textContent = sisaText + ' • Biaya pendaftaran: ' + formatRupiah(cfg.fee);
    }

    function rebuildProdiOptions(keepInitial) {
        if (!periodSelect || !prodi1Select || !prodi2Select) return;

        var pid = periodSelect.value;
        var cur1 = keepInitial ? String(initialProdi1) : prodi1Select.value;
        var cur2 = keepInitial ? String(initialProdi2) : prodi2Select.value;

        var cfgMap = pid ? periodPrograms[pid] : null;
        var hasCustomConfig = cfgMap && Object.keys(cfgMap).length > 0;

        var available = [];
        allPrograms.forEach(function (sp) {
            if (!pid) {
                available.push({ id: sp.id, label: sp.label, full: false });
                return;
            }
            if (!hasCustomConfig) {
                available.push({ id: sp.id, label: sp.label, full: false });
                return;
            }
            var cfg = cfgMap[String(sp.id)];
            if (cfg && Number(cfg.is_open) === 1) {
                var isFull = cfg.quota !== null && Number(cfg.approved_count) >= Number(cfg.quota);
                var suffix = isFull ? ' (KUOTA PENUH)' : '';
                available.push({ id: sp.id, label: sp.label + suffix, full: isFull });
            }
        });

        prodi1Select.innerHTML = '<option value="">-- Pilih Program Studi 1 --</option>';
        prodi2Select.innerHTML = '<option value="0">-- Tidak Memilih Pilihan 2 --</option>';

        available.forEach(function (item) {
            var opt1 = document.createElement('option');
            opt1.value = String(item.id);
            opt1.textContent = item.label;
            if (item.full && String(item.id) !== cur1) opt1.disabled = true;
            if (String(item.id) === cur1) opt1.selected = true;
            prodi1Select.appendChild(opt1);

            var opt2 = document.createElement('option');
            opt2.value = String(item.id);
            opt2.textContent = item.label;
            if (item.full && String(item.id) !== cur2) opt2.disabled = true;
            if (String(item.id) === cur2) opt2.selected = true;
            prodi2Select.appendChild(opt2);
        });

        updateInfoText(prodi1Select, prodi1Info);
        updateInfoText(prodi2Select, prodi2Info);
    }

    if (periodSelect) {
        periodSelect.addEventListener('change', function () {
            rebuildProdiOptions(false);
        });
    }
    if (prodi1Select) {
        prodi1Select.addEventListener('change', function () {
            updateInfoText(prodi1Select, prodi1Info);
        });
    }
    if (prodi2Select) {
        prodi2Select.addEventListener('change', function () {
            updateInfoText(prodi2Select, prodi2Info);
        });
    }

    rebuildProdiOptions(true);
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer_admin.php'; ?>
=======
if (isset($_GET['created'])) {
    $success = 'Pengajuan pendaftaran berhasil dibuat sebagai draft.';
    
    // Muat ulang daftar pengajuan setelah berhasil
    $stmt = $pdo->prepare("
        SELECT ap.*, p.period_name, p.academic_year, p.semester, rp.path_name
        FROM applications ap
        JOIN admission_periods p ON p.id = ap.admission_period_id
        JOIN registration_paths rp ON rp.id = ap.registration_path_id
        WHERE ap.applicant_id = :id
        ORDER BY ap.created_at DESC
    ");
    $stmt->execute(['id' => $applicantId]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $applicationChoices = [];
    if ($applications) {
        $ids = array_map('intval', array_column($applications, 'id'));
        $marks = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("
            SELECT ac.application_id, ac.choice_priority, sp.program_name, f.faculty_name
            FROM application_choices ac
            JOIN study_programs sp ON sp.id = ac.study_program_id
            JOIN faculties f ON f.id = sp.faculty_id
            WHERE ac.application_id IN ($marks)
            ORDER BY ac.choice_priority
        ");
        $stmt->execute($ids);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $choice) {
            $applicationChoices[$choice['application_id']][] = $choice;
        }
    }
}

$currentUser = ['full_name' => $applicant['full_name']];
$pageTitle = 'Pendaftaran PMB';
$activeMenu = 'pendaftaran';

include __DIR__ . '/../components/mahasiswa-layout-start.php';
?>

<style>
.reg-wrap {
    max-width: 1050px;
    margin: auto
}

.reg-intro {
    margin-bottom: 24px
}

.reg-intro h1 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 24px;
    font-weight: 800
}

.reg-intro p {
    margin: 0;
    color: #718096;
    font-size: 13px;
    line-height: 1.7
}

.reg-alert {
    padding: 14px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 12px;
    line-height: 1.7
}

.reg-alert.success {
    background: #ecfdf5;
    color: #047857
}

.reg-alert.error {
    background: #fef2f2;
    color: #b91c1c
}

.reg-alert.info {
    background: #eff6ff;
    color: #1e40af
}

.reg-card {
    padding: 23px;
    margin-bottom: 20px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff
}

.reg-card h2 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 15px;
    font-weight: 800
}

.reg-card>p {
    margin: 0 0 18px;
    color: #718096;
    font-size: 12px;
    line-height: 1.7
}

.reg-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px
}

.reg-field {
    display: flex;
    flex-direction: column;
    gap: 7px
}

.reg-field.full {
    grid-column: 1/-1
}

.reg-field label {
    color: #475569;
    font-size: 12px;
    font-weight: 700
}

.reg-field select {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    border: 1px solid #dce3eb;
    border-radius: 8px;
    background: #fff;
    color: #1e293b;
    font-size: 12px
}

.reg-field select:focus {
    outline: none;
    border-color: #b58a36;
    box-shadow: 0 0 0 3px rgba(181, 138, 54, .12)
}

.reg-hint {
    color: #94a3b8;
    font-size: 10px;
    line-height: 1.6
}

.reg-submit {
    border: 0;
    border-radius: 8px;
    padding: 12px 20px;
    background: #b58a36;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer
}

.reg-submit:hover {
    background: #98712b
}

.reg-existing {
    padding: 18px 0;
    border-top: 1px solid #edf0f4
}

.reg-existing:first-of-type {
    border-top: 0
}

.reg-existing-top {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: center
}

.reg-existing strong {
    color: #1e293b;
    font-size: 13px
}

.reg-number {
    color: #b58a36;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px
}

.reg-meta {
    margin-top: 8px;
    color: #64748b;
    font-size: 11px;
    line-height: 1.8
}

.reg-status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #fef3c7;
    color: #92400e;
    font-size: 10px;
    font-weight: 800
}

.reg-empty {
    text-align: center;
    padding: 35px 20px
}

.reg-empty i {
    margin-bottom: 15px;
    color: #b58a36;
    font-size: 30px
}

.reg-empty h3 {
    margin: 0 0 8px;
    color: #1e293b;
    font-size: 16px
}

.reg-empty p {
    max-width: 560px;
    margin: 0 auto;
    color: #718096;
    font-size: 12px;
    line-height: 1.8
}

.reg-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px
}

@media(max-width:600px) {
    .reg-grid {
        grid-template-columns: 1fr
    }

    .reg-field.full {
        grid-column: auto
    }

    .reg-card {
        padding: 18px
    }

    .reg-existing-top {
        align-items: flex-start;
        flex-direction: column
    }
}


/* Biodata completion card */
.profile-completion {
    background: #fff;
    border: 1px solid #e8e4d9;
    border-radius: 15px;
    padding: 22px 24px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(30, 41, 59, .025);
}

.completion-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 19px;
}

.completion-heading {
    display: flex;
    align-items: center;
    gap: 13px;
}

.completion-icon {
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #fff5dc;
    color: #b58a36;
    border-radius: 12px;
    font-size: 19px;
}

.completion-heading h3 {
    margin: 0 0 5px;
    font-size: 14px;
    font-weight: 800;
    color: #1e293b;
}

.completion-heading p {
    margin: 0;
    color: #94a3b8;
    font-size: 11px;
}

.completion-status {
    padding: 6px 10px;
    border-radius: 20px;
    background: #fff7e6;
    color: #a77922;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.completion-progress-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 9px;
    color: #64748b;
    font-size: 11px;
}

.completion-progress-info strong {
    color: #a77922;
    font-size: 12px;
}

.completion-track {
    width: 100%;
    height: 7px;
    overflow: hidden;
    border-radius: 20px;
    background: #f1f3f5;
    margin-bottom: 17px;
}

.completion-fill {
    height: 100%;
    border-radius: 20px;
    background: #c49a43;
    transition: width .3s ease;
}

.completion-description {
    margin: 0 0 13px;
    color: #718096;
    font-size: 11px;
    line-height: 1.7;
}

.completion-label {
    display: block;
    margin-bottom: 9px;
    color: #475569;
    font-size: 11px;
    font-weight: 800;
}

.completion-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 19px;
}

.completion-tag {
    padding: 6px 10px;
    border: 1px solid #eee7d8;
    border-radius: 7px;
    background: #fdfbf7;
    color: #8b713f;
    font-size: 10px;
}

.completion-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    border-radius: 8px;
    background: #1b3047;
    color: #fff;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    transition: background .2s;
}

.completion-action:hover {
    background: #294765;
    color: #fff;
}

.completion-note {
    margin: 13px 0 0;
    color: #a0aaba;
    font-size: 10px;
}

@media(max-width:600px) {
    .profile-completion {
        padding: 17px;
    }

    .completion-header {
        align-items: flex-start;
    }

    .completion-status {
        font-size: 9px;
    }
}
</style>

<div class="reg-wrap">

    <div class="reg-intro">
        <h1>Pendaftaran Mahasiswa Baru</h1>
        <p>Pilih periode, jalur, dan program studi yang tersedia untuk memulai pengajuan pendaftaran.</p>
    </div>

    <?php if ($success): ?>
    <div class="reg-alert success">
        <i class="fa-solid fa-circle-check"></i>
        <?= reg_e($success) ?>
    </div>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div class="reg-alert error">
        <strong>Periksa kembali:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?= reg_e($error) ?></li><?php endforeach; ?></ul>
        <?php if ($missingFields): ?>
        <a href="biodata.php" style="color:inherit;font-weight:800">Lengkapi biodata sekarang</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>


    <?php if ($missingFields): ?>

    <?php
    $totalFields = count($requiredFields);
    $completedFields = $totalFields - count($missingFields);
    $completionPercentage = $totalFields > 0
        ? (int) round(($completedFields / $totalFields) * 100)
        : 0;
    ?>

    <section class="profile-completion">

        <div class="completion-header">
            <div class="completion-heading">
                <div class="completion-icon">
                    <i class="fa-regular fa-id-card"></i>
                </div>
                <div>
                    <h3>Lengkapi Biodata Anda</h3>
                    <p>Satu langkah lagi menuju pendaftaran</p>
                </div>
            </div>

            <span class="completion-status">
                Belum lengkap
            </span>
        </div>

        <div class="completion-progress-info">
            <span>Kelengkapan biodata</span>
            <strong><?= $completionPercentage ?>%</strong>
        </div>

        <div class="completion-track">
            <div class="completion-fill" style="width: <?= $completionPercentage ?>%"></div>
        </div>

        <p class="completion-description">
            Lengkapi informasi berikut agar kamu dapat melanjutkan
            proses penerimaan mahasiswa baru.
        </p>

        <span class="completion-label">
            Informasi yang perlu dilengkapi
        </span>

        <div class="completion-tags">
            <?php foreach ($missingFields as $field): ?>
            <span class="completion-tag">
                <?= reg_e($field) ?>
            </span>
            <?php endforeach; ?>
        </div>

        <a href="biodata.php" class="completion-action">
            Lengkapi Biodata
            <i class="fa-solid fa-arrow-right"></i>
        </a>

        <p class="completion-note">
            <i class="fa-solid fa-shield-halved"></i>
            Informasi ini digunakan untuk proses administrasi PMB.
        </p>

    </section>

    <?php endif; ?>


    <?php if ($applications): ?>
    <section class="reg-card">
        <h2>Pengajuan Pendaftaran Saya</h2>
        <p>Berikut pengajuan pendaftaran yang sudah tercatat pada akunmu.</p>

        <?php foreach ($applications as $application): ?>
        <div class="reg-existing">
            <div class="reg-existing-top">
                <div>
                    <strong><?= reg_e($application['period_name']) ?></strong>
                    <div class="reg-number"><?= reg_e($application['registration_number']) ?></div>
                </div>
                <span class="reg-status"><?= reg_e(ucwords(str_replace('_', ' ', $application['status']))) ?></span>
            </div>

            <div class="reg-meta">
                Tahun akademik: <?= reg_e($application['academic_year']) ?> ·
                Semester <?= reg_e($application['semester']) ?><br>
                Jalur: <?= reg_e($application['path_name']) ?><br>

                <?php foreach ($applicationChoices[$application['id']] ?? [] as $choice): ?>
                Pilihan <?= (int)$choice['choice_priority'] ?>:
                <?= reg_e($choice['program_name']) ?>
                (<?= reg_e($choice['faculty_name']) ?>)<br>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if (!$periods): ?>
    <section class="reg-card reg-empty">
        <i class="fa-regular fa-calendar-xmark"></i>
        <h3>Periode pendaftaran belum tersedia</h3>
        <p>
            Saat ini belum ada periode PMB yang dibuka.
            Silakan periksa kembali secara berkala atau hubungi
            panitia PMB Universitas Borobudur untuk informasi lebih lanjut.
        </p>
    </section>

    <?php elseif (!$paths): ?>
    <section class="reg-card reg-empty">
        <i class="fa-solid fa-route"></i>
        <h3>Jalur pendaftaran belum tersedia</h3>
        <p>Belum ada jalur pendaftaran yang diaktifkan oleh administrator.</p>
    </section>

    <?php else: ?>

    <?php
        $availableProgramCount = 0;
        foreach ($programsByPeriod as $items) {
            $availableProgramCount += count($items);
        }
        ?>

    <?php if ($availableProgramCount === 0): ?>
    <section class="reg-card reg-empty">
        <i class="fa-solid fa-graduation-cap"></i>
        <h3>Program studi belum dibuka</h3>
        <p>
            Periode PMB tersedia, tetapi belum ada program studi
            yang dihubungkan ke periode tersebut.
            Silakan hubungi administrator PMB.
        </p>
    </section>
    <?php elseif (!$missingFields): ?>

    <form method="POST" action="pendaftaran.php" class="reg-card">
        <h2>Formulir Pengajuan</h2>
        <p>Pastikan pilihan periode, jalur, dan program studi sudah sesuai.</p>

        <input type="hidden" name="csrf_token" value="<?= reg_e($_SESSION['registration_csrf']) ?>">

        <div class="reg-grid">

            <div class="reg-field full">
                <label for="period">Periode PMB *</label>
                <select name="admission_period_id" id="period" required>
                    <option value="">Pilih periode pendaftaran</option>
                    <?php foreach ($periods as $period): ?>
                    <option value="<?= (int)$period['id'] ?>">
                        <?= reg_e($period['period_name']) ?>
                        — <?= reg_e($period['academic_year']) ?>
                        (<?= reg_e($period['semester']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <span class="reg-hint">Tanggal pendaftaran mengikuti periode yang ditetapkan universitas.</span>
            </div>

            <div class="reg-field full">
                <label for="path">Jalur Pendaftaran *</label>
                <select name="registration_path_id" id="path" required>
                    <option value="">Pilih jalur pendaftaran</option>
                    <?php foreach ($paths as $path): ?>
                    <option value="<?= (int)$path['id'] ?>" title="<?= reg_e($path['description']) ?>">
                        <?= reg_e($path['path_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <span class="reg-hint">Pilih jalur yang sesuai dengan latar belakang pendidikanmu.</span>
            </div>

            <div class="reg-field">
                <label for="choice1">Pilihan Program Studi 1 *</label>
                <select name="choice_1" id="choice1" required>
                    <option value="">Pilih program studi</option>
                    <?php foreach ($periods as $period): ?>
                    <?php foreach ($programsByPeriod[$period['id']] ?? [] as $program): ?>
                    <option value="<?= (int)$program['study_program_id'] ?>" data-period="<?= (int)$period['id'] ?>"
                        hidden>
                        <?= reg_e($program['program_name']) ?>
                        — <?= reg_e($program['faculty_name']) ?>
                        (<?= reg_e($program['level_name']) ?>)
                    </option>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="reg-field">
                <label for="choice2">Pilihan Program Studi 2</label>
                <select name="choice_2" id="choice2">
                    <option value="">Tidak memilih pilihan kedua</option>
                    <?php foreach ($periods as $period): ?>
                    <?php foreach ($programsByPeriod[$period['id']] ?? [] as $program): ?>
                    <option value="<?= (int)$program['study_program_id'] ?>" data-period="<?= (int)$period['id'] ?>"
                        hidden>
                        <?= reg_e($program['program_name']) ?>
                        — <?= reg_e($program['faculty_name']) ?>
                        (<?= reg_e($program['level_name']) ?>)
                    </option>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>

        <div class="reg-alert info" style="margin-top:20px;margin-bottom:0">
            <i class="fa-solid fa-circle-info"></i>
            Pengajuan yang dibuat akan berstatus <strong>Draft</strong>.
            Proses pengiriman final dilakukan setelah tahapan dokumen dan persyaratan selesai.
        </div>

        <div class="reg-actions">
            <button type="submit" class="reg-submit">
                <i class="fa-solid fa-file-circle-plus"></i>
                Buat Pengajuan
            </button>
        </div>
    </form>

    <?php endif; ?>
    <?php endif; ?>

</div>

<script>
(function() {
    const periodSelect = document.getElementById('period');
    const choice1 = document.getElementById('choice1');
    const choice2 = document.getElementById('choice2');

    if (!periodSelect || !choice1 || !choice2) return;

    function filterPrograms() {
        const periodId = periodSelect.value;

        [choice1, choice2].forEach(function(select) {
            Array.from(select.options).forEach(function(option, index) {
                if (index === 0) return;

                const visible = periodId !== '' && option.dataset.period === periodId;
                option.hidden = !visible;
                option.disabled = !visible;

                if (!visible && option.selected) {
                    select.value = '';
                }
            });
        });
    }

    periodSelect.addEventListener('change', filterPrograms);

    choice1.addEventListener('change', function() {
        Array.from(choice2.options).forEach(function(option) {
            if (!option.value) return;
            option.disabled = option.hidden || option.value === choice1.value;
        });

        if (choice2.value === choice1.value) {
            choice2.value = '';
        }
    });

    choice2.addEventListener('change', function() {
        if (choice2.value && choice2.value === choice1.value) {
            alert('Pilihan program studi kedua harus berbeda.');
            choice2.value = '';
        }
    });

    filterPrograms();
})();
</script>

<?php include __DIR__ . '/../components/mahasiswa-layout-end.php'; ?>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
