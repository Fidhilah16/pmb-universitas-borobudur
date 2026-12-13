<?php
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
            }
        }
    }
}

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