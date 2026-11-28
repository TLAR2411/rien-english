<script setup>
import FighterArm from "@/components/games/typing-fight/fighter/FighterArm.vue";
import FighterBody from "@/components/games/typing-fight/fighter/FighterBody.vue";
import FighterHead from "@/components/games/typing-fight/fighter/FighterHead.vue";
import FighterLeg from "@/components/games/typing-fight/fighter/FighterLeg.vue";
import {
  FIGHTER_INK,
  FIGHTER_LOOKS,
  FIGHTER_TEAMS,
  GUARD,
  HABITS,
  KO,
  MOVES,
  STEPS,
  STRIKES,
  WIN_IN_MS,
  addPose,
  atKeys,
  buildFrame,
  dizzyDelta,
  fadePose,
  idleDelta,
  shortsShape,
  sleepDelta,
  tiredDelta,
  winDelta,
} from "@/components/games/typing-fight/fighterRig";

/**
 * One boxer of the Typing Fight game (our own drawing of a Kun Khmer fighter: no shirt, wide
 * boxing shorts, bare feet with ankle wraps, armbands and a headband — parts in ./fighter/).
 * Blue and red are two different people (face, hair, skin, build: FIGHTER_LOOKS).
 * The body has joints (see fighterRig.js), so it moves like a person: bounces on the knees,
 * blinks, fights Kun Khmer style (jab, cross, elbows, knee in the clinch, push kick, round kick),
 * snaps back when hit (head or body), falls on a KO, jumps on a win. While waiting it keeps moving
 * (mostly a step in or a step back; sometimes a fake jab, knee up, glove tap), and one move
 * blends into the next. The headband tails swing when the head moves fast.
 * - team: "blue" (the player) or "red" (the other side)
 * - mirror: face left instead of right
 * - ko: thrown down in slow motion, then asleep on the floor ("Z z z")
 * - win: jump with arms up
 * - dizzy: stunned by an ultimate — sways, gloves down
 * - tired: low health — breathes hard, gloves lower, mouth open
 * - idle: false = stand still (small pictures)
 * Moves are played from the parent: fighterRef.act("punch" | "kick" | "special" | "hit" | "hitBody" | "salute" | "ultimate" | "finisher");
 * act() gives back the strike shown ("elbow", "knee"…), so the parent can label it.
 * An ultimate or a big hit is not cut by normal moves; act(name, true) cuts it anyway.
 * fighterRef.hold(ms) freezes the boxer for a moment (the "hit stop" of a big blow); hold(ms, 0.3) = slow motion.
 */
const props = defineProps({
  team: { type: String, default: "blue" },
  mirror: { type: Boolean, default: false },
  ko: { type: Boolean, default: false },
  win: { type: Boolean, default: false },
  idle: { type: Boolean, default: true },
  dizzy: { type: Boolean, default: false },
  tired: { type: Boolean, default: false },
});

const TEAMS = FIGHTER_TEAMS;
const INK = FIGHTER_INK;
const BLINK_EVERY_MS = 3600;
const BLEND_MS = 110; // a cut move fades into the next one this fast
const HABIT_GAP_MS = [500, 1500]; // time between two small habits (random in this range)
const AFTER_MOVE_MS = 400; // no habit this soon after a real move
const STEP_CHANCE = 0.75; // most habits are a step in or a step back
const TIRED_FADE_MS = 700;

const colors = computed(() => TEAMS[props.team] ?? TEAMS.blue);
// skin.main, skin.back (arm and leg on the far side, a little darker), skin.shade (muscle lines)
const look = computed(() => FIGHTER_LOOKS[props.team] ?? FIGHTER_LOOKS.blue);
const frame = shallowRef(buildFrame(GUARD));
const face = ref("normal"); // normal | fierce | hurt | happy | ko | sleep
const blinking = ref(false);
const flash = ref(false);
const tailSwing = ref(0); // headband tails, degrees

// The boxer's own clock. It stops (or runs slower) during hold(), so every move waits too.
let lost = 0; // ms the boxer's clock is behind the real clock, from holds that are over
let slow = null; // the hold now: { from, until, rate } (rate 0 = stopped, 0.3 = slow motion)
const endHold = (real) => {
  if (!slow || real < slow.until) return;
  lost += (slow.until - slow.from) * (1 - slow.rate);
  slow = null;
};
const clock = () => {
  const real = performance.now();
  endHold(real);

  return real - lost - (slow ? (real - slow.from) * (1 - slow.rate) : 0);
};

// Each boxer starts at a different time, so two boxers never move together
const clockStart = clock() - (props.mirror ? 450 : 0);
const blinkOffset = Math.random() * BLINK_EVERY_MS;
const calm = typeof window !== "undefined" && window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
let move = null; // { name, start }
let carry = null; // { delta, start }: what was left of a cut move, fading out
const strikeTurn = { punch: 0, kick: 0, hit: 0 };
const randomGap = () => HABIT_GAP_MS[0] + Math.random() * (HABIT_GAP_MS[1] - HABIT_GAP_MS[0]);
let nextHabitAt = clock() + randomGap();
let lastStep = null;
let tiredLevel = 0;
let lastNow = null;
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
  if (tiredLevel > 0) pose = addPose(pose, tiredDelta(seconds, tiredLevel));
  let look = props.dizzy ? "hurt" : props.tired ? "tired" : "normal";
  if (!move && props.idle && !props.dizzy && !calm && now >= nextHabitAt) startHabit(now);
  if (move) {
    const { ms, keys, face: moveFace } = MOVES[move.name];
    const p = (now - move.start) / ms;
    if (p >= 1) move = null;
    else {
      pose = addPose(pose, atKeys(keys, p));
      if (moveFace !== "normal") look = moveFace;
    }
  }
  if (carry) {
    const t = (now - carry.start) / BLEND_MS;
    if (t >= 1) carry = null;
    else pose = addPose(pose, fadePose(carry.delta, t));
  }

  return { pose, face: look, busy: Boolean(move || carry) || ((props.idle || props.dizzy || props.tired) && !calm) };
};

/** Stop the move playing now; what is left of it fades out (no jump in the picture). */
const cutMove = (now) => {
  if (!move) return;
  const { ms, keys } = MOVES[move.name];
  const p = (now - move.start) / ms;
  if (p < 1) carry = { delta: atKeys(keys, p), start: now };
  move = null;
};

/** A small habit while waiting (never the same one twice in a row). */
const startHabit = (now) => {
  let name;
  if (Math.random() < STEP_CHANCE) {
    // Step in and step back take turns, like the rhythm of a real boxer
    name = lastStep === STEPS[0] ? STEPS[1] : STEPS[0];
    lastStep = name;
  } else name = HABITS[Math.floor(Math.random() * HABITS.length)];
  move = { name, start: now };
  nextHabitAt = now + MOVES[name].ms + randomGap();
};

// The headband tails lag behind the head: a spring pushed by how fast the head moves
const tails = { angle: 0, speed: 0, x: null, y: null };
const swingTails = (f, dt) => {
  const x = f.headCenter.x + f.shiftX;
  const y = f.headCenter.y - f.lift;
  if (tails.x !== null && dt > 0) {
    // Moving forward or down blows the tails up; moving back lets them fall
    const push = Math.min(35, Math.max(-15, ((x - tails.x) * 0.45 + (y - tails.y) * 0.3) / dt));
    tails.speed += ((push - tails.angle) * 140 - tails.speed * 13) * dt;
    tails.angle += tails.speed * dt;
  }
  tails.x = x;
  tails.y = y;
  tailSwing.value = tails.angle;
};

const tick = () => {
  raf = 0;
  const now = clock();
  const dt = lastNow === null ? 0 : Math.min(0.05, (now - lastNow) / 1000);
  lastNow = now;
  // Get tired (or better) slowly, not in one jump
  const tiredGoal = props.tired && !calm ? 1 : 0;
  tiredLevel += Math.sign(tiredGoal - tiredLevel) * Math.min(Math.abs(tiredGoal - tiredLevel), (dt * 1000) / TIRED_FADE_MS);
  const { pose, face: look, busy } = poseAt(now);
  frame.value = buildFrame(pose);
  if (!calm) swingTails(frame.value, dt);
  face.value = look;
  blinking.value = busy && look === "normal" && (now + blinkOffset) % BLINK_EVERY_MS < 130;
  if (busy || tiredLevel > 0) raf = requestAnimationFrame(tick);
  else lastNow = null;
};

const wake = () => {
  if (!raf) raf = requestAnimationFrame(tick);
};

const LONG_MOVES = ["ultimate", "finisher", "bigHit"];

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
  const now = clock();
  cutMove(now);
  move = { name: real, start: now };
  // No habit right after a real move
  nextHabitAt = Math.max(nextHabitAt, now + MOVES[real].ms + AFTER_MOVE_MS);
  if (real.startsWith("hit")) {
    flash.value = true;
    clearTimeout(flashTimer);
    flashTimer = setTimeout(() => (flash.value = false), MOVES[real].ms);
  }
  wake();

  return real;
};

/**
 * Freeze for `ms` (a big blow lands), then go on from the same place. `rate` 0.3 = slow motion
 * instead (the clock runs at 30 % for `ms`). A new hold replaces the one before.
 */
const hold = (ms, rate = 0) => {
  if (calm) return;
  const real = performance.now();
  endHold(real);
  if (slow) lost += (real - slow.from) * (1 - slow.rate);
  slow = { from: real, until: real + ms, rate };
  wake();
};

watch(
  () => props.ko,
  (down) => {
    koStart = down ? clock() - (calm ? KO.ms : 0) : null;
    move = null;
    carry = null;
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

watch(() => [props.idle, props.dizzy, props.tired], wake);

onMounted(wake);

onBeforeUnmount(() => {
  cancelAnimationFrame(raf);
  clearTimeout(flashTimer);
});

defineExpose({ act, hold });

const deg = (n) => n.toFixed(1);
const at = (p) => `translate(${p.x.toFixed(1)} ${p.y.toFixed(1)})`;
// Shadow on the floor: smaller in the air, longer when lying down
const shadow = computed(() => {
  const { shiftX, lift, lean } = frame.value;
  const down = Math.max(0, -lean - 20);

  return { cx: 58 + shiftX - down * 0.12, rx: 30 - lift * 0.8 + down * 0.25 };
});
const shorts = computed(() => shortsShape(frame.value, look.value.build));
// Arm and leg colours: the far side is a little darker
const limbLook = computed(() => {
  const { skin, muscles } = look.value;

  return {
    back: { muscles, skin: skin.back, shade: skin.shade },
    front: { muscles, skin: skin.main, shade: skin.shade },
  };
});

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
          <FighterArm v-bind="limbLook.back" :arm="frame.armBack" :glove="colors.deep" :cuff="colors.deep" />
          <FighterLeg v-bind="limbLook.back" :leg="frame.legBack" />
          <g :transform="`${at(frame.hip)} rotate(${deg(frame.lean)})`">
            <FighterBody :skin="look.skin.main" :shade="look.skin.shade" :build="look.body" />
          </g>
          <FighterLeg v-bind="limbLook.front" :leg="frame.legFront" />

          <!-- Loose shorts: one shape around the waist and both thighs (rebuilt every frame) -->
          <polygon :points="shorts.outline" :fill="colors.main" :stroke="INK" stroke-width="2" />
          <g :transform="`${at(frame.hip)} rotate(${deg(frame.pelvis)}) scale(${look.build} 1)`">
            <path d="M3 -3 Q5 4 4.4 10 M-6 -3 Q-7 3 -6.6 8" fill="none" :stroke="INK" stroke-width="0.9" opacity=".25" />
            <path d="M12 -4.6 L13.4 9" fill="none" stroke="#fff" stroke-width="1.8" opacity=".85" />
            <path d="M-12.8 -10.4 H12.8 V-4.6 H-12.8 Z" fill="#fff" :stroke="INK" stroke-width="1.6" />
            <path d="M-12 -7.5 H12" fill="none" :stroke="INK" stroke-width="0.7" opacity=".35" />
            <path d="M9.6 -5 Q9 -1.6 10.6 0.4 M9.6 -5 Q11 -2 12.4 -0.6" fill="none" :stroke="INK" stroke-width="0.9" />
          </g>

          <g :transform="`${at(frame.neck)} rotate(${deg(frame.headAngle)})`">
            <FighterHead
              :type="look.head"
              :skin="look.skin.main"
              :shade="look.skin.shade"
              :hair="look.hair"
              :band="colors.main"
              :face="face"
              :blinking="blinking"
              :swing="tailSwing"
            />
          </g>
          <FighterArm v-bind="limbLook.front" :arm="frame.armFront" :glove="colors.dark" :cuff="colors.deep" near />
        </g>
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
