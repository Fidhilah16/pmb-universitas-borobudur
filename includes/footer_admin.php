<?php
declare(strict_types=1);

$extraJs = $extraJs ?? [];
?>
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 border-t border-[#E2E8F0] bg-white text-xs text-[#64748B] flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Panel Administrator</span>
            <span>Versi Sistem 1.0</span>
        </footer>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('admin-sidebar');
    const overlay = document.getElementById('admin-sidebar-overlay');
    const btnOpen = document.getElementById('admin-sidebar-open');
    const btnClose = document.getElementById('admin-sidebar-close');

    const openDrawer = () => {
        if (sidebar) sidebar.classList.remove('-translate-x-full');
        if (overlay) overlay.classList.remove('hidden');
    };

    const closeDrawer = () => {
        if (sidebar) sidebar.classList.add('-translate-x-full');
        if (overlay) overlay.classList.add('hidden');
    };

    if (btnOpen) btnOpen.addEventListener('click', openDrawer);
    if (btnClose) btnClose.addEventListener('click', closeDrawer);
    if (overlay) overlay.addEventListener('click', closeDrawer);
});
</script>

<?php foreach ($extraJs as $jsFile): ?>
    <script src="<?= e(url($jsFile)) ?>"></script>
<?php endforeach; ?>
</body>
</html>