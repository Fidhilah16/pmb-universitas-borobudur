document.addEventListener("DOMContentLoaded", () => {
  initHeroSlider();
  initPeriodCountdown();
  initProgramStudiFilter();
});

function initHeroSlider() {
  const slides = document.querySelectorAll(".hero-slide");
  const bgLayers = document.querySelectorAll(".hero-bg-layer");
  const dots = document.querySelectorAll(".slider-dot");
  if (slides.length <= 1) return;

  let currentIndex = 0;
  let timer = null;

  const showSlide = (index) => {
    slides.forEach((slide, idx) => {
      slide.classList.toggle("hidden", idx !== index);
      slide.classList.toggle("block", idx === index);
    });

    bgLayers.forEach((bg, idx) => {
      bg.classList.toggle("opacity-25", idx === index);
      bg.classList.toggle("opacity-0", idx !== index);
    });

    dots.forEach((dot, idx) => {
      if (idx === index) {
        dot.classList.remove("w-2.5", "bg-white/40");
        dot.classList.add("w-8", "bg-[#F59E0B]");
      } else {
        dot.classList.remove("w-8", "bg-[#F59E0B]");
        dot.classList.add("w-2.5", "bg-white/40");
      }
    });

    currentIndex = index;
  };

  const startAuto = () => {
    timer = setInterval(() => {
      showSlide((currentIndex + 1) % slides.length);
    }, 6000);
  };

  dots.forEach((dot) => {
    dot.addEventListener("click", () => {
      const target = Number(dot.dataset.target);
      if (!Number.isNaN(target)) {
        clearInterval(timer);
        showSlide(target);
        startAuto();
      }
    });
  });

  startAuto();
}

function initPeriodCountdown() {
  const container = document.getElementById("period-countdown");
  if (!container) return;

  const endTimestamp = new Date(container.dataset.endDate).getTime();
  if (Number.isNaN(endTimestamp)) return;

  const elDays = document.getElementById("cd-days");
  const elHours = document.getElementById("cd-hours");
  const elMinutes = document.getElementById("cd-minutes");
  const elSeconds = document.getElementById("cd-seconds");

  const tick = () => {
    const diff = endTimestamp - Date.now();
    if (diff <= 0) {
      container.innerHTML =
        '<span class="text-xs font-semibold text-[#DC2626]">Pendaftaran gelombang ini telah ditutup.</span>';
      return;
    }

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

    if (elDays) elDays.textContent = String(days).padStart(2, "0");
    if (elHours) elHours.textContent = String(hours).padStart(2, "0");
    if (elMinutes) elMinutes.textContent = String(minutes).padStart(2, "0");
    if (elSeconds) elSeconds.textContent = String(seconds).padStart(2, "0");
  };

  tick();
  setInterval(tick, 1000);
}

function initProgramStudiFilter() {
  const tabs = document.querySelectorAll(".filter-tab");
  const searchInput = document.getElementById("prodi-search-input");
  const cards = document.querySelectorAll(".prodi-card");
  const emptyState = document.getElementById("prodi-empty-state");

  if (cards.length === 0) return;

  let activeFaculty = "all";
  let keyword = "";

  const filterCards = () => {
    let visible = 0;
    cards.forEach((card) => {
      const matchFac =
        activeFaculty === "all" || card.dataset.facultyId === activeFaculty;
      const matchKey =
        keyword === "" || (card.dataset.prodiName || "").includes(keyword);
      const show = matchFac && matchKey;

      card.classList.toggle("hidden", !show);
      if (show) visible++;
    });

    if (emptyState) {
      emptyState.classList.toggle("hidden", visible > 0);
    }
  };

  tabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      tabs.forEach((t) => {
        t.classList.remove("active", "bg-[#1E3A8A]", "text-white");
        t.classList.add(
          "bg-[#F8FAFC]",
          "text-[#64748B]",
          "border",
          "border-[#E2E8F0]",
        );
      });
      tab.classList.add("active", "bg-[#1E3A8A]", "text-white");
      tab.classList.remove(
        "bg-[#F8FAFC]",
        "text-[#64748B]",
        "border",
        "border-[#E2E8F0]",
      );

      activeFaculty = tab.dataset.faculty || "all";
      filterCards();
    });
  });

  if (searchInput) {
    searchInput.addEventListener("input", (e) => {
      keyword = e.target.value.trim().toLowerCase();
      filterCards();
    });
  }
}
