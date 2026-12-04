<script setup>
import { along, limbShape } from "@/components/games/typing-fight/fighterRig";

/**
 * One arm of a Typing Fight boxer: muscled upper arm (shoulder cap, biceps) and forearm, a white
 * armband with two hanging tails (prathap dai), a hand wrap and the boxing glove (cuff with a
 * strap, thumb, padded fist).
 * arm = an arm of buildFrame() (root = shoulder, joint = elbow, end = wrist).
 * muscles = the boxer's muscle widths (FIGHTER_LOOKS[team].muscles).
 */
const props = defineProps({
  arm: { type: Object, required: true },
  muscles: { type: Object, required: true },
  skin: { type: String, required: true },
  shade: { type: String, required: true },
  glove: { type: String, required: true },
  cuff: { type: String, required: true },
  near: { type: Boolean, default: false },
});

const INK = "#1d1d1f";
const xy = (p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`;
const angleOf = (a, b) => ((Math.atan2(b.y - a.y, b.x - a.x) * 180) / Math.PI).toFixed(1);
// Draw in the bone's own space: x along the bone, y across it
const onBone = (a, b) => `translate(${xy(a)}) rotate(${angleOf(a, b)})`;

const upper = computed(() => limbShape(props.arm.root, props.arm.joint, props.muscles.upperArm));
const fore = computed(() => limbShape(props.arm.joint, props.arm.end, props.muscles.foreArm));
const upperSpace = computed(() => onBone(props.arm.root, props.arm.joint));
const foreSpace = computed(() => onBone(props.arm.joint, props.arm.end));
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
    <g :transform="foreSpace" fill="none" :stroke="shade" stroke-width="1" stroke-linecap="round">
      <path d="M2 -2.4 Q7 -4.4 12.4 -2.6" opacity=".6" />
      <path d="M3 2.6 Q8 3.4 13 1.8" opacity=".35" />
    </g>
    <path :d="upper" :fill="skin" :stroke="INK" stroke-width="1.8" />
    <g :transform="upperSpace" fill="none" :stroke="shade" stroke-width="1.1" stroke-linecap="round">
      <!-- Shoulder cap, the line between biceps and triceps, the elbow -->
      <path d="M8.4 -6.4 Q5.2 -0.6 8.6 6.6" opacity=".7" />
      <path d="M10.6 0.8 Q14.6 1.6 18 0.4" opacity=".45" />
      <path d="M18.6 4 Q20.6 3.4 21.4 1.4" opacity=".55" />
    </g>

    <!-- Armband with tails -->
    <path :d="tails" fill="none" :stroke="INK" stroke-width="2.8" />
    <path :d="tails" fill="none" stroke="#fff" stroke-width="1.3" />
    <g :transform="band">
      <rect x="-1.8" y="-5.8" width="3.6" height="11.6" rx="1.4" fill="#fff" :stroke="INK" stroke-width="1.2" />
      <path d="M-1.8 -2 H1.8 M-1.8 2 H1.8" fill="none" :stroke="INK" stroke-width="0.6" opacity=".35" />
    </g>

    <!-- Hand wrap, glove cuff with a white strap, padded fist and thumb -->
    <g :transform="glovePlace">
      <rect x="-3.4" y="-5" width="4" height="10" rx="1.6" fill="#fff" :stroke="INK" stroke-width="1.5" />
      <path d="M-2.4 -5 L-0.6 5" fill="none" :stroke="INK" stroke-width="0.7" opacity=".4" />
      <rect x="-0.2" y="-6.6" width="5.6" height="13.2" rx="2.4" :fill="cuff" :stroke="INK" stroke-width="1.6" />
      <path d="M1.8 -6.4 V6.4" fill="none" stroke="#fff" stroke-width="1.6" opacity=".8" />
      <path d="M4 -7 Q8 -10.4 13.4 -8.2 Q18.4 -5.4 17.6 1.2 Q16.6 8.4 9.4 8.8 Q5.2 8.8 3.6 6.4 Z" :fill="glove" :stroke="INK" stroke-width="2" />
      <!-- Thumb lies along the side of the fist -->
      <path d="M4.6 -6.2 Q6 -9.8 10.4 -9.6 Q13.4 -9.2 12.8 -7.2 Q11 -5.6 7.2 -5.2" :fill="glove" :stroke="INK" stroke-width="1.4" />
      <path d="M14.6 -6 Q16.4 -1.4 14.8 4.4" fill="none" :stroke="INK" stroke-width="0.9" opacity=".35" />
      <path d="M5.6 4.4 Q9 6.4 12.6 5" fill="none" :stroke="INK" stroke-width="1" opacity=".4" />
      <path v-if="near" d="M8.6 -4.2 Q12.6 -5.6 15.2 -2.4" fill="none" stroke="#fff" stroke-width="2" opacity=".5" />
    </g>
  </g>
</template>
