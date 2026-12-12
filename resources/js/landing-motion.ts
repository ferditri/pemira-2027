import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { animate, inView, stagger } from "motion";
import {
  initSmoothScroll,
  isDesktopFinePointer,
  prefersReducedMotion,
  type SmoothScrollController,
} from "./lib/editorialMotion";

gsap.registerPlugin(ScrollTrigger);

declare global {
  interface Window {
    __PEMIRA_SCROLL__?: {
      pause: () => void;
      resume: () => void;
      isActive: boolean;
    };
  }
}

const EASE_EXPO: [number, number, number, number] = [0.16, 1, 0.3, 1];

function primeHidden(elements: HTMLElement[], yOffset = 24, scale = 1) {
  for (const el of elements) {
    el.style.opacity = "0";
    el.style.transform =
      scale !== 1
        ? `translateY(${yOffset}px) scale(${scale})`
        : `translateY(${yOffset}px)`;
  }
}

function animateCleanly(
  elements: HTMLElement[],
  keyframes: Record<string, unknown>,
  options: Record<string, unknown>
) {
  if (!elements.length) return;

  for (const el of elements) {
    el.style.transition = "none";
  }

  const controls = animate(elements, keyframes as any, options as any);
  controls.finished
    .then(() => {
      for (const el of elements) {
        el.style.opacity = "1";
        el.style.transform = "";
        el.style.filter = "";
        el.style.transition = "";
      }
      controls.cancel();
    })
    .catch(() => {
      for (const el of elements) {
        el.style.opacity = "1";
        el.style.transform = "";
        el.style.filter = "";
        el.style.transition = "";
      }
    });
}

function initScrollProgressBar(useInstantScrub: boolean): gsap.core.Tween | null {
  let bar = document.getElementById("pemira-scroll-progress");
  if (!bar) {
    bar = document.createElement("div");
    bar.id = "pemira-scroll-progress";
    bar.setAttribute("aria-hidden", "true");
    Object.assign(bar.style, {
      position: "fixed",
      top: "0",
      left: "0",
      right: "0",
      height: "3px",
      background: "linear-gradient(90deg, #b27318 0%, #f8d88c 50%, #fff3c4 100%)",
      boxShadow: "0 0 12px rgba(248, 216, 140, 0.7)",
      transformOrigin: "left center",
      transform: "scaleX(0)",
      zIndex: "60",
      pointerEvents: "none",
    });
    document.body.appendChild(bar);
  }

  return gsap.to(bar, {
    scaleX: 1,
    ease: "none",
    scrollTrigger: {
      trigger: document.documentElement,
      start: "top top",
      end: "bottom bottom",
      scrub: useInstantScrub ? true : 0.25,
    },
  });
}

function initHeroMotion(useInstantScrub: boolean): gsap.core.Tween[] {
  const tweens: gsap.core.Tween[] = [];

  const nav = document.getElementById("main-navbar");
  if (nav) {
    animateCleanly(
      [nav],
      { opacity: [0, 1], y: [-18, 0] },
      { duration: 0.55, ease: EASE_EXPO }
    );
  }

  const heroEyebrow = document.querySelector<HTMLElement>("#hero .pm-eyebrow");
  const heroTitle = document.querySelector<HTMLElement>("#hero .pm-hero__title");
  const heroDesc = document.querySelector<HTMLElement>("#hero .pm-hero__desc");
  const heroCta = document.querySelector<HTMLElement>("#hero .pm-hero__cta");
  const heroChips = document.querySelector<HTMLElement>("#hero .pm-chips");
  const heroCountdown = document.getElementById("pmCountdown");

  if (heroEyebrow) {
    animateCleanly(
      [heroEyebrow],
      { opacity: [0, 1], y: [14, 0] },
      { duration: 0.52, delay: 0.05, ease: EASE_EXPO }
    );
  }

  if (heroTitle) {
    animateCleanly(
      [heroTitle],
      {
        opacity: [0, 1],
        y: [28, 0],
        scale: [0.95, 1],
        filter: ["blur(6px)", "blur(0px)"],
      },
      { duration: 0.78, delay: 0.1, ease: EASE_EXPO }
    );
  }

  const cascadeItems = [heroDesc, heroCta, heroChips, heroCountdown].filter(
    (el): el is HTMLElement => el !== null
  );
  if (cascadeItems.length) {
    animateCleanly(
      cascadeItems,
      { opacity: [0, 1], y: [22, 0] },
      { duration: 0.64, delay: stagger(0.09, { startDelay: 0.2 }), ease: EASE_EXPO }
    );
  }

  const heroSection = document.getElementById("hero");
  const knightL = document.querySelector<HTMLElement>("#hero .pm-knight--l");
  const knightR = document.querySelector<HTMLElement>("#hero .pm-knight--r");
  const heroInner = document.querySelector<HTMLElement>("#hero .pm-hero__inner");

  // Semua komponen transform di-set eksplisit (rotation, scaleX, scaleY, skewX)
  // supaya GSAP tidak mewarisi sisa hasil membaca transform CSS (mis. gambar terbalik).
  // CSS: kiri = rotate(9.63deg); kanan = scaleX(-1) rotate(9.63deg),
  // yang di GSAP setara dengan rotation: -9.63 + scaleX: -1.
  if (knightL && window.innerWidth > 1180) {
    tweens.push(
      gsap.fromTo(
        knightL,
        { opacity: 0, x: -48, rotation: 9.63, scaleX: 1, scaleY: 1, skewX: 0 },
        {
          opacity: 1,
          x: 0,
          rotation: 9.63,
          scaleX: 1,
          scaleY: 1,
          skewX: 0,
          duration: 0.95,
          delay: 0.12,
          ease: "power3.out",
        }
      )
    );
  }

  if (knightR && window.innerWidth > 1180) {
    tweens.push(
      gsap.fromTo(
        knightR,
        { opacity: 0, x: 48, rotation: -9.63, scaleX: -1, scaleY: 1, skewX: 0 },
        {
          opacity: 1,
          x: 0,
          rotation: -9.63,
          scaleX: -1,
          scaleY: 1,
          skewX: 0,
          duration: 0.95,
          delay: 0.12,
          ease: "power3.out",
        }
      )
    );
  }

  if (heroSection && isDesktopFinePointer()) {
    if (heroInner) {
      tweens.push(
        gsap.to(heroInner, {
          y: 48,
          opacity: 0.3,
          ease: "none",
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: useInstantScrub ? true : 0.45,
          },
        })
      );
    }

    if (knightL && window.innerWidth > 1180) {
      tweens.push(
        gsap.to(knightL, {
          y: 70,
          ease: "none",
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: useInstantScrub ? true : 0.45,
          },
        })
      );
    }

    if (knightR && window.innerWidth > 1180) {
      tweens.push(
        gsap.to(knightR, {
          y: 70,
          ease: "none",
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: useInstantScrub ? true : 0.45,
          },
        })
      );
    }
  }

  return tweens;
}

function observeReveal(
  target: HTMLElement | string,
  selector: string,
  options: {
    y?: number;
    scale?: number;
    duration?: number;
    staggerDelay?: number;
    amount?: "some" | "all" | number;
  } = {}
): () => void {
  const {
    y = 26,
    scale = 1,
    duration = 0.65,
    staggerDelay = 0.08,
    amount = 0.12,
  } = options;

  const container =
    typeof target === "string"
      ? document.querySelector<HTMLElement>(target)
      : target;
  if (!container) return () => {};

  const getVisibleItems = () =>
    Array.from(container.querySelectorAll<HTMLElement>(selector)).filter(
      (el) => el.offsetParent !== null
    );

  const initialItems = getVisibleItems();
  if (!initialItems.length) return () => {};

  // Penanda per panggilan (bukan per container), supaya beberapa reveal
  // pada container yang sama (mis. ribbon + kartu) tidak saling membatalkan.
  let done = false;

  const triggerReveal = () => {
    if (done) return;
    done = true;

    const items = getVisibleItems();
    const keyframes =
      scale !== 1
        ? { opacity: [0, 1], y: [y, 0], scale: [scale, 1] }
        : { opacity: [0, 1], y: [y, 0] };

    animateCleanly(items, keyframes, {
      duration,
      delay: stagger(staggerDelay),
      ease: EASE_EXPO,
    });
  };

  const rect = container.getBoundingClientRect();
  if (rect.top < window.innerHeight * 0.96) {
    triggerReveal();
    return () => {};
  }

  primeHidden(initialItems, y, scale);

  return inView(
    container,
    () => {
      triggerReveal();
    },
    { amount }
  );
}

function initSectionReveals(): Array<() => void> {
  const cleanups: Array<() => void> = [];

  // Marquee entrance (animasikan group, bukan track, agar tidak bentrok
  // dengan animasi CSS pada .pm-marquee__track)
  cleanups.push(
    observeReveal(".pm-marquee", ".pm-marquee__group", {
      y: 0,
      duration: 0.6,
      amount: 0.1,
    })
  );

  // Candidate sections (BEM & BLM): ribbons + 3D stacked cards
  document.querySelectorAll<HTMLElement>(".pm-cand").forEach((section) => {
    cleanups.push(
      observeReveal(section, ".pm-ribbon-wrap", {
        y: 24,
        scale: 0.94,
        duration: 0.65,
        amount: 0.12,
      })
    );
    cleanups.push(
      observeReveal(section, ".pm-card", {
        y: 36,
        scale: 0.95,
        duration: 0.7,
        staggerDelay: 0.09,
        amount: 0.08,
      })
    );
  });

  // Cara Memilih: title plate, video card, steps container & step items
  cleanups.push(
    observeReveal("#voting", ".pm-plate", {
      y: 24,
      scale: 0.95,
      duration: 0.65,
      amount: 0.15,
    })
  );
  cleanups.push(
    observeReveal("#voting", ".pm-video, .pm-steps", {
      y: 28,
      scale: 0.97,
      duration: 0.68,
      staggerDelay: 0.12,
      amount: 0.1,
    })
  );
  cleanups.push(
    observeReveal("#voting .pm-steps", ".pm-step", {
      y: 18,
      duration: 0.55,
      staggerDelay: 0.08,
      amount: 0.12,
    })
  );

  // Jadwal Pelaksanaan: title plate, 3D stage & controls
  cleanups.push(
    observeReveal("#jadwal", ".pm-plate", {
      y: 24,
      scale: 0.95,
      duration: 0.65,
      amount: 0.15,
    })
  );
  cleanups.push(
    observeReveal("#jadwal", ".pm-stage-wrap, .pm-carousel-ctrl", {
      y: 28,
      scale: 0.96,
      duration: 0.72,
      staggerDelay: 0.12,
      amount: 0.1,
    })
  );

  // Final CTA
  cleanups.push(
    observeReveal(".pm-cta", ".pm-plate, .pm-btn", {
      y: 24,
      scale: 0.95,
      duration: 0.65,
      staggerDelay: 0.1,
      amount: 0.15,
    })
  );

  // Footer panel & columns
  cleanups.push(
    observeReveal(".pm-footer", ".pm-footer__panel", {
      y: 28,
      duration: 0.68,
      amount: 0.08,
    })
  );
  cleanups.push(
    observeReveal(".pm-footer__panel", ".pm-brand, .pm-footer__cols > div", {
      y: 18,
      duration: 0.55,
      staggerDelay: 0.08,
      amount: 0.1,
    })
  );

  return cleanups;
}

function initModalMotion(): () => void {
  const handler = () => {
    const items = Array.from(
      document.querySelectorAll<HTMLElement>("#modal-body > div")
    );
    if (!items.length) return;

    animateCleanly(
      items,
      { opacity: [0, 1], y: [18, 0], scale: [0.97, 1] },
      { duration: 0.45, delay: stagger(0.07), ease: EASE_EXPO }
    );
  };

  window.addEventListener("pemira:candidate-modal-open", handler);
  return () => window.removeEventListener("pemira:candidate-modal-open", handler);
}

function initLandingMotion() {
  if (prefersReducedMotion()) {
    // Pastikan elemen hero yang disembunyikan CSS (.pm-motion) kembali terlihat
    document.documentElement.classList.remove("pm-motion");
    window.__PEMIRA_SCROLL__ = {
      pause: () => {},
      resume: () => {},
      isActive: false,
    };
    return;
  }

  const navbar = document.getElementById("main-navbar");
  const smoothScroll: SmoothScrollController = initSmoothScroll({
    headerSelector: "#main-navbar",
    onScroll: (scrollY) => {
      if (navbar) {
        navbar.classList.toggle("scrolled", scrollY > 40);
      }
    },
  });

  window.__PEMIRA_SCROLL__ = {
    pause: smoothScroll.pause,
    resume: smoothScroll.resume,
    isActive: smoothScroll.isActive,
  };

  const progressTween = initScrollProgressBar(smoothScroll.isActive);
  const heroTweens = initHeroMotion(smoothScroll.isActive);
  const sectionCleanups = initSectionReveals();
  const cleanupModalMotion = initModalMotion();

  const handleWindowLoad = () => {
    ScrollTrigger.refresh();
  };
  if (document.readyState !== "complete") {
    window.addEventListener("load", handleWindowLoad, { once: true });
  }

  const destroyAll = () => {
    window.removeEventListener("load", handleWindowLoad);
    cleanupModalMotion();
    for (const fn of sectionCleanups) {
      fn();
    }
    progressTween?.scrollTrigger?.kill();
    progressTween?.kill();
    for (const tween of heroTweens) {
      tween.scrollTrigger?.kill();
      tween.kill();
    }
    ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
    smoothScroll.destroy();
  };

  window.addEventListener("pagehide", destroyAll, { once: true });
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initLandingMotion);
} else {
  initLandingMotion();
}