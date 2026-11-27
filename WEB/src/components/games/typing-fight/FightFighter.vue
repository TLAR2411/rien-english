<script setup>
import {
  GUARD,
  KO,
  MOVES,
  STRIKES,
  WIN_IN_MS,
  addPose,
  along,
  atKeys,
  buildFrame,
  dizzyDelta,
  idleDelta,
  limbPoints,
  shortsLeg,
  sleepDelta,
  winDelta,
} from "@/components/games/typing-fight/fighterRig";

/**
 * One boxer of the Typing Fight game (our own drawing: a young boxer in a tank top and gloves).
 * The body has joints (see fighterRig.js), so it moves like a person: bounces on the knees,
 * blinks, fights Kun Khmer style (jab, cross, elbows, knee in the clinch, push kick, round kick),
 * snaps back when hit, falls on a KO, jumps on a win. Braided armbands (prathap dai) and a headband.
 * - team: "blue" (the player) or "red" (the other side)
 * - mirror: face left instead of right
 * - ko: thrown down in slow motion, then asleep on the floor ("Z z z")
 * - win: jump with arms up
 * - dizzy: stunned by a super combo — sways, with stars going round over the head
 * - idle: false = stand still (small pictures)
 * Moves are played from the parent: fighterRef.act("punch" | "kick" | "special" | "hit" | "salute" | "ultimate");
 * act() gives back the strike shown ("elbow", "knee"…), so the parent can label it.
 * An ultimate or a big hit is not cut by normal moves; act(name, true) cuts it anyway.
 * fighterRef.hold(ms) freezes the boxer for a moment (the "hit stop" of a big blow).
 */
const props = defineProps({
  team: { type: String, default: "blue" },
  mirror: { type: Boolean, default: false },
  ko: { type: Boolean, default: false },
  win: { type: Boolean, default: false },
  idle: { type: Boolean, default: true },
  dizzy: { type: Boolean, default: false },
});

const TEAMS = {
  blue: { main: "#2563eb", dark: "#1d4ed8", deep: "#1e3a8a" },
  red: { main: "#dc2626", dark: "#b91c1c", deep: "#7f1d1d" },
};
const INK = "#1d1d1f";
const SKIN = "#c98b5e";
const SKIN_BACK = "#b07650"; // arm and leg on the far side, a little darker
const BLINK_EVERY_MS = 3600;

const colors = computed(() => TEAMS[props.team] ?? TEAMS.blue);
const frame = shallowRef(buildFrame(GUARD));
const face = ref("normal"); // normal | fierce | hurt | happy | ko | sleep
const blinking = ref(false);
const flash = ref(false);
const clockSeconds = ref(0); // the boxer's clock in seconds (for the dizzy stars)

// The boxer's own clock. It stops during hold(), so every move waits too.
let frozenUntil = 0;
let frozenTotal = 0;
const clock = () => {
  const real = performance.now();

  return real - frozenTotal - Math.max(0, frozenUntil - real);
};

// Each boxer starts at a different time, so two boxers never move together
const clockStart = clock() - (props.mirror ? 450 : 0);
const blinkOffset = Math.random() * BLINK_EVERY_MS;
const calm = typeof window !== "undefined" && window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
let move = null; // { name, start }
const strikeTurn = { punch: 0, kick: 0 };
let koStart = null;
let winStart = null;
let raf = 0;
let flashTimer = null;

const poseAt = (now) => {
  const seconds = (now - clockStart) / 1000;

  if (koStart !== null) {
    const p = (now - koStart) / KO.ms;
    if (p < 1) return { pose: addPose(GUARD, atKeys(KO.keys, p)), face: p < 0.5 ? "hurt" : "ko", busy: true };
    const asleep = addPose(GUARD, atKeys(KO.keys, 1));

    return { pose: calm ? asleep : addPose(asleep, sleepDelta(seconds)), face: "sleep", busy: !calm };
  }

  if (props.win) {
    const blend = calm ? 1 : (now - winStart) / WIN_IN_MS;

    return { pose: addPose(GUARD, winDelta(calm ? 0 : seconds, blend)), face: "happy", busy: !calm };
  }

  let pose = props.idle && !calm ? addPose(GUARD, idleDelta(seconds)) : GUARD;
  if (props.dizzy && !calm) pose = addPose(pose, dizzyDelta(seconds));
  let look = props.dizzy ? "hurt" : "normal";
  if (move) {
    const { ms, keys, face: moveFace } = MOVES[move.name];
    const p = (now - move.start) / ms;
    if (p >= 1) move = null;
    else {
      pose = addPose(pose, atKeys(keys, p));
      look = moveFace;
    }
  }

  return { pose, face: look, busy: Boolean(move) || ((props.idle || props.dizzy) && !calm) };
};

const tick = () => {
  raf = 0;
  const real = performance.now();
  if (real < frozenUntil) {
    raf = requestAnimationFrame(tick);

    return;
  }
  const now = clock();
  const { pose, face: look, busy } = poseAt(now);
  frame.value = buildFrame(pose);
  face.value = look;
  clockSeconds.value = (now - clockStart) / 1000;
  blinking.value = busy && look === "normal" && (now + blinkOffset) % BLINK_EVERY_MS < 130;
  if (busy) raf = requestAnimationFrame(tick);
};

const wake = () => {
  if (!raf) raf = requestAnimationFrame(tick);
};

const LONG_MOVES = ["ultimate", "bigHit"];

/** Play one move. A new move cuts the one before it; a punch or kick takes the next strike in STRIKES. */
const act = (name, force = false) => {
  let real = name;
  const list = STRIKES[name];
  if (list) {
    real = list[strikeTurn[name] % list.length];
    strikeTurn[name] += 1;
  }
  if (!MOVES[real] || koStart !== null) return null;
  const busyLong = move && LONG_MOVES.includes(move.name) && clock() - move.start < MOVES[move.name].ms;
  if (busyLong && !force) return real;
  move = { name: real, start: clock() };
  if (real === "hit") {
    flash.value = true;
    clearTimeout(flashTimer);
    flashTimer = setTimeout(() => (flash.value = false), MOVES.hit.ms);
  }
  wake();

  return real;
};

/** Freeze for `ms` (a big blow lands), then go on from the same place. */
const hold = (ms) => {
  if (calm) return;
  const real = performance.now();
  if (real < frozenUntil) frozenTotal -= frozenUntil - real;
  frozenTotal += ms;
  frozenUntil = real + ms;
  wake();
};

watch(
  () => props.ko,
  (down) => {
    koStart = down ? clock() - (calm ? KO.ms : 0) : null;
    move = null;
    wake();
  },
  { immediate: true },
);

watch(
  () => props.win,
  (won) => {
    winStart = won ? clock() : null;
    wake();
  },
  { immediate: true },
);

watch(() => [props.idle, props.dizzy], wake);

onMounted(wake);

onBeforeUnmount(() => {
  cancelAnimationFrame(raf);
  clearTimeout(flashTimer);
});

defineExpose({ act, hold });

const deg = (n) => n.toFixed(1);
const at = (p) => `translate(${p.x.toFixed(1)} ${p.y.toFixed(1)})`;
const bandAt = (arm) => `${at(along(arm.root, arm.joint, 0.42))} rotate(${deg(arm.upper)})`;
const gloveAt = (arm) => `${at(arm.end)} rotate(${deg(arm.angle)})`;
const bootAt = (leg) => `${at(leg.end)} rotate(${deg(leg.boot)})`;
// Shadow on the floor: smaller in the air, longer when lying down
const shadow = computed(() => {
  const { shiftX, lift, lean } = frame.value;
  const down = Math.max(0, -lean - 20);

  return { cx: 58 + shiftX - down * 0.12, rx: 30 - lift * 0.8 + down * 0.25 };
});
// Dizzy: three stars going round over the head (bigger when in front)
const STAR = "M0 -4 L1.2 -1.2 L4 -1.2 L1.8 0.6 L2.6 3.4 L0 1.8 L-2.6 3.4 L-1.8 0.6 L-4 -1.2 L-1.2 -1.2 Z";
const dizzyStars = computed(() => {
  const { headCenter, shiftX, lift } = frame.value;
  const x = headCenter.x + shiftX;
  const centre = { x: props.mirror ? 120 - x : x, y: headCenter.y - lift - 19 };

  return [0, 1, 2].map((i) => {
    const turn = clockSeconds.value * Math.PI * 2 * 1.2 + (i * Math.PI * 2) / 3;
    const scale = 1.6 + 0.6 * ((Math.sin(turn) + 1) / 2);

    return `translate(${deg(centre.x + Math.cos(turn) * 16)} ${deg(centre.y + Math.sin(turn) * 5)}) scale(${scale.toFixed(2)})`;
  });
});

// The shorts legs follow the thighs
const shorts = computed(() => ({ back: shortsLeg(frame.value.legBack), front: shortsLeg(frame.value.legFront) }));

// "Z z z" over the head of a sleeping boxer
const sleepAt = computed(() => {
  const { headCenter, shiftX, lift } = frame.value;
  const x = headCenter.x + shiftX + 4;

  return { x: props.mirror ? 120 - x : x, y: headCenter.y - lift - 14 };
});
</script>

<template>
  <div class="fighter" :class="{ 'fighter--hit': flash }">
    <svg class="fighter__svg" viewBox="0 0 120 170" aria-hidden="true">
      <g :transform="mirror ? 'translate(120 0) scale(-1 1)' : undefined">
        <ellipse :cx="shadow.cx" cy="164" :rx="shadow.rx" ry="4.5" fill="rgba(29,29,31,.12)" />

        <g :transform="`translate(${deg(frame.shiftX)} ${deg(-frame.lift)})`" stroke-linecap="round" stroke-linejoin="round">
          <!-- Far arm (behind the body) -->
          <polyline :points="limbPoints(frame.armBack)" fill="none" :stroke="INK" stroke-width="10" />
          <polyline :points="limbPoints(frame.armBack)" fill="none" :stroke="SKIN_BACK" stroke-width="6.4" />
          <g :transform="bandAt(frame.armBack)">
            <rect x="-2" y="-5.6" width="4" height="11.2" rx="1.5" :fill="colors.deep" :stroke="INK" stroke-width="1.3" />
          </g>
          <g :transform="gloveAt(frame.armBack)">
            <rect x="-2.5" y="-4.5" width="5" height="9" rx="2" fill="#fff" :stroke="INK" stroke-width="1.6" />
            <ellipse cx="7" cy="0" rx="8.6" ry="7.8" :fill="colors.deep" :stroke="INK" stroke-width="2" />
          </g>

          <!-- Far leg -->
          <polyline :points="limbPoints(frame.legBack)" fill="none" :stroke="INK" stroke-width="12.5" />
          <polyline :points="limbPoints(frame.legBack)" fill="none" :stroke="SKIN_BACK" stroke-width="8.8" />
          <g :transform="bootAt(frame.legBack)">
            <path d="M-5.5 -5 H3 Q6 -5 7 -2 L12 0 Q15 1 15 4 V6 H-6 Z" fill="#2c2c2e" :stroke="INK" stroke-width="1.6" />
            <path d="M-5.5 5.5 H14.5" stroke="#fff" stroke-width="1.6" />
          </g>
          <polygon :points="shorts.back.points" :fill="colors.deep" :stroke="INK" stroke-width="2" />

          <!-- Body: tank top -->
          <g :transform="`${at(frame.hip)} rotate(${deg(frame.lean)})`">
            <path
              d="M-10 -4 C-11.5 -18 -13.5 -34 -10.5 -44 Q-1 -48.5 9 -45.5 C13.5 -37 13 -18 10 -4 Z"
              :fill="colors.main"
              :stroke="INK"
              stroke-width="2"
            />
            <path d="M-3.5 -46.6 Q1.5 -39 6.5 -45.9 Z" :fill="SKIN" :stroke="INK" stroke-width="1.6" />
            <path d="M-8 -30 Q-2 -26 3 -31" fill="none" stroke="#fff" stroke-width="1.6" opacity=".35" />
          </g>

          <!-- Near leg -->
          <polyline :points="limbPoints(frame.legFront)" fill="none" :stroke="INK" stroke-width="12.5" />
          <polyline :points="limbPoints(frame.legFront)" fill="none" :stroke="SKIN" stroke-width="8.8" />
          <g :transform="bootAt(frame.legFront)">
            <path d="M-5.5 -5 H3 Q6 -5 7 -2 L12 0 Q15 1 15 4 V6 H-6 Z" fill="#3a3a3c" :stroke="INK" stroke-width="1.6" />
            <path d="M-5.5 5.5 H14.5" stroke="#fff" stroke-width="1.6" />
          </g>
          <polygon :points="shorts.front.points" :fill="colors.dark" :stroke="INK" stroke-width="2" />
          <path
            :d="`M${deg(shorts.front.seam.from.x)} ${deg(shorts.front.seam.from.y)} L${deg(shorts.front.seam.to.x)} ${deg(shorts.front.seam.to.y)}`"
            stroke="#fff"
            stroke-width="1.6"
            opacity=".8"
          />

          <!-- Boxing shorts: the top (each shorts leg moves with its thigh, above), white waistband -->
          <g :transform="`${at(frame.hip)} rotate(${deg(frame.lean * 0.3)})`">
            <path d="M-12.5 -9 H12.5 L14.5 5 Q0 8 -14.5 5 Z" :fill="colors.dark" />
            <path d="M-14.5 5 L-12.5 -9 H12.5 L14.5 5" fill="none" :stroke="INK" stroke-width="2" />
            <path d="M-12.5 -9 H12.5 V-5.5 H-12.5 Z" fill="#fff" :stroke="INK" stroke-width="1.6" />
          </g>

          <!-- Head: neck, face, short hair, headband -->
          <g :transform="`${at(frame.neck)} rotate(${deg(frame.headAngle)})`">
            <path d="M0 1 L1 -10" :stroke="INK" stroke-width="10" />
            <path d="M0 1 L1 -10" :stroke="SKIN" stroke-width="6.6" />
            <ellipse cx="2" cy="-19" rx="10.5" ry="12" :fill="SKIN" :stroke="INK" stroke-width="2" />
            <ellipse cx="-2.2" cy="-18" rx="2.5" ry="3.4" :fill="SKIN" :stroke="INK" stroke-width="1.5" />
            <path d="M-8.6 -16 Q-11 -31 1 -32.5 Q13 -33 13 -23.5 Q8 -27.5 3 -26.5 Q-2 -26 -3 -20.5 Q-6 -21 -8.6 -16 Z" :fill="INK" />
            <path d="M-8.4 -24.5 Q2 -29 12.6 -25.5" fill="none" :stroke="colors.main" stroke-width="3.6" />
            <path d="M12.4 -18 L14 -14.4 L11.8 -13.8" fill="none" :stroke="INK" stroke-width="1.5" />

            <!-- Eyes + eyebrow -->
            <template v-if="face === 'ko'">
              <path d="M6.5 -21 l3 3 m0 -3 l-3 3" :stroke="INK" stroke-width="1.6" />
            </template>
            <template v-else-if="face === 'sleep'">
              <path d="M5.8 -19.4 Q8.2 -17.4 10.4 -19.4" fill="none" :stroke="INK" stroke-width="1.6" />
            </template>
            <template v-else-if="face === 'hurt'">
              <path d="M6.2 -21.4 L9.6 -19.6 L6.6 -17.8" fill="none" :stroke="INK" stroke-width="1.6" />
              <path d="M5.5 -24.6 L10.5 -23" :stroke="INK" stroke-width="1.8" />
            </template>
            <template v-else-if="face === 'happy'">
              <path d="M6 -18.6 Q8 -21.8 10 -18.6" fill="none" :stroke="INK" stroke-width="1.7" />
              <path d="M5.5 -24.4 Q8 -26 10.6 -24.6" fill="none" :stroke="INK" stroke-width="1.8" />
            </template>
            <template v-else>
              <ellipse cx="8.2" cy="-19.2" rx="1.6" :ry="blinking ? 0.3 : 2.1" :fill="INK" />
              <path v-if="face === 'fierce'" d="M5.4 -24.6 L10.8 -22.2" :stroke="INK" stroke-width="2" />
              <path v-else d="M5.5 -23.6 L10.5 -23.2" :stroke="INK" stroke-width="1.8" />
            </template>

            <!-- Mouth -->
            <path v-if="face === 'happy'" d="M6.8 -11.8 Q9.8 -8 12.6 -11.6 Z" fill="#fff" :stroke="INK" stroke-width="1.5" />
            <ellipse v-else-if="face === 'hurt' || face === 'ko'" cx="10" cy="-10.6" rx="1.8" ry="2.2" :fill="INK" />
            <ellipse v-else-if="face === 'sleep'" cx="10" cy="-10.8" rx="1.2" ry="1.4" :fill="INK" />
            <path v-else-if="face === 'fierce'" d="M7.8 -10.8 Q10 -9.2 12.4 -11" fill="none" :stroke="INK" stroke-width="1.8" />
            <path v-else d="M8.4 -10.6 L12 -10.9" :stroke="INK" stroke-width="1.6" />
          </g>

          <!-- Near arm (in front of the body) -->
          <polyline :points="limbPoints(frame.armFront)" fill="none" :stroke="INK" stroke-width="10" />
          <polyline :points="limbPoints(frame.armFront)" fill="none" :stroke="SKIN" stroke-width="6.4" />
          <g :transform="bandAt(frame.armFront)">
            <rect x="-2" y="-5.6" width="4" height="11.2" rx="1.5" :fill="colors.main" :stroke="INK" stroke-width="1.3" />
            <path d="M-2 -2.5 L2 0 M-2 2.5 L2 0" stroke="#fff" stroke-width="1" opacity=".7" />
          </g>
          <g :transform="gloveAt(frame.armFront)">
            <rect x="-2.5" y="-4.5" width="5" height="9" rx="2" fill="#fff" :stroke="INK" stroke-width="1.6" />
            <ellipse cx="7" cy="0" rx="9" ry="8.2" :fill="colors.dark" :stroke="INK" stroke-width="2" />
            <path d="M3.5 -4.6 Q7.5 -7 11.5 -4.8" fill="none" stroke="#fff" stroke-width="2.2" opacity=".55" />
          </g>
        </g>
      </g>

      <!-- Stunned: stars over the head -->
      <g v-if="dizzy && face !== 'sleep' && face !== 'ko'">
        <path v-for="(place, i) in dizzyStars" :key="i" :d="STAR" :transform="place" fill="#ffd166" :stroke="INK" stroke-width="0.9" />
      </g>

      <!-- Asleep after a knock-out -->
      <g v-if="face === 'sleep'" class="fighter__zzz" :transform="`translate(${deg(sleepAt.x)} ${deg(sleepAt.y)})`">
        <text x="0" y="0">Z</text>
        <text x="10" y="-12">z</text>
        <text x="18" y="-22">z</text>
      </g>
    </svg>
  </div>
</template>

<style lang="scss" scoped>
.fighter__svg {
  display: block;
  inline-size: 100%;
  block-size: auto;
  overflow: visible;
}

// White flash when hit (the body move itself is in fighterRig.js)
.fighter--hit .fighter__svg {
  animation: fighter-flash 0.3s steps(2);
}

.fighter__zzz text {
  animation: fighter-zzz 2.4s ease-in-out infinite;
  fill: #fff;
  font-size: 16px;
  font-weight: 900;
  opacity: 0;
  paint-order: stroke;
  stroke: #1d1d1f;
  stroke-linejoin: round;
  stroke-width: 3px;

  &:nth-child(2) {
    animation-delay: 0.8s;
    font-size: 13px;
  }

  &:nth-child(3) {
    animation-delay: 1.6s;
    font-size: 10px;
  }
}

@keyframes fighter-zzz {
  0% { opacity: 0; transform: translate(0, 4px); }
  30% { opacity: 1; }
  100% { opacity: 0; transform: translate(6px, -10px); }
}

@keyframes fighter-flash {
  0%,
  50% { filter: brightness(1.7) saturate(0.4); }
}

@media (prefers-reduced-motion: reduce) {
  .fighter--hit .fighter__svg {
    animation: none;
  }

  .fighter__zzz text {
    animation: none;
    opacity: 1;
  }
}
</style>
