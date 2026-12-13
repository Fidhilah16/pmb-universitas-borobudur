<?php
<<<<<<< HEAD
declare(strict_types=1);

require_once __DIR__ . '/public/index.php';
=======
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Beranda | PMB Universitas Borobudur';
$pageDescription = 'Informasi Penerimaan Mahasiswa Baru Universitas Borobudur.';
$headerTitle = 'Beranda';

// Slider dari database
$stmtSlider = $pdo->query("
    SELECT id, judul, deskripsi, gambar, tombol_teks, tombol_link
    FROM pmb_sliders
    WHERE aktif = 1
    ORDER BY urutan ASC, id DESC
");
$sliders = $stmtSlider->fetchAll();

// Mitra untuk footer
$stmtMitra = $pdo->query("
    SELECT id, nama, domain, logo_url, tautan
    FROM pmb_mitra
    WHERE aktif = 1
    ORDER BY urutan ASC, nama ASC
");
$mitra = $stmtMitra->fetchAll();
?>

<?php include __DIR__ . '/components/head.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<div id="sidebar-overlay" class="sidebar-overlay"></div>

<div class="app-shell">
    <?php include __DIR__ . '/components/header.php'; ?>

    <main class="main-content">

        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="auth-alert auth-alert-success home-auth-notice" role="status">
                <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <!-- WELCOME DI ATAS SLIDER -->
        <section class="home-welcome">
            <span class="section-kicker">UNIVERSITAS BOROBUDUR</span>
            <h2>Selamat Datang di Portal PMB</h2>
            <p>
                Temukan informasi perkuliahan, pilihan program studi,
                dan panduan penerimaan mahasiswa baru Universitas Borobudur.
            </p>
        </section>

        <!-- HERO SLIDER -->
        <section class="hero-section">
            <?php if (!empty($sliders)): ?>
            <div class="hero-slider" id="hero-slider">

                <?php foreach ($sliders as $index => $slide): ?>
                <article class="hero-slide <?= $index === 0 ? 'active' : '' ?>"
                    style="background-image: url('<?= htmlspecialchars($slide['gambar'], ENT_QUOTES, 'UTF-8') ?>')"
                    aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                    <div class="hero-shade"></div>

                    <div class="hero-content">
                        <span class="hero-kicker">
                            PENERIMAAN MAHASISWA BARU
                        </span>

                        <h2>
                            <?= htmlspecialchars($slide['judul']) ?>
                        </h2>

                        <p>
                            <?= htmlspecialchars($slide['deskripsi'] ?? '') ?>
                        </p>

                        <a href="<?= htmlspecialchars($slide['tombol_link'], ENT_QUOTES, 'UTF-8') ?>"
                            class="hero-button">
                            <?= htmlspecialchars($slide['tombol_teks']) ?>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>

                <?php if (count($sliders) > 1): ?>
                <button type="button" class="slider-control slider-prev" aria-label="Slide sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <button type="button" class="slider-control slider-next" aria-label="Slide berikutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

                <div class="slider-dots">
                    <?php foreach ($sliders as $index => $slide): ?>
                    <button type="button" class="slider-dot <?= $index === 0 ? 'active' : '' ?>"
                        data-slide="<?= $index ?>" aria-label="Buka slide <?= $index + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div>
            <?php else: ?>
            <div class="hero-empty">
                <i class="fa-regular fa-images"></i>
                <h2>Informasi Penerimaan Mahasiswa Baru</h2>
                <p>Konten banner belum tersedia.</p>
            </div>
            <?php endif; ?>
        </section>

        <!-- JELAJAHI PORTAL -->
        <section class="home-explore">
            <div class="section-heading">
                <div>
                    <span class="section-kicker">JELAJAHI LEBIH LANJUT</span>
                    <h2>Kenali Universitas Borobudur</h2>
                    <p>
                        Temukan informasi yang kamu butuhkan sebelum
                        memulai perjalanan akademikmu.
                    </p>
                </div>
            </div>

            <div class="explore-grid">

                <a href="pages/tentang.php" class="explore-card">
                    <div class="explore-icon icon-blue">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div class="explore-text">
                        <h3>Tentang Kampus</h3>
                        <p>
                            Kenali profil dan informasi Universitas Borobudur.
                        </p>
                        <span>Jelajahi kampus <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                </a>

                <a href="pages/fakultas.php" class="explore-card">
                    <div class="explore-icon icon-yellow">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div class="explore-text">
                        <h3>Fakultas & Prodi</h3>
                        <p>
                            Cari tahu pilihan fakultas dan program studi.
                        </p>
                        <span>Lihat program studi <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                </a>

                <a href="pages/informasi.php" class="explore-card">
                    <div class="explore-icon icon-green">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                    <div class="explore-text">
                        <h3>Informasi PMB</h3>
                        <p>
                            Baca informasi dan panduan penerimaan mahasiswa baru.
                        </p>
                        <span>Baca informasi <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                </a>

            </div>
        </section>

        <!-- ALUR PENDAFTARAN -->
        <section class="registration-section">
            <div class="registration-heading">
                <div>
                    <span class="section-kicker">MULAI LANGKAHMU</span>
                    <h2>Alur Pendaftaran</h2>
                    <p>Ikuti tahapan awal untuk memulai pendaftaran mahasiswa baru.</p>
                </div>

                <a href="register.php" class="registration-link">
                    Buat Akun <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="registration-steps">
                <div class="registration-step">
                    <span class="step-number">01</span>
                    <div>
                        <h3>Buat Akun</h3>
                        <p>Daftarkan akun calon mahasiswa.</p>
                    </div>
                </div>

                <div class="registration-step">
                    <span class="step-number">02</span>
                    <div>
                        <h3>Lengkapi Data</h3>
                        <p>Isi informasi pendaftaran dengan benar.</p>
                    </div>
                </div>

                <div class="registration-step">
                    <span class="step-number">03</span>
                    <div>
                        <h3>Ikuti Proses PMB</h3>
                        <p>Periksa informasi dan tahapan berikutnya.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="home-cta">
            <div>
                <span>MASA DEPANMU DIMULAI DI SINI</span>
                <h2>Siap Menjadi Bagian dari Universitas Borobudur?</h2>
                <p>Mulai langkah pertamamu dengan membuat akun pendaftaran.</p>
            </div>

            <a href="register.php">
                Daftar Sekarang <i class="fa-solid fa-arrow-right"></i>
            </a>
        </section>

    </main>

    <?php include __DIR__ . '/components/footer.php'; ?>
</div>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
