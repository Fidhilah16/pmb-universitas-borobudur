
document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    /* =========================
       SIDEBAR MOBILE
    ========================= */

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const openButton = document.getElementById('open-sidebar');
    const closeButton = document.getElementById('close-sidebar');

    const openSidebar = () => {
        if (!sidebar || !overlay) return;

        sidebar.classList.add('open');
        overlay.classList.add('show');
        document.body.classList.add('sidebar-open');

        openButton?.setAttribute('aria-expanded', 'true');
    };

    const closeSidebar = () => {
        if (!sidebar || !overlay) return;

        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.body.classList.remove('sidebar-open');

        openButton?.setAttribute('aria-expanded', 'false');
    };

    openButton?.addEventListener('click', openSidebar);
    closeButton?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    sidebar?.querySelectorAll('.sidebar-menu .menu-item').forEach(link => {
        link.addEventListener('click', closeSidebar);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });


    /* =========================
       TOGGLE VISIBILITAS PASSWORD
    ========================= */

    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        button.addEventListener('click', () => {
            const inputId = button.getAttribute('data-password-toggle');
            const input = document.getElementById(inputId);

            if (!input) return;

            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';

            button.innerHTML = showPassword
                ? '<i class="fa-regular fa-eye-slash"></i>'
                : '<i class="fa-regular fa-eye"></i>';

            button.setAttribute(
                'aria-label',
                showPassword ? 'Sembunyikan password' : 'Tampilkan password'
            );
        });
    });


    /* =========================
       HERO SLIDER
    ========================= */

    const slider = document.getElementById('hero-slider');

    // Berhenti jika halaman tidak memiliki slider.
    if (!slider) return;

    const slides = [...slider.querySelectorAll('.hero-slide')];
    const dots = [...slider.querySelectorAll('.slider-dot')];

    const previous = slider.querySelector('.slider-prev');
    const next = slider.querySelector('.slider-next');

    // Jika slide hanya satu, tombol navigasi tidak diperlukan.
    if (slides.length < 2) {
        if (previous) previous.hidden = true;
        if (next) next.hidden = true;

        dots.forEach(dot => {
            dot.hidden = true;
        });

        return;
    }

    const intervalMs = 5000;

    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    let index = Math.max(
        0,
        slides.findIndex(slide => slide.classList.contains('active'))
    );

    let timer = null;
    let touchX = 0;
    let touchY = 0;


    // Menampilkan slide berdasarkan index.
    function showSlide(nextIndex) {
        index = (nextIndex + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            const active = i === index;

            slide.classList.toggle('active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        dots.forEach((dot, i) => {
            const active = i === index;

            dot.classList.toggle('active', active);

            if (active) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    }


    // Menghentikan autoplay.
    function stopAutoplay() {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }


    // Menjalankan autoplay.
    function startAutoplay() {
        stopAutoplay();

        if (
            reduceMotion ||
            document.hidden ||
            slides.length < 2
        ) {
            return;
        }

        timer = setInterval(() => {
            showSlide(index + 1);
        }, intervalMs);
    }


    // Navigasi manual.
    function navigate(nextIndex) {
        showSlide(nextIndex);
        startAutoplay();
    }


    /* Tombol panah */

    previous?.addEventListener('click', () => {
        navigate(index - 1);
    });

    next?.addEventListener('click', () => {
        navigate(index + 1);
    });


    /* Titik navigasi */

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            navigate(i);
        });
    });


    /* Pause ketika mouse berada di atas slider */

    slider.addEventListener('mouseenter', stopAutoplay);
    slider.addEventListener('mouseleave', startAutoplay);

    slider.addEventListener('focusin', stopAutoplay);

    slider.addEventListener('focusout', event => {
        if (!slider.contains(event.relatedTarget)) {
            startAutoplay();
        }
    });


    /* Navigasi keyboard */

    slider.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            navigate(index - 1);
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            navigate(index + 1);
        }
    });


    /* Swipe pada layar sentuh */

    slider.addEventListener('touchstart', event => {
        touchX = event.changedTouches[0].clientX;
        touchY = event.changedTouches[0].clientY;

        stopAutoplay();
    }, { passive: true });

    slider.addEventListener('touchend', event => {
        const dx = event.changedTouches[0].clientX - touchX;
        const dy = event.changedTouches[0].clientY - touchY;

        if (
            Math.abs(dx) > 45 &&
            Math.abs(dx) > Math.abs(dy)
        ) {
            showSlide(dx < 0 ? index + 1 : index - 1);
        }

        startAutoplay();
    }, { passive: true });


    /* Pause ketika tab browser tidak aktif */

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopAutoplay();
        } else {
            startAutoplay();
        }
    });


    // Inisialisasi slider.
    showSlide(index);
    startAutoplay();
});
