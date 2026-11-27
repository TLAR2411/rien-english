<script setup>
import { MUSCLES, limbShape } from "@/components/games/typing-fight/fighterRig";

/**
 * One leg of a Typing Fight boxer: muscled thigh and shin (the calf bulges at the back) and a bare
 * foot with a white ankle wrap. The shorts are drawn over both legs by the boxer (shortsShape).
 * leg = a leg of buildFrame() (root = hip, joint = knee, end = ankle, boot = foot turn).
 */
const props = defineProps({
  leg: { type: Object, required: true },
  skin: { type: String, required: true },
});

const INK = "#1d1d1f";
const xy = (p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`;

const thigh = computed(() => limbShape(props.leg.root, props.leg.joint, MUSCLES.thigh));
const shin = computed(() => limbShape(props.leg.joint, props.leg.end, MUSCLES.shin));
const foot = computed(() => `translate(${xy(props.leg.end)}) rotate(${props.leg.boot.toFixed(1)})`);
</script>

<template>
  <g>
    <!-- Shin first, the thigh over it at the knee -->
    <path :d="shin" :fill="skin" :stroke="INK" stroke-width="1.8" />
    <path :d="thigh" :fill="skin" :stroke="INK" stroke-width="1.8" />

    <!-- Bare foot with an ankle wrap (heel and toes open) -->
    <g :transform="foot">
      <path
        d="M-3.6 -4 Q-6.6 0 -5.2 4.6 Q-4.6 6.4 -2 6.4 H12.6 Q15.4 6.4 15 4 Q14.2 1.8 10 1 Q6 0.2 3.6 -3.6 Z"
        :fill="skin"
        :stroke="INK"
        stroke-width="1.6"
      />
      <path d="M-4.8 -6.4 H4.6 L5.8 1.6 Q0 3.2 -5.6 1.4 Z" fill="#fff" :stroke="INK" stroke-width="1.3" />
      <path d="M2.4 -2.8 Q6.4 -0.6 8.2 2.2 L5.2 3.8 Q3.2 1.2 1 0.2 Z" fill="#fff" :stroke="INK" stroke-width="1.2" />
      <path d="M-4.9 -2.4 L5 -2.8" fill="none" :stroke="INK" stroke-width="0.8" opacity=".5" />
    </g>
  </g>
</template>
