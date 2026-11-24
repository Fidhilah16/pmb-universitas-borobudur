<?php
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Tentang Kampus | Universitas Borobudur';
$pageDescription = 'Profil, sejarah, alamat, dan informasi Universitas Borobudur.';
$headerTitle = 'Tentang Kampus';
$activeMenu = 'tentang';

// Mitra untuk footer
$mitra = [];

$stmtMitra = $pdo->query("
    SELECT id, nama, domain, logo_url, tautan
    FROM pmb_mitra
    WHERE aktif = 1
    ORDER BY urutan ASC, nama ASC
");

$mitra = $stmtMitra->fetchAll();
?>

<?php include __DIR__ . '/../components/head.php'; ?>
<?php include __DIR__ . '/../components/sidebar.php'; ?>

<div id="sidebar-overlay" class="sidebar-overlay"></div>

<div class="app-shell">

    <?php include __DIR__ . '/../components/header.php'; ?>

    <main class="main-content">

        <style>
        .about-hero {
            position: relative;
            overflow: hidden;
            padding: 42px 35px;
            border-radius: 18px;
            background:
                linear-gradient(100deg,
                    rgba(15, 39, 64, .96),
                    rgba(27, 73, 103, .88));
            color: #fff;
        }

        .about-hero .section-kicker {
            color: #facc15;
        }

        .about-hero h2 {
            max-width: 700px;
            margin: 0 0 15px;
            color: #fff;
            font-size: clamp(26px, 3.4vw, 39px);
            font-weight: 800;
            line-height: 1.2;
        }

        .about-hero p {
            max-width: 700px;
            margin: 0;
            color: #e2e8f0;
            font-size: 14px;
            line-height: 1.9;
        }

        .about-section {
            margin-top: 32px;
        }

        .about-section h2 {
            margin: 0 0 12px;
            color: #1e293b;
            font-size: 22px;
            font-weight: 800;
        }

        .about-section p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.9;
        }

        .about-history {
            padding: 23px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
        }

        .about-highlight {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            margin-top: 22px;
        }

        .about-highlight-card {
            padding: 19px;
            border-radius: 13px;
            background: #fffbeb;
        }

        .about-highlight-card i {
            margin-bottom: 10px;
            color: #b45309;
            font-size: 22px;
        }

        .about-highlight-card h3 {
            margin: 0 0 6px;
            color: #78350f;
            font-size: 14px;
            font-weight: 800;
        }

        .about-highlight-card p {
            margin: 0;
            color: #92400e;
            font-size: 12px;
        }

        .about-contact-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .about-contact-card {
            display: flex;
            gap: 14px;
            padding: 19px;
            border: 1px solid #e5e7eb;
            border-radius: 13px;
            background: #fff;
        }

        .about-contact-icon {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            border-radius: 11px;
            background: #fef3c7;
            color: #92400e;
            font-size: 17px;
        }

        .about-contact-card h3 {
            margin: 0 0 5px;
            color: #334155;
            font-size: 13px;
            font-weight: 800;
        }

        .about-contact-card p,
        .about-contact-card a {
            margin: 0;
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .about-map {
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            background: #fff;
        }

        .about-map iframe {
            display: block;
            width: 100%;
            height: 380px;
            border: 0;
        }

        .about-map-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 17px 20px;
        }

        .about-map-footer p {
            margin: 0;
            font-size: 12px;
        }

        .about-map-button {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 9px;
            background: #eab308;
            color: #422006;
            font-size: 12px;
            font-weight: 800;
        }

        .about-map-button:hover {
            background: #facc15;
        }

        .about-disclaimer {
            margin-top: 15px;
            color: #94a3b8;
            font-size: 11px;
            line-height: 1.7;
        }

        @media (max-width: 650px) {
            .about-hero {
                padding: 28px 21px;
            }

            .about-highlight,
            .about-contact-grid {
                grid-template-columns: 1fr;
            }

            .about-map iframe {
                height: 300px;
            }

            .about-map-footer {
                align-items: flex-start;
                flex-direction: column;
            }
        }
        </style>

        <!-- HERO -->
        <section class="about-hero">

            <span class="section-kicker">
                MENGENAL UNIVERSITAS BOROBUDUR
            </span>

            <h2>
                Excellence, Entrepreneurship & Global
            </h2>

            <p>
                Universitas Borobudur merupakan perguruan tinggi
                yang berlokasi di Jakarta Timur. Dengan berbagai
                pilihan program pendidikan, UNBOR menyediakan
                lingkungan akademik bagi mahasiswa untuk
                mengembangkan pengetahuan, keterampilan, dan
                potensi diri.
            </p>

        </section>

        <!-- SEJARAH -->
        <section class="about-section">

            <span class="section-kicker">SEJARAH KAMPUS</span>

            <div class="about-history">

                <h2>Perjalanan Universitas Borobudur</h2>

                <p>
                    Universitas Borobudur didirikan pada tahun
                    ajaran 1981–1982. Pada awal pendiriannya,
                    universitas ini menyelenggarakan tujuh
                    program Sarjana (S1).
                </p>

                <p>
                    Seiring perkembangan kebutuhan pendidikan
                    tinggi, Universitas Borobudur terus
                    mengembangkan bidang pendidikan dan program
                    studi pada berbagai jenjang, mulai dari
                    Diploma, Sarjana, Magister, hingga Doktor.
                </p>

                <p>
                    Universitas Borobudur juga terus berupaya
                    mengembangkan kualitas pendidikan,
                    penelitian, dan pengabdian kepada masyarakat
                    melalui pelaksanaan Tri Dharma Perguruan Tinggi.
                </p>

                <div class="about-highlight">

                    <div class="about-highlight-card">
                        <i class="fa-solid fa-graduation-cap"></i>
                        <h3>Beragam Jenjang Pendidikan</h3>
                        <p>
                            Pilihan pendidikan dari Diploma,
                            Sarjana, Profesi, Magister, hingga Doktor.
                        </p>
                    </div>

                    <div class="about-highlight-card">
                        <i class="fa-solid fa-award"></i>
                        <h3>Akreditasi Institusi Unggul</h3>
                        <p>
                            Universitas Borobudur memperoleh
                            akreditasi institusi Unggul dari BAN-PT.
                        </p>
                    </div>

                </div>

            </div>

        </section>

        <!-- INFORMASI KAMPUS -->
        <section class="about-section">

            <span class="section-kicker">INFORMASI KAMPUS</span>

            <h2>Lokasi dan Kontak</h2>

            <div class="about-contact-grid">

                <div class="about-contact-card">

                    <div class="about-contact-icon">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>

                    <div>
                        <h3>Alamat Kampus</h3>
                        <p>
                            Jl. Laksamana Malahayati
                            (Kalimalang) No. 1,
                            Jakarta Timur, DKI Jakarta.
                        </p>
                    </div>

                </div>

                <div class="about-contact-card">

                    <div class="about-contact-icon">
                        <i class="fa-solid fa-phone"></i>
                    </div>

                    <div>
                        <h3>Telepon</h3>
                        <p>
                            <a href="tel:0218613868">
                                (021) 8613868
                            </a>
                        </p>
                    </div>

                </div>

                <div class="about-contact-card">

                    <div class="about-contact-icon">
                        <i class="fa-solid fa-globe"></i>
                    </div>

                    <div>
                        <h3>Website Resmi</h3>
                        <p>
                            <a href="https://borobudur.ac.id/" target="_blank" rel="noopener noreferrer">
                                borobudur.ac.id
                            </a>
                        </p>
                    </div>

                </div>

                <div class="about-contact-card">

                    <div class="about-contact-icon">
                        <i class="fa-brands fa-instagram"></i>
                    </div>

                    <div>
                        <h3>Instagram</h3>
                        <p>
                            <a href="https://www.instagram.com/unborofficial/" target="_blank"
                                rel="noopener noreferrer">
                                @unborofficial
                            </a>
                        </p>
                    </div>

                </div>

            </div>

        </section>

        <!-- GOOGLE MAPS -->
        <section class="about-section">

            <span class="section-kicker">TEMUKAN LOKASI KAMI</span>

            <h2>Lokasi Universitas Borobudur</h2>

            <div class="about-map">

                <iframe src="https://www.google.com/maps?q=-6.243550,106.899203&output=embed" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade" allowfullscreen
                    title="Peta lokasi Universitas Borobudur">
                </iframe>

                <div class="about-map-footer">

                    <p>
                        <strong>Universitas Borobudur</strong><br>
                        Jl. Laksamana Malahayati (Kalimalang) No. 1,
                        Jakarta Timur.
                    </p>

                    <a class="about-map-button"
                        href="https://www.google.com/maps/dir/?api=1&destination=-6.243550,106.899203" target="_blank"
                        rel="noopener noreferrer">

                        <i class="fa-solid fa-diamond-turn-right"></i>
                        Petunjuk Arah

                    </a>

                </div>

            </div>

            <p class="about-disclaimer">
                Informasi profil dan sejarah kampus dirangkum dari
                publikasi resmi Universitas Borobudur. Untuk
                informasi akademik dan layanan terbaru, silakan
                kunjungi website resmi universitas.
            </p>

        </section>

    </main>

    <?php include __DIR__ . '/../components/footer.php'; ?>

</div>