import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { animate, inView, stagger } from "motion";
import {
  initSmoothScroll,
  prefersReducedMotion,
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
    __PEMIRA_SCHEDULE_PINNED__?: boolean;
  }
}

const EASE_EXPO: [number, number, number, number] = [0.16, 1, 0.3, 1];
const EASE_HOVER_OUT: [number, number, number, number] = [0.22, 1, 0.36, 1];

function hasAnyFinePointer(): boolean {
  return (
    typeof window !== "undefined" &&
    window.matchMedia("(any-pointer: fine)").matches
  );
}

function primeHidden(elements: HTMLElement[], yOffset = 32, scale = 1) {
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
  options: Record<string, unknown>,
  onRegisterControl?: (el: HTMLElement, ctrl: ReturnType<typeof animate>) => void
) {
  if (!elements.length) return;

  for (const el of elements) {
    el.style.transition = "none";
    el.style.willChange = "transform, opacity";
  }

  const touchTransform = "y" in keyframes || "scale" in keyframes || "rotate" in keyframes;
  const controls = animate(elements, keyframes as any, options as any);
  if (onRegisterControl) {
    for (const el of elements) {
      onRegisterControl(el, controls);
    }
  }

  const cleanup = () => {
    controls.cancel();
    for (const el of elements) {
      el.style.opacity = "1";
      el.style.removeProperty("will-change");
      if (touchTransform) {
        el.style.removeProperty("transform");
      }
      el.style.removeProperty("filter");
      el.style.removeProperty("transition");
    }
  };
  controls.finished.then(cleanup).catch(cleanup);
}

/**
 * Garis progres scroll 3px berwarna emas di bagian paling atas viewport.
 */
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
      transformOrigin: "left center",
      transform: "scaleX(0)",
      willChange: "transform",
      contain: "strict",
      zIndex: "60",
      pointerEvents: "none",
    });
    document.body.appendChild(bar);
  }

  return gsap.to(bar, {
    scaleX: 1,
    ease: "none",
    force3D: true,
    scrollTrigger: {
      trigger: document.documentElement,
      start: "top top",
      end: "bottom bottom",
      scrub: useInstantScrub ? true : 0.25,
    },
  });
}

/**
 * Memecah judul hero per kata sambil menjaga huruf kaligrafi emas `.pm-hero__drop`
 * menyatu di dalam kata pertama agar tidak terpotong.
 */
function animateHeroTitleWords(heroTitle: HTMLElement) {
  if (heroTitle.dataset.wordsSplit === "1") {
    animateCleanly([heroTitle], { opacity: [0, 1], y: [24, 0] }, { duration: 0.7, ease: EASE_EXPO });
    return;
  }

  const rawText = (heroTitle.textContent ?? "").replace(/\s+/g, " ").trim();
  if (!rawText) return;

  const dropEl = heroTitle.querySelector<HTMLElement>(".pm-hero__drop");
  heroTitle.dataset.wordsSplit = "1";
  heroTitle.setAttribute("aria-label", rawText);

  const tokens: Array<{ node: Node }> = [];

  if (dropEl) {
    // Ambil sisa kata setelah huruf dropcap pertama (mis. "P" + "emilihan")
    let afterDrop = "";
    let node: ChildNode | null = dropEl.nextSibling;
    while (node) {
      if (node.nodeType === Node.TEXT_NODE) {
        afterDrop += node.textContent ?? "";
      } else {
        afterDrop += node.textContent ?? "";
      }
      node = node.nextSibling;
    }

    const normalized = afterDrop.replace(/\s+/g, " ").trimStart();
    const parts = normalized.split(" ");
    const firstRemainder = parts.shift() ?? "";

    const firstFrag = document.createDocumentFragment();
    firstFrag.appendChild(dropEl.cloneNode(true));
    if (firstRemainder) {
      firstFrag.appendChild(document.createTextNode(firstRemainder));
    }
    tokens.push({ node: firstFrag });

    for (const w of parts) {
      if (w) tokens.push({ node: document.createTextNode(w) });
    }
  } else {
    for (const w of rawText.split(" ")) {
      if (w) tokens.push({ node: document.createTextNode(w) });
    }
  }

  const fragment = document.createDocumentFragment();
  const inners: HTMLElement[] = [];

  tokens.forEach((tok, idx) => {
    const mask = document.createElement("span");
    mask.className = "word-mask";
    mask.setAttribute("aria-hidden", "true");

    const inner = document.createElement("span");
    inner.className = "word-inner";
    inner.appendChild(tok.node);

    mask.appendChild(inner);
    fragment.appendChild(mask);
    inners.push(inner);

    if (idx < tokens.length - 1) {
      fragment.appendChild(document.createTextNode(" "));
    }
  });

  heroTitle.textContent = "";
  heroTitle.appendChild(fragment);

  animateCleanly(
    inners,
    { opacity: [0, 1], y: [34, 0], rotate: [2, 0] },
    { duration: 0.78, delay: stagger(0.075, { startDelay: 0.08 }), ease: EASE_EXPO }
  );
}

function initHeroEntrance(): gsap.core.Tween[] {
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
  const heroCountdown = document.getElementById("pmCountdown");

  if (heroEyebrow) {
    animateCleanly(
      [heroEyebrow],
      { opacity: [0, 1], y: [14, 0] },
      { duration: 0.52, delay: 0.05, ease: EASE_EXPO }
    );
  }

  if (heroTitle) {
    animateHeroTitleWords(heroTitle);
  }

  const cascadeItems = [heroDesc, heroCta, heroCountdown].filter(
    (el): el is HTMLElement => el !== null
  );
  if (cascadeItems.length) {
    animateCleanly(
      cascadeItems,
      { opacity: [0, 1], y: [22, 0] },
      { duration: 0.64, delay: stagger(0.09, { startDelay: 0.24 }), ease: EASE_EXPO }
    );
  }

  const knightL = document.querySelector<HTMLElement>("#hero .pm-knight--l");
  const knightR = document.querySelector<HTMLElement>("#hero .pm-knight--r");

  if (knightL && knightL.offsetParent !== null) {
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

  if (knightR && knightR.offsetParent !== null) {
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

  return tweens;
}

/**
 * Orkestrasi fitur scroll desktop (>= 1024px & pointer fine):
 * 1. Hero multi-layer parallax (ksatria, konten, sparkle)
 * 2. Parallax latar tiap section (`.pm-sec__bg`) & header ribbon/plate non-pin
 * 3. Pinned Section `#voting` (Cara Memilih vertical stepper)
 * 4. Pinned Horizontal Scroll `#jadwal` (7 tahapan jadwal pelaksanaan)
 */
function initDesktopScrollScenes(
  smoothScroll: SmoothScrollController
): () => void {
  const mm = gsap.matchMedia();
  const useInstantScrub = smoothScroll.isActive;
  const scrubVal = useInstantScrub ? true : 0.45;

  mm.add("(min-width: 1024px) and (any-pointer: fine)", () => {
    const cleanups: Array<() => void> = [];

    // 1. Hero 3-layer depth parallax
    const heroSection = document.getElementById("hero");
    const heroInner = document.querySelector<HTMLElement>("#hero .pm-hero__inner");
    const knightL = document.querySelector<HTMLElement>("#hero .pm-knight--l");
    const knightR = document.querySelector<HTMLElement>("#hero .pm-knight--r");
    const sparkles = Array.from(
      document.querySelectorAll<HTMLElement>("#hero .pm-sparkle")
    );

    if (heroSection) {
      if (heroInner) {
        gsap.to(heroInner, {
          y: 84,
          opacity: 0.28,
          scale: 0.96,
          ease: "none",
          force3D: true,
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: scrubVal,
          },
        });
      }

      if (knightL && knightL.offsetParent !== null) {
        gsap.to(knightL, {
          y: 150,
          ease: "none",
          force3D: true,
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: scrubVal,
          },
        });
      }

      if (knightR && knightR.offsetParent !== null) {
        gsap.to(knightR, {
          y: 150,
          ease: "none",
          force3D: true,
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: scrubVal,
          },
        });
      }

      if (sparkles.length) {
        gsap.to(sparkles, {
          y: -65,
          ease: "none",
          force3D: true,
          scrollTrigger: {
            trigger: heroSection,
            start: "top top",
            end: "bottom top",
            scrub: scrubVal,
          },
        });
      }
    }

    // 2. Parallax background & header non-pinned sections
    document.querySelectorAll<HTMLElement>(".pm-sec").forEach((sec) => {
      const bg = sec.querySelector<HTMLElement>(".pm-sec__bg");
      if (!bg) return;

      const isHero = sec.id === "hero";
      gsap.fromTo(
        bg,
        { yPercent: isHero ? 0 : -10 },
        {
          yPercent: 10,
          ease: "none",
          force3D: true,
          scrollTrigger: {
            trigger: sec,
            start: isHero ? "top top" : "top bottom",
            end: "bottom top",
            scrub: scrubVal,
          },
        }
      );
    });

    document
      .querySelectorAll<HTMLElement>(".pm-cand .pm-ribbon-wrap, .pm-cta .pm-plate")
      .forEach((header) => {
        if (header.offsetParent === null) return;
        gsap.fromTo(
          header,
          { y: 24 },
          {
            y: -24,
            ease: "none",
            force3D: true,
            scrollTrigger: {
              trigger: header,
              start: "top bottom",
              end: "bottom top",
              scrub: scrubVal,
            },
          }
        );
      });

    // 3. Pinned Section: Cara Memilih (#voting)
    const votingSec = document.getElementById("voting");
    const votingPin = votingSec?.querySelector<HTMLElement>(".pm-how__pin");
    const howProgress = document.getElementById("pmHowProgress");
    const howSteps = Array.from(
      votingSec?.querySelectorAll<HTMLElement>(".pm-step") ?? []
    );

    if (votingSec && votingPin && howSteps.length) {
      votingSec.classList.add("is-pin-active");
      let activeStepIdx = -1;

      const applyActiveStep = (idx: number) => {
        if (idx === activeStepIdx) return;
        activeStepIdx = idx;

        howSteps.forEach((step, i) => {
          step.classList.toggle("is-step-active", i === idx);
          step.classList.toggle("is-step-passed", i < idx);
        });
      };

      applyActiveStep(0);

      const howTrigger = ScrollTrigger.create({
        trigger: votingPin,
        start: "top top",
        end: "+=110%",
        pin: true,
        scrub: useInstantScrub ? true : 0.45,
        anticipatePin: 1,
        invalidateOnRefresh: true,
        onUpdate(self) {
          if (howProgress) {
            const scaleVal = (0.12 + self.progress * 0.88).toFixed(4);
            howProgress.style.transform = `scaleY(${scaleVal})`;
          }
          const idx = Math.min(
            howSteps.length - 1,
            Math.floor(self.progress * howSteps.length)
          );
          applyActiveStep(idx);
        },
      });

      const stepClickHandlers: Array<() => void> = [];
      howSteps.forEach((step, idx) => {
        const onClick = () => {
          const span = Math.max(1, howTrigger.end - howTrigger.start);
          const ratio = (idx + 0.16) / howSteps.length;
          smoothScroll.scrollTo(howTrigger.start + span * ratio, { duration: 0.65 });
        };
        step.addEventListener("click", onClick);
        stepClickHandlers.push(() => step.removeEventListener("click", onClick));
      });

      cleanups.push(() => {
        votingSec.classList.remove("is-pin-active");
        howSteps.forEach((s, i) => {
          s.classList.toggle("is-step-active", i === 0);
          s.classList.remove("is-step-passed");
        });
        if (howProgress) {
          howProgress.style.removeProperty("transform");
        }
        stepClickHandlers.forEach((fn) => fn());
        howTrigger.kill();
      });
    }

    // 4. Pinned Horizontal Scroll: Jadwal Pelaksanaan (#jadwal)
    const schedSec = document.getElementById("jadwal");
    const schedPin = schedSec?.querySelector<HTMLElement>(".pm-sched__pin");
    const trackWrap = document.getElementById("pmScheduleTrackWrap");
    const track = document.getElementById("pmScheduleTrack");
    const schedProgress = document.getElementById("pmScheduleProgress");
    const hCards = Array.from(
      track?.querySelectorAll<HTMLElement>(".pm-hcard") ?? []
    );

    if (schedSec && schedPin && trackWrap && track && hCards.length) {
      window.__PEMIRA_SCHEDULE_PINNED__ = true;

      const getMaxX = () => Math.max(0, track.scrollWidth - trackWrap.clientWidth);
      let focusedIdx = -1;

      const syncFocusedCard = (idx: number) => {
        const clamped = Math.max(0, Math.min(hCards.length - 1, idx));
        if (clamped === focusedIdx) return;
        focusedIdx = clamped;

        hCards.forEach((card, i) => {
          card.classList.toggle("is-focused", i === clamped);
        });
      };

      const initialActive = parseInt(track.dataset.active || "0", 10) || 0;
      syncFocusedCard(initialActive);

      const hTween = gsap.to(track, {
        x: () => -getMaxX(),
        ease: "none",
        force3D: true,
        scrollTrigger: {
          trigger: schedPin,
          start: "top top",
          end: () => `+=${Math.max(480, Math.round(getMaxX() * 0.95))}`,
          pin: true,
          scrub: useInstantScrub ? true : 0.5,
          anticipatePin: 1,
          invalidateOnRefresh: true,
          onUpdate(self) {
            if (schedProgress) {
              const scaleX = (0.12 + self.progress * 0.88).toFixed(4);
              schedProgress.style.transform = `scaleX(${scaleX})`;
            }
            const nextIdx = Math.round(self.progress * (hCards.length - 1));
            syncFocusedCard(nextIdx);
          },
        },
      });

      const scrollToStage = (targetIdx: number) => {
        const st = hTween.scrollTrigger;
        if (!st) return;
        const clamped = ((targetIdx % hCards.length) + hCards.length) % hCards.length;
        const ratio = hCards.length > 1 ? clamped / (hCards.length - 1) : 0;
        const destY = st.start + (st.end - st.start) * ratio;
        smoothScroll.scrollTo(destY, { duration: 0.72 });
      };

      const schedListeners: Array<() => void> = [];

      hCards.forEach((card, i) => {
        const onCardClick = () => scrollToStage(i);
        card.addEventListener("click", onCardClick);
        schedListeners.push(() => card.removeEventListener("click", onCardClick));
      });

      cleanups.push(() => {
        window.__PEMIRA_SCHEDULE_PINNED__ = false;
        schedListeners.forEach((fn) => fn());
        gsap.set(track, { clearProps: "transform" });
        if (schedProgress) {
          schedProgress.style.removeProperty("transform");
        }
        hTween.scrollTrigger?.kill();
        hTween.kill();
      });
    }

    return () => {
      cleanups.forEach((fn) => fn());
    };
  });

  return () => {
    mm.revert();
  };
}

interface RevealSpec {
  target: HTMLElement | string;
  selector: string;
  y?: number;
  scale?: number;
  duration?: number;
  staggerDelay?: number;
  margin?: string;
}

/**
 * Animasi masuk kartu & elemen menggunakan `motion` (`inView` + `animate` WAAPI)
 * serta efek hover elastis untuk `.pm-card`, `.pm-video`, dan `.pm-hcard`.
 */
function initMotionCardAnimations(): Array<() => void> {
  const cleanups: Array<() => void> = [];
  const activeEntranceByEl = new WeakMap<HTMLElement, ReturnType<typeof animate>>();
  const enteredSet = new WeakSet<HTMLElement>();

  const specs: RevealSpec[] = [
    {
      target: ".pm-marquee",
      selector: ".pm-marquee__group",
      y: 0,
      duration: 0.45,
      margin: "0px 0px -2% 0px",
    },
  ];

  // Trigger di level grid `.pm-cand__row` agar kartu masuk tepat saat baris kartu terlihat
  document.querySelectorAll<HTMLElement>(".pm-cand__row").forEach((row) => {
    specs.push({
      target: row,
      selector: ".pm-card",
      y: 44,
      scale: 0.93,
      duration: 0.72,
      staggerDelay: 0.11,
      margin: "0px 0px -8% 0px",
    });
  });

  specs.push(
    {
      target: "#voting .pm-how__grid",
      selector: ".pm-video, .pm-steps-wrap",
      y: 34,
      scale: 0.96,
      duration: 0.64,
      staggerDelay: 0.1,
      margin: "0px 0px -8% 0px",
    },
    {
      target: "#jadwal .pm-sched__pin",
      selector: ".pm-htrack-wrap",
      y: 28,
      scale: 0.97,
      duration: 0.62,
      margin: "0px 0px -8% 0px",
    },
    {
      target: ".pm-cta",
      selector: ".pm-btn",
      y: 26,
      scale: 0.95,
      duration: 0.56,
      margin: "0px 0px -5% 0px",
    },
    {
      target: ".pm-footer",
      selector: ".pm-footer__panel",
      y: 24,
      duration: 0.52,
      margin: "0px 0px -2% 0px",
    }
  );

  // Phase 1: Batch layout reads
  const vh = window.innerHeight;
  const collected = specs
    .map((spec) => {
      const container =
        typeof spec.target === "string"
          ? document.querySelector<HTMLElement>(spec.target)
          : spec.target;
      if (!container) return null;

      const items = Array.from(
        container.querySelectorAll<HTMLElement>(spec.selector)
      ).filter((el) => el.offsetParent !== null);
      if (!items.length) return null;

      return {
        spec,
        container,
        items,
        isAlreadyVisible: container.getBoundingClientRect().top < vh * 0.92,
      };
    })
    .filter((entry): entry is NonNullable<typeof entry> => entry !== null);

  const pendingChecks = new Set<() => boolean>();

  // Phase 2: Setup Motion inView triggers & staggered WAAPI entrances
  for (const { spec, container, items, isAlreadyVisible } of collected) {
    const {
      y = 28,
      scale = 1,
      duration = 0.6,
      staggerDelay = 0.08,
      margin = "0px 0px -6% 0px",
    } = spec;

    let done = false;
    const triggerReveal = () => {
      if (done) return;
      done = true;

      for (const el of items) {
        enteredSet.add(el);
      }

      const keyframes: Record<string, unknown> = { opacity: [0, 1] };
      if (y !== 0) keyframes.y = [y, 0];
      if (scale !== 1) keyframes.scale = [scale, 1];

      animateCleanly(
        items,
        keyframes,
        {
          duration,
          delay: stagger(staggerDelay),
          ease: EASE_EXPO,
        },
        (el, ctrl) => activeEntranceByEl.set(el, ctrl)
      );
    };

    if (isAlreadyVisible) {
      triggerReveal();
      continue;
    }

    if (y !== 0 || scale !== 1) {
      primeHidden(items, y, scale);
    } else {
      for (const el of items) {
        el.style.opacity = "0";
      }
    }

    const checkVisible = () => {
      if (done) return true;
      const rect = container.getBoundingClientRect();
      if (rect.top < window.innerHeight * 0.96 && rect.bottom > -20) {
        triggerReveal();
        return true;
      }
      return false;
    };
    pendingChecks.add(checkVisible);

    cleanups.push(
      inView(
        container,
        () => {
          triggerReveal();
          pendingChecks.delete(checkVisible);
        },
        { amount: "some", margin: margin as any }
      )
    );
  }

  // Fallback sweep saat anchor jump atau selesai load
  const sweepPending = () => {
    if (!pendingChecks.size) return;
    for (const check of Array.from(pendingChecks)) {
      if (check()) {
        pendingChecks.delete(check);
      }
    }
  };

  const pendingTimers: number[] = [];
  const scheduleSweep = () => {
    pendingTimers.push(
      window.setTimeout(sweepPending, 350),
      window.setTimeout(sweepPending, 950)
    );
  };

  const handleAnchorSweep = (event: MouseEvent) => {
    const target = event.target as HTMLElement | null;
    if (target?.closest('a[href^="#"]')) {
      scheduleSweep();
    }
  };

  window.addEventListener("hashchange", sweepPending);
  window.addEventListener("load", sweepPending, { once: true });
  document.addEventListener("click", handleAnchorSweep);

  cleanups.push(() => {
    window.removeEventListener("hashchange", sweepPending);
    window.removeEventListener("load", sweepPending);
    document.removeEventListener("click", handleAnchorSweep);
    for (const id of pendingTimers) {
      window.clearTimeout(id);
    }
    pendingChecks.clear();
  });

  // Hover elastis berbasis Motion (`animate`) untuk desktop fine-pointer
  if (hasAnyFinePointer()) {
    const hoverSpecs: Array<{
      selector: string;
      hoverY: number;
      hoverScale: number;
    }> = [
      { selector: ".pm-card", hoverY: -10, hoverScale: 1.025 },
      { selector: ".pm-video", hoverY: -6, hoverScale: 1.015 },
      { selector: ".pm-hcard", hoverY: -6, hoverScale: 1.018 },
    ];

    for (const { selector, hoverY, hoverScale } of hoverSpecs) {
      document.querySelectorAll<HTMLElement>(selector).forEach((el) => {
        let hoverCtrl: ReturnType<typeof animate> | null = null;

        const onEnter = (e: PointerEvent) => {
          if (e.pointerType === "touch") return;
          if (!enteredSet.has(el)) {
            enteredSet.add(el);
            activeEntranceByEl.get(el)?.cancel();
          }
          el.style.opacity = "1";
          hoverCtrl?.stop();
          hoverCtrl = animate(
            el,
            { opacity: 1, y: hoverY, scale: hoverScale },
            { duration: 0.28, ease: EASE_EXPO }
          );
        };

        const onLeave = (e: PointerEvent) => {
          if (e.pointerType === "touch") return;
          hoverCtrl?.stop();
          const ctrl = animate(
            el,
            { opacity: 1, y: 0, scale: 1 },
            { duration: 0.34, ease: EASE_HOVER_OUT }
          );
          hoverCtrl = ctrl;
          ctrl.finished
            .then(() => {
              if (hoverCtrl === ctrl) {
                el.style.opacity = "1";
                el.style.removeProperty("transform");
                hoverCtrl = null;
              }
            })
            .catch(() => {});
        };

        el.addEventListener("pointerenter", onEnter);
        el.addEventListener("pointerleave", onLeave);

        cleanups.push(() => {
          el.removeEventListener("pointerenter", onEnter);
          el.removeEventListener("pointerleave", onLeave);
          hoverCtrl?.stop();
          el.style.removeProperty("transform");
        });
      });
    }
  }

  return cleanups;
}

/**
 * Tombol CTA royal bermagnet lembut mengikuti kursor pada desktop fine-pointer.
 */
function initMagneticButtons(): () => void {
  if (!hasAnyFinePointer()) return () => {};

  const cleanups: Array<() => void> = [];
  document.querySelectorAll<HTMLElement>(".pm-btn--magnetic").forEach((btn) => {
    let rect: DOMRect | null = null;
    let ctrl: ReturnType<typeof animate> | null = null;

    const onEnter = (e: PointerEvent) => {
      if (e.pointerType === "touch") return;
      rect = btn.getBoundingClientRect();
    };

    const onMove = (e: PointerEvent) => {
      if (e.pointerType === "touch") return;
      if (!rect) rect = btn.getBoundingClientRect();
      if (!rect.width || !rect.height) return;

      const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
      const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
      const pullX = Math.max(-7, Math.min(7, nx * 7));
      const pullY = Math.max(-5, Math.min(5, ny * 5));

      ctrl?.stop();
      ctrl = animate(
        btn,
        { x: pullX, y: pullY },
        { duration: 0.24, ease: EASE_EXPO }
      );
    };

    const onLeave = (e: PointerEvent) => {
      if (e.pointerType === "touch") return;
      rect = null;
      ctrl?.stop();
      const resetCtrl = animate(
        btn,
        { x: 0, y: 0 },
        { duration: 0.36, ease: EASE_HOVER_OUT }
      );
      ctrl = resetCtrl;
      resetCtrl.finished
        .then(() => {
          if (ctrl === resetCtrl) {
            btn.style.removeProperty("transform");
            ctrl = null;
          }
        })
        .catch(() => {});
    };

    btn.addEventListener("pointerenter", onEnter);
    btn.addEventListener("pointermove", onMove);
    btn.addEventListener("pointerleave", onLeave);

    cleanups.push(() => {
      btn.removeEventListener("pointerenter", onEnter);
      btn.removeEventListener("pointermove", onMove);
      btn.removeEventListener("pointerleave", onLeave);
      ctrl?.stop();
      btn.style.removeProperty("transform");
    });
  });

  return () => {
    cleanups.forEach((fn) => fn());
  };
}

function initOffscreenAmbientPause(): () => void {
  if (!("IntersectionObserver" in window)) return () => {};

  const targets = [
    document.getElementById("hero"),
    document.querySelector<HTMLElement>(".pm-marquee"),
  ].filter((el): el is HTMLElement => el !== null);

  if (!targets.length) return () => {};

  const io = new IntersectionObserver(
    (entries) => {
      for (const entry of entries) {
        entry.target.classList.toggle("is-offscreen", !entry.isIntersecting);
      }
    },
    { rootMargin: "120px 0px" }
  );

  for (const el of targets) {
    io.observe(el);
  }

  return () => io.disconnect();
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
    document.documentElement.classList.remove("pm-motion");
    window.__PEMIRA_SCROLL__ = {
      pause: () => {},
      resume: () => {},
      isActive: false,
    };
    return;
  }

  const navbar = document.getElementById("main-navbar");
  let lastScrolled = window.scrollY > 40;
  if (navbar) {
    navbar.classList.toggle("scrolled", lastScrolled);
  }

  // Velocity-reactive skew untuk marquee saat user scroll cepat
  const marqueeEl = document.querySelector<HTMLElement>(".pm-marquee");
  const marqueeGroups = Array.from(
    document.querySelectorAll<HTMLElement>(".pm-marquee__group")
  );
  const skewMarquee =
    marqueeGroups.length > 0
      ? gsap.quickTo(marqueeGroups, "skewX", {
          duration: 0.35,
          ease: "power3.out",
        })
      : null;
  let skewResetTimer: number | null = null;

  const smoothScroll: SmoothScrollController = initSmoothScroll({
    headerSelector: "#main-navbar",
    onScroll: (scrollY, velocity) => {
      if (navbar) {
        const nextScrolled = scrollY > 40;
        if (nextScrolled !== lastScrolled) {
          lastScrolled = nextScrolled;
          navbar.classList.toggle("scrolled", nextScrolled);
        }
      }

      if (skewMarquee && marqueeEl && !marqueeEl.classList.contains("is-offscreen")) {
        const clampedSkew = Math.max(-5.5, Math.min(5.5, velocity * 0.14));
        skewMarquee(clampedSkew);
        if (skewResetTimer !== null) {
          window.clearTimeout(skewResetTimer);
        }
        skewResetTimer = window.setTimeout(() => {
          skewMarquee(0);
          skewResetTimer = null;
        }, 140);
      }
    },
  });

  window.__PEMIRA_SCROLL__ = {
    pause: smoothScroll.pause,
    resume: smoothScroll.resume,
    isActive: smoothScroll.isActive,
  };

  const progressTween = initScrollProgressBar(smoothScroll.isActive);
  const heroTweens = initHeroEntrance();
  document.documentElement.classList.remove("pm-motion");

  // Daftarkan pinned & parallax desktop scenes sebelum word-reveal agar posisi scroll sinkron
  const cleanupDesktopScenes = initDesktopScrollScenes(smoothScroll);
  const cleanupWordReveals = setupWordReveals(document);
  const cardCleanups = initMotionCardAnimations();
  const cleanupMagnetic = initMagneticButtons();
  const cleanupOffscreen = initOffscreenAmbientPause();
  const cleanupModalMotion = initModalMotion();

  const handleWindowLoad = () => {
    ScrollTrigger.sort();
    ScrollTrigger.refresh();
  };
  window.requestAnimationFrame(() => {
    ScrollTrigger.sort();
    ScrollTrigger.refresh();
  });
  if (document.readyState !== "complete") {
    window.addEventListener("load", handleWindowLoad, { once: true });
  }

  const destroyAll = () => {
    window.removeEventListener("load", handleWindowLoad);
    if (skewResetTimer !== null) {
      window.clearTimeout(skewResetTimer);
    }
    cleanupModalMotion();
    cleanupOffscreen();
    cleanupMagnetic();
    cardCleanups.forEach((fn) => fn());
    cleanupWordReveals();
    cleanupDesktopScenes();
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
