<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

$pageTitle       = 'Profil Kampus — ' . APP_NAME;
$pageDescription = 'Mengenal Universitas Borobudur: sejarah, visi dan misi, keunggulan akademik, serta fasilitas pendidikan tinggi.';

$profileContents = [];
$stats = [
    'faculties' => 0,
    'programs'  => 0,
    'levels'    => 0,
    'mitras'    => 0,
];

try {
    // Ambil konten dinamis dengan content_type = 'profile'
    $stmtProfile = $pdo->query("
        SELECT id, title, slug, excerpt, body, featured_image, published_at
        FROM pmb_contents
        WHERE content_type = 'profile'
          AND status = 'published'
          AND audience IN ('public', 'both')
        ORDER BY is_featured DESC, published_at DESC, id ASC
    ");
    $profileContents = $stmtProfile->fetchAll();

    // Hitung statistik institusi dari database
    $stats['faculties'] = (int) $pdo->query("SELECT COUNT(*) FROM faculties WHERE is_active = 1")->fetchColumn();
    $stats['programs']  = (int) $pdo->query("SELECT COUNT(*) FROM study_programs WHERE is_active = 1")->fetchColumn();
    $stats['levels']    = (int) $pdo->query("SELECT COUNT(*) FROM education_levels WHERE is_active = 1")->fetchColumn();
    $stats['mitras']    = (int) $pdo->query("SELECT COUNT(*) FROM pmb_mitra WHERE aktif = 1")->fetchColumn();

} catch (PDOException $e) {
    error_log('[PMB-UNBOR public/profil.php] ' . $e->getMessage());
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="flex-1">
    <!-- Page Header Banner -->
    <section class="bg-gradient-to-r from-[#172554] via-[#1E3A8A] to-[#1D4ED8] text-white py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-slate-300 mb-3 flex items-center gap-2">
                <a href="<?= e(url('public/index.php')) ?>" class="hover:text-white">Beranda</a>
                <span>/</span>
                <span class="text-[#F59E0B] font-medium">Profil Universitas</span>
            </nav>
            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight">Profil <?= e(CAMPUS_NAME) ?></h1>
            <p class="mt-3 text-sm sm:text-base text-slate-200 max-w-2xl leading-relaxed">
                Mencetak sumber daya manusia yang unggul, berintegritas, profesional, dan berdaya saing global melalui pendidikan tinggi berkualitas.
            </p>
        </div>
    </section>

    <!-- Statistik Singkat Kampus -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-7 relative z-10">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 shadow-md border border-[#E2E8F0] flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#1E3A8A] flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div>
                    <span class="block text-2xl font-bold text-[#1E3A8A]"><?= $stats['faculties'] ?></span>
                    <span class="text-xs font-medium text-[#64748B]">Fakultas Aktif</span>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border border-[#E2E8F0] flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-[#2563EB] flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>
                <div>
                    <span class="block text-2xl font-bold text-[#2563EB]"><?= $stats['programs'] ?></span>
                    <span class="text-xs font-medium text-[#64748B]">Program Studi</span>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border border-[#E2E8F0] flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-[#D97706] flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <span class="block text-2xl font-bold text-[#D97706]"><?= $stats['levels'] ?></span>
                    <span class="text-xs font-medium text-[#64748B]">Jenjang Pendidikan</span>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border border-[#E2E8F0] flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#16A34A] flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div>
                    <span class="block text-2xl font-bold text-[#16A34A]"><?= $stats['mitras'] ?></span>
                    <span class="text-xs font-medium text-[#64748B]">Mitra Nasional & Global</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Gambaran Umum & Visi Misi -->
    <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 bg-white rounded-2xl p-6 sm:p-8 border border-[#E2E8F0] space-y-4">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Tentang Institusi</span>
                <h2 class="text-xl sm:text-2xl font-bold text-[#1E3A8A]">Mengenal Universitas Borobudur</h2>
                <p class="text-sm text-[#64748B] leading-relaxed">
                    Universitas Borobudur merupakan perguruan tinggi swasta terkemuka di Jakarta Timur yang berkomitmen menyelenggarakan Tri Dharma Perguruan Tinggi—pendidikan, penelitian, dan pengabdian kepada masyarakat—secara berkelanjutan dan adaptif terhadap perkembangan ilmu pengetahuan serta kebutuhan industri.
                </p>
                <p class="text-sm text-[#64748B] leading-relaxed">
                    Dengan dukungan tenaga pengajar berpengalaman, kurikulum berbasis kompetensi, serta jejaring kemitraan nasional dan internasional, Universitas Borobudur membuka kesempatan luas bagi generasi muda dan profesional untuk melanjutkan studi pada jenjang Diploma (D3), Sarjana (S1), Profesi, Magister (S2), hingga Doktor (S3).
                </p>

                <div class="pt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-[#16A34A]"></i>
                        <span class="font-medium text-[#1E293B]">Terakreditasi BAN-PT / LAM</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-[#16A34A]"></i>
                        <span class="font-medium text-[#1E293B]">Pilihan Kelas Reguler & Karyawan</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-[#16A34A]"></i>
                        <span class="font-medium text-[#1E293B]">Lokasi Strategis Jakarta Timur</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-[#16A34A]"></i>
                        <span class="font-medium text-[#1E293B]">Kemitraan Akademik Internasional</span>
                    </div>
                </div>
            </div>

            <!-- Visi & Misi -->
            <div class="lg:col-span-5 space-y-5">
                <div class="bg-[#1E3A8A] text-white rounded-2xl p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-xl bg-white/10 text-[#F59E0B] flex items-center justify-center">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        <h3 class="text-lg font-bold">Visi Universitas</h3>
                    </div>
                    <p class="text-sm text-slate-200 leading-relaxed">
                        Menjadi universitas yang unggul dalam penyelenggaraan pendidikan tinggi, penelitian, dan pengabdian kepada masyarakat guna menghasilkan lulusan yang kompeten, berakhlak mulia, dan berdaya saing global.
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 sm:p-7 border border-[#E2E8F0]">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center">
                            <i class="fa-solid fa-bullseye"></i>
                        </div>
                        <h3 class="text-lg font-bold text-[#1E3A8A]">Misi Utama</h3>
                    </div>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-[#64748B]">
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span>Menyelenggarakan pendidikan tinggi yang bermutu dan relevan dengan kebutuhan dunia kerja.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span>Mengembangkan penelitian inovatif dan publikasi ilmiah yang bermanfaat bagi masyarakat.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-blue-50 text-[#1E3A8A] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span>Memperluas jejaring kerja sama strategis dengan institusi pemerintah, industri, dan perguruan tinggi luar negeri.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Konten Profil Dinamis dari Tabel pmb_contents (jika admin menambahkan artikel profil) -->
        <?php if (!empty($profileContents)): ?>
            <div class="space-y-6 pt-4">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Informasi Tambahan</span>
                    <h2 class="text-xl sm:text-2xl font-bold text-[#1E3A8A] mt-1">Profil & Keunggulan Akademik</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($profileContents as $item): ?>
                        <article class="bg-white rounded-2xl p-6 border border-[#E2E8F0] space-y-3">
                            <h3 class="text-lg font-bold text-[#1E293B]"><?= e($item['title']) ?></h3>
                            <div class="text-sm text-[#64748B] leading-relaxed whitespace-pre-line">
                                <?= e($item['body']) ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>