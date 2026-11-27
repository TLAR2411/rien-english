<script setup>
/**
 * The bare upper body of a Typing Fight boxer (no shirt, like a Kun Khmer fighter): broad shoulders,
 * chest and stomach lines. Drawn standing up from the hips (0, 0); the parent turns it with the lean.
 */
defineProps({
  skin: { type: String, required: true },
  shade: { type: String, required: true },
});

const INK = "#1d1d1f";
</script>

<template>
  <g>
    <!-- V shape: wide shoulders and back, narrow waist, the chest muscle bulges at the front -->
    <path
      d="M-8.6 -3 C-9.6 -14 -11.8 -24 -14 -34 Q-15.2 -41 -10 -45.6 Q-5 -48 -1 -47.6 L5 -47.6 Q11.6 -46.6 13.8 -40 Q15.6 -33.6 12.2 -29 C10.6 -25 10.4 -14 8.8 -3 Z"
      :fill="skin"
      :stroke="INK"
      stroke-width="2"
    />
    <!-- A little light on the chest -->
    <path d="M3.6 -44.4 Q11.4 -43.6 13.4 -36.4 Q9 -33.4 4 -36.6 Z" fill="#fff" opacity=".12" />
    <!-- Chest, six-pack and back muscles: thin lines only -->
    <g fill="none" :stroke="shade" stroke-width="1.2">
      <path d="M2.8 -37 Q9 -29.2 13.2 -29.6" />
      <path d="M7.6 -27 Q8.1 -16 7 -7" opacity=".75" />
      <path d="M4.6 -22.4 Q7.2 -21.2 10 -22.4 M4.8 -17 Q7.2 -15.8 9.6 -17 M5 -11.8 Q7 -10.8 9.2 -11.8" opacity=".6" />
      <path d="M11.6 -25 Q10.4 -15 8.6 -8" opacity=".45" />
      <path d="M-12 -36 Q-8 -28 -9.2 -19.6" />
      <path d="M-4.6 -46 Q-8.6 -43.6 -11 -40.6" opacity=".5" />
    </g>
  </g>
</template>
