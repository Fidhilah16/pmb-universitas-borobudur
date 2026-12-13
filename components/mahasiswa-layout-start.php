<?php
$pageTitle = $pageTitle ?? 'Area Pendaftar | Universitas Borobudur';
$activeMenu = $activeMenu ?? 'dashboard';
$currentUser = $currentUser ?? [];

$studentName = $currentUser['full_name'] ?? 'Calon Mahasiswa';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mahasiswa.css">

    <style>
    body.student-body {
        margin: 0;
        background: #f4f6fa;
        font-family: 'Inter', sans-serif;
        color: #1e293b;
    }

    .student-app {
        min-height: 100vh;
    }

    .student-sidebar {
        position: fixed;
        z-index: 1000;
        top: 0;
        bottom: 0;
        left: 0;
        display: flex;
        flex-direction: column;
        width: 260px;
        padding: 24px 16px;
        background: #172d43;
        color: #fff;
        transition: transform .25s ease;
    }

    .student-sidebar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0 10px 27px;
        border-bottom: 1px solid rgba(255, 255, 255, .12);
    }

    .student-brand-icon {
        display: grid;
        width: 43px;
        height: 43px;
        flex: 0 0 43px;
        place-items: center;
        border-radius: 12px;
        background: #d6ae55;
        color: #172d43;
        font-size: 20px;
    }

    .student-sidebar-brand strong {
        display: block;
        font-size: 12px;
        letter-spacing: .5px;
    }

    .student-sidebar-brand small {
        display: block;
        margin-top: 4px;
        color: #cbd5e1;
        font-size: 9px;
        letter-spacing: 2px;
    }

    .student-sidebar-label {
        padding: 27px 12px 12px;
        color: #94a3b8;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 1.3px;
    }

    .student-navigation {
        display: grid;
        gap: 6px;
    }

    .student-nav-link {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 12px 13px;
        border-radius: 9px;
        color: #cbd5e1;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: .2s;
    }

    .student-nav-link i {
        width: 19px;
        text-align: center;
        font-size: 15px;
    }

    .student-nav-link:hover,
    .student-nav-link.active {
        background: rgba(214, 174, 85, .17);
        color: #f5d88f;
    }

    .student-sidebar-bottom {
        display: grid;
        gap: 5px;
        margin-top: auto;
        padding-top: 18px;
        border-top: 1px solid rgba(255, 255, 255, .12);
    }

    .student-logout:hover {
        background: rgba(220, 38, 38, .15);
        color: #fca5a5;
    }

    .student-main-area {
        min-height: 100vh;
        margin-left: 260px;
    }

    .student-topbar {
        position: sticky;
        z-index: 100;
        top: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-height: 70px;
        padding: 12px 30px;
        border-bottom: 1px solid #e5eaf0;
        background: rgba(255, 255, 255, .96);
    }

    .student-topbar-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .student-menu-toggle {
        display: none;
        width: 38px;
        height: 38px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #fff;
        color: #173451;
        cursor: pointer;
    }

    .student-topbar-title {
        font-size: 14px;
        font-weight: 800;
    }

    .student-topbar-subtitle {
        margin-top: 4px;
        color: #94a3b8;
        font-size: 10px;
    }

    .student-topbar-user {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12px;
        font-weight: 700;
    }

    .student-avatar {
        display: grid;
        width: 37px;
        height: 37px;
        place-items: center;
        border-radius: 50%;
        background: #fef3c7;
        color: #92400e;
        font-size: 14px;
    }

    .student-content {
        width: min(1200px, 100%);
        margin: 0 auto;
        padding: 30px;
    }

    .student-page-footer {
        padding: 20px 30px;
        color: #94a3b8;
        font-size: 11px;
        text-align: center;
    }

    .student-overlay {
        display: none;
        position: fixed;
        z-index: 900;
        inset: 0;
        background: rgba(15, 23, 42, .5);
    }

    @media(max-width: 900px) {
        .student-sidebar {
            transform: translateX(-100%);
        }

        .student-sidebar.open {
            transform: translateX(0);
        }

        .student-main-area {
            margin-left: 0;
        }

        .student-menu-toggle {
            display: grid;
            place-items: center;
        }

        .student-overlay.show {
            display: block;
        }

        .student-content {
            padding: 22px 17px;
        }

        .student-topbar {
            padding: 12px 17px;
        }
    }

    @media(max-width: 500px) {
        .student-topbar-user-name {
            display: none;
        }
    }
    </style>
</head>

<body class="student-body">

    <div class="student-app">

        <div class="student-overlay" id="studentOverlay"></div>

        <?php include __DIR__ . '/mahasiswa-sidebar.php'; ?>

        <div class="student-main-area">

            <header class="student-topbar">

                <div class="student-topbar-left">

                    <button type="button" class="student-menu-toggle" id="studentMenuToggle" aria-label="Buka navigasi">
                        <i class="fa-solid fa-bars"></i>
                    </button>

                    <div>
                        <div class="student-topbar-title">
                            <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <div class="student-topbar-subtitle">
                            PORTAL PENERIMAAN MAHASISWA BARU
                        </div>
                    </div>

                </div>

                <div class="student-topbar-user">

                    <div class="student-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <span class="student-topbar-user-name">
                        <?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                </div>

            </header>

            <main class="student-content">