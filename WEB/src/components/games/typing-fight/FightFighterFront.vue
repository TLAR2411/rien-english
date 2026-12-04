<script setup>
import FighterArm from "@/components/games/typing-fight/fighter/FighterArm.vue";
import { FIGHTER_INK, FIGHTER_LOOKS, FIGHTER_TEAMS, limbShape } from "@/components/games/typing-fight/fighterRig";

/**
 * A Typing Fight boxer seen from the front, so you can see the face (used on the result screen).
 * Same person as the side view (FightFighter.vue, FIGHTER_LOOKS): blue = young, lean, spiky hair;
 * red = older, heavier, buzz cut, beard, thick brows, a scar. No shirt, headband, armbands, wide
 * shorts, bare feet with ankle wraps. The left half is drawn, the right half is the same drawing mirrored.
 * - team: "blue" (the player) or "red" (the other side)
 * - win: true = both gloves up, big smile, small hops; false = gloves in front of the chest
 */
const props = defineProps({
  team: { type: String, default: "blue" },
  win: { type: Boolean, default: false },
});

const INK = FIGHTER_INK;
const MIRROR = "translate(120 0) scale(-1 1)";
const SIDES = [undefined, MIRROR];
const HOP = { dur: "0.9s", keyTimes: "0;0.5;1", keySplines: ".4 0 .6 1;.4 0 .6 1", calcMode: "spline", repeatCount: "indefinite" };

// Left arm (shoulder → elbow → wrist); the right arm is the mirror
const ARMS = {
  win: { shoulder: { x: 42, y: 54 }, elbow: { x: 29, y: 35 }, wrist: { x: 35, y: 14 } },
  guard: { shoulder: { x: 42, y: 54 }, elbow: { x: 35, y: 77 }, wrist: { x: 46, y: 62 } },
};
// Left leg (hip → knee → ankle). Front view: the thigh and calf bulge on both sides
const LEG = { hip: { x: 51, y: 112 }, knee: { x: 47.5, y: 136 }, ankle: { x: 46.5, y: 155 } };
const THIGH = [[0, 9, 8.4], [0.35, 9.8, 8.6], [1, 6, 5.6]];
const SHIN = [[0, 5.8, 5.6], [0.3, 7, 6.2], [1, 4, 3.8]];

// The two people: body, face and hair shapes (left half for the body; whole face)
const SHAPES = {
  lean: {
    body: "M47 90 C46 81 42 72 38.5 62 Q36 53 42 50 Q50 47 60 47 Q70 47 78 50 Q84 53 81.5 62 C78 72 74 81 73 90 Z",
    neck: "M54.6 36 L53.6 50 H66.4 L65.4 36 Z",
    shoulderX: 0,
  },
  heavy: {
    body: "M45.6 90 C44.4 81 40 72 36.6 62 Q34 52.6 40.6 49.4 Q49 46.4 60 46.4 Q71 46.4 79.4 49.4 Q86 52.6 83.4 62 C80 72 75.6 81 74.4 90 Z",
    neck: "M53.2 36 L51.8 50 H68.2 L66.8 36 Z",
    shoulderX: -1.6,
  },
};
const FACES = {
  young: "M47.6 25 Q47.4 12.6 60 12.6 Q72.6 12.6 72.4 25 Q72.4 33 68 38 Q64.6 41.4 60 41.4 Q55.4 41.4 52 38 Q47.6 33 47.6 25 Z",
  rugged:
    "M46.8 25 Q46.6 12.2 60 12.2 Q73.4 12.2 73.2 25 Q73.4 32 72 36.4 Q70.6 40.4 64.6 41.6 Q60 42.4 55.4 41.6 Q49.4 40.4 48 36.4 Q46.6 32 46.8 25 Z",
};

const colors = computed(() => FIGHTER_TEAMS[props.team] ?? FIGHTER_TEAMS.blue);
const look = computed(() => FIGHTER_LOOKS[props.team] ?? FIGHTER_LOOKS.blue);
const shape = computed(() => SHAPES[look.value.body] ?? SHAPES.lean);
const rugged = computed(() => look.value.head === "rugged");
const faceShape = computed(() => FACES[look.value.head] ?? FACES.young);
// The heavier boxer's shorts are a little wider
const shortsWide = computed(() => {
  const k = 1 + (look.value.build - 1) * 0.5;

  return `translate(60 0) scale(${k.toFixed(3)} 1) translate(-60 0)`;
});
const calm = typeof window !== "undefined" && window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
const moving = computed(() => props.win && !calm);

const xy = (p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`;
const angleOf = (a, b) => (Math.atan2(b.y - a.y, b.x - a.x) * 180) / Math.PI;

// The same arm as the side view (FighterArm), from three points
const arm = computed(() => {
  const dx = shape.value.shoulderX;
  const move = (p) => ({ x: p.x + dx, y: p.y });
  const points = props.win ? ARMS.win : ARMS.guard;
  const [root, joint, end] = [points.shoulder, points.elbow, points.wrist].map(move);

  return {
    bone: { root, joint, end, angle: angleOf(joint, end), upper: angleOf(root, joint) },
    pump: `0 ${xy(root)};-6 ${xy(root)};0 ${xy(root)}`,
  };
});

const leg = computed(() => {
  const k = look.value.build;
  const wider = (widths) => widths.map(([t, l, r]) => [t, l * k, r * k]);

  return {
    thigh: limbShape(LEG.hip, LEG.knee, wider(THIGH)),
    shin: limbShape(LEG.knee, LEG.ankle, wider(SHIN)),
    foot: `translate(${xy(LEG.ankle)})`,
  };
});
</script>

<template>
  <div class="fighter-front">
    <svg class="fighter-front__svg" viewBox="0 -10 120 180" aria-hidden="true">
      <ellipse cx="60" cy="164" rx="28" ry="4.5" fill="rgba(29,29,31,.12)">
        <animate v-if="moving" attributeName="rx" values="28;23;28" v-bind="HOP" />
      </ellipse>

      <g stroke-linecap="round" stroke-linejoin="round">
        <animateTransform v-if="moving" attributeName="transform" type="translate" values="0 0;0 -5;0 0" v-bind="HOP" />

        <!-- Legs: shin first, the thigh over it (knee cap); bare foot with toes and an ankle wrap -->
        <g v-for="(side, i) in SIDES" :key="`leg${i}`" :transform="side">
          <path :d="leg.shin" :fill="look.skin.main" :stroke="INK" stroke-width="1.8" />
          <path d="M44.6 141 Q43.6 146 44.6 151" fill="none" :stroke="look.skin.shade" stroke-width="1" opacity=".5" />
          <path :d="leg.thigh" :fill="look.skin.main" :stroke="INK" stroke-width="1.8" />
          <path d="M44 124 Q46.6 130 50.4 131.4" fill="none" :stroke="look.skin.shade" stroke-width="1.1" opacity=".55" />
          <path d="M44.6 136.4 Q47.6 139.4 50.6 136.4" fill="none" :stroke="look.skin.shade" stroke-width="1.1" opacity=".75" />
          <g :transform="leg.foot">
            <path
              d="M-5 0 Q-11 1.5 -11.5 5.4 Q-11.5 8.4 -7.5 8.4 H5 Q7.2 8.4 6.8 5.4 Q6.2 1.5 5 0 Z"
              :fill="look.skin.main"
              :stroke="INK"
              stroke-width="1.6"
            />
            <path d="M-8.4 5.6 V8.2 M-5.8 5.8 V8.3 M-3.2 6 V8.4" fill="none" :stroke="INK" stroke-width="0.7" opacity=".45" />
            <path d="M-5.2 -5 H5.2 L5.6 2.4 Q0 4 -5.6 2.4 Z" fill="#fff" :stroke="INK" stroke-width="1.3" />
            <path d="M-5 -1.4 H5.2" fill="none" :stroke="INK" stroke-width="0.8" opacity=".5" />
          </g>
        </g>

        <!-- Wide shorts with white side stripes, white waistband and the tie at the front -->
        <g :transform="shortsWide">
          <path
            d="M46 97 H74 Q79 108 80 122 Q71 125 61.5 121 L60 111 L58.5 121 Q49 125 40 122 Q41 108 46 97 Z"
            :fill="colors.main"
            :stroke="INK"
            stroke-width="2"
          />
          <path d="M50 101 Q49 110 48 118 M70 101 Q71 110 72 118" fill="none" :stroke="INK" stroke-width="0.9" opacity=".25" />
          <path d="M46.6 99.4 Q43.2 110 42.2 121 M73.4 99.4 Q76.8 110 77.8 121" fill="none" stroke="#fff" stroke-width="1.8" opacity=".85" />
          <rect x="45.4" y="89.4" width="29.2" height="8" rx="1.6" fill="#fff" :stroke="INK" stroke-width="1.6" />
          <path d="M46.4 93.4 H73.6" fill="none" :stroke="INK" stroke-width="0.7" opacity=".35" />
          <path d="M60 97 Q58.6 100.6 57.4 103 M60 97 Q61.4 100.6 62.6 103" fill="none" :stroke="INK" stroke-width="0.9" />
        </g>

        <!-- Neck and bare upper body: wide shoulders, collarbones, chest, six-pack, belly button -->
        <path :d="shape.neck" :fill="look.skin.main" :stroke="INK" stroke-width="2" />
        <path :d="shape.body" :fill="look.skin.main" :stroke="INK" stroke-width="2" />
        <g v-for="(side, i) in SIDES" :key="`body${i}`" :transform="side">
          <path d="M45 52 Q52 50 58 53 Q55 60 47 59 Z" fill="#fff" opacity=".12" />
          <g fill="none" :stroke="look.skin.shade" stroke-width="1.2">
            <path d="M55.4 38.4 Q55 44 57.6 48.4" opacity=".45" />
            <path d="M50 52.4 Q55 53.8 58.4 52.6" opacity=".6" />
            <path d="M45.6 62 Q52.6 67.4 60 64" />
            <path d="M54.6 71.6 Q57.4 72.8 60 71.6 M55 77.6 Q57.6 78.8 60 77.6 M55.6 83.4 Q57.8 84.4 60 83.4" :opacity="rugged ? 0.35 : 0.6" />
            <path d="M47.4 68 Q49.6 78 50.4 87" opacity=".45" />
            <path d="M44.6 64.6 l2.4 1.4 M45.2 68.6 l2.2 1.2" opacity=".4" />
          </g>
          <circle cx="52.6" cy="61.4" r="0.9" :fill="look.skin.shade" />
        </g>
        <path d="M60 66 V87" fill="none" :stroke="look.skin.shade" stroke-width="1.2" opacity=".75" />
        <path d="M59 88 Q60 89.2 61 88" fill="none" :stroke="look.skin.shade" stroke-width="1.1" opacity=".8" />

        <!-- Headband tails (behind the head, they flap on each hop) -->
        <g>
          <animateTransform v-if="moving" attributeName="transform" type="rotate" values="0 72 20;-14 72 20;0 72 20" v-bind="HOP" />
          <path d="M71 19.6 Q77.6 15.6 83 19 M71 20.6 Q77 23 79.6 29" fill="none" :stroke="INK" stroke-width="4.4" />
          <path d="M71 19.6 Q77.6 15.6 83 19 M71 20.6 Q77 23 79.6 29" fill="none" :stroke="colors.main" stroke-width="2.6" />
        </g>

        <!-- Ears (the heavy boxer's are bigger: a fighter's ears) -->
        <g v-for="(side, i) in SIDES" :key="`ear${i}`" :transform="side">
          <ellipse :cx="rugged ? 46.8 : 47.6" cy="28" :rx="rugged ? 3 : 2.4" :ry="rugged ? 4.2 : 3.6" :fill="look.skin.main" :stroke="INK" stroke-width="1.4" />
          <path :d="rugged ? 'M47.4 25.6 Q45.6 28 47.4 30.6' : 'M48 25.8 Q46.6 28 48 30.2'" fill="none" :stroke="look.skin.shade" stroke-width="0.9" />
        </g>
        <path :d="faceShape" :fill="look.skin.main" :stroke="INK" stroke-width="2" />

        <!-- Hair -->
        <template v-if="rugged">
          <!-- Buzz cut; stubble beard, goatee and moustache -->
          <path d="M47 22 Q46 11 60 10.6 Q74 11 73 22 Q71 16.4 66 15.6 Q60 15 54 15.6 Q49 16.4 47 22 Z" :fill="look.hair" />
          <path d="M50 14.6 Q60 11.4 70 14.6" fill="none" stroke="#fff" stroke-width="0.6" stroke-dasharray="0.4 1.8" opacity=".16" />
          <path
            d="M48 30 Q48.6 37 52 39.4 Q56 42.2 60 42.2 Q64 42.2 68 39.4 Q71.4 37 72 30 Q70 34 67 35 Q63 33.4 60 33.6 Q57 33.4 53 35 Q50 34 48 30 Z"
            :fill="look.hair"
            opacity=".3"
          />
          <path d="M57.4 39.2 Q60 38.2 62.6 39.2 Q62.4 42 60 42.2 Q57.6 42 57.4 39.2 Z" :fill="look.hair" opacity=".85" />
          <path d="M54.4 35 Q57 32.8 60 33.8 Q63 32.8 65.6 35 Q63.4 35.8 60 35.2 Q56.6 35.8 54.4 35 Z" :fill="look.hair" />
        </template>
        <template v-else>
          <!-- Spiky hair on top -->
          <path
            d="M47.4 23 Q46 14 50 10.6 L48.6 5.6 L53.4 8 L54.6 2.8 L58.6 6.6 L61.6 2 L64.2 6.8 L68.6 4 L68.6 9 L73.4 8.6 L71 12.4 Q73.4 16 72.6 23 Q70.6 17.4 66 16.6 Q60 15.6 54 16.6 Q49.4 17.4 47.4 23 Z"
            :fill="look.hair"
          />
          <path d="M52 9.6 Q56 8 59 9.4 M61.6 8.6 Q65 8 68 10" fill="none" stroke="#fff" stroke-width="0.7" opacity=".14" />
        </template>

        <!-- Headband -->
        <path d="M47.6 19.8 Q60 14.6 72.4 19.8" fill="none" :stroke="INK" stroke-width="4.8" />
        <path d="M47.6 19.8 Q60 14.6 72.4 19.8" fill="none" :stroke="colors.main" stroke-width="3" />
        <path d="M49.4 18.8 Q60 15 70.6 18.8" fill="none" stroke="#fff" stroke-width="0.7" opacity=".35" />
        <circle cx="72" cy="20" r="2.2" :fill="colors.main" :stroke="INK" stroke-width="1.3" />

        <!-- Face: nose, then eyes and brows (left one drawn, the right one mirrored), mouth -->
        <path :d="rugged ? 'M60.4 28.6 L58.2 32.8 Q60 34.2 62.6 33' : 'M60 29.4 L58.8 33 Q60 34 61.4 33'" fill="none" :stroke="INK" stroke-width="1.3" />
        <g v-for="(side, i) in SIDES" :key="`eye${i}`" :transform="side">
          <template v-if="win">
            <path d="M53 28.4 Q55.4 25.4 57.8 28.4" fill="none" :stroke="INK" stroke-width="1.6" />
            <path d="M52.4 23 Q55 21.4 57.8 22.6" fill="none" :stroke="INK" :stroke-width="rugged ? 2.3 : 1.6" />
          </template>
          <template v-else>
            <path d="M52.2 27.6 Q55.4 24.6 58.6 27.6 Q55.4 30.4 52.2 27.6 Z" fill="#fff" :stroke="INK" stroke-width="0.8" />
            <circle cx="55.6" cy="27.6" :r="rugged ? 1.15 : 1.3" :fill="INK" />
            <circle cx="56.1" cy="27.1" r="0.35" fill="#fff" />
            <path :d="rugged ? 'M52.2 23.8 Q55 22.6 58 23.4' : 'M52.6 23.2 L57.8 22.8'" fill="none" :stroke="INK" :stroke-width="rugged ? 2.3 : 1.6" />
          </template>
          <path v-if="rugged" d="M56.4 34 Q55 35.6 55.4 37.6" fill="none" :stroke="look.skin.shade" stroke-width="0.9" opacity=".6" />
        </g>
        <path v-if="rugged" d="M54.2 21 L55.8 25.4" fill="none" stroke="#f1c6ad" stroke-width="0.9" />
        <path v-if="win" d="M53.6 35.4 Q60 42.6 66.4 35.4 Z" fill="#fff" :stroke="INK" stroke-width="1.4" />
        <path v-else :d="rugged ? 'M57 36.8 Q60 38 63 36.8' : 'M57 36 Q60 37.6 63 36'" fill="none" :stroke="INK" stroke-width="1.5" />

        <!-- Arms: the same arm as the side view (armband with tails, hand wrap, glove with thumb) -->
        <g v-for="(side, i) in SIDES" :key="`arm${i}`" :transform="side">
          <g>
            <animateTransform v-if="moving" attributeName="transform" type="rotate" :values="arm.pump" v-bind="HOP" />
            <FighterArm
              :arm="arm.bone"
              :muscles="look.muscles"
              :skin="look.skin.main"
              :shade="look.skin.shade"
              :glove="colors.dark"
              :cuff="colors.deep"
              near
            />
          </g>
        </g>
      </g>
    </svg>
  </div>
</template>

<style lang="scss" scoped>
.fighter-front__svg {
  display: block;
  inline-size: 100%;
  block-size: auto;
  overflow: visible;
}
</style>
