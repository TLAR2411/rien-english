<script setup>
import { limbShape } from "@/components/games/typing-fight/fighterRig";

/**
 * One leg of a Typing Fight boxer: muscled thigh and shin (the calf bulges at the back, a knee cap
 * at the front) and a bare foot with toes and a white ankle wrap. The shorts are drawn over both
 * legs by the boxer (shortsShape).
 * leg = a leg of buildFrame() (root = hip, joint = knee, end = ankle, boot = foot turn).
 * muscles = the boxer's muscle widths (FIGHTER_LOOKS[team].muscles).
 */
const props = defineProps({
  leg: { type: Object, required: true },
  muscles: { type: Object, required: true },
  skin: { type: String, required: true },
  shade: { type: String, required: true },
});

const INK = "#1d1d1f";
const xy = (p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`;
const angleOf = (a, b) => ((Math.atan2(b.y - a.y, b.x - a.x) * 180) / Math.PI).toFixed(1);
// Draw in the bone's own space: x along the bone, y across it
const onBone = (a, b) => `translate(${xy(a)}) rotate(${angleOf(a, b)})`;

const thigh = computed(() => limbShape(props.leg.root, props.leg.joint, props.muscles.thigh));
const shin = computed(() => limbShape(props.leg.joint, props.leg.end, props.muscles.shin));
const thighSpace = computed(() => onBone(props.leg.root, props.leg.joint));
const shinSpace = computed(() => onBone(props.leg.joint, props.leg.end));
const foot = computed(() => `translate(${xy(props.leg.end)}) rotate(${props.leg.boot.toFixed(1)})`);
</script>

<template>
  <g>
    <!-- Shin first (calf line, shin bone), the thigh over it at the knee (thigh muscle, knee cap) -->
    <path :d="shin" :fill="skin" :stroke="INK" stroke-width="1.8" />
    <g :transform="shinSpace" fill="none" :stroke="shade" stroke-width="1.1" stroke-linecap="round">
      <path d="M4 3.6 Q11 6.6 18 3" opacity=".65" />
      <path d="M7 -3.2 Q17 -3.8 27 -2.8" opacity=".35" />
    </g>
    <path :d="thigh" :fill="skin" :stroke="INK" stroke-width="1.8" />
    <g :transform="thighSpace" fill="none" :stroke="shade" stroke-width="1.1" stroke-linecap="round">
      <path d="M14 -6.4 Q22 -5 27.6 -2.2" opacity=".6" />
      <path d="M16 2.6 Q22 4.4 27 3" opacity=".4" />
      <path d="M29.4 -5.4 Q33.6 -4.8 33.4 -0.6" opacity=".7" />
    </g>

    <!-- Bare foot with toes and an ankle wrap (heel and toes open) -->
    <g :transform="foot">
      <path
        d="M-3.6 -4 Q-6.6 0 -5.2 4.6 Q-4.6 6.4 -2 6.4 H12.6 Q15.4 6.4 15 4 Q14.2 1.8 10 1 Q6 0.2 3.6 -3.6 Z"
        :fill="skin"
        :stroke="INK"
        stroke-width="1.6"
      />
      <g fill="none" :stroke="INK" stroke-linecap="round">
        <path d="M11.2 2 Q11.8 4.2 11.2 6.2 M8.8 1.4 Q9.4 4 9 6.3" stroke-width="0.8" opacity=".45" />
        <path d="M-0.6 4.6 Q4 3.6 7.6 4.8" :stroke="shade" stroke-width="0.9" opacity=".7" />
      </g>
      <path d="M-4.8 -6.4 H4.6 L5.8 1.6 Q0 3.2 -5.6 1.4 Z" fill="#fff" :stroke="INK" stroke-width="1.3" />
      <path d="M2.4 -2.8 Q6.4 -0.6 8.2 2.2 L5.2 3.8 Q3.2 1.2 1 0.2 Z" fill="#fff" :stroke="INK" stroke-width="1.2" />
      <path d="M-4.9 -2.4 L5 -2.8" fill="none" :stroke="INK" stroke-width="0.8" opacity=".5" />
    </g>
  </g>
</template>
