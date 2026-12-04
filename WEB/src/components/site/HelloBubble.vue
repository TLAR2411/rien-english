<script setup>
/**
 * The word "hello" in the home headline — Ollo comes from "hello"
 * (PLAN.md Appendix C — Brand). It is a blue chat bubble with the tail at the
 * bottom left, like the bubbles in the logo.
 *
 * On page load: the bubble pops in with "typing" dots, then the word is typed
 * letter by letter, then a small sound badge appears. Tap it to hear the word.
 * With "reduce motion" on, everything is shown still.
 *
 *   <HelloBubble word="hello" />
 */
const props = defineProps({
  word: { type: String, required: true },
});

const { t } = useI18n({ useScope: "global" });
const { canPlay, isPlaying, toggle } = useSpeech();

const speech = computed(() => ({ id: "hero-hello", sentence: props.word }));
const letters = computed(() => [...props.word]);

// A small wave each time it is tapped (the class is removed when it ends,
// so the next tap plays it again)
const isWaving = ref(false);

const sayHello = () => {
  toggle(speech.value);
  isWaving.value = true;
};
</script>

<template>
  <component
    :is="canPlay(speech) ? 'button' : 'span'"
    :type="canPlay(speech) ? 'button' : undefined"
    :title="canPlay(speech) ? t('Listen') : undefined"
    class="hello"
    :class="{ 'hello--waving': isWaving, 'hello--playing': isPlaying(speech) }"
    lang="en"
    @click="canPlay(speech) && sayHello()"
    @animationend.self="isWaving = false"
  >
    <!-- Screen readers read the word once, not letter by letter -->
    <span class="hello__sr">{{ word }}</span>
    <span class="hello__word" aria-hidden="true">
      <span
        v-for="(letter, index) in letters"
        :key="index"
        class="hello__letter"
        :style="{ '--i': index }"
      >{{ letter }}</span>
    </span>

    <span class="hello__dots" aria-hidden="true"><i /><i /><i /></span>

    <span v-if="canPlay(speech)" class="hello__sound" aria-hidden="true">
      <VIcon icon="tabler-volume" size="1em" />
    </span>
  </component>
</template>

<style lang="scss" scoped>
// Timeline (seconds after the page opens)
$pop: 0.2s; // bubble pops in, dots start
$type: 1.05s; // dots go, letters appear one by one
$letter: 0.08s; // time between two letters
$badge: 1.55s; // sound badge pops in

// The first animations stay in the list when another one is added (wave,
// sound ring), so the browser does not play them again
$pop-in: hello-pop 0.5s cubic-bezier(0.34, 1.5, 0.64, 1) $pop both;
$badge-in: hello-badge 0.4s cubic-bezier(0.34, 1.5, 0.64, 1) $badge both;

.hello {
  position: relative;
  display: inline-block;
  padding: 0.04em 0.18em 0.07em;
  border: 0;
  // small bottom-left corner: the tail joins there
  border-radius: 0.26em 0.26em 0.26em 0.06em;
  margin-inline-end: 0.04em;
  background: var(--brand-blue);
  color: #fff;
  font: inherit;
  letter-spacing: inherit;
  line-height: 1;
  transform: rotate(-3deg);
  transform-origin: 0 100%;
  vertical-align: baseline;
  animation: $pop-in;

  // The tail at the bottom left, like the logo's bubbles
  &::before {
    position: absolute;
    width: 0.3em;
    height: 0.17em;
    background: inherit;
    clip-path: polygon(0 100%, 18% 0, 100% 0);
    content: "";
    inset-block-start: calc(100% - 1px);
    inset-inline-start: 0;
  }

  &:is(button) {
    cursor: pointer;
    transition: background-color 0.15s;

    &:hover {
      background: var(--brand-blue-dark);
    }

    &:focus-visible {
      outline: 3px solid var(--brand-orange);
      outline-offset: 4px;
    }
  }

  &--waving {
    animation: $pop-in, hello-wave 0.6s ease-in-out;
  }
}

.hello__sr {
  position: absolute;
  overflow: hidden;
  clip-path: inset(50%);
  inline-size: 1px;
  block-size: 1px;
  white-space: nowrap;
}

// Letters keep their place from the start (the bubble never changes size)
.hello__letter {
  animation: hello-fade-in 0.15s ease-out both;
  animation-delay: calc(#{$type} + var(--i) * #{$letter});
}

// "Someone is typing…" dots in the middle of the bubble
.hello__dots {
  position: absolute;
  display: flex;
  align-items: center;
  justify-content: center;
  animation: hello-fade-out 0.15s ease-in $type both;
  gap: 0.08em;
  inset: 0;
  pointer-events: none;

  i {
    border-radius: 50%;
    background: currentcolor;
    block-size: 0.11em;
    inline-size: 0.11em;
    animation: hello-dot 0.6s ease-in-out $pop 2 both;
  }

  i:nth-child(2) {
    animation-delay: calc(#{$pop} + 0.12s);
  }

  i:nth-child(3) {
    animation-delay: calc(#{$pop} + 0.24s);
  }
}

// Small orange badge: "you can listen"
.hello__sound {
  position: absolute;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 0.15em solid #fff;
  border-radius: 50%;
  background: var(--brand-orange);
  block-size: 1.9em;
  color: var(--brand-ink);
  font-size: max(10px, 0.2em);
  inline-size: 1.9em;
  inset-block-start: -0.7em;
  inset-inline-end: -0.7em;
  transform: rotate(3deg); // straight again (the bubble is turned -3deg)
  animation: $badge-in;

  .hello--playing & {
    animation: $badge-in, hello-ring 1s ease-out infinite;
  }
}

@keyframes hello-pop {
  from {
    opacity: 0;
    transform: rotate(-3deg) scale(0.3);
  }
}

@keyframes hello-fade-in {
  from {
    opacity: 0;
  }
}

@keyframes hello-fade-out {
  to {
    opacity: 0;
    visibility: hidden;
  }
}

@keyframes hello-dot {
  50% {
    opacity: 0.5;
    transform: translateY(-0.06em);
  }
}

@keyframes hello-badge {
  from {
    opacity: 0;
    transform: rotate(3deg) scale(0);
  }
}

@keyframes hello-ring {
  from {
    box-shadow: 0 0 0 0 rgba(255, 138, 61, 0.6);
  }

  to {
    box-shadow: 0 0 0 0.6em rgba(255, 138, 61, 0);
  }
}

@keyframes hello-wave {
  0%,
  100% {
    transform: rotate(-3deg);
  }

  30% {
    transform: rotate(4deg);
  }

  60% {
    transform: rotate(-6deg);
  }
}

// People who turn off motion on their device see the finished bubble
@media (prefers-reduced-motion: reduce) {
  .hello,
  .hello--waving,
  .hello__letter,
  .hello__sound,
  .hello--playing .hello__sound,
  .hello__dots i {
    animation: none;
  }

  .hello__dots {
    animation: none;
    visibility: hidden;
  }
}
</style>
