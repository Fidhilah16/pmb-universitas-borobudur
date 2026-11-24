</main>

<footer class="student-page-footer">
    © <?= date('Y') ?> Universitas Borobudur · Portal PMB
</footer>

</div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    const sidebar = document.getElementById('studentSidebar');
    const overlay = document.getElementById('studentOverlay');
    const toggle = document.getElementById('studentMenuToggle');

    function closeSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    }

    toggle.addEventListener('click', function() {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    });

    overlay.addEventListener('click', closeSidebar);

});
</script>

</body>

</html>