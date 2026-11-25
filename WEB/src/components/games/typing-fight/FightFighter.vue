<script setup>
/**
 * One cartoon boxer of the Typing Fight game (our own drawing: a student in boxing gloves).
 * - team: "blue" (the player) or "orange" (the other side)
 * - mirror: face left instead of right
 * - ko / win: lying down after a knock-out / hopping after a win
 * Moves are played from the parent: fighterRef.act("punch" | "kick" | "special" | "hit").
 */
const props = defineProps({
  team: { type: String, default: "blue" },
  mirror: { type: Boolean, default: false },
  ko: { type: Boolean, default: false },
  win: { type: Boolean, default: false },
  idle: { type: Boolean, default: true },
});

const TEAMS = {
  blue: { main: "#2563eb", dark: "#1d4ed8" },
  orange: { main: "#e07020", dark: "#b4541a" },
};
const INK = "#1d1d1f";
const SKIN = "#c98b5e";
const MOVE_MS = { punch: 240, kick: 340, special: 440, hit: 300 };

const colors = computed(() => TEAMS[props.team] ?? TEAMS.blue);
const move = ref("");
let timer = null;

/** Play one move. A new move cuts the one before it. */
const act = async (name) => {
  if (!MOVE_MS[name]) return;
  clearTimeout(timer);
  move.value = "";
  await nextTick();
  move.value = name;
  timer = setTimeout(() => (move.value = ""), MOVE_MS[name]);
};

onBeforeUnmount(() => clearTimeout(timer));
defineExpose({ act });

// Arms and legs: a dark outline line with a skin line on top
const backArm = "M50 66 Q57 80 66 70";
const frontArm = "M64 66 Q75 78 85 67";
</script>

<template>
  <div
    class="fighter"
    :class="[move && `fighter--${move}`, { 'fighter--ko': ko, 'fighter--win': win, 'fighter--mirror': mirror }]"
  >
    <div class="fighter__bob" :class="{ 'fighter__bob--still': !idle }">
      <svg class="fighter__svg" viewBox="0 0 120 170" aria-hidden="true">
        <g :transform="mirror ? 'translate(120 0) scale(-1 1)' : undefined">
          <ellipse cx="60" cy="165" rx="32" ry="4.5" fill="rgba(29,29,31,.12)" />
          <g class="fighter__leg-back">
            <rect x="44" y="108" width="13" height="50" rx="6.5" :fill="SKIN" :stroke="INK" stroke-width="2" />
            <rect x="37" y="152" width="22" height="10" rx="5" fill="#fff" :stroke="INK" stroke-width="2" />
          </g>
          <g class="fighter__leg-front">
            <rect x="63" y="108" width="13" height="50" rx="6.5" :fill="SKIN" :stroke="INK" stroke-width="2" />
            <rect x="63" y="152" width="24" height="10" rx="5" fill="#fff" :stroke="INK" stroke-width="2" />
          </g>
          <rect x="40" y="96" width="40" height="27" rx="9" :fill="colors.dark" :stroke="INK" stroke-width="2" />
          <path d="M43 102h34" stroke="#fff" stroke-width="2.5" stroke-linecap="round" opacity=".85" />
          <g class="fighter__arm-back">
            <path :d="backArm" fill="none" :stroke="INK" stroke-width="11" stroke-linecap="round" />
            <path :d="backArm" fill="none" :stroke="SKIN" stroke-width="7" stroke-linecap="round" />
            <circle cx="70" cy="63" r="10" :fill="colors.dark" :stroke="INK" stroke-width="2" />
          </g>
          <rect x="42" y="54" width="36" height="48" rx="15" :fill="colors.main" :stroke="INK" stroke-width="2" />
          <circle cx="55" cy="37" r="3.5" :fill="SKIN" :stroke="INK" stroke-width="1.5" />
          <circle cx="61" cy="34" r="18" :fill="SKIN" :stroke="INK" stroke-width="2" />
          <path d="M43 32 Q44 15 62 15 Q79 16 79.5 31 Q70 23 58 25 Q49 26 43 32Z" :fill="INK" />
          <path d="M43.5 29 Q61 20 79 27" fill="none" :stroke="colors.main" stroke-width="5" stroke-linecap="round" />
          <path d="M66 30 L74 31" :stroke="INK" stroke-width="2" stroke-linecap="round" />
          <circle cx="70" cy="35.5" r="2.3" :fill="INK" />
          <path d="M67 44 q3.5 1.8 7 0" fill="none" :stroke="INK" stroke-width="1.8" stroke-linecap="round" />
          <g class="fighter__arm-front">
            <path :d="frontArm" fill="none" :stroke="INK" stroke-width="11" stroke-linecap="round" />
            <path :d="frontArm" fill="none" :stroke="SKIN" stroke-width="7" stroke-linecap="round" />
            <circle cx="90" cy="62" r="11.5" :fill="colors.dark" :stroke="INK" stroke-width="2" />
            <path d="M84.5 56.5 q4 -3 8.5 -1" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" opacity=".6" />
          </g>
        </g>
      </svg>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.fighter {
  --dir: 1;

  transform-origin: 50% 95%;

  &--mirror {
    --dir: -1;
  }
}

.fighter__bob {
  animation: fighter-bob 1.1s ease-in-out infinite;

  &--still {
    animation: none;
  }
}

.fighter--mirror .fighter__bob {
  animation-delay: -0.5s;
}

.fighter__svg {
  display: block;
  inline-size: 100%;
  block-size: auto;
  overflow: visible;
}

.fighter__leg-front {
  transform-origin: 69px 112px;
}

.fighter--punch {
  animation: fighter-lunge 0.24s ease-out;

  .fighter__arm-front {
    animation: fighter-jab 0.24s ease-out;
  }
}

.fighter--kick {
  animation: fighter-lunge 0.34s ease-out;

  .fighter__leg-front {
    animation: fighter-kick 0.34s ease-out;
  }
}

.fighter--special {
  animation: fighter-lunge-big 0.42s ease-out;

  .fighter__arm-front {
    animation: fighter-jab 0.21s ease-out 2;
  }

  .fighter__arm-back {
    animation: fighter-jab-back 0.42s ease-out;
  }
}

.fighter--hit {
  animation: fighter-recoil 0.3s ease-out;

  .fighter__svg {
    animation: fighter-flash 0.3s steps(2);
  }
}

.fighter--ko {
  animation: fighter-ko 0.7s cubic-bezier(0.5, 0, 0.75, 0) forwards;

  .fighter__bob {
    animation: none;
  }
}

.fighter--win {
  .fighter__bob {
    animation: fighter-hop 0.5s ease-in-out infinite;
  }

  .fighter__arm-front {
    transform: translate(8px, -22px) rotate(-30deg);
    transform-origin: 66px 66px;
  }
}

@keyframes fighter-bob {
  50% { transform: translateY(3px); }
}

@keyframes fighter-lunge {
  40% { transform: translateX(calc(18px * var(--dir))); }
}

@keyframes fighter-lunge-big {
  40% { transform: translateX(calc(30px * var(--dir))) scale(1.06); }
}

@keyframes fighter-jab {
  45% { transform: translate(26px, -3px); }
}

@keyframes fighter-jab-back {
  50% { transform: translate(34px, 0); }
}

@keyframes fighter-kick {
  45% { transform: rotate(-82deg); }
}

@keyframes fighter-recoil {
  30% { transform: translateX(calc(-14px * var(--dir))) rotate(calc(-5deg * var(--dir))); }
}

@keyframes fighter-flash {
  0%,
  50% { filter: brightness(1.7) saturate(0.4); }
}

@keyframes fighter-ko {
  100% { transform: translateY(14px) rotate(calc(-84deg * var(--dir))); }
}

@keyframes fighter-hop {
  50% { transform: translateY(-10px); }
}

@media (prefers-reduced-motion: reduce) {
  .fighter,
  .fighter * {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
