<script setup>
/**
 * The site logo: "ollo" in bold shapes (PLAN.md Appendix C — Brand).
 * Both o's are speech bubbles with the tail at the bottom left — two messages
 * in a chat. The l's have an angled top, cut at the same angle as the tails.
 * The blue parts take the text color (brand blue by default); the last
 * bubble is orange (--brand-logo-accent).
 *
 * variant  "full" — the word "ollo" (default)
 *          "icon" — blue rounded square with the two bubbles (small spaces,
 *                   e.g. the closed admin side menu)
 * animated plays once: the l's rise, then the two bubbles pop in (used after
 *          login). --brand-delay (on a parent) starts it later.
 * Hover:   the two bubbles bob in turn, like a chat.
 */
const props = defineProps({
  height: { type: [Number, String], default: 28 },
  variant: { type: String, default: "full", validator: (v) => ["full", "icon"].includes(v) },
  animated: { type: Boolean, default: false },
});

const isIcon = computed(() => props.variant === "icon");

// The name comes from .env, so a new name never needs a change here
const label = import.meta.env.VITE_APP_NAME || "Ollo";

// One bubble "o" (centre 22, 34): outer bubble with its tail at the bottom left,
// then the bubble-shaped hole. Drawn with fill-rule evenodd + a 3px stroke in
// the same color, which rounds every corner.
const BUBBLE =
  "M16.87 48.1A15 15 0 1 0 7.9 39.13L5.03 50.97Z" + "M18.62 41.25A8 8 0 1 0 14.75 37.38L13.87 42.13Z";

// The two l's: angled top (same angle as the tails), round bottom
const L_FIRST = "M45 10.5L52 3.5V45.5A3.5 3.5 0 0 1 45 45.5Z";
const L_SECOND = "M60 10.5L67 3.5V45.5A3.5 3.5 0 0 1 60 45.5Z";

// Where the last bubble sits: after the l's in the word, next to the first in the icon
const lastBubbleShift = computed(() => (isIcon.value ? "translate(37 0)" : "translate(72 0)"));
</script>

<template>
  <svg
    class="brand-logo"
    :class="{ 'brand-logo--animated': animated, 'brand-logo--icon': isIcon }"
    :viewBox="isIcon ? '0 0 64 64' : '0 0 114 56'"
    :height="height"
    role="img"
    :aria-label="label"
  >
    <rect v-if="isIcon" width="64" height="64" rx="14" fill="currentColor" />

    <g
      :transform="isIcon ? 'translate(6.59 9.76) scale(0.64)' : undefined"
      fill-rule="evenodd"
      stroke-width="3"
      stroke-linejoin="round"
    >
      <template v-if="!isIcon">
        <path class="brand-logo__l brand-logo__l--first" :d="L_FIRST" />
        <path class="brand-logo__l brand-logo__l--second" :d="L_SECOND" />
      </template>

      <path class="brand-logo__o brand-logo__o--first" :d="BUBBLE" />

      <!-- Moved by a <g>: a CSS transform on the path itself would replace the move -->
      <g :transform="lastBubbleShift">
        <path class="brand-logo__o brand-logo__o--last" :d="BUBBLE" />
      </g>
    </g>
  </svg>
</template>

<style scoped>
.brand-logo {
  /* Second color: the last bubble stands out from the blue */
  --brand-logo-accent: #ff8a3d;

  display: block;
  width: auto;
  overflow: visible; /* the bubbles may bob a little outside */
  color: var(--brand-blue, #2a5bd7);
}

.brand-logo__l,
.brand-logo__o--first {
  fill: currentColor;
  stroke: currentColor;
}

.brand-logo--icon .brand-logo__o--first {
  fill: #fff;
  stroke: #fff;
}

.brand-logo__o--last {
  fill: var(--brand-logo-accent);
  stroke: var(--brand-logo-accent);
}

.brand-logo--icon {
  overflow: hidden;
  border-radius: 22%;
}

/* Bubbles grow out of their tail (bottom left); the l's rise from the line */
.brand-logo__o,
.brand-logo__l {
  transform-box: fill-box;
}

.brand-logo__o {
  transform-origin: 10% 95%;
}

.brand-logo__l {
  transform-origin: center bottom;
}

/* ── Hover: the two bubbles bob in turn, like a chat ── */
.brand-logo:hover .brand-logo__o,
:global(.app-logo:hover) .brand-logo__o {
  animation: brand-bubble-bob 1.2s ease-in-out infinite;
}

.brand-logo:hover .brand-logo__o--last,
:global(.app-logo:hover) .brand-logo__o--last {
  animation-delay: -0.6s;
}

@keyframes brand-bubble-bob {
  0%,
  100% { transform: none; }
  50%  { transform: translateY(-10%); }
}

/*
 * ── After login (plays once, ~1s) ──
 *   0.00–0.40s  first l rises       0.10–0.50s  second l rises
 *   0.35–0.80s  blue bubble pops    0.55–1.00s  orange bubble pops
 * --brand-delay (on a parent) starts it all later, e.g. after the book opens.
 */
.brand-logo--animated {
  --d: var(--brand-delay, 0s);
}

.brand-logo--animated .brand-logo__l {
  animation: brand-l-rise 0.4s cubic-bezier(0.34, 1.3, 0.64, 1) var(--d) both;
}

.brand-logo--animated .brand-logo__l--second {
  animation-delay: calc(var(--d) + 0.1s);
}

.brand-logo--animated .brand-logo__o--first {
  animation: brand-bubble-pop 0.45s cubic-bezier(0.34, 1.4, 0.64, 1) calc(var(--d) + 0.35s) both;
}

.brand-logo--animated .brand-logo__o--last {
  animation: brand-bubble-pop 0.45s cubic-bezier(0.34, 1.4, 0.64, 1) calc(var(--d) + 0.55s) both;
}

@keyframes brand-l-rise {
  from { opacity: 0; transform: translateY(40%) scaleY(0.6); }
}

@keyframes brand-bubble-pop {
  from { opacity: 0; transform: scale(0.2); }
  60%  { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .brand-logo .brand-logo__o,
  .brand-logo .brand-logo__l {
    animation: none !important;
  }
}
</style>
