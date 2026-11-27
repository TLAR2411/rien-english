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
    <path
      d="M-9 -3 C-10.6 -16 -13.6 -30 -12.6 -40 Q-10 -46.4 -4 -47.2 L5 -47.2 Q11 -45 12.6 -38 Q13.6 -32 11 -29 C10 -24 10.6 -14 9 -3 Z"
      :fill="skin"
      :stroke="INK"
      stroke-width="2"
    />
    <!-- Chest, stomach and back muscles: thin lines only -->
    <g fill="none" :stroke="shade" stroke-width="1.2">
      <path d="M2.6 -36.4 Q7.6 -30.2 11.4 -30.2" />
      <path d="M7.4 -26 Q8 -16 7.2 -8" opacity=".7" />
      <path d="M4.8 -21 Q7 -20 9.4 -21 M5 -15 Q7 -14 9.2 -15" opacity=".55" />
      <path d="M-10.2 -36 Q-7 -30 -8 -23.6" />
    </g>
  </g>
</template>
