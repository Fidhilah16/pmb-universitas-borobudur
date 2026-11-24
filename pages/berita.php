<?php
$pageTitle = 'Berita Kampus | Universitas Borobudur';
$pageDescription = 'Berita, kegiatan, prestasi, dan informasi terbaru Universitas Borobudur.';
$headerTitle = 'Berita Kampus';
$activeMenu = 'berita';

// Data contoh berita.
// Nantinya dapat dipindahkan ke database setelah modul berita dibuat.
$news = [
    [
        'id' => 1,
        'category' => 'Kegiatan',
        'title' => 'Kegiatan Akademik dan Pengembangan Kampus',
        'excerpt' => 'Informasi mengenai kegiatan akademik dan pengembangan lingkungan Universitas Borobudur.',
        'date' => 'Contoh konten',
        'icon' => 'fa-building-columns',
        'featured' => true
    ],
    [
        'id' => 2,
        'category' => 'Akademik',
        'title' => 'Informasi dan Kegiatan Akademik',
        'excerpt' => 'Berbagai informasi seputar aktivitas akademik dan program pendidikan.',
        'date' => 'Contoh konten',
        'icon' => 'fa-book-open',
        'featured' => false
    ],
    [
        'id' => 3,
        'category' => 'Prestasi',
        'title' => 'Prestasi dan Pengembangan Mahasiswa',
        'excerpt' => 'Ruang informasi untuk pencapaian, kreativitas, dan pengembangan potensi mahasiswa.',
        'date' => 'Contoh konten',
        'icon' => 'fa-trophy',
        'featured' => false
    ],
    [
        'id' => 4,
        'category' => 'PMB',
        'title' => 'Informasi Penerimaan Mahasiswa Baru',
        'excerpt' => 'Informasi umum mengenai proses penerimaan mahasiswa baru Universitas Borobudur.',
        'date' => 'Contoh konten',
        'icon' => 'fa-user-graduate',
        'featured' => false
    ],
    [
        'id' => 5,
        'category' => 'Kegiatan',
        'title' => 'Kegiatan dan Kolaborasi Universitas',
        'excerpt' => 'Informasi mengenai kegiatan dan kolaborasi di lingkungan universitas.',
        'date' => 'Contoh konten',
        'icon' => 'fa-handshake',
        'featured' => false
    ],
];

include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/sidebar.php';
?>

<div id="sidebar-overlay" class="sidebar-overlay"></div>

<div class="app-shell">

    <?php include __DIR__ . '/../components/header.php'; ?>

    <main class="main-content">

        <style>
        .news-hero {
            position: relative;
            overflow: hidden;
            padding: 38px;
            margin-bottom: 28px;
            border-radius: 18px;
            color: #fff;
            background: linear-gradient(120deg, #173451, #254f70);
        }

        .news-hero::after {
            content: "\f1ea";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            right: 35px;
            bottom: -30px;
            font-size: 150px;
            color: rgba(255, 255, 255, .07);
        }

        .news-kicker {
            color: #facc15;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .news-hero h2 {
            margin: 10px 0;
            color: #fff;
            font-size: clamp(25px, 3vw, 36px);
            font-weight: 800;
        }

        .news-hero p {
            max-width: 650px;
            margin: 0;
            color: #e2e8f0;
            line-height: 1.8;
        }

        .news-featured {
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
            margin-bottom: 35px;
            border: 1px solid #e5e7eb;
            border-radius: 17px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(15, 23, 42, .04);
        }

        .news-featured-visual {
            min-height: 260px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #173451, #537c9c);
            color: #fff;
        }

        .news-featured-visual i {
            font-size: 75px;
            opacity: .8;
        }

        .news-featured-content {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 30px;
        }

        .news-category {
            display: inline-flex;
            width: fit-content;
            padding: 6px 10px;
            border-radius: 7px;
            background: #fef3c7;
            color: #92400e;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .news-featured-content h3 {
            margin: 14px 0 10px;
            color: #1e293b;
            font-size: 22px;
            line-height: 1.4;
            font-weight: 800;
        }

        .news-featured-content p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.8;
        }

        .news-meta {
            color: #94a3b8;
            font-size: 11px;
        }

        .news-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin: 20px 0;
        }

        .news-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .news-filter {
            padding: 9px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 30px;
            background: #fff;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .news-filter:hover,
        .news-filter.active {
            border-color: #173451;
            background: #173451;
            color: #fff;
        }

        .news-search {
            width: min(100%, 260px);
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            outline: none;
            font-size: 12px;
        }

        .news-search:focus {
            border-color: #b58a36;
        }

        .news-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .news-card {
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            background: #fff;
            transition: .2s;
        }

        .news-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 25px rgba(15, 23, 42, .08);
        }

        .news-card-visual {
            height: 155px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #e8eef5, #cbd8e6);
            color: #294d6b;
        }

        .news-card-visual i {
            font-size: 43px;
        }

        .news-card-content {
            padding: 18px;
        }

        .news-card-content h3 {
            margin: 12px 0 8px;
            color: #1e293b;
            font-size: 15px;
            line-height: 1.5;
            font-weight: 800;
        }

        .news-card-content p {
            min-height: 60px;
            margin: 0 0 14px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
        }

        .news-empty {
            display: none;
            padding: 35px;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            color: #64748b;
            text-align: center;
        }

        .news-note {
            margin-top: 25px;
            padding: 14px 17px;
            border-left: 4px solid #eab308;
            border-radius: 8px;
            background: #fffbeb;
            color: #78350f;
            font-size: 12px;
            line-height: 1.7;
        }

        @media(max-width:900px) {
            .news-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width:650px) {
            .news-hero {
                padding: 25px 20px;
            }

            .news-featured {
                grid-template-columns: 1fr;
            }

            .news-featured-visual {
                min-height: 170px;
            }

            .news-featured-content {
                padding: 22px;
            }

            .news-grid {
                grid-template-columns: 1fr;
            }

            .news-search {
                width: 100%;
            }
        }
        </style>

        <!-- HERO -->
        <section class="news-hero">
            <span class="news-kicker">INFORMASI UNIVERSITAS</span>
            <h2>Berita & Kegiatan Kampus</h2>
            <p>
                Ikuti informasi, kegiatan, prestasi, dan perkembangan
                terbaru seputar Universitas Borobudur.
            </p>
        </section>

        <!-- BERITA UTAMA -->
        <?php $featured = $news[0]; ?>

        <section class="news-featured">
            <div class="news-featured-visual">
                <i class="fa-solid <?= htmlspecialchars($featured['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
            </div>

            <div class="news-featured-content">
                <span class="news-category">Berita Utama</span>

                <h3>
                    <?= htmlspecialchars($featured['title'], ENT_QUOTES, 'UTF-8') ?>
                </h3>

                <p>
                    <?= htmlspecialchars($featured['excerpt'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <span class="news-meta">
                    <i class="fa-regular fa-calendar"></i>
                    <?= htmlspecialchars($featured['date'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
        </section>

        <!-- DAFTAR BERITA -->
        <section>
            <div class="section-heading">
                <div>
                    <span class="section-kicker">KABAR TERBARU</span>
                    <h2>Jelajahi Berita Kampus</h2>
                    <p>Temukan informasi berdasarkan kategori berita.</p>
                </div>
            </div>

            <div class="news-toolbar">

                <div class="news-filters">
                    <button class="news-filter active" data-category="Semua">Semua</button>
                    <button class="news-filter" data-category="Kegiatan">Kegiatan</button>
                    <button class="news-filter" data-category="Prestasi">Prestasi</button>
                    <button class="news-filter" data-category="Akademik">Akademik</button>
                    <button class="news-filter" data-category="PMB">PMB</button>
                </div>

                <input type="search" id="newsSearch" class="news-search" placeholder="Cari berita..."
                    aria-label="Cari berita">
            </div>

            <div class="news-grid" id="newsGrid">

                <?php foreach ($news as $item): ?>
                <?php if ($item['featured']) continue; ?>

                <article class="news-card"
                    data-category="<?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?>"
                    data-title="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="news-card-visual">
                        <i class="fa-solid <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                    </div>

                    <div class="news-card-content">

                        <span class="news-category">
                            <?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($item['excerpt'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <span class="news-meta">
                            <i class="fa-regular fa-calendar"></i>
                            <?= htmlspecialchars($item['date'], ENT_QUOTES, 'UTF-8') ?>
                        </span>

                    </div>
                </article>

                <?php endforeach; ?>

            </div>

            <div class="news-empty" id="newsEmpty">
                <i class="fa-solid fa-magnifying-glass"></i>
                <p>Berita yang kamu cari tidak ditemukan.</p>
            </div>
        </section>

        <div class="news-note">
            <strong>Catatan:</strong>
            Konten pada halaman ini masih berupa data contoh untuk
            pengembangan tampilan. Informasi resmi akan ditambahkan
            setelah modul pengelolaan berita tersedia.
        </div>

    </main>

    <?php include __DIR__ . '/../components/footer.php'; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('newsSearch');
    const filters = document.querySelectorAll('.news-filter');
    const cards = document.querySelectorAll('.news-card');
    const emptyMessage = document.getElementById('newsEmpty');

    let activeCategory = 'Semua';

    function filterNews() {
        const keyword = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;

        cards.forEach(function(card) {
            const category = card.dataset.category;
            const title = card.dataset.title.toLowerCase();

            const matchCategory =
                activeCategory === 'Semua' ||
                category === activeCategory;

            const matchSearch = title.includes(keyword);
            const visible = matchCategory && matchSearch;

            card.style.display = visible ? '' : 'none';

            if (visible) visibleCount++;
        });

        emptyMessage.style.display =
            visibleCount === 0 ? 'block' : 'none';
    }

    filters.forEach(function(button) {
        button.addEventListener('click', function() {
            filters.forEach(function(item) {
                item.classList.remove('active');
            });

            button.classList.add('active');
            activeCategory = button.dataset.category;

            filterNews();
        });
    });

    searchInput.addEventListener('input', filterNews);
});
</script>