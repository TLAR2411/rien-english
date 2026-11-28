<script setup>
import { useId } from "vue";

/**
 * The Rien logo: "rien" with a small globe as the dot of the i.
 * "r e n" take the text color (blue by default); the "i" and its globe are
 * orange (--rien-logo-accent).
 *
 * variant  "full" — the word "rien" (default)
 *          "icon" — blue rounded square with a white "ri" (small spaces,
 *                   e.g. the closed admin side menu)
 * animated plays once: the letters draw themselves, then the globe drops onto
 *          the i (used after login)
 * Hover:   the globe spins and an orbit ring with a dot goes around it.
 */
const props = defineProps({
  height: { type: [Number, String], default: 28 },
  variant: { type: String, default: "full", validator: (v) => ["full", "icon"].includes(v) },
  animated: { type: Boolean, default: false },
});

const isIcon = computed(() => props.variant === "icon");

// Each logo on the page needs its own mask id
const maskId = `rien-globe-${useId()}`;

// Globe position and size (the dot of the i)
const GLOBE = computed(() => (isIcon.value ? { x: 42, y: 19, r: 6.2 } : { x: 34, y: 9.5, r: 7.5 }));
</script>

<template>
  <svg
    class="rien-logo"
    :class="{ 'rien-logo--animated': animated, 'rien-logo--icon': isIcon }"
    :viewBox="isIcon ? '0 0 64 64' : '0 0 112 52'"
    :height="height"
    role="img"
    aria-label="Rien English"
  >
    <defs>
      <!-- The globe is a filled circle with its lines cut out, so the
           background shows through them (works on white and on blue) -->
      <mask :id="maskId" maskUnits="userSpaceOnUse" x="-20" y="-20" width="40" height="40">
        <circle r="7.5" fill="#fff" />
        <g fill="none" stroke="#000" stroke-width="1.5">
          <ellipse rx="3.1" ry="7.5" />
          <path d="M-7.5 0H7.5M-6.4-3.9H6.4M-6.4 3.9H6.4" />
        </g>
      </mask>
    </defs>

    <rect v-if="isIcon" width="64" height="64" rx="14" fill="currentColor" />

    <!-- pathLength="1" lets the draw animation use the same numbers for every letter -->
    <g
      fill="none"
      :stroke="isIcon ? '#fff' : 'currentColor'"
      :stroke-width="isIcon ? 7 : 8.5"
      stroke-linecap="round"
      stroke-linejoin="round"
    >
      <template v-if="isIcon">
        <path class="rien-logo__r" pathLength="1" d="M21 48V29M21 38c0-5.5 4-9 9.5-9" />
        <path class="rien-logo__i" pathLength="1" d="M42 48V32" />
      </template>
      <template v-else>
        <path class="rien-logo__r" pathLength="1" d="M8 46V22M8 33c0-6.6 4.9-11 11.5-11" />
        <path class="rien-logo__i" pathLength="1" d="M34 46V25" />
        <path class="rien-logo__e" pathLength="1" d="M46.5 34h23A11.5 11.5 0 1 0 66.8 41.4" />
        <path class="rien-logo__n" pathLength="1" d="M82 46V22M82 33c0-6.6 4.9-11 11-11s11 4.4 11 11v13" />
      </template>
    </g>

    <!-- The globe: outer <g> places it, inner parts move on hover / animation -->
    <g :transform="`translate(${GLOBE.x} ${GLOBE.y}) scale(${GLOBE.r / 7.5})`">
      <g class="rien-logo__globe">
        <!-- tilted like the earth (23°), so the spin is easy to see -->
        <g class="rien-logo__globe-spin">
          <circle class="rien-logo__globe-fill" r="7.5" :mask="`url(#${maskId})`" transform="rotate(-23)" />
        </g>
      </g>
      <g class="rien-logo__orbit" transform="rotate(-18)">
        <ellipse rx="12" ry="3.6" fill="none" :stroke="isIcon ? '#fff' : 'currentColor'" stroke-width="1" />
        <circle r="1.4" :fill="isIcon ? '#fff' : 'currentColor'">
          <animateMotion dur="1.2s" repeatCount="indefinite" path="M12 0A12 3.6 0 1 1 -12 0A12 3.6 0 1 1 12 0" />
        </circle>
      </g>
    </g>
  </svg>
</template>

<style scoped>
.rien-logo {
  /* Second color: the "i" and its globe stand out from the blue letters */
  --rien-logo-accent: #f97316;

  display: block;
  width: auto;
  overflow: visible; /* the orbit ring may go a little outside */
  color: var(--rien-blue, #2563eb);
}

.rien-logo .rien-logo__i {
  stroke: var(--rien-logo-accent);
}

.rien-logo__globe-fill {
  fill: var(--rien-logo-accent);
}

.rien-logo--icon {
  overflow: hidden;
  border-radius: 22%;
}

/* ── Hover: globe lifts, spins, orbit ring appears ── */
.rien-logo__globe,
.rien-logo__globe-spin {
  transform-box: fill-box;
  transform-origin: center;
}

.rien-logo__globe {
  transition: transform 0.3s ease;
}

.rien-logo__orbit {
  opacity: 0;
  transition: opacity 0.3s ease;
  pointer-events: none;
}

.rien-logo:hover .rien-logo__globe,
:global(.app-logo:hover) .rien-logo__globe {
  transform: translateY(-6%) scale(1.15);
}

.rien-logo:hover .rien-logo__globe-spin,
:global(.app-logo:hover) .rien-logo__globe-spin {
  animation: rien-globe-spin 1.8s linear infinite;
}

.rien-logo:hover .rien-logo__orbit,
:global(.app-logo:hover) .rien-logo__orbit {
  opacity: 1;
}

@keyframes rien-globe-spin {
  to { transform: rotate(360deg); }
}

/*
 * ── After login (plays once, ~1.3s) ──
 *   0.00–0.35s  r draws      0.15–0.40s  i draws
 *   0.30–0.75s  e draws      0.50–0.95s  n draws
 *   0.85–1.30s  globe drops onto the i with a small bounce, then floats
 * --rien-delay (on a parent) starts it all later, e.g. after the book opens.
 */
.rien-logo--animated {
  --d: var(--rien-delay, 0s);
}

.rien-logo--animated :is(.rien-logo__r, .rien-logo__i, .rien-logo__e, .rien-logo__n) {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: rien-draw 0.45s cubic-bezier(0.65, 0, 0.35, 1) var(--d) both;
}

.rien-logo--animated .rien-logo__r { animation-duration: 0.35s; }
.rien-logo--animated .rien-logo__i { animation-delay: calc(var(--d) + 0.15s); animation-duration: 0.25s; }
.rien-logo--animated .rien-logo__e { animation-delay: calc(var(--d) + 0.3s); }
.rien-logo--animated .rien-logo__n { animation-delay: calc(var(--d) + 0.5s); }

.rien-logo--animated .rien-logo__globe {
  animation:
    rien-globe-drop 0.45s calc(var(--d) + 0.85s) both,
    rien-globe-float 2.4s ease-in-out calc(var(--d) + 1.3s) infinite;
}

.rien-logo--animated .rien-logo__globe-spin {
  animation: rien-globe-spin 1.8s linear calc(var(--d) + 0.85s) infinite;
}

@keyframes rien-draw {
  to { stroke-dashoffset: 0; }
}

@keyframes rien-globe-drop {
  0%   { opacity: 0; transform: translateY(-120%); animation-timing-function: ease-in; }
  10%  { opacity: 1; }
  50%  { transform: translateY(0); animation-timing-function: ease-out; }
  70%  { transform: translateY(-18%); animation-timing-function: ease-in; }
  100% { opacity: 1; transform: translateY(0); }
}

@keyframes rien-globe-float {
  0%, 100% { transform: none; }
  50%      { transform: translateY(-10%); }
}

@media (prefers-reduced-motion: reduce) {
  .rien-logo :is(.rien-logo__r, .rien-logo__i, .rien-logo__e, .rien-logo__n),
  .rien-logo__globe,
  .rien-logo__globe-spin {
    animation: none !important;
    stroke-dashoffset: 0;
  }
}
</style>
