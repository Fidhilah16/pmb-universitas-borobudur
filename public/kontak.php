<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

$pageTitle       = 'Kontak & Bantuan PMB — ' . APP_NAME;
$pageDescription = 'Hubungi Sekretariat Penerimaan Mahasiswa Baru Universitas Borobudur, alamat kampus, jam pelayanan, dan pertanyaan umum.';

$faqs = [
    [
        'q' => 'Bagaimana cara mendaftar sebagai mahasiswa baru di Universitas Borobudur?',
        'a' => 'Klik tombol "Daftar Sekarang" di pojok kanan atas untuk membuat akun pendaftar. Setelah login, lengkapi biodata diri, riwayat pendidikan, data orang tua/wali, pilih program studi, lalu unggah dokumen persyaratan.',
    ],
    [
        'q' => 'Dokumen apa saja yang wajib disiapkan untuk mendaftar?',
        'a' => 'Dokumen wajib meliputi Pas Foto terbaru, KTP (atau surat keterangan domisili), Kartu Keluarga (KK), serta Ijazah pendidikan terakhir (atau Surat Keterangan Lulus sementara) dalam format PDF, JPG, atau PNG.',
    ],
    [
        'q' => 'Apakah tersedia jalur pindahan atau Rekognisi Pembelajaran Lampau (RPL)?',
        'a' => 'Ya. Universitas Borobudur membuka jalur Reguler, jalur Pindahan (transfer kredit dari perguruan tinggi sebelumnya), serta jalur RPL sesuai ketentuan program studi yang dipilih.',
    ],
    [
        'q' => 'Bagaimana cara mengetahui status verifikasi berkas dan hasil kelulusan?',
        'a' => 'Seluruh perkembangan status pendaftaran—mulai dari pemeriksaan berkas hingga pengumuman kelulusan—dapat dipantau secara real-time melalui Dashboard Calon Mahasiswa setelah Anda login.',
    ],
];

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="flex-1">
    <!-- Page Header -->
    <section class="bg-gradient-to-r from-[#172554] via-[#1E3A8A] to-[#1D4ED8] text-white py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-slate-300 mb-3 flex items-center gap-2">
                <a href="<?= e(url('public/index.php')) ?>" class="hover:text-white">Beranda</a>
                <span>/</span>
                <span class="text-[#F59E0B] font-medium">Kontak & Bantuan</span>
            </nav>
            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight">Hubungi Sekretariat PMB</h1>
            <p class="mt-3 text-sm sm:text-base text-slate-200 max-w-2xl leading-relaxed">
                Tim pelayanan Penerimaan Mahasiswa Baru <?= e(CAMPUS_NAME) ?> siap membantu informasi pendaftaran, program studi, dan konsultasi jalur masuk.
            </p>
        </div>
    </section>

    <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        <!-- Kartu Informasi Kontak & Lokasi -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white p-6 rounded-2xl border border-[#E2E8F0] flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-[#1E3A8A] flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-[#1E293B]">Alamat Kampus Utama</h2>
                        <p class="text-xs sm:text-sm text-[#64748B] mt-1 leading-relaxed"><?= e(CAMPUS_ADDRESS) ?></p>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-[#E2E8F0] flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#16A34A] flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-phone-volume"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-[#1E293B]">Telepon & Email Resmi</h2>
                        <p class="text-xs sm:text-sm text-[#64748B] mt-1">Telepon: <strong class="text-[#1E293B]"><?= e(CAMPUS_PHONE) ?></strong></p>
                        <p class="text-xs sm:text-sm text-[#64748B] mt-0.5">Email: <strong class="text-[#1E293B]"><?= e(CAMPUS_EMAIL) ?></strong></p>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-[#E2E8F0] flex items-start gap-4">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-[#D97706] flex items-center justify-center text-lg shrink-0">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-[#1E293B]">Jam Layanan Sekretariat</h2>
                        <p class="text-xs sm:text-sm text-[#64748B] mt-1">Senin – Jumat: 08.00 – 16.00 WIB</p>
                        <p class="text-xs sm:text-sm text-[#64748B] mt-0.5">Sabtu: 08.00 – 14.00 WIB</p>
                        <p class="text-xs text-[#2563EB] font-medium mt-1.5">Pendaftaran Online buka 24 Jam</p>
                    </div>
                </div>
            </div>

            <!-- Peta Kampus -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#1E3A8A]">
                        <i class="fa-solid fa-map-location-dot mr-2 text-[#2563EB]"></i>Lokasi Kampus Universitas Borobudur
                    </h2>
                    <a href="https://maps.google.com/?q=Universitas+Borobudur+Kalimalang" target="_blank" rel="noopener noreferrer"
                       class="text-xs font-semibold text-[#2563EB] hover:underline">
                        Buka di Google Maps &rarr;
                    </a>
                </div>
                <div class="flex-1 min-h-[300px] bg-slate-100">
                    <iframe
                        title="Peta Lokasi Universitas Borobudur"
                        src="https://www.google.com/maps?q=Universitas%20Borobudur%20Jakarta%20Timur&output=embed"
                        class="w-full h-full min-h-[300px] border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </div>

        <!-- FAQ Accordion -->
        <div class="bg-white rounded-2xl p-6 sm:p-8 border border-[#E2E8F0]">
            <div class="max-w-2xl mb-6">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Bantuan Cepat</span>
                <h2 class="text-xl sm:text-2xl font-bold text-[#1E3A8A] mt-1">Pertanyaan yang Sering Diajukan (FAQ)</h2>
            </div>

            <div class="divide-y divide-[#E2E8F0] border-t border-b border-[#E2E8F0]">
                <?php foreach ($faqs as $idx => $faq): ?>
                    <details class="group py-4" <?= $idx === 0 ? 'open' : '' ?>>
                        <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-semibold text-sm sm:text-base text-[#1E293B] hover:text-[#2563EB]">
                            <span><?= e($faq['q']) ?></span>
                            <i class="fa-solid fa-chevron-down text-xs text-[#64748B] transition-transform group-open:rotate-180"></i>
                        </summary>
                        <p class="mt-3 text-xs sm:text-sm text-[#64748B] leading-relaxed pr-6">
                            <?= e($faq['a']) ?>
                        </p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>