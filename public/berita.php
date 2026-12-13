<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

$slug       = trim((string) ($_GET['slug'] ?? ''));
$filterType = trim((string) ($_GET['type'] ?? 'all'));

$allowedTypes = ['all', 'news', 'announcement', 'guide'];
if (!in_array($filterType, $allowedTypes, true)) {
    $filterType = 'all';
}

$typeLabels = [
    'news'         => 'Berita',
    'profile'      => 'Profil',
    'announcement' => 'Pengumuman',
    'guide'        => 'Panduan PMB',
];

$article         = null;
$relatedArticles = [];
$contentList     = [];

try {
    if ($slug !== '') {
        // Mode Detail Artikel
        $stmtDetail = $pdo->prepare("
            SELECT c.id, c.content_type, c.title, c.slug, c.excerpt, c.body,
                   c.featured_image, c.category, c.published_at,
                   u.full_name AS author_name
            FROM pmb_contents c
            LEFT JOIN users u ON c.created_by = u.id
            WHERE c.slug = :slug
              AND c.status = 'published'
              AND c.audience IN ('public', 'both')
            LIMIT 1
        ");
        $stmtDetail->execute([':slug' => $slug]);
        $article = $stmtDetail->fetch() ?: null;

        if ($article) {
            $stmtRelated = $pdo->prepare("
                SELECT id, content_type, title, slug, published_at
                FROM pmb_contents
                WHERE status = 'published'
                  AND audience IN ('public', 'both')
                  AND id != :current_id
                ORDER BY published_at DESC, id DESC
                LIMIT 4
            ");
            $stmtRelated->execute([':current_id' => (int) $article['id']]);
            $relatedArticles = $stmtRelated->fetchAll();
        }
    } else {
        // Mode Daftar Konten Publik
        if ($filterType === 'all') {
            $stmtList = $pdo->query("
                SELECT id, content_type, title, slug, excerpt, body, featured_image, category, published_at, is_featured
                FROM pmb_contents
                WHERE status = 'published'
                  AND audience IN ('public', 'both')
                ORDER BY is_featured DESC, published_at DESC, id DESC
            ");
            $contentList = $stmtList->fetchAll();
        } else {
            $stmtList = $pdo->prepare("
                SELECT id, content_type, title, slug, excerpt, body, featured_image, category, published_at, is_featured
                FROM pmb_contents
                WHERE status = 'published'
                  AND audience IN ('public', 'both')
                  AND content_type = :ctype
                ORDER BY is_featured DESC, published_at DESC, id DESC
            ");
            $stmtList->execute([':ctype' => $filterType]);
            $contentList = $stmtList->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log('[PMB-UNBOR public/berita.php] ' . $e->getMessage());
}

$pageTitle = $article
    ? $article['title'] . ' — ' . APP_NAME
    : 'Berita, Pengumuman & Panduan — ' . APP_NAME;

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="flex-1">
    <?php if ($slug !== ''): ?>
        <!-- TAMPILAN DETAIL ARTIKEL -->
        <section class="bg-[#172554] text-white py-10">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="text-xs text-slate-300 flex flex-wrap items-center gap-2">
                    <a href="<?= e(url('public/index.php')) ?>" class="hover:text-white">Beranda</a>
                    <span>/</span>
                    <a href="<?= e(url('public/berita.php')) ?>" class="hover:text-white">Berita & Informasi</a>
                    <span>/</span>
                    <span class="text-[#F59E0B] font-medium">Detail</span>
                </nav>
            </div>
        </section>

        <section class="py-12 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <?php if ($article): ?>
                <?php $badge = $typeLabels[$article['content_type']] ?? 'Informasi'; ?>
                <article class="bg-white rounded-2xl p-6 sm:p-10 border border-[#E2E8F0] shadow-xs">
                    <div class="flex flex-wrap items-center gap-3 text-xs mb-4">
                        <span class="px-3 py-1 rounded-full font-semibold bg-[#1E3A8A] text-white">
                            <?= e($badge) ?>
                        </span>
                        <?php if (!empty($article['category'])): ?>
                            <span class="px-3 py-1 rounded-full font-medium bg-blue-50 text-[#2563EB]">
                                <?= e($article['category']) ?>
                            </span>
                        <?php endif; ?>
                        <span class="text-[#64748B]">
                            <i class="fa-regular fa-calendar mr-1"></i>
                            <?= format_tanggal_indo($article['published_at']) ?>
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold text-[#1E293B] leading-snug">
                        <?= e($article['title']) ?>
                    </h1>

                    <?php if (!empty($article['author_name'])): ?>
                        <p class="text-xs text-[#64748B] mt-2">
                            Dipublikasikan oleh <strong class="text-[#1E293B]"><?= e($article['author_name']) ?></strong>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($article['featured_image'])): ?>
                        <div class="my-6 rounded-xl overflow-hidden border border-[#E2E8F0]">
                            <img src="<?= e(asset_or_url($article['featured_image'])) ?>" alt="<?= e($article['title']) ?>"
                                 class="w-full max-h-[420px] object-cover">
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($article['excerpt'])): ?>
                        <div class="my-6 p-4 rounded-xl bg-[#F8FAFC] border-l-4 border-[#2563EB] text-sm text-[#1E293B] font-medium leading-relaxed">
                            <?= e($article['excerpt']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-6 text-sm sm:text-base text-[#1E293B] leading-relaxed whitespace-pre-line">
                        <?= e($article['body']) ?>
                    </div>

                    <div class="mt-10 pt-6 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-4">
                        <a href="<?= e(url('public/berita.php')) ?>" class="inline-flex items-center gap-2 text-sm font-semibold text-[#1E3A8A] hover:text-[#2563EB]">
                            <i class="fa-solid fa-arrow-left text-xs"></i> Kembali ke Daftar Informasi
                        </a>
                        <a href="<?= e(url('register.php')) ?>" class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors">
                            Daftar Mahasiswa Baru
                        </a>
                    </div>
                </article>

                <?php if (!empty($relatedArticles)): ?>
                    <div class="mt-10">
                        <h2 class="text-lg font-bold text-[#1E3A8A] mb-4">Informasi & Panduan Lainnya</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach ($relatedArticles as $rel): ?>
                                <a href="<?= e(url('public/berita.php?slug=' . urlencode((string) $rel['slug']))) ?>"
                                   class="bg-white p-4 rounded-xl border border-[#E2E8F0] hover:border-[#2563EB]/40 transition-all block">
                                    <span class="text-[11px] font-semibold text-[#2563EB] uppercase">
                                        <?= e($typeLabels[$rel['content_type']] ?? 'Info') ?>
                                    </span>
                                    <h3 class="text-sm font-bold text-[#1E293B] mt-1 line-clamp-2"><?= e($rel['title']) ?></h3>
                                    <span class="text-xs text-[#64748B] block mt-2"><?= format_tanggal_indo($rel['published_at']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="bg-white rounded-2xl p-10 border border-[#E2E8F0] text-center space-y-4">
                    <div class="w-12 h-12 rounded-full bg-amber-100 text-[#D97706] flex items-center justify-center mx-auto text-xl">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <h1 class="text-xl font-bold text-[#1E293B]">Konten Tidak Ditemukan</h1>
                    <p class="text-sm text-[#64748B]">Artikel atau pengumuman yang Anda cari tidak tersedia atau telah diarsipkan.</p>
                    <a href="<?= e(url('public/berita.php')) ?>" class="inline-block px-5 py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white">
                        Lihat Semua Informasi
                    </a>
                </div>
            <?php endif; ?>
        </section>

    <?php else: ?>
        <!-- TAMPILAN DAFTAR BERITA, PENGUMUMAN & PANDUAN -->
        <section class="bg-gradient-to-r from-[#172554] via-[#1E3A8A] to-[#1D4ED8] text-white py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="text-xs text-slate-300 mb-3 flex items-center gap-2">
                    <a href="<?= e(url('public/index.php')) ?>" class="hover:text-white">Beranda</a>
                    <span>/</span>
                    <span class="text-[#F59E0B] font-medium">Berita & Informasi</span>
                </nav>
                <h1 class="text-2xl sm:text-4xl font-bold tracking-tight">Berita, Pengumuman & Panduan PMB</h1>
                <p class="mt-3 text-sm sm:text-base text-slate-200 max-w-2xl leading-relaxed">
                    Pusat informasi resmi jadwal seleksi, panduan pendaftaran online, serta pengumuman terbaru <?= e(CAMPUS_NAME) ?>.
                </p>
            </div>
        </section>

        <section class="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Tab Filter Kategori -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= e(url('public/berita.php?type=all')) ?>"
                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors <?= $filterType === 'all' ? 'bg-[#1E3A8A] text-white' : 'bg-white text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
                    Semua Informasi
                </a>
                <a href="<?= e(url('public/berita.php?type=announcement')) ?>"
                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors <?= $filterType === 'announcement' ? 'bg-[#1E3A8A] text-white' : 'bg-white text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
                    Pengumuman
                </a>
                <a href="<?= e(url('public/berita.php?type=guide')) ?>"
                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors <?= $filterType === 'guide' ? 'bg-[#1E3A8A] text-white' : 'bg-white text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
                    Panduan Pendaftaran
                </a>
                <a href="<?= e(url('public/berita.php?type=news')) ?>"
                   class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors <?= $filterType === 'news' ? 'bg-[#1E3A8A] text-white' : 'bg-white text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
                    Berita Kampus
                </a>
            </div>

            <!-- Grid Konten -->
            <?php if (!empty($contentList)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($contentList as $item): ?>
                        <?php
                            $badge   = $typeLabels[$item['content_type']] ?? 'Informasi';
                            $summary = !empty($item['excerpt'])
                                ? $item['excerpt']
                                : mb_strimwidth(strip_tags((string) $item['body']), 0, 150, '...');
                        ?>
                        <article class="bg-white rounded-2xl overflow-hidden border border-[#E2E8F0] hover:shadow-md transition-all flex flex-col justify-between">
                            <div>
                                <div class="aspect-video bg-slate-100 relative overflow-hidden">
                                    <?php if (!empty($item['featured_image'])): ?>
                                        <img src="<?= e(asset_or_url($item['featured_image'])) ?>" alt="<?= e($item['title']) ?>"
                                             class="w-full h-full object-cover" loading="lazy">
                                    <?php else: ?>
                                        <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-[#1E3A8A]/10 to-[#2563EB]/10 text-[#1E3A8A] p-4">
                                            <i class="fa-regular fa-file-lines text-3xl mb-1.5"></i>
                                            <span class="text-[11px] font-medium text-[#64748B]"><?= e($item['category'] ?: $badge) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#1E3A8A] text-white">
                                        <?= e($badge) ?>
                                    </span>
                                </div>

                                <div class="p-6">
                                    <span class="text-xs text-[#64748B] block mb-2">
                                        <i class="fa-regular fa-calendar mr-1"></i>
                                        <?= format_tanggal_indo($item['published_at']) ?>
                                    </span>
                                    <h2 class="text-base sm:text-lg font-bold text-[#1E293B] line-clamp-2">
                                        <a href="<?= e(url('public/berita.php?slug=' . urlencode((string) $item['slug']))) ?>" class="hover:text-[#2563EB]">
                                            <?= e($item['title']) ?>
                                        </a>
                                    </h2>
                                    <p class="text-xs sm:text-sm text-[#64748B] mt-2.5 line-clamp-3 leading-relaxed">
                                        <?= e($summary) ?>
                                    </p>
                                </div>
                            </div>

                            <div class="px-6 pb-6">
                                <a href="<?= e(url('public/berita.php?slug=' . urlencode((string) $item['slug']))) ?>"
                                   class="text-xs sm:text-sm font-semibold text-[#2563EB] hover:text-[#1E3A8A]">
                                    Baca Selengkapnya &rarr;
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl p-10 border border-[#E2E8F0] text-center text-sm text-[#64748B]">
                    Belum ada informasi pada kategori ini.
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>