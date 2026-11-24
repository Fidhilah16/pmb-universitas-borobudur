<footer class="main-footer">

    <div class="footer-content">

        <div class="footer-brand">
            <strong>UNIVERSITAS BOROBUDUR</strong>

            <p>
                Portal resmi Penerimaan Mahasiswa Baru
                Universitas Borobudur.
            </p>
        </div>

        <div class="footer-contact">
            <span>
                <i class="fa-solid fa-graduation-cap"></i>
                Portal PMB Universitas Borobudur
            </span>
        </div>

    </div>


    <?php if (!empty($mitra)): ?>

    <div class="footer-partners">

        <span class="footer-partner-label">
            Mitra kerja sama:
        </span>

        <div class="footer-partner-logos">

            <?php foreach ($mitra as $item): ?>

            <?php
                    $domain = trim($item['domain'] ?? '');
                    $logo = trim($item['logo_url'] ?? '');

                    // Gunakan favicon domain jika logo belum tersedia.
                    if ($logo === '' && $domain !== '') {
                        $logo = 'https://www.google.com/s2/favicons?domain='
                            . rawurlencode($domain)
                            . '&sz=64';
                    }

                    // Logo cadangan jika domain dan logo kosong.
                    if ($logo === '') {
                        $logo = 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/building-columns.svg';
                    }

                    $link = trim($item['tautan'] ?? '');
                    ?>

            <a href="<?= htmlspecialchars(
                            $link !== '' ? $link : '#',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>" <?= $link !== ''
                            ? 'target="_blank" rel="noopener noreferrer"'
                            : ''
                        ?> title="<?= htmlspecialchars(
                            $item['nama'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>" aria-label="<?= htmlspecialchars(
                            $item['nama'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

                <img src="<?= htmlspecialchars(
                                $logo,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>" alt="" loading="lazy">

            </a>

            <?php endforeach; ?>

        </div>

    </div>

    <?php endif; ?>


    <div class="footer-bottom">

        &copy; <?= date('Y') ?> Universitas Borobudur.
        Seluruh hak cipta dilindungi.

    </div>

</footer>


</div><!-- Penutup .app-shell -->


<!-- JavaScript Utama -->
<script src="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js?v=2" defer></script>

</body>

</html>