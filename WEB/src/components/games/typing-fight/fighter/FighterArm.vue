<script setup>
import { MUSCLES, along, limbShape } from "@/components/games/typing-fight/fighterRig";

/**
 * One arm of a Typing Fight boxer: muscled upper arm (shoulder, biceps) and forearm, a white armband
 * with two hanging tails (prathap dai), a hand wrap and the boxing glove.
 * arm = an arm of buildFrame() (root = shoulder, joint = elbow, end = wrist).
 */
const props = defineProps({
  arm: { type: Object, required: true },
  skin: { type: String, required: true },
  glove: { type: String, required: true },
  near: { type: Boolean, default: false },
});

const INK = "#1d1d1f";
const xy = (p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`;

const upper = computed(() => limbShape(props.arm.root, props.arm.joint, MUSCLES.upperArm));
const fore = computed(() => limbShape(props.arm.joint, props.arm.end, MUSCLES.foreArm));
const bandAt = computed(() => along(props.arm.root, props.arm.joint, 0.3));
const band = computed(() => `translate(${xy(bandAt.value)}) rotate(${props.arm.upper.toFixed(1)})`);
// The tails always hang down, whatever the arm does
const tails = computed(() => {
  const p = xy(bandAt.value);

  return `M${p} q-1.8 3 -1 6.4 M${p} q1.2 3 2 5.6`;
});
const glovePlace = computed(() => `translate(${xy(props.arm.end)}) rotate(${props.arm.angle.toFixed(1)})`);
</script>

<template>
  <g>
    <!-- Forearm first, the upper arm over it at the elbow -->
    <path :d="fore" :fill="skin" :stroke="INK" stroke-width="1.8" />
    <path :d="upper" :fill="skin" :stroke="INK" stroke-width="1.8" />

    <!-- Armband with tails -->
    <path :d="tails" fill="none" :stroke="INK" stroke-width="2.8" />
    <path :d="tails" fill="none" stroke="#fff" stroke-width="1.3" />
    <g :transform="band">
      <rect x="-1.8" y="-5.8" width="3.6" height="11.6" rx="1.4" fill="#fff" :stroke="INK" stroke-width="1.2" />
    </g>

    <!-- Hand wrap + glove -->
    <g :transform="glovePlace">
      <rect x="-3" y="-5" width="6" height="10" rx="2" fill="#fff" :stroke="INK" stroke-width="1.5" />
      <path d="M-1 -5 L1 5" fill="none" :stroke="INK" stroke-width="0.8" opacity=".45" />
      <ellipse cx="7.4" cy="0" rx="9.4" ry="8.6" :fill="glove" :stroke="INK" stroke-width="2" />
      <path d="M3.4 3.6 Q6.6 5.6 10 4.2" fill="none" :stroke="INK" stroke-width="1.1" opacity=".5" />
      <path v-if="near" d="M3.8 -4.8 Q7.8 -7.2 11.8 -5" fill="none" stroke="#fff" stroke-width="2.2" opacity=".55" />
    </g>
  </g>
</template>
