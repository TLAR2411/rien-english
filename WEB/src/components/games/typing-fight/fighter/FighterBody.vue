<script setup>
/**
 * The bare upper body of a Typing Fight boxer (no shirt, like a Kun Khmer fighter): collarbone,
 * chest, six-pack, the ribs on the side, belly button, back muscles.
 * build: "lean" (blue: narrow and hard) | "heavy" (red: wider, thicker waist, yant tattoo on the back).
 * Drawn standing up from the hips (0, 0); the parent turns it with the lean.
 */
const props = defineProps({
  skin: { type: String, required: true },
  shade: { type: String, required: true },
  build: { type: String, default: "lean" },
});

const INK = "#1d1d1f";

// V shape: wide shoulders and back, narrow waist, the chest muscle bulges at the front
const SHAPES = {
  lean: "M-8.6 -3 C-9.6 -14 -11.8 -24 -14 -34 Q-15.2 -41 -10 -45.6 Q-5 -48 -1 -47.6 L5 -47.6 Q11.6 -46.6 13.8 -40 Q15.6 -33.6 12.2 -29 C10.6 -25 10.4 -14 8.8 -3 Z",
  heavy: "M-10 -3 C-11.2 -14 -13.8 -24 -16 -34 Q-17.2 -42.4 -11 -47 Q-5.6 -49.4 -1 -49 L5.4 -49 Q13.4 -48 15.8 -40.4 Q17.6 -33.4 13.8 -28.4 C12.8 -22 13 -12 10.4 -3 Z",
};
const shape = computed(() => SHAPES[props.build] ?? SHAPES.lean);
const heavy = computed(() => props.build === "heavy");
</script>

<template>
  <g>
    <path :d="shape" :fill="skin" :stroke="INK" stroke-width="2" />
    <!-- A little light on the chest and the shoulder -->
    <path d="M3.6 -44.4 Q11.4 -43.6 13.4 -36.4 Q9 -33.4 4 -36.6 Z" fill="#fff" opacity=".12" />
    <path d="M-9 -45 Q-4 -47 0 -46.4 Q-4 -44 -8 -42.6 Z" fill="#fff" opacity=".1" />

    <g fill="none" :stroke="shade" stroke-width="1.2" stroke-linecap="round">
      <!-- Collarbone and chest -->
      <path d="M0.4 -44.6 Q5 -43.4 10.4 -45.2" opacity=".5" />
      <path :d="heavy ? 'M2.6 -37.4 Q9.6 -28.6 14.8 -29' : 'M2.8 -37 Q9 -29.2 13.2 -29.6'" />
      <!-- Six-pack (softer on the heavy boxer) and the line down the middle -->
      <g :opacity="heavy ? 0.6 : 1">
        <path d="M7.6 -27 Q8.1 -16 7 -7" opacity=".75" />
        <path d="M4.6 -22.4 Q7.2 -21.2 10 -22.4 M4.8 -17 Q7.2 -15.8 9.6 -17 M5 -11.8 Q7 -10.8 9.2 -11.8" opacity=".6" />
      </g>
      <path :d="heavy ? 'M12.8 -25 Q11.8 -15 10 -8' : 'M11.6 -25 Q10.4 -15 8.6 -8'" opacity=".45" />
      <!-- Ribs on the side (serratus) -->
      <path d="M2.6 -31.4 l2.8 1.2 M2.2 -28 l2.8 1.2 M2 -24.6 l2.4 1" opacity=".45" />
      <!-- Belly button -->
      <path d="M7.6 -6.4 Q8.4 -5.2 9.2 -6.4" opacity=".7" />
      <!-- Back: shoulder blade, the big back muscle, the low back -->
      <path d="M-12 -36 Q-8 -28 -9.2 -19.6" />
      <path d="M-4.6 -46 Q-8.6 -43.6 -11 -40.6" opacity=".5" />
      <path d="M-7.6 -14 Q-6.8 -9 -7.4 -4" opacity=".35" />
    </g>
    <!-- Small dark spot on the chest -->
    <circle :cx="heavy ? 12.6 : 11.4" cy="-33.2" r="0.9" :fill="shade" />

    <!-- Yant tattoo on the back of the heavy boxer: a small temple with lines of writing (our own simple shape) -->
    <g v-if="heavy" fill="none" stroke="#2c2622" stroke-width="0.8" stroke-linecap="round" opacity=".55">
      <path d="M-12.4 -30 Q-12.6 -38 -8.4 -41 Q-4.2 -38 -4.4 -30 Z" />
      <path d="M-8.4 -41 V-44.6 M-10.8 -38.8 V-41.6 M-6 -38.8 V-41.6" />
      <path d="M-11.2 -35 H-5.6 M-11.6 -32.4 H-5.2" stroke-dasharray="1 0.9" />
      <circle cx="-8.4" cy="-37.6" r="0.9" fill="#2c2622" stroke="none" />
    </g>
  </g>
</template>
