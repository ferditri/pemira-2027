import Lenis from "lenis";
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { animate, inView } from "motion";

gsap.registerPlugin(ScrollTrigger);

const EASE_CARD_ENTER: [number, number, number, number] = [0.16, 1, 0.3, 1];
const EASE_HOVER_IN: [number, number, number, number] = [0.16, 1, 0.3, 1];
const EASE_HOVER_OUT: [number, number, number, number] = [0.2, 0.8, 0.2, 1];

export interface SmoothScrollController {
  lenis: Lenis | null;
  isActive: boolean;
  pause: () => void;
  resume: () => void;
  scrollTo: (
    target: number | string | HTMLElement,
    opts?: { offset?: number; duration?: number }
  ) => void;
  destroy: () => void;
}

export function prefersReducedMotion(): boolean {
  if (typeof window === "undefined") return true;
  return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
}

export function isDesktopFinePointer(): boolean {
  if (typeof window === "undefined") return false;
  return (
    window.innerWidth > 768 &&
    window.matchMedia("(any-pointer: fine)").matches
  );
}

/**
 * Lightweight, responsive desktop-only Lenis smooth scroll synced with GSAP ScrollTrigger
 * in a single RAF loop via gsap.ticker. Native touch scroll on mobile is never hijacked.
 */
export function initSmoothScroll(options: {
  headerSelector?: string;
  onScroll?: (scrollY: number, velocity: number) => void;
} = {}): SmoothScrollController {
  const { headerSelector = "#main-navbar", onScroll } = options;

  const fallbackScrollTo = (
    target: number | string | HTMLElement,
    opts?: { offset?: number }
  ) => {
    const offset = opts?.offset ?? 0;
    if (typeof target === "number") {
      window.scrollTo({ top: Math.max(0, target + offset), behavior: "smooth" });
      return;
    }
    const el =
      typeof target === "string"
        ? document.querySelector<HTMLElement>(target)
        : target;
    if (!el) return;
    const top = el.getBoundingClientRect().top + window.scrollY + offset;
    window.scrollTo({ top: Math.max(0, top), behavior: "smooth" });
  };

  if (prefersReducedMotion() || !isDesktopFinePointer()) {
    return {
      lenis: null,
      isActive: false,
      pause: () => {},
      resume: () => {},
      scrollTo: fallbackScrollTo,
      destroy: () => {},
    };
  }

  const lenis = new Lenis({
    lerp: 0.1,
    smoothWheel: true,
    wheelMultiplier: 1.0,
    syncTouch: false,
    autoRaf: false,
  });

  document.documentElement.classList.add("lenis", "lenis-smooth");

  const handleLenisScroll = () => {
    ScrollTrigger.update();
    if (onScroll) {
      onScroll(lenis.scroll, lenis.velocity);
    }
  };
  lenis.on("scroll", handleLenisScroll);

  const tickerCallback = (time: number) => {
    lenis.raf(time * 1000);
  };
  gsap.ticker.add(tickerCallback);
  gsap.ticker.lagSmoothing(0);

  // Intercept internal hash anchor links with Lenis smooth scroll + header offset
  const handleAnchorClick = (event: MouseEvent) => {
    const target = event.target as HTMLElement | null;
    const anchor = target?.closest<HTMLAnchorElement>('a[href^="#"]');
    if (!anchor) return;

    const href = anchor.getAttribute("href");
    if (!href || href === "#") return;

    const dest = document.querySelector<HTMLElement>(href);
    if (!dest) return;

    event.preventDefault();
    let offset = 0;
    if (!dest.classList.contains("pm-sec--pinned")) {
      const header = document.querySelector<HTMLElement>(headerSelector);
      const headerHeight = header ? header.offsetHeight + 24 : 96;
      offset = -headerHeight;
    }

    lenis.scrollTo(dest, { offset, duration: 0.9 });
    if (window.history && window.history.pushState) {
      window.history.pushState(null, "", href);
    }
  };

  document.addEventListener("click", handleAnchorClick);

  let destroyed = false;

  return {
    lenis,
    isActive: true,
    pause: () => {
      if (!destroyed) {
        lenis.stop();
      }
    },
    resume: () => {
      if (!destroyed) {
        lenis.start();
      }
    },
    scrollTo: (target, opts) => {
      if (destroyed) {
        fallbackScrollTo(target, opts);
        return;
      }
      lenis.scrollTo(target, {
        offset: opts?.offset ?? 0,
        duration: opts?.duration ?? 0.8,
      });
    },
    destroy: () => {
      if (destroyed) return;
      destroyed = true;
      document.removeEventListener("click", handleAnchorClick);
      gsap.ticker.remove(tickerCallback);
      lenis.off("scroll", handleLenisScroll);
      lenis.destroy();
      document.documentElement.classList.remove("lenis", "lenis-smooth");
    },
  };
}

/**
 * GSAP ScrollTrigger word-by-word masked reveal on [data-reveal-words] headings.
 * Separates DOM writes (splitting) and layout reads (ScrollTrigger creation/refresh)
 * across animation frames to prevent forced reflows.
 */
export function setupWordReveals(root: ParentNode = document): () => void {
  if (prefersReducedMotion()) return () => {};

  const headings = Array.from(
    root.querySelectorAll<HTMLElement>("[data-reveal-words]")
  );
  if (!headings.length) return () => {};

  // Phase 1 (DOM Writes only): split words into accessible masked spans
  const splitTargets: Array<{ el: HTMLElement; inners: HTMLElement[] }> = [];

  for (const el of headings) {
    if (el.dataset.wordsSplit === "1") continue;

    const rawText = (el.textContent ?? "").replace(/\s+/g, " ").trim();
    if (!rawText) continue;

    el.dataset.wordsSplit = "1";
    el.setAttribute("aria-label", rawText);

    const words = rawText.split(" ");
    const fragment = document.createDocumentFragment();
    const inners: HTMLElement[] = [];

    words.forEach((word, index) => {
      const mask = document.createElement("span");
      mask.className = "word-mask";
      mask.setAttribute("aria-hidden", "true");

      const inner = document.createElement("span");
      inner.className = "word-inner";
      inner.textContent = word;

      mask.appendChild(inner);
      fragment.appendChild(mask);
      inners.push(inner);

      if (index < words.length - 1) {
        fragment.appendChild(document.createTextNode(" "));
      }
    });

    el.textContent = "";
    el.appendChild(fragment);
    splitTargets.push({ el, inners });
  }

  const tweens: gsap.core.Tween[] = [];
  let cancelled = false;
  let rafId = 0;

  // Phase 2 (separate RAF): bind GSAP ScrollTrigger & refresh after layout settles
  rafId = window.requestAnimationFrame(() => {
    if (cancelled) return;

    for (const { el, inners } of splitTargets) {
      // Skip elements hidden by responsive breakpoints (e.g. md:hidden / hidden md:block)
      if (el.offsetParent === null) continue;

      const tween = gsap.fromTo(
        inners,
        {
          yPercent: 115,
          opacity: 0,
          rotate: 2.5,
        },
        {
          yPercent: 0,
          opacity: 1,
          rotate: 0,
          duration: 0.76,
          stagger: 0.085,
          ease: "power4.out",
          force3D: true,
          scrollTrigger: {
            trigger: el,
            start: "top 88%",
            toggleActions: "play none none reverse",
          },
        }
      );

      tweens.push(tween);
    }

    ScrollTrigger.refresh();

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(() => {
        if (!cancelled) {
          ScrollTrigger.refresh();
        }
      });
    }
  });

  return () => {
    cancelled = true;
    if (rafId) {
      window.cancelAnimationFrame(rafId);
    }
    for (const tween of tweens) {
      tween.scrollTrigger?.kill();
      tween.kill();
    }
  };
}

/**
 * Motion WAAPI staggered card entrance + tactile desktop hover on `.motion-card`.
 * Uses dataset.motionBound guard to prevent double-binding on dynamic re-renders.
 */
export function setupMotionCards(root: ParentNode = document): () => void {
  if (prefersReducedMotion()) return () => {};

  const cards = Array.from(root.querySelectorAll<HTMLElement>(".motion-card"));
  if (!cards.length) return () => {};

  const cleanups: Array<() => void> = [];

  // Group cards by nearest .motion-card-grid (or parentElement) so stagger index resets cleanly per grid
  const groups = new Map<Element | null, HTMLElement[]>();
  for (const card of cards) {
    if (card.dataset.motionBound === "1") continue;
    if (card.offsetParent === null) continue;
    const container = card.closest(".motion-card-grid") ?? card.parentElement;
    const list = groups.get(container) ?? [];
    list.push(card);
    groups.set(container, list);
  }

  for (const groupCards of groups.values()) {
    groupCards.forEach((card, index) => {
      card.dataset.motionBound = "1";

      const isSliderCard = Boolean(
        card.closest("[data-motion-slider], .horizontal-slider")
      );
      const hoverY = isSliderCard ? -6 : -8;
      const hoverScale = isSliderCard ? 1.015 : 1.02;
      const delay = Math.min((index % 3) * 0.08, 0.24);

      let entered = false;
      let activeControl: ReturnType<typeof animate> | null = null;
      let stopInView: (() => void) | null = null;

      const finishToRest = (ctrl: ReturnType<typeof animate>) => {
        if (activeControl !== ctrl) return;
        card.style.opacity = "1";
        card.style.transform = "";
        ctrl.cancel();
        activeControl = null;
      };

      const runEntrance = () => {
        if (entered) return;
        entered = true;
        stopInView?.();
        stopInView = null;

        activeControl?.cancel();
        const ctrl = animate(
          card,
          { opacity: [0, 1], y: [34, 0], scale: [0.95, 1] },
          { duration: 0.6, delay, ease: EASE_CARD_ENTER }
        );
        activeControl = ctrl;

        ctrl.finished
          .then(() => finishToRest(ctrl))
          .catch(() => {
            if (activeControl === ctrl) {
              card.style.opacity = "1";
              card.style.transform = "";
              activeControl = null;
            }
          });
      };

      const rect = card.getBoundingClientRect();
      if (rect.bottom <= 0) {
        entered = true;
        card.style.opacity = "1";
        card.style.transform = "";
      } else if (rect.top < window.innerHeight * 0.96) {
        runEntrance();
      } else {
        card.style.opacity = "0";
        card.style.transform = "translateY(34px) scale(0.95)";

        stopInView = inView(
          card,
          () => {
            runEntrance();
          },
          { amount: 0.12 }
        );
        cleanups.push(() => {
          stopInView?.();
          stopInView = null;
        });
      }

      const handlePointerEnter = (e: PointerEvent) => {
        if (e.pointerType === "touch") return;
        entered = true;
        stopInView?.();
        stopInView = null;

        activeControl?.stop();
        const ctrl = animate(
          card,
          { opacity: 1, y: hoverY, scale: hoverScale },
          { duration: 0.24, ease: EASE_HOVER_IN }
        );
        activeControl = ctrl;

        ctrl.finished
          .then(() => {
            if (activeControl === ctrl) {
              card.style.opacity = "1";
            }
          })
          .catch(() => {
            if (activeControl === ctrl) {
              card.style.opacity = "1";
            }
          });
      };

      const handlePointerLeave = (e: PointerEvent) => {
        if (e.pointerType === "touch") return;
        entered = true;
        stopInView?.();
        stopInView = null;

        activeControl?.stop();
        const ctrl = animate(
          card,
          { opacity: 1, y: 0, scale: 1 },
          { duration: 0.28, ease: EASE_HOVER_OUT }
        );
        activeControl = ctrl;

        ctrl.finished
          .then(() => finishToRest(ctrl))
          .catch(() => {
            if (activeControl === ctrl) {
              card.style.opacity = "1";
              card.style.transform = "";
              activeControl = null;
            }
          });
      };

      card.addEventListener("pointerenter", handlePointerEnter);
      card.addEventListener("pointerleave", handlePointerLeave);

      cleanups.push(() => {
        card.removeEventListener("pointerenter", handlePointerEnter);
        card.removeEventListener("pointerleave", handlePointerLeave);
        activeControl?.stop();
        delete card.dataset.motionBound;
      });
    });
  }

  return () => {
    for (const cleanup of cleanups) {
      cleanup();
    }
  };
}
