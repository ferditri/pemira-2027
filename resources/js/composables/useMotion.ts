import { onBeforeUnmount, onMounted, type Ref } from "vue";
import { animate, stagger } from "motion";
import {
  prefersReducedMotion as checkReducedMotion,
  setupMotionCards,
  setupWordReveals,
} from "../lib/editorialMotion";

const EASE_OUT_EXPO: [number, number, number, number] = [0.16, 1, 0.3, 1];

export function prefersReducedMotion(): boolean {
  return checkReducedMotion();
}

/**
 * Vue SPA composable: wires GSAP [data-reveal-words] and Motion .motion-card
 * inside a component container and cleanly tears down all instances on unmount.
 */
export function useEditorialMotion(containerRef: Ref<HTMLElement | null>) {
  let cleanupWords: (() => void) | null = null;
  let cleanupCards: (() => void) | null = null;

  onMounted(() => {
    const root = containerRef.value;
    if (!root || prefersReducedMotion()) return;

    cleanupWords = setupWordReveals(root);
    cleanupCards = setupMotionCards(root);
  });

  onBeforeUnmount(() => {
    cleanupWords?.();
    cleanupCards?.();
  });
}

/**
 * Animates matching children inside a container once on mount.
 * Respects `prefers-reduced-motion` and avoids scroll-triggered slop.
 */
export function useEnterMotion(
  containerRef: Ref<HTMLElement | null>,
  selector = "[data-enter]",
  options: { y?: number; duration?: number; staggerDelay?: number } = {}
) {
  const { y = 14, duration = 0.48, staggerDelay = 0.055 } = options;

  onMounted(() => {
    const root = containerRef.value;
    if (!root || prefersReducedMotion()) return;

    const targets = root.querySelectorAll<HTMLElement>(selector);
    if (!targets.length) return;

    animate(
      targets,
      { opacity: [0, 1], y: [y, 0] },
      {
        duration,
        delay: stagger(staggerDelay),
        ease: EASE_OUT_EXPO,
      }
    );
  });
}

/**
 * Animates a single element once on mount.
 */
export function useHeroMotion(
  elRef: Ref<HTMLElement | null>,
  options: { y?: number; duration?: number; delay?: number } = {}
) {
  const { y = 16, duration = 0.55, delay = 0 } = options;

  onMounted(() => {
    const el = elRef.value;
    if (!el || prefersReducedMotion()) return;

    animate(
      el,
      { opacity: [0, 1], y: [y, 0] },
      {
        duration,
        delay,
        ease: EASE_OUT_EXPO,
      }
    );
  });
}
