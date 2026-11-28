<script setup>
import RienLogo from "@/components/site/RienLogo.vue";

/**
 * Full-screen white page shown right after a successful login.
 * The book is only part of this animation, not of the logo itself.
 *
 * Timeline (~2s, keep LOGO_SHOW_MS in pages/login.vue in step):
 *   0.00–0.35s  the closed book opens
 *   0.25–1.05s  three pages turn from right to left
 *   0.40–0.80s  "rien" rises out of the book
 *   0.45–1.75s  the letters draw, then the globe drops onto the i
 *   1.70–2.00s  the book fades away
 * Then utils/flyLogoToNav.js flies the logo to the menu.
 */

// Pages that turn: each one a bit later and lighter
const LEAVES = [
  { delay: 0.25, opacity: 0.8 },
  { delay: 0.37, opacity: 0.55 },
  { delay: 0.49, opacity: 0.35 },
];

const RIGHT_PAGE = "M80 30C92 20 120 16 150 20";
</script>

<template>
  <div class="login-logo-screen" role="status" :aria-label="$t('Loading')">
    <div class="login-logo-screen__stack">
      <div class="login-logo-screen__word">
        <RienLogo animated :height="72" />
      </div>

      <svg class="login-logo-screen__book" viewBox="0 0 160 40" width="180" aria-hidden="true">
        <g fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
          <g class="book-open">
            <path d="M80 30C68 20 40 16 10 20" />
            <path :d="RIGHT_PAGE" />
            <path d="M10 28C40 24 68 28 80 36C92 28 120 24 150 28" />
          </g>
          <path
            v-for="(leaf, idx) in LEAVES"
            :key="idx"
            class="book-leaf"
            :d="RIGHT_PAGE"
            :style="{ animationDelay: `${leaf.delay}s`, '--leaf-opacity': leaf.opacity }"
          />
        </g>
      </svg>
    </div>
  </div>
</template>

<style scoped>
.login-logo-screen {
  position: fixed;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  inset: 0;
  background: var(--rien-bg, #fff);
  animation: screen-in 0.2s ease-out both;
}

.login-logo-screen__stack {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  color: var(--rien-blue, #2563eb);
}

/* "rien" rises out of the book; its letters start drawing after the book opens */
.login-logo-screen__word {
  --rien-delay: 0.45s;
  animation: word-rise 0.4s ease-out 0.4s both;
}

.login-logo-screen__book {
  display: block;
  overflow: visible;
  animation: book-out 0.3s ease-in 1.7s both;
}

/* All book parts turn around the spine (middle of the book) */
.book-open,
.book-leaf {
  transform-box: view-box;
}

.book-open {
  transform-origin: 80px 36px;
  animation: book-open 0.35s cubic-bezier(0.34, 1.3, 0.64, 1) both;
}

/* A page flips from the right side to the left side */
.book-leaf {
  opacity: 0;
  transform-origin: 80px 30px;
  animation: leaf-turn 0.55s cubic-bezier(0.45, 0.05, 0.25, 1) both;
}

@keyframes screen-in {
  from { opacity: 0; }
}

@keyframes book-open {
  0%   { opacity: 0; transform: scale(0.08, 0.6); }
  30%  { opacity: 1; }
  100% { opacity: 1; transform: none; }
}

@keyframes leaf-turn {
  0%   { opacity: 0; transform: none; }
  15%  { opacity: var(--leaf-opacity); }
  50%  { transform: translateY(-4px) scaleX(0); }
  85%  { opacity: var(--leaf-opacity); }
  100% { opacity: 0; transform: scaleX(-1); }
}

@keyframes word-rise {
  from { opacity: 0; transform: translateY(14px) scale(0.92); }
}

@keyframes book-out {
  to { opacity: 0; transform: translateY(6px); }
}

@media (prefers-reduced-motion: reduce) {
  .login-logo-screen__word,
  .book-open {
    animation: none;
  }

  .book-leaf {
    display: none;
  }
}
</style>
