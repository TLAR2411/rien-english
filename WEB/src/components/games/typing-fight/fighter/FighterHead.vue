<script setup>
/**
 * The head of a Typing Fight boxer: strong neck, short black hair, a headband with two tails at the
 * back (tey krou), and the face. Drawn from the neck (0, 0) looking right; the parent turns it.
 * face: normal | fierce | hurt | happy | ko | sleep | tired
 * swing: how far the headband tails are blown up (degrees), when the head moves fast
 */
defineProps({
  skin: { type: String, required: true },
  band: { type: String, required: true },
  face: { type: String, default: "normal" },
  blinking: { type: Boolean, default: false },
  swing: { type: Number, default: 0 },
});

const INK = "#1d1d1f";
</script>

<template>
  <g>
    <path d="M0 1 L1 -9" :stroke="INK" stroke-width="12" />
    <path d="M0 1 L1 -9" :stroke="skin" stroke-width="8.6" />

    <!-- Headband tails (behind the head) -->
    <g :transform="`rotate(${swing.toFixed(1)} -7.4 -21.3)`">
      <path d="M-7.4 -21.6 Q-13 -22.4 -16.4 -18.2 M-7.4 -21 Q-12 -18.6 -13.4 -13.6" fill="none" :stroke="INK" stroke-width="4.4" />
      <path d="M-7.4 -21.6 Q-13 -22.4 -16.4 -18.2 M-7.4 -21 Q-12 -18.6 -13.4 -13.6" fill="none" :stroke="band" stroke-width="2.6" />
    </g>

    <ellipse cx="2" cy="-18" rx="9.6" ry="11" :fill="skin" :stroke="INK" stroke-width="2" />
    <ellipse cx="-1.6" cy="-16.6" rx="2.2" ry="3" :fill="skin" :stroke="INK" stroke-width="1.4" />
    <!-- Short hair: full on top, shaved low on the side -->
    <path d="M-7.6 -19.6 Q-8.8 -29 1.6 -29.6 Q11.6 -30 11.6 -21.6 Q8 -25 3 -24.6 Q-2 -24.4 -3.4 -19.8 Q-5.6 -19.4 -7.6 -19.6 Z" :fill="INK" />
    <path d="M-7.4 -18.6 Q-7.6 -14.6 -6.2 -12" fill="none" :stroke="INK" stroke-width="2" opacity=".25" />
    <!-- Headband -->
    <path d="M-7.8 -22.2 Q2 -26.4 11.4 -23.4" fill="none" :stroke="INK" stroke-width="4.8" />
    <path d="M-7.8 -22.2 Q2 -26.4 11.4 -23.4" fill="none" :stroke="band" stroke-width="3" />
    <!-- Nose -->
    <path d="M11.2 -17.4 L12.8 -13.8 L10.8 -13.2" fill="none" :stroke="INK" stroke-width="1.4" />

    <!-- Eyes + eyebrow -->
    <path v-if="face === 'ko'" d="M6.6 -19.8 l2.8 2.8 m0 -2.8 l-2.8 2.8" :stroke="INK" stroke-width="1.5" />
    <path v-else-if="face === 'sleep'" d="M6 -18.2 Q8.2 -16.4 10.2 -18.2" fill="none" :stroke="INK" stroke-width="1.5" />
    <template v-else-if="face === 'hurt'">
      <path d="M6.4 -20.2 L9.4 -18.5 L6.7 -16.8" fill="none" :stroke="INK" stroke-width="1.5" />
      <path d="M5.8 -23 L10.4 -21.6" :stroke="INK" stroke-width="1.7" />
    </template>
    <template v-else-if="face === 'happy'">
      <path d="M6.2 -17.6 Q8 -20.4 9.8 -17.6" fill="none" :stroke="INK" stroke-width="1.6" />
      <path d="M5.8 -22.8 Q8 -24.2 10.4 -23" fill="none" :stroke="INK" stroke-width="1.7" />
    </template>
    <template v-else-if="face === 'tired'">
      <ellipse cx="8.2" cy="-17.8" rx="1.4" ry="1.2" :fill="INK" />
      <path d="M6 -19.6 L10.4 -19.4" :stroke="INK" stroke-width="1.4" />
      <path d="M5.8 -22.6 L10.4 -22.8" :stroke="INK" stroke-width="1.7" />
    </template>
    <template v-else>
      <ellipse cx="8.2" cy="-18.2" rx="1.4" :ry="blinking ? 0.3 : 1.9" :fill="INK" />
      <path v-if="face === 'fierce'" d="M5.6 -23 L10.6 -20.8" :stroke="INK" stroke-width="1.9" />
      <path v-else d="M5.8 -22.2 L10.4 -21.8" :stroke="INK" stroke-width="1.7" />
    </template>

    <!-- Mouth -->
    <path v-if="face === 'happy'" d="M7 -10.8 Q9.8 -7.4 12.2 -10.6 Z" fill="#fff" :stroke="INK" stroke-width="1.4" />
    <ellipse v-else-if="face === 'hurt' || face === 'ko'" cx="9.8" cy="-9.8" rx="1.7" ry="2" :fill="INK" />
    <ellipse v-else-if="face === 'sleep'" cx="9.8" cy="-10" rx="1.1" ry="1.3" :fill="INK" />
    <ellipse v-else-if="face === 'tired'" cx="9.9" cy="-10" rx="1.5" ry="1.8" :fill="INK" />
    <path v-else-if="face === 'fierce'" d="M7.8 -10 Q9.9 -8.6 12 -10.2" fill="none" :stroke="INK" stroke-width="1.7" />
    <path v-else d="M8.4 -9.8 L11.6 -10.1" :stroke="INK" stroke-width="1.5" />
  </g>
</template>
