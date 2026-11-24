<?php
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