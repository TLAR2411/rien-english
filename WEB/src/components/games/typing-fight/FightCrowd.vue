<script setup>
/**
 * The people watching behind the Typing Fight ring (our own simple drawing).
 * - cheer: a number; each time it goes up, the people jump with their arms up for a moment
 * - roar: everyone keeps jumping and camera flashes pop (the end of the fight)
 */
const props = defineProps({
  cheer: { type: Number, default: 0 },
  roar: { type: Boolean, default: false },
});

const SKINS = ["#e3b48c", "#c98b5e", "#a86b45", "#8a5636"];
const SHIRTS = ["#bfdbfe", "#fecaca", "#d1d5db", "#93c5fd", "#fca5a5", "#e5e7eb", "#cbd5e1"];
const HAIR = ["#1d1d1f", "#3a2a20", "#2c2c2e"];

// The same people every time (a small fixed "random" list), in two rows
const seeded = (n) => {
  const x = Math.sin(n * 91.7) * 10000;

  return x - Math.floor(x);
};
const makeRow = (count, baseY, scale, first) =>
  Array.from({ length: count }, (_, i) => {
    const n = first + i;

    return {
      id: n,
      x: ((i + 0.5) / count) * 360 + (seeded(n) - 0.5) * 10,
      y: baseY + seeded(n + 50) * 4,
      scale: scale * (0.92 + seeded(n + 7) * 0.16),
      skin: SKINS[Math.floor(seeded(n + 11) * SKINS.length)],
      shirt: SHIRTS[Math.floor(seeded(n + 13) * SHIRTS.length)],
      hair: HAIR[Math.floor(seeded(n + 17) * HAIR.length)],
      delay: `${(seeded(n + 23) * 0.22).toFixed(2)}s`,
      jump: `${(-5 - seeded(n + 29) * 6).toFixed(1)}px`,
    };
  });
const people = [...makeRow(16, 58, 0.78, 0), ...makeRow(12, 90, 1, 100)];
const flashes = Array.from({ length: 7 }, (_, i) => ({
  id: i,
  x: 20 + seeded(i + 300) * 320,
  y: 30 + seeded(i + 310) * 40,
  delay: `${(seeded(i + 320) * 1.2).toFixed(2)}s`,
}));

const cheering = ref(false);
let timer = null;

watch(
  () => props.cheer,
  () => {
    cheering.value = false;
    clearTimeout(timer);
    nextTick(() => (cheering.value = true));
    timer = setTimeout(() => (cheering.value = false), 900);
  },
);

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
  <svg
    class="crowd"
    :class="{ 'crowd--cheer': cheering, 'crowd--roar': roar }"
    viewBox="0 0 360 90"
    preserveAspectRatio="xMidYMax slice"
    aria-hidden="true"
  >
    <g v-for="fan in people" :key="fan.id" :transform="`translate(${fan.x.toFixed(1)} ${fan.y.toFixed(1)}) scale(${fan.scale.toFixed(2)})`">
      <g class="crowd__fan" :style="{ '--delay': fan.delay, '--jump': fan.jump }">
        <g class="crowd__arms" :stroke="fan.skin" stroke-width="4" stroke-linecap="round">
          <path d="M-8 -20 L-13 -42" />
          <path d="M8 -20 L13 -42" />
        </g>
        <path d="M-12 0 V-14 Q-12 -24 0 -24 Q12 -24 12 -14 V0 Z" :fill="fan.shirt" />
        <circle cx="0" cy="-31" r="7" :fill="fan.skin" />
        <path d="M-7 -32 Q-7 -39 0 -39 Q7 -39 7 -32 Q4 -35 0 -35 Q-4 -35 -7 -32 Z" :fill="fan.hair" />
      </g>
    </g>
    <template v-if="roar">
      <circle
        v-for="spark in flashes"
        :key="spark.id"
        class="crowd__flash"
        :cx="spark.x.toFixed(1)"
        :cy="spark.y.toFixed(1)"
        r="5"
        :style="{ animationDelay: spark.delay }"
      />
    </template>
  </svg>
</template>

<style lang="scss" scoped>
.crowd {
  display: block;
  inline-size: 100%;
  block-size: 100%;
  opacity: 0.6;
}

.crowd__arms {
  opacity: 0;
}

.crowd--cheer .crowd__fan,
.crowd--roar .crowd__fan {
  animation: crowd-jump 0.45s ease-out var(--delay) 2;

  .crowd__arms {
    opacity: 1;
  }
}

.crowd--roar .crowd__fan {
  animation-iteration-count: infinite;
}

.crowd__flash {
  animation: crowd-flash 1.4s ease-out infinite;
  fill: #fff;
  opacity: 0;
}

@keyframes crowd-jump {
  40% { transform: translateY(var(--jump)); }
}

@keyframes crowd-flash {
  0%,
  70% { opacity: 0; }
  75% { opacity: 1; }
  100% { opacity: 0; }
}

@media (prefers-reduced-motion: reduce) {
  .crowd--cheer .crowd__fan,
  .crowd--roar .crowd__fan,
  .crowd__flash {
    animation: none;
  }
}
</style>
