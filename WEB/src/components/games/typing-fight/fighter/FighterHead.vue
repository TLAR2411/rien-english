<script setup>
/**
 * The head of a Typing Fight boxer, seen from the side: neck, ear, hair, a headband with two tails
 * at the back (tey krou), and the face. Drawn from the neck (0, 0) looking right; the parent turns it.
 * type: "young" (blue: smooth face, spiky hair, slim neck)
 *     | "rugged" (red: square jaw, buzz cut, beard and moustache, thick brows, a scar, thick neck)
 * face: normal | fierce | hurt | happy | ko | sleep | tired
 * swing: how far the headband tails are blown up (degrees), when the head moves fast
 */
const props = defineProps({
  type: { type: String, default: "young" },
  skin: { type: String, required: true },
  shade: { type: String, required: true },
  hair: { type: String, required: true },
  band: { type: String, required: true },
  face: { type: String, default: "normal" },
  blinking: { type: Boolean, default: false },
  swing: { type: Number, default: 0 },
});

const INK = "#1d1d1f";

// Side view of the head: back of the head, crown, forehead, nose, lips, chin, jaw
const SHAPES = {
  young:
    "M-2 -7.6 C1.6 -6.2 5.4 -5.8 8.6 -6.4 Q10.8 -6.9 11 -8.8 Q12 -10.6 11.5 -12.6 L11.3 -13.2 L13.4 -13.8 Q13.6 -14.8 12.4 -16.6 Q11.4 -18.4 11.6 -20 Q12 -23.2 10.4 -25.6 Q6.6 -30 0.6 -29.6 Q-7.6 -29.2 -8.6 -21 Q-9 -14.4 -5.6 -10.6 Q-3.8 -8.8 -2 -7.6 Z",
  rugged:
    "M-2.6 -7 L1.4 -5.2 Q6 -4.6 9.6 -5.4 Q11.8 -5.8 11.8 -8.4 Q12.6 -10.6 12 -12.8 L14 -13.6 Q14.6 -14.8 13 -16 Q13.6 -17 12.6 -18.2 Q12.6 -19.6 13 -20.8 Q12.6 -24 10.8 -26 Q6.8 -30.4 0.6 -30 Q-8.2 -29.6 -9.2 -21 Q-9.6 -13.6 -6 -10 Q-4.4 -8 -2.6 -7 Z",
};
const rugged = computed(() => props.type === "rugged");
const shape = computed(() => SHAPES[props.type] ?? SHAPES.young);
const neck = computed(() => (rugged.value ? { out: 14.6, in: 11.2 } : { out: 12, in: 8.6 }));
const brow = computed(() => (rugged.value ? 2.3 : 1.5));
</script>

<template>
  <g>
    <!-- Neck with the long neck muscle -->
    <path d="M0 1 L1 -9" :stroke="INK" :stroke-width="neck.out" />
    <path d="M0 1 L1 -9" :stroke="skin" :stroke-width="neck.in" />
    <path d="M-0.4 -7.4 L3.8 0.4" fill="none" :stroke="shade" stroke-width="1" opacity=".5" />

    <!-- Headband tails (behind the head) -->
    <g :transform="`rotate(${swing.toFixed(1)} -7.4 -21.3)`">
      <path d="M-7.4 -21.6 Q-13 -22.4 -16.4 -18.2 M-7.4 -21 Q-12 -18.6 -13.4 -13.6" fill="none" :stroke="INK" stroke-width="4.4" />
      <path d="M-7.4 -21.6 Q-13 -22.4 -16.4 -18.2 M-7.4 -21 Q-12 -18.6 -13.4 -13.6" fill="none" :stroke="band" stroke-width="2.6" />
    </g>

    <path :d="shape" :fill="skin" :stroke="INK" stroke-width="2" />
    <!-- Jaw and cheekbone -->
    <g fill="none" :stroke="shade" stroke-width="1" stroke-linecap="round">
      <path :d="rugged ? 'M-0.8 -12.6 Q0.6 -6.8 8.6 -6.2' : 'M-0.4 -12 Q2 -7.6 8 -7'" opacity=".45" />
      <path d="M4.6 -15.4 Q7.2 -14.4 9.4 -15.4" opacity=".4" />
    </g>

    <!-- Hair -->
    <template v-if="rugged">
      <!-- Buzz cut, low on the side, stubble beard on the jaw, goatee and moustache -->
      <path d="M-9.2 -20.4 Q-9.6 -29.4 0.4 -30.6 Q7.6 -31 11 -26.2 Q8 -25.8 5 -25.6 Q-1 -25.4 -3.8 -21.8 Q-6 -19.8 -9.2 -20.4 Z" :fill="hair" />
      <path d="M-9.2 -20.4 Q-9.6 -14 -6.6 -11 Q-4.8 -13 -4.4 -17 L-3.8 -21.8 Z" :fill="hair" opacity=".35" />
      <path d="M-6.6 -27.6 Q0 -30 7 -28.4 M-7.8 -24.6 Q-3 -27.4 3 -27.4" fill="none" stroke="#fff" stroke-width="0.6" stroke-dasharray="0.4 1.8" opacity=".16" />
      <path
        d="M0.4 -21 Q1.4 -16 3.4 -12.8 Q6 -10.6 9 -11 L12 -10.2 Q12.3 -9 11.8 -8.4 Q11.8 -5.8 9.6 -5.4 Q6 -4.6 1.4 -5.2 L-1 -8 Q-0.4 -14 -0.8 -20.4 Z"
        :fill="hair"
        opacity=".3"
      />
      <path d="M9.4 -8.8 Q11.6 -8.8 12 -7.6 Q11.8 -5.8 9.6 -5.6 Q8.4 -6.6 9.4 -8.8 Z" :fill="hair" opacity=".85" />
      <path d="M9.2 -12.4 Q11.2 -13.4 13.2 -12.8 Q13 -11.4 11.4 -11.5 Q10.2 -11.4 9.2 -12.4 Z" :fill="hair" />
      <path d="M0.8 -22 Q1.6 -20 1.4 -18 L2.8 -18.4 Q3 -20.4 2.8 -22.2 Z" :fill="hair" />
    </template>
    <template v-else>
      <!-- Short spiky hair on top, faded short on the side, a fringe that points forward -->
      <path
        d="M-8.6 -20.6 Q-10 -27 -5.6 -29.6 L-7.4 -33 L-2.8 -31.2 L-1.6 -34.6 L1.6 -31.6 L4.6 -34.2 L6.2 -30.6 L10 -31.2 L9.4 -28.4 L13 -27.6 Q11 -25.6 9 -25.4 L3 -25.6 Q-2 -25 -4 -21.6 Q-6 -20.4 -8.6 -20.6 Z"
        :fill="hair"
      />
      <path d="M-8.6 -20.8 Q-9 -15 -6.6 -12.4 Q-4.8 -14 -4.2 -18.6 Q-4 -21 -3 -22.4 Z" :fill="hair" opacity=".3" />
      <path d="M-4.6 -29 Q-1 -28.4 2.4 -30 M-2.6 -27 Q2.6 -27.2 7.4 -28.6" fill="none" stroke="#fff" stroke-width="0.7" opacity=".14" />
      <path d="M0.8 -22 Q1.4 -20.4 1.2 -19 L2.2 -19.2 Q2.4 -20.8 2.2 -22.2 Z" :fill="hair" />
    </template>

    <!-- Ear (the heavy fighter's is a bit bigger and thicker, a fighter's ear) -->
    <ellipse :cx="rugged ? -2 : -1.6" cy="-16.6" :rx="rugged ? 2.8 : 2.2" :ry="rugged ? 3.4 : 3" :fill="skin" :stroke="INK" stroke-width="1.4" />
    <path d="M-1 -18.6 Q-2.8 -16.6 -1.2 -14.4" fill="none" :stroke="shade" stroke-width="1" />

    <!-- Headband -->
    <path d="M-7.8 -22.2 Q2 -27.6 11 -24.8" fill="none" :stroke="INK" stroke-width="4.8" />
    <path d="M-7.8 -22.2 Q2 -27.6 11 -24.8" fill="none" :stroke="band" stroke-width="3" />
    <path d="M-6 -22.4 Q2 -26.6 9.6 -24.6" fill="none" stroke="#fff" stroke-width="0.7" opacity=".35" />

    <!-- Nose wing, the line from nose to mouth, the line under the eye (older face only) -->
    <path d="M11 -14.6 Q10 -14.2 10.4 -13.2" fill="none" :stroke="INK" stroke-width="1" opacity=".6" />
    <g v-if="rugged" fill="none" :stroke="shade" stroke-width="0.9" stroke-linecap="round" opacity=".55">
      <path d="M10.2 -14.8 Q9 -13.2 9.4 -11.8" />
      <path d="M6.6 -16 Q8.2 -15 10 -15.8" />
    </g>

    <!-- Eyes + eyebrow -->
    <path v-if="face === 'ko'" d="M6.6 -19.8 l2.8 2.8 m0 -2.8 l-2.8 2.8" :stroke="INK" stroke-width="1.5" />
    <path v-else-if="face === 'sleep'" d="M6 -18.2 Q8.2 -16.4 10.2 -18.2" fill="none" :stroke="INK" stroke-width="1.5" />
    <template v-else-if="face === 'hurt'">
      <path d="M6.4 -20.2 L9.4 -18.5 L6.7 -16.8" fill="none" :stroke="INK" stroke-width="1.5" />
      <path d="M5.8 -23 L10.4 -21.6" :stroke="INK" :stroke-width="brow" />
    </template>
    <template v-else-if="face === 'happy'">
      <path d="M6.2 -17.6 Q8 -20.4 9.8 -17.6" fill="none" :stroke="INK" stroke-width="1.6" />
      <path d="M5.8 -22.8 Q8 -24.2 10.4 -23" fill="none" :stroke="INK" :stroke-width="brow" />
    </template>
    <template v-else-if="face === 'tired'">
      <path d="M6.4 -18.2 Q8.4 -18.8 10.2 -18.2 Q8.4 -16.8 6.4 -18.2 Z" fill="#fff" :stroke="INK" stroke-width="0.9" />
      <circle cx="8.8" cy="-17.9" r="0.9" :fill="INK" />
      <path d="M6 -19 L10.4 -18.8" :stroke="INK" stroke-width="1.4" />
      <path d="M5.8 -22.6 L10.4 -22.8" :stroke="INK" :stroke-width="brow" />
    </template>
    <template v-else>
      <path v-if="blinking" d="M6.4 -18.2 Q8.4 -17.4 10.2 -18.2" fill="none" :stroke="INK" stroke-width="1.3" />
      <template v-else>
        <path d="M6.4 -18.2 Q8.4 -20.2 10.4 -18.6 Q8.4 -16.6 6.4 -18.2 Z" fill="#fff" :stroke="INK" stroke-width="0.9" />
        <circle cx="9" cy="-18.4" :r="rugged ? 1.1 : 1.25" :fill="INK" />
        <path :d="rugged ? 'M6.2 -19 Q8.4 -20.6 10.6 -19.2' : 'M6.2 -18.6 Q8.4 -20.6 10.6 -18.8'" fill="none" :stroke="INK" :stroke-width="rugged ? 1.4 : 1" />
      </template>
      <path v-if="face === 'fierce'" d="M5.6 -23 L10.6 -20.8" :stroke="INK" :stroke-width="brow" />
      <path v-else :d="rugged ? 'M5.6 -22 Q8 -22.6 10.8 -21.4' : 'M5.8 -22.4 Q8 -23.2 10.4 -22'" fill="none" :stroke="INK" :stroke-width="brow" />
    </template>
    <!-- Old scar through the eyebrow -->
    <path v-if="rugged" d="M9 -23.2 L10.4 -19.8" fill="none" stroke="#f1c6ad" stroke-width="0.9" stroke-linecap="round" />

    <!-- Mouth -->
    <path v-if="face === 'happy'" d="M7 -10.8 Q9.8 -7.4 12.2 -10.6 Z" fill="#fff" :stroke="INK" stroke-width="1.4" />
    <ellipse v-else-if="face === 'hurt' || face === 'ko'" cx="9.8" cy="-9.8" rx="1.7" ry="2" :fill="INK" />
    <ellipse v-else-if="face === 'sleep'" cx="9.8" cy="-10" rx="1.1" ry="1.3" :fill="INK" />
    <ellipse v-else-if="face === 'tired'" cx="9.9" cy="-10" rx="1.5" ry="1.8" :fill="INK" />
    <path v-else-if="face === 'fierce'" d="M7.8 -10 Q9.9 -8.6 12 -10.2" fill="none" :stroke="INK" stroke-width="1.7" />
    <path v-else d="M8.4 -9.8 L11.6 -10.1" :stroke="INK" stroke-width="1.5" />
  </g>
</template>
