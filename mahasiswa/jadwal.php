<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

auth_require_login();

$userId = (int) $_SESSION['user']['id'];

function schedule_e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function schedule_date($date): string {
    if (!$date) return 'Belum ditentukan';

    $timestamp = strtotime($date);

    if (!$timestamp) return 'Belum ditentukan';

    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    return date('j', $timestamp) . ' ' .
        $months[(int)date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
}

// Profil pendaftar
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

// Semua pengajuan milik pendaftar
$stmt = $pdo->prepare("
    SELECT
        ap.id,
        ap.registration_number,
        ap.status,
        ap.application_date,
        ap.submitted_at,
        ap.reviewed_at,
        ap.created_at,
        p.period_name,
        p.academic_year,
        p.semester,
        p.registration_start,
        p.registration_end,
        p.announcement_date,
        rp.path_name
    FROM applications ap
    JOIN admission_periods p
        ON p.id = ap.admission_period_id
    JOIN registration_paths rp
        ON rp.id = ap.registration_path_id
    WHERE ap.applicant_id = :applicant_id
    ORDER BY ap.created_at DESC
");
$stmt->execute(['applicant_id' => $applicantId]);
$applications = $stmt->fetchAll();

// Riwayat status setiap pengajuan
$historyByApplication = [];

if ($applications) {
    $applicationIds = array_map(
        'intval',
        array_column($applications, 'id')
    );

    $marks = implode(',', array_fill(0, count($applicationIds), '?'));

    $stmt = $pdo->prepare("
        SELECT
            application_id,
            old_status,
            new_status,
            notes,
            changed_at
        FROM application_status_history
        WHERE application_id IN ($marks)
        ORDER BY changed_at DESC
    ");

    $stmt->execute($applicationIds);

    foreach ($stmt->fetchAll() as $history) {
        $historyByApplication[$history['application_id']][] = $history;
    }
}

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Telah dikirim',
    'under_review' => 'Sedang ditinjau',
    'revision' => 'Perlu revisi',
    'approved' => 'Diterima',
    'rejected' => 'Tidak diterima'
];

$statusDescriptions = [
    'draft' => 'Pengajuan masih berupa draft dan belum dikirim untuk proses pemeriksaan.',
    'submitted' => 'Pengajuan telah dikirim dan menunggu proses pemeriksaan.',
    'under_review' => 'Pengajuan sedang diperiksa oleh panitia PMB.',
    'revision' => 'Ada hal yang perlu diperbaiki pada pengajuan atau dokumen.',
    'approved' => 'Pengajuan telah dinyatakan diterima.',
    'rejected' => 'Pengajuan telah dinyatakan tidak diterima.'
];

$currentUser = ['full_name' => $applicant['full_name']];
$pageTitle = 'Jadwal dan Status Seleksi';
$activeMenu = 'jadwal';

include __DIR__ . '/../components/mahasiswa-layout-start.php';
?>

<style>
.schedule-wrap {
    max-width: 1050px;
    margin: auto
}

.schedule-intro {
    margin-bottom: 24px
}

.schedule-intro h1 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 24px;
    font-weight: 800
}

.schedule-intro p {
    margin: 0;
    color: #718096;
    font-size: 13px;
    line-height: 1.7
}

.schedule-card {
    padding: 23px;
    margin-bottom: 20px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff
}

.schedule-card h2 {
    margin: 0 0 7px;
    color: #1e293b;
    font-size: 15px;
    font-weight: 800
}

.schedule-card>p {
    margin: 0 0 18px;
    color: #718096;
    font-size: 12px;
    line-height: 1.7
}

.schedule-period {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 20px
}

.schedule-period h3 {
    margin: 0 0 6px;
    color: #1e293b;
    font-size: 15px;
    font-weight: 800
}

.schedule-period p {
    margin: 0;
    color: #94a3b8;
    font-size: 11px
}

.schedule-status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    background: #fff7e6;
    color: #a77922;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap
}

.schedule-status.approved {
    background: #ecfdf5;
    color: #047857
}

.schedule-status.rejected {
    background: #fef2f2;
    color: #b91c1c
}

.schedule-status.under_review,
.schedule-status.submitted {
    background: #eff6ff;
    color: #1d4ed8
}

.schedule-status.revision {
    background: #fff7ed;
    color: #c2410c
}

.schedule-status.draft {
    background: #f1f5f9;
    color: #64748b
}

.schedule-info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px
}

.schedule-info-item {
    padding: 14px;
    border-radius: 10px;
    background: #f8fafc
}

.schedule-info-item small {
    display: block;
    margin-bottom: 7px;
    color: #94a3b8;
    font-size: 10px
}

.schedule-info-item strong {
    display: block;
    color: #334155;
    font-size: 12px
}

.schedule-timeline {
    position: relative;
    display: grid;
    gap: 0;
    margin-top: 18px
}

.schedule-event {
    position: relative;
    display: grid;
    grid-template-columns: 25px 1fr;
    gap: 12px;
    padding-bottom: 22px
}

.schedule-event:last-child {
    padding-bottom: 0
}

.schedule-event:not(:last-child):before {
    content: "";
    position: absolute;
    left: 10px;
    top: 21px;
    bottom: 0;
    width: 2px;
    background: #e8edf2
}

.schedule-dot {
    position: relative;
    z-index: 1;
    width: 21px;
    height: 21px;
    display: grid;
    place-items: center;
    border: 1px solid #e7d9b8;
    border-radius: 50%;
    background: #fffaf0;
    color: #b58a36;
    font-size: 9px
}

.schedule-event strong {
    display: block;
    margin: 2px 0 5px;
    color: #334155;
    font-size: 12px
}

.schedule-event small {
    display: block;
    margin-bottom: 5px;
    color: #a77922;
    font-size: 10px;
    font-weight: 700
}

.schedule-event p {
    margin: 0;
    color: #718096;
    font-size: 11px;
    line-height: 1.7
}

.schedule-note {
    display: flex;
    gap: 11px;
    padding: 15px 16px;
    border-radius: 10px;
    background: #f0f5fa;
    color: #52677d;
    font-size: 11px;
    line-height: 1.8
}

.schedule-note i {
    margin-top: 3px;
    color: #b58a36
}

.schedule-empty {
    text-align: center;
    padding: 40px 20px
}

.schedule-empty i {
    display: block;
    margin-bottom: 15px;
    color: #c49a43;
    font-size: 30px
}

.schedule-empty h3 {
    margin: 0 0 8px;
    color: #1e293b;
    font-size: 16px
}

.schedule-empty p {
    max-width: 550px;
    margin: 0 auto;
    color: #718096;
    font-size: 12px;
    line-height: 1.8
}

.schedule-link {
    display: inline-block;
    margin-top: 14px;
    color: #a77922;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800
}

.schedule-history {
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px solid #edf0f4
}

.schedule-history h3 {
    margin: 0 0 15px;
    color: #334155;
    font-size: 12px;
    font-weight: 800
}

.schedule-history-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 11px 0;
    border-bottom: 1px solid #f1f3f5
}

.schedule-history-row:last-child {
    border-bottom: 0
}

.schedule-history-row strong {
    color: #475569;
    font-size: 11px
}

.schedule-history-row small {
    color: #94a3b8;
    font-size: 10px;
    text-align: right
}

@media(max-width:650px) {
    .schedule-card {
        padding: 18px
    }

    .schedule-info-grid {
        grid-template-columns: 1fr
    }

    .schedule-period {
        flex-direction: column
    }

    .schedule-history-row {
        flex-direction: column;
        gap: 5px
    }

    .schedule-history-row small {
        text-align: left
    }
}
</style>

<div class="schedule-wrap">

    <div class="schedule-intro">
        <h1>Jadwal dan Status Seleksi</h1>
        <p>Pantau informasi periode PMB, tanggal penting, serta perkembangan pengajuan pendaftaranmu.</p>
    </div>

    <?php if (!$applications): ?>

    <section class="schedule-card schedule-empty">
        <i class="fa-regular fa-calendar-days"></i>
        <h3>Belum ada jadwal untuk ditampilkan</h3>
        <p>
            Kamu belum memiliki pengajuan pendaftaran.
            Setelah membuat pengajuan, informasi periode dan perkembangan
            status pendaftaran akan muncul di halaman ini.
        </p>
        <a href="pendaftaran.php" class="schedule-link">
            Mulai pendaftaran →
        </a>
    </section>

    <?php else: ?>

    <?php foreach ($applications as $application):
            $status = $application['status'];
            $label = $statusLabels[$status] ?? ucfirst($status);
            $description = $statusDescriptions[$status] ?? 'Status pengajuan sedang diperbarui.';
            $history = $historyByApplication[$application['id']] ?? [];
        ?>

    <section class="schedule-card">

        <div class="schedule-period">
            <div>
                <h3><?= schedule_e($application['period_name']) ?></h3>
                <p>
                    <?= schedule_e($application['registration_number']) ?>
                    · <?= schedule_e($application['path_name']) ?>
                </p>
            </div>

            <span class="schedule-status <?= schedule_e($status) ?>">
                <?= schedule_e($label) ?>
            </span>
        </div>

        <div class="schedule-info-grid">

            <div class="schedule-info-item">
                <small>Tahun Akademik</small>
                <strong><?= schedule_e($application['academic_year']) ?></strong>
            </div>

            <div class="schedule-info-item">
                <small>Semester</small>
                <strong><?= schedule_e($application['semester']) ?></strong>
            </div>

            <div class="schedule-info-item">
                <small>Tanggal Pengajuan</small>
                <strong><?= schedule_date($application['application_date']) ?></strong>
            </div>

        </div>

        <div class="schedule-timeline">

            <div class="schedule-event">
                <div class="schedule-dot">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div>
                    <strong>Pembukaan pendaftaran</strong>
                    <small><?= schedule_date($application['registration_start']) ?></small>
                    <p>Tanggal mulai periode pendaftaran yang ditetapkan universitas.</p>
                </div>
            </div>

            <div class="schedule-event">
                <div class="schedule-dot">
                    <i class="fa-solid fa-calendar-xmark"></i>
                </div>
                <div>
                    <strong>Penutupan pendaftaran</strong>
                    <small><?= schedule_date($application['registration_end']) ?></small>
                    <p>Batas akhir periode pendaftaran pada periode ini.</p>
                </div>
            </div>

            <div class="schedule-event">
                <div class="schedule-dot">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <strong>Pengumuman penerimaan</strong>
                    <small><?= schedule_date($application['announcement_date']) ?></small>
                    <p>Tanggal pengumuman yang tercatat pada data periode PMB.</p>
                </div>
            </div>

            <?php if ($application['submitted_at']): ?>
            <div class="schedule-event">
                <div class="schedule-dot">
                    <i class="fa-solid fa-paper-plane"></i>
                </div>
                <div>
                    <strong>Pengajuan dikirim</strong>
                    <small><?= schedule_date($application['submitted_at']) ?></small>
                    <p>Pengajuan telah dikirim oleh calon mahasiswa.</p>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($application['reviewed_at']): ?>
            <div class="schedule-event">
                <div class="schedule-dot">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <div>
                    <strong>Pengajuan ditinjau</strong>
                    <small><?= schedule_date($application['reviewed_at']) ?></small>
                    <p>Pengajuan telah melalui proses peninjauan.</p>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <div class="schedule-note" style="margin-top:20px">
            <i class="fa-solid fa-circle-info"></i>
            <div><?= schedule_e($description) ?></div>
        </div>

        <?php if ($history): ?>
        <div class="schedule-history">
            <h3>Riwayat Status Pengajuan</h3>

            <?php foreach ($history as $item):
                            $historyLabel = $statusLabels[$item['new_status']]
                                ?? ucfirst($item['new_status']);
                        ?>
            <div class="schedule-history-row">
                <div>
                    <strong><?= schedule_e($historyLabel) ?></strong>

                    <?php if ($item['notes']): ?>
                    <div style="margin-top:5px;color:#718096;font-size:10px;line-height:1.6">
                        <?= schedule_e($item['notes']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <small><?= schedule_date($item['changed_at']) ?></small>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </section>

    <?php endforeach; ?>

    <?php endif; ?>

    <div class="schedule-note">
        <i class="fa-solid fa-circle-info"></i>
        <div>
            <strong>Informasi jadwal seleksi</strong><br>
            Jadwal tes, wawancara, atau kegiatan seleksi lainnya belum ditampilkan
            karena database saat ini belum memiliki tabel khusus untuk menyimpan
            jadwal tersebut. Informasi akan ditampilkan setelah fitur pengelolaan
            jadwal tersedia dan data resmi dimasukkan oleh administrator.
        </div>
    </div>

</div>

<?php include __DIR__ . '/../components/mahasiswa-layout-end.php'; ?>