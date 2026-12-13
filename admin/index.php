<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

auth_require_admin();

$pageTitle = 'Dashboard Admin';
$activeMenu = 'dashboard';

$totalUsers = (int) $pdo->query("
    SELECT COUNT(*) FROM users
")->fetchColumn();

$totalApplicants = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE r.role_name = 'applicant'
")->fetchColumn();

$totalAdmins = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE r.role_name = 'admin'
")->fetchColumn();

$adminName = $_SESSION['user']['full_name'] ?? 'Akmal';
$baseUrl = auth_project_base();
?>


<?php
// Jumlah dokumen yang menunggu verifikasi
$pendingDocuments = (int) $pdo->query("
    SELECT COUNT(*)
    FROM application_documents
    WHERE verification_status = 'pending'
")->fetchColumn();

// Jumlah pengajuan yang sedang ditinjau
$underReview = (int) $pdo->query("
    SELECT COUNT(*)
    FROM applications
    WHERE status IN ('submitted', 'under_review')
")->fetchColumn();

// Lima pendaftar terbaru
$stmt = $pdo->query("
    SELECT
        ap.id,
        ap.registration_number,
        ap.status,
        ap.created_at,
        a.full_name,
        p.period_name
    FROM applications ap
    INNER JOIN applicants a ON a.id = ap.applicant_id
    LEFT JOIN admission_periods p
        ON p.id = ap.admission_period_id
    ORDER BY ap.created_at DESC
    LIMIT 5
");

$recentApplicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dashboardStatusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Diajukan',
    'under_review' => 'Sedang Ditinjau',
    'revision' => 'Perlu Revisi',
    'approved' => 'Diterima',
    'rejected' => 'Ditolak'
];
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= auth_escape($pageTitle) ?> | PMB UNBOR</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        background: #f5f6fa;
        color: #1e1b2e;
    }

    .admin-sidebar {
        width: 270px;
        height: 100vh;
        position: fixed;
        inset: 0 auto 0 0;
        background: #211638;
        color: #fff;
        display: flex;
        flex-direction: column;
        padding: 25px 18px 18px;
        z-index: 50;
        overflow-y: auto;
    }

    .admin-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 3px 8px 25px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
    }

    .admin-brand-mark {
        width: 43px;
        height: 43px;
        border-radius: 13px;
        background: #7c3aed;
        display: grid;
        place-items: center;
        font-weight: 800;
        font-size: 15px;
    }

    .admin-brand-name {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .5px;
    }

    .admin-brand-subtitle {
        font-size: 9px;
        color: #b8a9d1;
        margin-top: 4px;
        letter-spacing: 1.2px;
    }

    .admin-profile {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 19px 9px;
        margin-bottom: 17px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
    }

    .admin-avatar {
        width: 39px;
        height: 39px;
        flex-shrink: 0;
        display: grid;
        place-items: center;
        border-radius: 12px;
        background: #ede9fe;
        color: #6d28d9;
        font-size: 17px;
        font-weight: 800;
    }

    .admin-profile-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }

    .admin-profile-info strong {
        font-size: 13px;
    }

    .admin-profile-info span {
        color: #c4b5d9;
        font-size: 11px;
    }

    .admin-online-dot {
        width: 8px;
        height: 8px;
        background: #4ade80;
        border-radius: 50%;
        margin-left: auto;
    }

    .admin-nav-label {
        color: #a99abb;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.3px;
        padding: 0 11px 12px;
    }

    .admin-nav {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .admin-nav-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 13px;
        color: #d5cce2;
        font-size: 13px;
        text-decoration: none;
        border-radius: 10px;
        transition: .2s;
    }

    .admin-nav-link:hover {
        background: rgba(255, 255, 255, .08);
        color: white;
    }

    .admin-nav-link.active {
        color: white;
        background: #6d28d9;
        box-shadow: 0 5px 16px rgba(109, 40, 217, .25);
    }

    .admin-nav-icon {
        width: 20px;
        text-align: center;
        font-size: 18px;
    }

    .admin-nav-indicator {
        width: 6px;
        height: 6px;
        background: white;
        border-radius: 50%;
        margin-left: auto;
    }

    .admin-sidebar-bottom {
        margin-top: auto;
        padding-top: 20px;
    }

    .admin-bottom-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 13px;
        color: #d5cce2;
        text-decoration: none;
        font-size: 12px;
        border-radius: 9px;
    }

    .admin-bottom-link:hover {
        background: rgba(255, 255, 255, .08);
        color: white;
    }

    .admin-bottom-link.logout {
        color: #fca5a5;
    }

    .admin-sidebar-footer {
        border-top: 1px solid rgba(255, 255, 255, .1);
        margin-top: 15px;
        padding: 17px 10px 3px;
        color: #c4b5d9;
        font-size: 10px;
        line-height: 1.8;
    }

    .admin-sidebar-footer span {
        color: #8f7ca9;
    }

    .admin-main {
        margin-left: 270px;
        min-height: 100vh;
    }

    .admin-topbar {
        height: 75px;
        background: white;
        border-bottom: 1px solid #e9e5ef;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 35px;
    }

    .admin-topbar-title {
        font-weight: 700;
        font-size: 15px;
    }

    .admin-topbar-subtitle {
        color: #888398;
        font-size: 11px;
        margin-top: 3px;
    }

    .admin-content {
        padding: 34px 35px;
        max-width: 1500px;
        margin: auto;
    }

    .admin-welcome {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        margin-bottom: 27px;
    }

    .admin-eyebrow {
        color: #7c3aed;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .admin-welcome h1 {
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -.7px;
        margin: 0;
    }

    .admin-welcome p {
        color: #777286;
        font-size: 13px;
        margin-top: 8px;
    }

    .admin-date {
        color: #777286;
        font-size: 12px;
        background: white;
        border: 1px solid #e9e5ef;
        border-radius: 10px;
        padding: 11px 14px;
    }

    .admin-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .admin-stat-card {
        background: white;
        border: 1px solid #ebe8f1;
        border-radius: 15px;
        padding: 22px;
        box-shadow: 0 3px 12px rgba(34, 20, 55, .03);
    }

    .admin-stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #777286;
        font-size: 12px;
    }

    .admin-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: grid;
        place-items: center;
        font-size: 17px;
    }

    .admin-stat-number {
        font-size: 30px;
        font-weight: 800;
        margin-top: 17px;
        letter-spacing: -.8px;
    }

    .admin-stat-note {
        color: #9691a2;
        font-size: 11px;
        margin-top: 4px;
    }

    .admin-panel {
        background: white;
        border: 1px solid #ebe8f1;
        border-radius: 15px;
        padding: 24px;
        margin-top: 22px;
        box-shadow: 0 3px 12px rgba(34, 20, 55, .03);
    }

    .admin-panel h2 {
        font-size: 15px;
        font-weight: 800;
        margin: 0;
    }

    .admin-panel p {
        font-size: 13px;
        color: #777286;
        line-height: 1.8;
        margin-top: 10px;
    }

    .admin-menu-shortcuts {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 13px;
        margin-top: 19px;
    }

    .admin-shortcut {
        display: block;
        padding: 16px;
        border: 1px solid #eeeaf5;
        border-radius: 12px;
        color: #33254c;
        text-decoration: none;
        transition: .2s;
    }

    .admin-shortcut:hover {
        border-color: #a78bfa;
        background: #faf8ff;
        transform: translateY(-2px);
    }

    .admin-shortcut strong {
        display: block;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .admin-shortcut span {
        color: #8b8498;
        font-size: 11px;
    }

    .admin-mobile-toggle {
        display: none;
        border: 0;
        background: #f1ecfa;
        color: #6d28d9;
        border-radius: 9px;
        padding: 8px 11px;
        font-size: 19px;
    }

    @media (max-width: 900px) {
        .admin-sidebar {
            transform: translateX(-100%);
            transition: transform .25s;
        }

        .admin-sidebar.open {
            transform: translateX(0);
        }

        .admin-main {
            margin-left: 0;
        }

        .admin-mobile-toggle {
            display: inline-block;
        }

        .admin-stats {
            grid-template-columns: 1fr;
        }

        .admin-menu-shortcuts {
            grid-template-columns: 1fr 1fr;
        }

        .admin-content {
            padding: 25px 20px;
        }

        .admin-topbar {
            padding: 0 20px;
        }

        .admin-welcome {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (max-width: 480px) {
        .admin-menu-shortcuts {
            grid-template-columns: 1fr;
        }

        .admin-welcome h1 {
            font-size: 23px;
        }
    }
    </style>
</head>

<body>

    <?php include __DIR__ . '/../components/admin-sidebar.php'; ?>

    <div class="admin-main">

        <header class="admin-topbar">
            <div class="flex items-center gap-3">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">
                    ☰
                </button>

                <div>
                    <div class="admin-topbar-title">Dashboard Administrator</div>
                    <div class="admin-topbar-subtitle">
                        Panel Pengelolaan PMB Universitas Borobudur
                    </div>
                </div>
            </div>

            <div class="text-sm font-semibold text-violet-700">
                <?= auth_escape($adminName) ?>
            </div>
        </header>

        <main class="admin-content">

            <section class="admin-welcome">
                <div>
                    <div class="admin-eyebrow">ADMINISTRATION OVERVIEW</div>
                    <h1>Selamat datang, <?= auth_escape($adminName) ?> 👋</h1>
                    <p>
                        Pantau dan kelola seluruh aktivitas Penerimaan Mahasiswa Baru.
                    </p>
                </div>

                <div class="admin-date">
                    <?= date('d M Y') ?>
                </div>
            </section>

            <section class="admin-stats">

                <div class="admin-stat-card">
                    <div class="admin-stat-top">
                        Total Akun
                        <div class="admin-stat-icon" style="background:#f3e8ff;color:#7c3aed">
                            ♧
                        </div>
                    </div>
                    <div class="admin-stat-number">
                        <?= number_format($totalUsers) ?>
                    </div>
                    <div class="admin-stat-note">Seluruh akun yang terdaftar</div>
                </div>

                <div class="admin-stat-card">
                    <div class="admin-stat-top">
                        Akun Mahasiswa / Pendaftar
                        <div class="admin-stat-icon" style="background:#dbeafe;color:#2563eb">
                            ♙
                        </div>
                    </div>
                    <div class="admin-stat-number" style="color:#2563eb">
                        <?= number_format($totalApplicants) ?>
                    </div>
                    <div class="admin-stat-note">Akun dengan role applicant</div>
                </div>

                <div class="admin-stat-card">
                    <div class="admin-stat-top">
                        Akun Administrator
                        <div class="admin-stat-icon" style="background:#dcfce7;color:#15803d">
                            ◈
                        </div>
                    </div>
                    <div class="admin-stat-number" style="color:#15803d">
                        <?= number_format($totalAdmins) ?>
                    </div>
                    <div class="admin-stat-note">Akun pengelola sistem</div>
                </div>

            </section>


            <section class="admin-panel" style="padding:26px">

                <div style="
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:15px;
        flex-wrap:wrap;
        margin-bottom:24px;
    ">
                    <div>
                        <h2 style="font-size:18px;margin:0 0 6px">
                            Ringkasan Aktivitas PMB
                        </h2>
                        <p style="font-size:12px;color:#898397;margin:0">
                            Pantau proses penerimaan mahasiswa baru secara langsung.
                        </p>
                    </div>

                    <span style="
            background:#f3e8ff;
            color:#7c3aed;
            padding:8px 12px;
            border-radius:8px;
            font-size:11px;
            font-weight:700;
        ">
                        ADMIN OVERVIEW
                    </span>
                </div>

                <div style="
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
        gap:16px;
        margin-bottom:28px;
    ">

                    <div style="
            border:1px solid #eee8f5;
            border-radius:13px;
            padding:20px;
            background:#fff;
        ">
                        <div style="font-size:12px;color:#898397">
                            Dokumen Menunggu Verifikasi
                        </div>

                        <div style="
                font-size:30px;
                font-weight:800;
                color:#d97706;
                margin:12px 0 5px;
            ">
                            <?= number_format($pendingDocuments) ?>
                        </div>

                        <div style="font-size:11px;color:#898397">
                            Berkas yang perlu diperiksa
                        </div>

                        <a href="dokumen/" style="
                display:inline-block;
                margin-top:15px;
                color:#7c3aed;
                font-size:11px;
                font-weight:700;
                text-decoration:none;
            ">
                            Periksa dokumen →
                        </a>
                    </div>

                    <div style="
            border:1px solid #eee8f5;
            border-radius:13px;
            padding:20px;
            background:#fff;
        ">
                        <div style="font-size:12px;color:#898397">
                            Pengajuan Aktif
                        </div>

                        <div style="
                font-size:30px;
                font-weight:800;
                color:#2563eb;
                margin:12px 0 5px;
            ">
                            <?= number_format($underReview) ?>
                        </div>

                        <div style="font-size:11px;color:#898397">
                            Diajukan atau sedang ditinjau
                        </div>

                        <a href="pendaftar/" style="
                display:inline-block;
                margin-top:15px;
                color:#7c3aed;
                font-size:11px;
                font-weight:700;
                text-decoration:none;
            ">
                            Lihat pendaftar →
                        </a>
                    </div>

                </div>

                <div style="
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:15px;
    ">
                    <div>
                        <h2 style="margin:0 0 5px;font-size:15px">
                            Pendaftar Terbaru
                        </h2>
                        <p style="margin:0;color:#898397;font-size:11px">
                            Lima pengajuan terakhir yang masuk ke sistem.
                        </p>
                    </div>

                    <a href="pendaftar/" class="admin-btn">
                        Lihat Semua Pendaftar
                    </a>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table" style="min-width:600px">
                        <thead>
                            <tr>
                                <th>Nama Pendaftar</th>
                                <th>Nomor Registrasi</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Tanggal Daftar</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (empty($recentApplicants)): ?>

                            <tr>
                                <td colspan="5">
                                    <div class="admin-empty">
                                        Belum ada pengajuan pendaftaran.
                                    </div>
                                </td>
                            </tr>

                            <?php else: ?>

                            <?php foreach ($recentApplicants as $applicant): ?>

                            <?php
                        $statusValue = $applicant['status'];
                        $statusLabel = $dashboardStatusLabels[$statusValue]
                            ?? ucfirst($statusValue);
                        ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= auth_escape($applicant['full_name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= auth_escape(
                                    $applicant['registration_number'] ?: '-'
                                ) ?>
                                </td>

                                <td>
                                    <?= auth_escape(
                                    $applicant['period_name'] ?: '-'
                                ) ?>
                                </td>

                                <td>
                                    <span class="admin-badge badge-<?= auth_escape($statusValue) ?>">
                                        <?= auth_escape($statusLabel) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $applicant['created_at']
                                    ? date(
                                        'd M Y',
                                        strtotime($applicant['created_at'])
                                    )
                                    : '-' ?>
                                </td>
                            </tr>

                            <?php endforeach; ?>

                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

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