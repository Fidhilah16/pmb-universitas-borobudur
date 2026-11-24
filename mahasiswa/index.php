<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

auth_require_login();

// Mengambil data akun dan profil pendaftar
$stmt = $pdo->prepare("
    SELECT
        u.id AS user_id,
        u.full_name,
        u.email,
        u.phone,
        u.is_active,
        a.id AS applicant_id,
        a.registration_number
    FROM users u
    LEFT JOIN applicants a ON a.user_id = u.id
    WHERE u.id = :id
    LIMIT 1
");

$stmt->execute([
    'id' => $_SESSION['user']['id']
]);

$currentUser = $stmt->fetch();

if (!$currentUser) {
    $_SESSION = [];
    session_regenerate_id(true);

    header('Location: ../login.php');
    exit;
}

// Helper untuk mengamankan output HTML
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$studentName = trim($currentUser['full_name'] ?? '');
$firstName = explode(' ', $studentName)[0] ?? 'Pendaftar';

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

include __DIR__ . '/../components/mahasiswa-layout-start.php';
?>

<style>
/* =========================
   DASHBOARD
========================= */

.dashboard-page {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

/* Welcome */

.dashboard-welcome {
    position: relative;
    overflow: hidden;
    padding: 30px 32px;
    border-radius: 16px;
    background: linear-gradient(115deg, #173451, #254e70);
    color: #fff;
}

.dashboard-welcome::after {
    content: "\f19d";
    position: absolute;
    right: 35px;
    bottom: -35px;
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
    font-size: 145px;
    color: rgba(255, 255, 255, .06);
    pointer-events: none;
}

.dashboard-eyebrow {
    display: inline-block;
    margin-bottom: 12px;
    color: #f3d58e;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
}

.dashboard-welcome h1 {
    position: relative;
    z-index: 1;
    margin: 0 0 10px;
    color: #fff;
    font-size: clamp(24px, 3vw, 32px);
    font-weight: 800;
}

.dashboard-welcome p {
    position: relative;
    z-index: 1;
    max-width: 570px;
    margin: 0;
    color: #dbe6ef;
    font-size: 13px;
    line-height: 1.8;
}

/* Section */

.dashboard-section {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.dashboard-section-heading h2 {
    margin: 0;
    color: #1e293b;
    font-size: 17px;
    font-weight: 800;
}

.dashboard-section-heading p {
    margin: 5px 0 0;
    color: #718096;
    font-size: 12px;
    line-height: 1.7;
}

/* Main action */

.dashboard-next {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 23px 25px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff;
}

.dashboard-next-content {
    display: flex;
    align-items: center;
    gap: 17px;
}

.dashboard-next-icon {
    display: grid;
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    place-items: center;
    border-radius: 12px;
    background: #fbf4e5;
    color: #b58a36;
    font-size: 20px;
}

.dashboard-next-text small {
    display: block;
    margin-bottom: 5px;
    color: #b58a36;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .8px;
    text-transform: uppercase;
}

.dashboard-next-text strong {
    display: block;
    color: #1e293b;
    font-size: 14px;
}

.dashboard-next-text p {
    margin: 5px 0 0;
    color: #718096;
    font-size: 12px;
    line-height: 1.6;
}

.dashboard-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    flex-shrink: 0;
    padding: 11px 17px;
    border-radius: 8px;
    background: #b58a36;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s;
}

.dashboard-button:hover {
    background: #98712b;
    color: #fff;
    transform: translateY(-1px);
}

/* Registration flow */

.dashboard-flow {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0;
    padding: 22px 20px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff;
}

.dashboard-flow-item {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 9px;
    text-align: center;
}

.dashboard-flow-item:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 17px;
    left: calc(50% + 22px);
    width: calc(100% - 44px);
    height: 2px;
    background: #e8edf2;
}

.dashboard-flow-number {
    position: relative;
    z-index: 1;
    display: grid;
    width: 35px;
    height: 35px;
    place-items: center;
    border: 1px solid #e5eaf0;
    border-radius: 50%;
    background: #f8fafc;
    color: #718096;
    font-size: 12px;
    font-weight: 800;
}

.dashboard-flow-item:first-child .dashboard-flow-number {
    border-color: #b58a36;
    background: #fbf4e5;
    color: #98712b;
}

.dashboard-flow-item strong {
    color: #334155;
    font-size: 11px;
    font-weight: 700;
}

.dashboard-flow-item small {
    color: #94a3b8;
    font-size: 10px;
}

/* Account summary */

.dashboard-account {
    padding: 21px 23px;
    border: 1px solid #e5eaf0;
    border-radius: 14px;
    background: #fff;
}

.dashboard-account-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 17px;
}

.dashboard-account-heading h2 {
    margin: 0;
    color: #1e293b;
    font-size: 14px;
    font-weight: 800;
}

.dashboard-account-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: <?=(int) $currentUser['is_active']===1 ? '#047857': '#b45309'?>;
    font-size: 11px;
    font-weight: 700;
}

.dashboard-account-status i {
    font-size: 8px;
}

.dashboard-account-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.dashboard-account-item small {
    display: block;
    margin-bottom: 7px;
    color: #94a3b8;
    font-size: 10px;
}

.dashboard-account-item strong {
    display: block;
    overflow-wrap: anywhere;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
}

/* Note */

.dashboard-note {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 14px 16px;
    border-radius: 9px;
    background: #f0f5fa;
    color: #52677d;
    font-size: 11px;
    line-height: 1.8;
}

.dashboard-note i {
    margin-top: 3px;
    color: #b58a36;
}

/* Responsive */

@media(max-width: 750px) {
    .dashboard-account-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .dashboard-flow {
        grid-template-columns: 1fr;
        gap: 17px;
    }

    .dashboard-flow-item {
        flex-direction: row;
        text-align: left;
    }

    .dashboard-flow-item:not(:last-child)::after {
        top: 35px;
        left: 17px;
        width: 2px;
        height: 17px;
    }
}

@media(max-width: 520px) {
    .dashboard-welcome {
        padding: 25px 21px;
    }

    .dashboard-next {
        align-items: flex-start;
        flex-direction: column;
        padding: 19px;
    }

    .dashboard-button {
        width: 100%;
    }

    .dashboard-account-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }
}
</style>

<div class="dashboard-page">

    <!-- WELCOME -->
    <section class="dashboard-welcome">

        <span class="dashboard-eyebrow">
            PORTAL PENERIMAAN MAHASISWA BARU
        </span>

        <h1>
            Selamat datang, <?= e($firstName) ?>!
        </h1>

        <p>
            Selamat datang di portal PMB Universitas Borobudur.
            Mari lengkapi data diri dan persiapkan langkahmu
            untuk menjadi bagian dari Universitas Borobudur.
        </p>

    </section>


    <!-- LANGKAH SELANJUTNYA -->
    <section class="dashboard-section">

        <div class="dashboard-section-heading">
            <h2>Mulai perjalanan pendaftaranmu</h2>
            <p>
                Lengkapi informasi berikut sebagai langkah awal
                proses penerimaan mahasiswa baru.
            </p>
        </div>

        <div class="dashboard-next">

            <div class="dashboard-next-content">

                <div class="dashboard-next-icon">
                    <i class="fa-regular fa-id-card"></i>
                </div>

                <div class="dashboard-next-text">

                    <small>Langkah awal</small>

                    <strong>Lengkapi biodata calon mahasiswa</strong>

                    <p>
                        Isi identitas, informasi pribadi, dan data
                        pendukung yang diperlukan.
                    </p>

                </div>

            </div>

            <a href="biodata.php" class="dashboard-button">
                Lengkapi Biodata
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </section>


    <!-- ALUR PMB -->
    <section class="dashboard-section">

        <div class="dashboard-section-heading">
            <h2>Alur penerimaan mahasiswa baru</h2>
            <p>
                Gambaran umum tahapan yang perlu dipersiapkan
                oleh calon mahasiswa.
            </p>
        </div>

        <div class="dashboard-flow">

            <div class="dashboard-flow-item">
                <div class="dashboard-flow-number">1</div>
                <div>
                    <strong>Buat Akun</strong>
                    <small>Akun pendaftar</small>
                </div>
            </div>

            <div class="dashboard-flow-item">
                <div class="dashboard-flow-number">2</div>
                <div>
                    <strong>Biodata</strong>
                    <small>Data diri</small>
                </div>
            </div>

            <div class="dashboard-flow-item">
                <div class="dashboard-flow-number">3</div>
                <div>
                    <strong>Pendaftaran</strong>
                    <small>Pilihan program</small>
                </div>
            </div>

            <div class="dashboard-flow-item">
                <div class="dashboard-flow-number">4</div>
                <div>
                    <strong>Dokumen</strong>
                    <small>Berkas persyaratan</small>
                </div>
            </div>

            <div class="dashboard-flow-item">
                <div class="dashboard-flow-number">5</div>
                <div>
                    <strong>Seleksi</strong>
                    <small>Proses penerimaan</small>
                </div>
            </div>

        </div>

    </section>


    <!-- INFORMASI AKUN -->
    <section class="dashboard-section">

        <div class="dashboard-account">

            <div class="dashboard-account-heading">

                <h2>Informasi Akun</h2>

                <span class="dashboard-account-status">
                    <i class="fa-solid fa-circle"></i>

                    <?= (int) $currentUser['is_active'] === 1
                        ? 'Akun Aktif'
                        : 'Akun Tidak Aktif' ?>
                </span>

            </div>

            <div class="dashboard-account-grid">

                <div class="dashboard-account-item">
                    <small>Nama Lengkap</small>
                    <strong><?= e($currentUser['full_name']) ?></strong>
                </div>

                <div class="dashboard-account-item">
                    <small>Email</small>
                    <strong><?= e($currentUser['email']) ?></strong>
                </div>

                <div class="dashboard-account-item">
                    <small>Nomor Telepon</small>
                    <strong>
                        <?= e($currentUser['phone'] ?: 'Belum diisi') ?>
                    </strong>
                </div>

                <div class="dashboard-account-item">
                    <small>Nomor Pendaftaran</small>
                    <strong>
                        <?= e($currentUser['registration_number'] ?: 'Belum diterbitkan') ?>
                    </strong>
                </div>

            </div>

        </div>

    </section>


    <!-- CATATAN -->
    <div class="dashboard-note">
        <i class="fa-solid fa-circle-info"></i>

        <div>
            Informasi status kelengkapan biodata, dokumen,
            jadwal, dan hasil seleksi akan ditampilkan setelah
            masing-masing modul terhubung dengan proses pendaftaran.
        </div>
    </div>

</div>

<?php include __DIR__ . '/../components/mahasiswa-layout-end.php'; ?>