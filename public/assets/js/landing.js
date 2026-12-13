/* ==========================================================================
   PEMIRA FASILKOM 2027 - Landing Page Interactive Script
   Countdown, 3D schedule carousel, 3D cursor depth cards, mobile menu,
   navbar scroll fallback, scroll-spy, and candidate/video modals.
   ========================================================================== */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(any-hover: hover) and (any-pointer: fine)').matches;

  /* ---------------------------------------------------------------- Countdown */
  (function countdown() {
    var root = $('#pmCountdown');
    if (!root) return;
    var end = new Date(root.getAttribute('data-deadline')).getTime();
    if (isNaN(end)) return;

    var cells = {};
    $$('[data-unit]', root).forEach(function (el) { cells[el.getAttribute('data-unit')] = el; });
    var label = $('#pmCountdownLabel');
    var dateText = $('#pmCountdownDate');
    var start = new Date(root.getAttribute('data-start')).getTime(); // NaN jika kosong
    var setText = function (el, v) { if (el && v && el.textContent !== v) el.textContent = v; };
    var pad = function (n) { return String(n).padStart(2, '0'); };
    var timer = null;
    var isCountdownVisible = true;
    if ('IntersectionObserver' in window) {
      var countdownIo = new IntersectionObserver(function (entries) {
        if (entries[0]) isCountdownVisible = entries[0].isIntersecting;
      }, { threshold: 0.01 });
      countdownIo.observe(root);
    }

    // Update teks hanya jika berubah, lalu picu animasi WAAPI tanpa forced reflow
    function setCell(el, v) {
      if (!el || el.textContent === v) return;
      el.textContent = v;
      if (!reduceMotion && isCountdownVisible && typeof el.animate === 'function') {
        el.animate(
          [
            { opacity: 0.35, transform: 'translateY(-20%) scale(0.95)' },
            { opacity: 1, transform: 'translateY(0) scale(1)' },
          ],
          { duration: 240, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' }
        );
      }
    }

    function tick() {
      var now = Date.now();
      var notOpen = now < start;
      var diff = Math.max(0, (notOpen ? start : end) - now);
      setText(label, notOpen ? 'BILIK SUARA DIBUKA PADA' : 'BILIK SUARA DITUTUP PADA');
      setText(dateText, root.getAttribute(notOpen ? 'data-start-label' : 'data-end-label'));
      var s = Math.floor(diff / 1000);
      setCell(cells.days, pad(Math.floor(s / 86400)));
      setCell(cells.hours, pad(Math.floor((s % 86400) / 3600)));
      setCell(cells.minutes, pad(Math.floor((s % 3600) / 60)));
      setCell(cells.seconds, pad(s % 60));

      if (now >= end) {
        root.classList.add('is-ended');
        if (label) label.textContent = 'BILIK SUARA TELAH DITUTUP PADA';
        if (timer) clearInterval(timer);
      }
    }
    timer = setInterval(tick, 1000);
    tick();
  })();

  /* ------------------------------------------------- Jadwal Horizontal Fallback (mobile / reduced motion) */
  (function scheduleFallback() {
    var wrap = $('#pmScheduleTrackWrap');
    var track = $('#pmScheduleTrack');
    var fill = $('#pmScheduleProgress');
    if (!wrap || !track) return;

    var cards = $$('.pm-hcard', track);
    var n = cards.length;
    if (!n) return;

    var active = parseInt(track.getAttribute('data-active'), 10) || 0;

    function syncActive(idx) {
      active = Math.max(0, Math.min(n - 1, idx));
      cards.forEach(function (card, i) {
        card.classList.toggle('is-focused', i === active);
      });
    }

    function go(idx) {
      if (window.__PEMIRA_SCHEDULE_PINNED__) return;
      var next = ((idx % n) + n) % n;
      syncActive(next);
      var card = cards[next];
      if (!card) return;
      var targetLeft = card.offsetLeft - (wrap.clientWidth - card.offsetWidth) / 2;
      wrap.scrollTo({ left: Math.max(0, targetLeft), behavior: reduceMotion ? 'auto' : 'smooth' });
    }

    cards.forEach(function (card, i) {
      card.addEventListener('click', function () {
        if (window.__PEMIRA_SCHEDULE_PINNED__) return;
        go(i);
      });
    });

    var rafScroll = null;
    wrap.addEventListener('scroll', function () {
      if (window.__PEMIRA_SCHEDULE_PINNED__ || rafScroll) return;
      rafScroll = requestAnimationFrame(function () {
        rafScroll = null;
        var maxScroll = Math.max(1, wrap.scrollWidth - wrap.clientWidth);
        var progress = Math.max(0, Math.min(1, wrap.scrollLeft / maxScroll));
        if (fill) {
          fill.style.transform = 'scaleX(' + (0.12 + progress * 0.88).toFixed(4) + ')';
        }
        var center = wrap.scrollLeft + wrap.clientWidth / 2;
        var closestIdx = 0;
        var closestDist = Infinity;
        cards.forEach(function (card, i) {
          var cardCenter = card.offsetLeft + card.offsetWidth / 2;
          var dist = Math.abs(cardCenter - center);
          if (dist < closestDist) {
            closestDist = dist;
            closestIdx = i;
          }
        });
        syncActive(closestIdx);
      });
    }, { passive: true });

    syncActive(active);
  })();

  /* ------------------------------------------------- 3D Depth Cards */
  (function depthCards() {
    if (reduceMotion || !finePointer) return;

    $$('[data-depth-card]').forEach(function (card) {
      var maxRot = parseFloat(card.getAttribute('data-max-rotation')) || 10;
      var maxTr = parseFloat(card.getAttribute('data-max-translation')) || 14;
      var layers = $$('[data-depth]', card);
      var raf = null;
      var last = null;
      var cachedRect = null;

      function apply() {
        raf = null;
        if (!last) return;
        var r = cachedRect || (cachedRect = card.getBoundingClientRect());
        if (!r.width || !r.height) return;
        var px = (last.clientX - r.left) / r.width;
        var py = (last.clientY - r.top) / r.height;
        var nx = (px - 0.5) * 2;
        var ny = (py - 0.5) * 2;

        card.style.setProperty('--ry', (nx * maxRot).toFixed(2) + 'deg');
        card.style.setProperty('--rx', (-ny * maxRot).toFixed(2) + 'deg');
        card.style.setProperty('--tx', (nx * maxTr).toFixed(2) + 'px');
        card.style.setProperty('--ty', (ny * maxTr).toFixed(2) + 'px');
        card.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
        card.style.setProperty('--my', (py * 100).toFixed(1) + '%');
      }

      layers.forEach(function (l) {
        l.style.setProperty('--d', l.getAttribute('data-depth'));
      });

      card.addEventListener('pointerenter', function () {
        cachedRect = card.getBoundingClientRect();
        card.classList.add('is-active');
      });
      card.addEventListener('pointermove', function (e) {
        last = e;
        if (!raf) raf = requestAnimationFrame(apply);
      });
      card.addEventListener('pointerleave', function () {
        if (raf) { cancelAnimationFrame(raf); raf = null; }
        last = null;
        cachedRect = null;
        card.classList.remove('is-active');
        card.style.setProperty('--rx', '0deg');
        card.style.setProperty('--ry', '0deg');
        card.style.setProperty('--tx', '0px');
        card.style.setProperty('--ty', '0px');
        card.style.setProperty('--mx', '50%');
        card.style.setProperty('--my', '50%');
      });

      window.addEventListener('scroll', function () {
        cachedRect = null;
      }, { passive: true });
    });
  })();

  /* ------------------------------------------------- Scroll-spy (menu aktif) */
  (function scrollSpy() {
    var map = $$('.pm-nav__links a').map(function (a) {
      return { a: a, sec: $(a.getAttribute('href')) };
    }).filter(function (m) { return m.sec; });
    var hero = $('#hero');
    if (!map.length || !('IntersectionObserver' in window)) return;

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        map.forEach(function (m) { m.a.classList.toggle('is-current', m.sec === en.target); });
      });
    }, { rootMargin: '-45% 0px -50% 0px' });

    map.forEach(function (m) { io.observe(m.sec); });
    if (hero) io.observe(hero);
  })();

  /* ------------------------------------------------- Navbar scroll fallback */
  var navbar = $('#main-navbar');
  if (navbar) {
    var isScrolled = false;
    var syncNavbar = function () {
      if (window.__PEMIRA_SCROLL__ && window.__PEMIRA_SCROLL__.isActive) return;
      var nextScrolled = window.scrollY > 40;
      if (nextScrolled !== isScrolled) {
        isScrolled = nextScrolled;
        navbar.classList.toggle('scrolled', isScrolled);
      }
    };
    syncNavbar();
    window.addEventListener('scroll', syncNavbar, { passive: true });
  }

  /* ------------------------------------------------- Mobile menu */
  var mobileMenuBtn = $('#mobile-menu-btn');
  var mobileMenu = $('#mobile-menu');
  var hamburgerIcon = $('#hamburger-icon');
  var closeIcon = $('#close-icon');

  function setMobileMenuOpen(open) {
    if (!mobileMenu || !mobileMenuBtn) return;
    mobileMenu.classList.toggle('hidden', !open);
    if (hamburgerIcon) hamburgerIcon.classList.toggle('hidden', open);
    if (closeIcon) closeIcon.classList.toggle('hidden', !open);
    mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (mobileMenuBtn && mobileMenu) {
    mobileMenuBtn.addEventListener('click', function () {
      setMobileMenuOpen(mobileMenu.classList.contains('hidden'));
    });

    $$('.mobile-nav-link, .pm-mobile .pm-btn', mobileMenu).forEach(function (link) {
      link.addEventListener('click', function () { setMobileMenuOpen(false); });
    });

    document.addEventListener('click', function (e) {
      if (!mobileMenu.classList.contains('hidden') && !mobileMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
        setMobileMenuOpen(false);
      }
    });
  }

  /* ------------------------------------------------- Candidate & Video Modals */
  var candidateModal = $('#candidate-modal');
  var modalBody = $('#modal-body');
  var videoModal = $('#video-modal');
  var ytPlayer = $('#youtube-player');

  var rawVideoId = String(window.__PEMIRA_TUTORIAL_VIDEO_ID__ || '_Zpm7Rbca1A').trim();
  var safeVideoId = /^[A-Za-z0-9_-]{6,20}$/.test(rawVideoId) ? rawVideoId : '_Zpm7Rbca1A';
  var youtubeUrl = 'https://www.youtube.com/embed/' + safeVideoId + '?autoplay=1';

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function sanitizeImageUrl(url) {
    var trimmed = String(url == null ? '' : url).trim();
    if (trimmed.startsWith('/') || trimmed.startsWith('https://') || trimmed.startsWith('http://')) {
      return escapeHtml(trimmed);
    }
    return '/assets/images/landing/logo.webp';
  }

  function lockBodyScroll() {
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
    if (window.__PEMIRA_SCROLL__) window.__PEMIRA_SCROLL__.pause();
  }

  function unlockBodyScrollIfNoModal() {
    var cActive = candidateModal && candidateModal.classList.contains('active');
    var vActive = videoModal && videoModal.classList.contains('active');
    if (!cActive && !vActive) {
      document.documentElement.style.overflow = '';
      document.body.style.overflow = '';
      if (window.__PEMIRA_SCROLL__) window.__PEMIRA_SCROLL__.resume();
    }
  }

  window.openCandidateModal = function (id) {
    var map = window.__LANDING_CANDIDATES__ || {};
    var data = map[id];
    if (!data || !candidateModal || !modalBody) return;

    var safeName = escapeHtml(data.name || '');
    var safeTitle = escapeHtml(data.title || '');
    var safeImage = sanitizeImageUrl(data.image);
    var initial = escapeHtml((data.name || 'C').trim().charAt(0).toUpperCase());
    var visiText = escapeHtml(data.visi ? data.visi : '-');
    var misiList = Array.isArray(data.misi) && data.misi.length > 0 ? data.misi : [];

    modalBody.innerHTML =
      '<div class="text-center">' +
        '<div class="w-24 h-24 mx-auto mb-4 rounded-full overflow-hidden border-4 border-amber-600/60 shadow-lg bg-amber-100 flex items-center justify-center relative">' +
          '<img src="' + safeImage + '" alt="' + safeName + '" class="w-full h-full object-cover" onerror="this.style.display=\'none\'; if(this.nextElementSibling) this.nextElementSibling.style.display=\'flex\';">' +
          '<div class="w-full h-full hidden items-center justify-center bg-amber-900/10 text-amber-950 font-cinzel font-bold text-3xl select-none">' + initial + '</div>' +
        '</div>' +
        '<span class="inline-block px-3.5 py-1 bg-amber-900/15 border border-amber-700/30 rounded-full text-xs font-cinzel font-bold text-amber-950 uppercase tracking-widest mb-1.5 shadow-sm">' +
          safeTitle +
        '</span>' +
        '<h3 class="font-cinzel font-extrabold text-2xl text-[#6e1324] mb-6 tracking-wide drop-shadow-sm">' +
          safeName +
        '</h3>' +
      '</div>' +
      '<div class="mb-5 bg-white/85 border border-amber-800/20 rounded-xl p-5 shadow-sm backdrop-blur-[2px]">' +
        '<div class="flex items-center gap-2.5 mb-2.5">' +
          '<div class="w-3 h-3 rounded-full bg-amber-600 shadow-sm flex-shrink-0"></div>' +
          '<h4 class="font-cinzel font-bold text-amber-950 tracking-wider uppercase text-base">Visi</h4>' +
        '</div>' +
        '<p class="modal-visi-text text-[#2b1810] text-sm md:text-base leading-relaxed pl-5 font-switzer font-medium">"' + visiText + '"</p>' +
      '</div>' +
      '<div class="bg-white/85 border border-amber-800/20 rounded-xl p-5 shadow-sm backdrop-blur-[2px]">' +
        '<div class="flex items-center gap-2.5 mb-3">' +
          '<div class="w-3 h-3 rounded-full bg-[#6e1324] shadow-sm flex-shrink-0"></div>' +
          '<h4 class="font-cinzel font-bold text-[#6e1324] tracking-wider uppercase text-base">Misi</h4>' +
        '</div>' +
        '<ul class="modal-misi-list space-y-2.5 text-[#2b1810] text-sm md:text-base pl-2 font-switzer font-normal">' +
          (misiList.length > 0
            ? misiList.map(function (m) {
                return '<li class="flex items-start gap-2.5 text-[#2b1810]">' +
                  '<svg class="w-4 h-4 text-amber-800 mt-1 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>' +
                  '<span class="leading-relaxed text-[#2b1810]">' + escapeHtml(m) + '</span>' +
                '</li>';
              }).join('')
            : '<li class="text-sm italic text-[#5c4033] pl-4">Belum ada rincian misi.</li>') +
        '</ul>' +
      '</div>';

    modalBody.scrollTop = 0;
    candidateModal.classList.add('active');
    lockBodyScroll();
    window.dispatchEvent(new CustomEvent('pemira:candidate-modal-open'));
  };

  window.closeCandidateModal = function (e) {
    if (!candidateModal) return;
    if (e && e.target !== candidateModal && !(e.target.closest && e.target.closest('.royal-modal-close'))) {
      return;
    }
    candidateModal.classList.remove('active');
    unlockBodyScrollIfNoModal();
  };

  window.openVideoModal = function () {
    if (!videoModal || !ytPlayer) return;
    ytPlayer.src = youtubeUrl;
    videoModal.classList.add('active');
    lockBodyScroll();
  };

  window.closeVideoModal = function (e) {
    if (!videoModal) return;
    if (e && e.target !== videoModal && !(e.target.closest && e.target.closest('.royal-modal-close'))) {
      return;
    }
    if (ytPlayer) ytPlayer.src = '';
    videoModal.classList.remove('active');
    unlockBodyScrollIfNoModal();
  };

  document.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest ? e.target.closest('[data-open-candidate]') : null;
    if (!btn) return;
    window.openCandidateModal(btn.getAttribute('data-open-candidate'));
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setMobileMenuOpen(false);
      window.closeCandidateModal();
      window.closeVideoModal();
    }
  });
})();