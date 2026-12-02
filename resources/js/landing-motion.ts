import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { animate, inView, stagger } from "motion";
import {
  initSmoothScroll,
  prefersReducedMotion,
  setupMotionCards,
  setupWordReveals,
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
      background: "linear-gradient(90deg, #b27318 0%, #f7ca62 50%, #ffe699 100%)",
      boxShadow: "0 0 10px rgba(247, 202, 98, 0.65)",
      transformOrigin: "left center",
      transform: "scaleX(0)",
      zIndex: "60",
      pointerEvents: "none",
    });
    document.body.appendChild(bar);
  }

  // Use scrub: true when Lenis is active to prevent double-smoothing lag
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

function initHeroMotion(useInstantScrub: boolean): gsap.core.Tween | null {
  const nav = document.getElementById("main-navbar");
  if (nav) {
    animateCleanly(
      [nav],
      { opacity: [0, 1], y: [-12, 0] },
      { duration: 0.5, ease: EASE_EXPO }
    );
  }

  const heroTitle = document.querySelector<HTMLElement>(
    ".hero-layered-overlay .hero-title-graphic"
  );
  const heroTagline = document.querySelector<HTMLElement>(
    ".hero-layered-overlay .hero-tagline-text"
  );
  const heroActions = document.querySelector<HTMLElement>(
    ".hero-layered-overlay > div"
  );

  if (heroTitle) {
    animateCleanly(
      [heroTitle],
      {
        opacity: [0, 1],
        y: [26, 0],
        scale: [0.92, 1],
        filter: ["blur(6px)", "blur(0px)"],
      },
      { duration: 0.72, ease: EASE_EXPO }
    );
  }

  const subItems = [heroTagline, heroActions].filter(
    (el): el is HTMLElement => el !== null
  );
  if (subItems.length) {
    animateCleanly(
      subItems,
      { opacity: [0, 1], y: [22, 0] },
      { duration: 0.6, delay: stagger(0.12, { startDelay: 0.16 }), ease: EASE_EXPO }
    );
  }

  // Subtle scroll-linked parallax on desktop hero artwork via GSAP ScrollTrigger
  const heroSection = document.getElementById("hero");
  const heroOverlay = document.querySelector<HTMLElement>(".hero-layered-overlay");
  if (heroSection && heroOverlay && window.innerWidth > 768) {
    return gsap.to(heroOverlay, {
      y: 64,
      opacity: 0.25,
      ease: "none",
      scrollTrigger: {
        trigger: heroSection,
        start: "top top",
        end: "bottom top",
        scrub: useInstantScrub ? true : 0.5,
      },
    });
  }

  return null;
}

function observeReveal(
  target: HTMLElement | string,
  selector: string,
  options: {
    y?: number;
    scale?: number;
    staggerDelay?: number;
    amount?: "some" | "all" | number;
  } = {}
): () => void {
  const { y = 24, scale = 1, staggerDelay = 0.08, amount = 0.1 } = options;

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

  const triggerReveal = () => {
    if (container.dataset.secondaryMotionDone === "1") return;
    container.dataset.secondaryMotionDone = "1";

    const items = getVisibleItems();
    const keyframes =
      scale !== 1
        ? { opacity: [0, 1], y: [y, 0], scale: [scale, 1] }
        : { opacity: [0, 1], y: [y, 0] };

    animateCleanly(items, keyframes, {
      duration: 0.6,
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

function initSecondaryReveals(): Array<() => void> {
  const cleanups: Array<() => void> = [];

  // 1. Tentang PEMIRA — divider & description paragraphs (heading handled by GSAP word reveal)
  cleanups.push(
    observeReveal("#tentang", ".parchment-divider, .space-y-6 > p", {
      y: 24,
      staggerDelay: 0.09,
      amount: 0.12,
    })
  );

  // 2. Kandidat — decorative corner ornaments (headings by GSAP, cards by .motion-card)
  const candidateBoxes = document.querySelectorAll<HTMLElement>(
    "#kandidat .candidate-frame-box"
  );
  candidateBoxes.forEach((box) => {
    cleanups.push(
      observeReveal(box, ".corner-ornament", {
        y: 16,
        scale: 0.94,
        staggerDelay: 0.05,
        amount: 0.06,
      })
    );
  });

  // 3. Tutorial Voting — subtitle & ornate video frame (heading by GSAP word reveal)
  cleanups.push(
    observeReveal("#voting", "p, .video-ornate-container", {
      y: 28,
      scale: 0.96,
      staggerDelay: 0.1,
      amount: 0.1,
    })
  );

  // 4. Jadwal Pelaksanaan — badges (headings by GSAP, cards by .motion-card)
  const desktopTimeline = document.querySelector<HTMLElement>(
    "#jadwal .timeline-layered-container"
  );
  if (desktopTimeline) {
    cleanups.push(
      observeReveal(desktopTimeline, ".timeline-badge-circle", {
        y: 22,
        scale: 0.9,
        staggerDelay: 0.08,
        amount: 0.15,
      })
    );
  }

  // 5. Footer entrance
  cleanups.push(
    observeReveal(
      "footer.footer-royal",
      "img, .footer-rectangle-panel .flex, .footer-rectangle-panel p",
      { y: 20, staggerDelay: 0.08, amount: 0.1 }
    )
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
  const heroParallaxTween = initHeroMotion(smoothScroll.isActive);
  const cleanupWordReveals = setupWordReveals(document);
  const cleanupMotionCards = setupMotionCards(document);
  const secondaryCleanups = initSecondaryReveals();
  const cleanupModalMotion = initModalMotion();

  const handleWindowLoad = () => {
    ScrollTrigger.refresh();
  };
  if (document.readyState !== "complete") {
    window.addEventListener("load", handleWindowLoad, { once: true });
  }

  const destroyAll = () => {
    window.removeEventListener("load", handleWindowLoad);
    cleanupWordReveals();
    cleanupMotionCards();
    cleanupModalMotion();
    for (const fn of secondaryCleanups) {
      fn();
    }
    progressTween?.scrollTrigger?.kill();
    progressTween?.kill();
    heroParallaxTween?.scrollTrigger?.kill();
    heroParallaxTween?.kill();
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
