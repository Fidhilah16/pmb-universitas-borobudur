document.addEventListener("DOMContentLoaded", () => {
  const navbar = document.getElementById("main-navbar");
  if (navbar) {
    window.addEventListener(
      "scroll",
      () => {
        navbar.classList.toggle("shadow-md", window.scrollY > 16);
      },
      { passive: true },
    );
  }

  const menuBtn = document.getElementById("mobile-menu-btn");
  const mobileMenu = document.getElementById("mobile-menu");
  const menuIcon = document.getElementById("mobile-menu-icon");

  if (menuBtn && mobileMenu) {
    const toggleMenu = (forceClose = false) => {
      const shouldOpen = forceClose
        ? false
        : mobileMenu.classList.contains("hidden");
      mobileMenu.classList.toggle("hidden", !shouldOpen);
      menuBtn.setAttribute("aria-expanded", String(shouldOpen));

      if (menuIcon) {
        menuIcon.classList.toggle("fa-bars", !shouldOpen);
        menuIcon.classList.toggle("fa-xmark", shouldOpen);
      }
    };

    menuBtn.addEventListener("click", () => toggleMenu());
    document.querySelectorAll(".mobile-nav-link").forEach((link) => {
      link.addEventListener("click", () => toggleMenu(true));
    });
  }
});
