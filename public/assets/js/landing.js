/* ==========================================================================
   PEMIRA FASILKOM 2027 - LANDING INTERACTIONS & COUNTDOWN
   ========================================================================== */

if ('scrollRestoration' in history) {
  history.scrollRestoration = 'manual';
}
window.addEventListener('DOMContentLoaded', () => {
  if (!window.location.hash) {
    window.scrollTo(0, 0);
  }
});

// 1. Floating Navbar Scroll State & Section Scroll-Spy
const navbar = document.getElementById('main-navbar');
const navLinks = Array.from(document.querySelectorAll('#main-navbar .nav-link'));
const spySections = ['hero', 'tentang', 'kandidat', 'voting', 'jadwal']
  .map((id) => ({ id, el: document.getElementById(id) }))
  .filter((item) => item.el !== null);

if (navbar) {
  let isScrolled = false;
  let activeId = '';

  const syncNavbar = () => {
    const nextScrolled = window.scrollY > 36;
    if (nextScrolled !== isScrolled) {
      isScrolled = nextScrolled;
      navbar.classList.toggle('scrolled', isScrolled);
    }

    const probe = window.scrollY + 140;
    let current = 'hero';
    for (const sec of spySections) {
      if (sec.el.offsetTop <= probe) {
        current = sec.id;
      }
    }

    if (current !== activeId) {
      activeId = current;
      for (const link of navLinks) {
        const isMatch = link.getAttribute('href') === `#${activeId}`;
        link.classList.toggle('is-active', isMatch);
      }
    }
  };

  syncNavbar();
  window.addEventListener('scroll', syncNavbar, { passive: true });
}

// 2. Mobile Floating Drawer Toggle
const mobileMenuBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
const hamburgerIcon = document.getElementById('hamburger-icon');
const closeIcon = document.getElementById('close-icon');

if (mobileMenuBtn && mobileMenu) {
  const setMenuOpen = (open) => {
    mobileMenu.classList.toggle('hidden', !open);
    if (hamburgerIcon) hamburgerIcon.classList.toggle('hidden', open);
    if (closeIcon) closeIcon.classList.toggle('hidden', !open);
    mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  mobileMenuBtn.addEventListener('click', () => {
    setMenuOpen(mobileMenu.classList.contains('hidden'));
  });

  document.querySelectorAll('.mobile-nav-link').forEach((link) => {
    link.addEventListener('click', () => setMenuOpen(false));
  });

  document.addEventListener('click', (e) => {
    if (!navbar?.contains(e.target)) {
      setMenuOpen(false);
    }
  });
}

// 3. Live Election Countdown
function initCountdown() {
  const config = window.__PEMIRA_COUNTDOWN__;
  const daysEl = document.getElementById('cd-days');
  const hoursEl = document.getElementById('cd-hours');
  const minutesEl = document.getElementById('cd-minutes');
  const secondsEl = document.getElementById('cd-seconds');
  const labelEl = document.getElementById('countdown-label-text');
  const liveDotEl = document.getElementById('countdown-live-dot');
  const clockIconEl = document.getElementById('countdown-clock-icon');

  if (!config || !daysEl || !hoursEl || !minutesEl || !secondsEl || !labelEl) return;

  const targetMs = Date.parse(config.target || '');
  const endMs = Date.parse(config.end || '');
  const isOpen = Boolean(config.isVotingOpen);

  const pad = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');

  const renderDigits = (diffMs) => {
    const totalSeconds = Math.max(0, Math.floor(diffMs / 1000));
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    daysEl.textContent = pad(days);
    hoursEl.textContent = pad(hours);
    minutesEl.textContent = pad(minutes);
    secondsEl.textContent = pad(seconds);
  };

  const tick = () => {
    const now = Date.now();
    const hasTarget = !Number.isNaN(targetMs);
    const hasEnd = !Number.isNaN(endMs);

    if (isOpen) {
      if (liveDotEl) liveDotEl.classList.remove('hidden');
      if (clockIconEl) clockIconEl.classList.add('hidden');

      if (hasEnd && endMs > now) {
        labelEl.textContent = 'Pemungutan Suara Berlangsung (Berakhir Dalam)';
        renderDigits(endMs - now);
      } else {
        labelEl.textContent = 'Pemungutan Suara Sedang Berlangsung';
        renderDigits(0);
      }
      return;
    }

    if (liveDotEl) liveDotEl.classList.add('hidden');
    if (clockIconEl) clockIconEl.classList.remove('hidden');

    if (hasTarget && targetMs > now) {
      labelEl.textContent = config.label || 'Pemungutan Suara Dimulai Dalam';
      renderDigits(targetMs - now);
      return;
    }

    if (hasEnd && endMs > now) {
      labelEl.textContent = 'Menuju Penutupan Pemilihan';
      renderDigits(endMs - now);
      return;
    }

    labelEl.textContent = 'Sesi Pemungutan Suara Telah Selesai';
    renderDigits(0);
  };

  tick();
  window.setInterval(tick, 1000);
}

initCountdown();

// 4. Candidate Modal Logic
const candidateModal = document.getElementById('candidate-modal');
const modalBody = document.getElementById('modal-body');

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function sanitizeImageUrl(url) {
  const trimmed = String(url ?? '').trim();
  if (trimmed.startsWith('/') || trimmed.startsWith('https://') || trimmed.startsWith('http://')) {
    return escapeHtml(trimmed);
  }
  return '/assets/images/nav_logo_transparent.png';
}

const lucideCheckBullet = `
  <svg class="w-4 h-4 mt-0.5 text-amber-800 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
    <path d="m9 11 3 3L22 4" />
  </svg>
`;

function openCandidateModal(id) {
  const data = window.__LANDING_CANDIDATES__ && window.__LANDING_CANDIDATES__[id];
  if (!data || !modalBody || !candidateModal) return;

  const safeName = escapeHtml(data.name || '');
  const safeTitle = escapeHtml(data.title || '');
  const safeImage = sanitizeImageUrl(data.image);
  const initial = escapeHtml((data.name || 'C').trim().charAt(0).toUpperCase());
  const visiText = escapeHtml(data.visi ? data.visi : '-');
  const misiList = Array.isArray(data.misi) && data.misi.length > 0 ? data.misi : [];

  modalBody.innerHTML = `
    <div class="text-center">
      <div class="w-24 h-24 mx-auto mb-3.5 rounded-full overflow-hidden border-4 border-amber-600/60 shadow-lg bg-amber-100 flex items-center justify-center relative">
        <img src="${safeImage}" alt="${safeName}" class="w-full h-full object-cover" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
        <div class="w-full h-full hidden items-center justify-center bg-amber-900/10 text-amber-950 font-cinzel font-bold text-3xl select-none">
          ${initial}
        </div>
      </div>
      <span class="inline-block px-3.5 py-1 bg-amber-900/15 border border-amber-700/30 rounded-full text-xs font-bold text-amber-950 uppercase tracking-wider mb-1.5 shadow-sm">
        ${safeTitle}
      </span>
      <h3 class="font-cinzel font-bold text-xl sm:text-2xl text-[#6e1324] mb-6 tracking-wide">
        ${safeName}
      </h3>
    </div>

    <div class="mb-4 bg-white/90 border border-amber-800/20 rounded-xl p-5 shadow-sm">
      <div class="flex items-center gap-2 mb-2">
        <div class="w-2.5 h-2.5 rounded-full bg-amber-600 shrink-0"></div>
        <h4 class="font-bold text-amber-950 tracking-wider uppercase text-sm">Visi</h4>
      </div>
      <p class="modal-visi-text text-[#2b1810] text-sm md:text-base leading-relaxed font-medium">
        "${visiText}"
      </p>
    </div>

    <div class="bg-white/90 border border-amber-800/20 rounded-xl p-5 shadow-sm">
      <div class="flex items-center gap-2 mb-3">
        <div class="w-2.5 h-2.5 rounded-full bg-[#6e1324] shrink-0"></div>
        <h4 class="font-bold text-[#6e1324] tracking-wider uppercase text-sm">Misi</h4>
      </div>
      <ul class="modal-misi-list space-y-2.5 text-[#2b1810] text-sm md:text-base font-normal">
        ${misiList.length > 0
          ? misiList.map((m) => `
            <li class="flex items-start gap-2.5 text-[#2b1810]">
              ${lucideCheckBullet}
              <span class="leading-relaxed text-[#2b1810]">${escapeHtml(m)}</span>
            </li>
          `).join('')
          : `<li class="text-sm italic text-[#5c4033]">Belum ada rincian misi.</li>`
        }
      </ul>
    </div>
  `;

  modalBody.scrollTop = 0;
  candidateModal.classList.add('active');
  document.documentElement.style.overflow = 'hidden';
  document.body.style.overflow = 'hidden';
  if (window.__PEMIRA_SCROLL__) window.__PEMIRA_SCROLL__.pause();
  window.dispatchEvent(new CustomEvent('pemira:candidate-modal-open'));
}

function closeCandidateModal(e) {
  if (!candidateModal) return;
  if (e && e.target !== candidateModal && !e.target.closest('.royal-modal-close')) {
    return;
  }
  candidateModal.classList.remove('active');
  if (!videoModal || !videoModal.classList.contains('active')) {
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
    if (window.__PEMIRA_SCROLL__) window.__PEMIRA_SCROLL__.resume();
  }
}

// 5. Video Tutorial Modal Logic
const videoModal = document.getElementById('video-modal');
const ytPlayer = document.getElementById('youtube-player');
const rawVideoId = String(window.__PEMIRA_TUTORIAL_VIDEO_ID__ || '_Zpm7Rbca1A').trim();
const safeVideoId = /^[A-Za-z0-9_-]{6,20}$/.test(rawVideoId) ? rawVideoId : '_Zpm7Rbca1A';
const youtubeUrl = `https://www.youtube.com/embed/${safeVideoId}?autoplay=1`;

function openVideoModal() {
  if (!videoModal || !ytPlayer) return;
  ytPlayer.src = youtubeUrl;
  videoModal.classList.add('active');
  document.documentElement.style.overflow = 'hidden';
  document.body.style.overflow = 'hidden';
  if (window.__PEMIRA_SCROLL__) window.__PEMIRA_SCROLL__.pause();
}

function closeVideoModal(e) {
  if (!videoModal || !ytPlayer) return;
  if (e && e.target !== videoModal && !e.target.closest('.royal-modal-close')) {
    return;
  }
  ytPlayer.src = '';
  videoModal.classList.remove('active');
  if (!candidateModal || !candidateModal.classList.contains('active')) {
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
    if (window.__PEMIRA_SCROLL__) window.__PEMIRA_SCROLL__.resume();
  }
}

// Close modals on Escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    closeCandidateModal();
    closeVideoModal();
  }
});

window.openCandidateModal = openCandidateModal;
window.closeCandidateModal = closeCandidateModal;
window.openVideoModal = openVideoModal;
window.closeVideoModal = closeVideoModal;
