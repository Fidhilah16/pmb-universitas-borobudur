<?php
declare(strict_types=1);

$extraJs = $extraJs ?? [];
?>
<footer class="bg-[#172554] text-slate-300 pt-12 pb-8 border-t border-white/10 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 pb-8 border-b border-white/10">
            <div class="space-y-3">
                <div class="flex items-center gap-2.5 text-white">
                    <i class="fa-solid fa-graduation-cap text-[#F59E0B] text-xl"></i>
                    <span class="font-bold text-lg"><?= e(APP_NAME) ?></span>
                </div>
                <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
                    Sistem Informasi Penerimaan Mahasiswa Baru Online <?= e(CAMPUS_NAME) ?>. Melayani pendaftaran jenjang D3, S1, Profesi, S2, dan S3.
                </p>
            </div>

            <div class="space-y-2.5 text-sm">
                <h3 class="text-white font-semibold mb-3">Navigasi Publik</h3>
                <ul class="space-y-2 text-xs sm:text-sm text-slate-400">
                    <li><a href="<?= e(url('public/profil.php')) ?>" class="hover:text-white transition-colors">Profil Universitas</a></li>
                    <li><a href="<?= e(url('public/fakultas.php')) ?>" class="hover:text-white transition-colors">Daftar Fakultas</a></li>
                    <li><a href="<?= e(url('public/program-studi.php')) ?>" class="hover:text-white transition-colors">Program Studi</a></li>
                    <li><a href="<?= e(url('public/berita.php')) ?>" class="hover:text-white transition-colors">Berita & Pengumuman</a></li>
                    <li><a href="<?= e(url('public/kontak.php')) ?>" class="hover:text-white transition-colors">Hubungi Sekretariat PMB</a></li>
                </ul>
            </div>

            <div class="space-y-2.5 text-xs sm:text-sm text-slate-400">
                <h3 class="text-white font-semibold text-sm mb-3">Kontak Sekretariat PMB</h3>
                <p class="flex items-start gap-2">
                    <i class="fa-solid fa-location-dot text-[#F59E0B] mt-1"></i>
                    <span><?= e(CAMPUS_ADDRESS) ?></span>
                </p>
                <p class="flex items-center gap-2">
                    <i class="fa-solid fa-phone text-[#F59E0B]"></i>
                    <span><?= e(CAMPUS_PHONE) ?></span>
                </p>
                <p class="flex items-center gap-2">
                    <i class="fa-solid fa-envelope text-[#F59E0B]"></i>
                    <span><?= e(CAMPUS_EMAIL) ?></span>
                </p>
            </div>
        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
            <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Hak Cipta Dilindungi.</p>
            <p>Portal Penerimaan Mahasiswa Baru Terintegrasi</p>
        </div>
    </div>
</footer>

<!-- Global Public Script -->
<script src="<?= e(url('assets/js/main.js')) ?>"></script>

<?php foreach ($extraJs as $jsFile): ?>
    <script src="<?= e(url($jsFile)) ?>"></script>
<?php endforeach; ?>
</body>
</html>